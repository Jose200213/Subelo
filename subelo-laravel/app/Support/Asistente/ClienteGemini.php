<?php

namespace App\Support\Asistente;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Llamada a la API de Gemini (generateContent, REST v1beta). Aparte de la acción para poder
 * simularla en los tests con Http::fake.
 *
 * Formato según la documentación oficial: POST {url}/models/{modelo}:generateContent, cabecera
 * x-goog-api-key, cuerpo con system_instruction.parts[].text, contents[].parts[].text y
 * generationConfig (maxOutputTokens, thinkingConfig.thinkingLevel y, con esquema, salida
 * estructurada: responseMimeType «application/json» + responseJsonSchema). La clave va en la cabecera,
 * nunca en la URL: así no sale en mensajes de error ni en registros.
 *
 * Sin reintentos automáticos (ni ->retry()): si falla, falla una vez y lo decide la acción.
 */
class ClienteGemini
{
    /**
     * @throws FalloGemini
     */
    /**
     * @param  array|null  $esquema  JSON Schema de la respuesta (salida estructurada) o null para texto
     */
    public function generar(string $sistema, string $mensaje, ?array $esquema = null): string
    {
        $config = config('ayudante.gemini');
        $timeout = max(1, (int) $config['timeout']);

        $generacion = ['maxOutputTokens' => (int) $config['max_output_tokens']];

        if (trim((string) $config['thinking_level']) !== '') {
            $generacion['thinkingConfig'] = ['thinkingLevel' => strtoupper(trim($config['thinking_level']))];
        }

        if ($esquema !== null) {
            $generacion['responseMimeType'] = 'application/json';
            $generacion['responseJsonSchema'] = $esquema;
        }

        $cuerpo = [
            'system_instruction' => ['parts' => [['text' => $sistema]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $mensaje]]]],
            'generationConfig' => $generacion,
        ];

        $url = rtrim($config['url'], '/').'/models/'.rawurlencode((string) $config['model']).':generateContent';

        try {
            $respuesta = Http::withHeaders(['x-goog-api-key' => (string) $config['key']])
                ->acceptJson()
                ->asJson()
                ->connectTimeout(min(5, $timeout))
                ->timeout($timeout)
                ->post($url, $cuerpo);
        } catch (ConnectionException) {
            // Timeout o error de red
            throw new FalloGemini(FalloGemini::SERVICIO);
        }

        if ($respuesta->status() === 429) {
            throw new FalloGemini(FalloGemini::CUOTA, 429, $this->esperaPedida($respuesta));
        }

        if (! $respuesta->successful()) {
            throw new FalloGemini(FalloGemini::SERVICIO, $respuesta->status());
        }

        return $this->texto($respuesta);
    }

    /**
     * Texto del primer candidato. Bloqueada (promptFeedback.blockReason), sin candidatos, con
     * finishReason distinto de STOP (SAFETY, MAX_TOKENS, RECITATION…), mal formada o vacía:
     * FalloGemini::RESPUESTA. Las partes de pensamiento («thought»: true) no se cuentan.
     */
    private function texto(Response $respuesta): string
    {
        $datos = $respuesta->json();

        if (! is_array($datos) || ! empty($datos['promptFeedback']['blockReason'])) {
            throw new FalloGemini(FalloGemini::RESPUESTA, $respuesta->status());
        }

        $candidato = $datos['candidates'][0] ?? null;

        if (! is_array($candidato) || ($candidato['finishReason'] ?? null) !== 'STOP') {
            throw new FalloGemini(FalloGemini::RESPUESTA, $respuesta->status());
        }

        $partes = $candidato['content']['parts'] ?? null;

        if (! is_array($partes)) {
            throw new FalloGemini(FalloGemini::RESPUESTA, $respuesta->status());
        }

        $texto = '';

        foreach ($partes as $parte) {
            if (is_array($parte) && is_string($parte['text'] ?? null) && empty($parte['thought'])) {
                $texto .= $parte['text'];
            }
        }

        if (trim($texto) === '') {
            throw new FalloGemini(FalloGemini::RESPUESTA, $respuesta->status());
        }

        return $texto;
    }

    /**
     * Segundos de espera que pide Google tras un 429: cabecera Retry-After (segundos o fecha)
     * o, si no viene, el retryDelay («37s») de google.rpc.RetryInfo en error.details. Null si
     * no dice nada.
     */
    private function esperaPedida(Response $respuesta): ?int
    {
        $cabecera = trim($respuesta->header('Retry-After'));

        if ($cabecera !== '') {
            if (is_numeric($cabecera)) {
                return (int) ceil((float) $cabecera);
            }

            try {
                return max(0, (int) now()->diffInSeconds(Carbon::parse($cabecera), false));
            } catch (\Throwable) {
                // Cabecera ilegible: se mira el cuerpo
            }
        }

        $detalles = $respuesta->json('error.details');

        if (is_array($detalles)) {
            foreach ($detalles as $detalle) {
                $tipo = is_array($detalle) ? (string) ($detalle['@type'] ?? '') : '';
                $retraso = is_array($detalle) ? ($detalle['retryDelay'] ?? null) : null;

                if (str_ends_with($tipo, 'google.rpc.RetryInfo') && is_string($retraso)
                    && preg_match('/^(\d+(?:\.\d+)?)s$/', $retraso, $m)) {
                    return (int) ceil((float) $m[1]);
                }
            }
        }

        return null;
    }
}
