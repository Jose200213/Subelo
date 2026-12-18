<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Province;
use App\Support\Mapa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// «Mapa»: dónde se juega, por comunidad y provincia (página pública)
class MapaController extends Controller
{
    public function index()
    {
        $miProvincia = Auth::user()?->provincia();

        return view('mapa.index', ['datos' => Mapa::datos($miProvincia), 'miProvincia' => $miProvincia]);
    }

    // Filas de la hoja de una provincia (HTML pintado aquí: Blade escapa todo lo que escribe la gente)
    public function provincia(Request $request, string $slug)
    {
        $provincia = Province::deSlug($slug) ?? abort(404);
        $pestana = in_array($request->query('pestana'), Mapa::PESTANAS, true) ? $request->query('pestana') : 'jugar';
        $deporte = Category::query()->get()->first(fn (Category $c) => $c->slug() === $request->query('deporte'));

        return response()
            ->view('mapa.filas', [
                'provincia' => $provincia,
                'pestana' => $pestana,
                'posts' => Mapa::postsDe($provincia, $pestana, $deporte?->category_id),
            ])
            ->header('Cache-Control', 'private, no-store');
    }
}
