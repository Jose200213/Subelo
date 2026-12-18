<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * «Cerca de ti»: lo publicado en tu provincia. Cada post guarda la suya (todos los tipos; por defecto
 * la de su autor al publicarlo), así que basta un where por índice: si su autor se muda, el post se
 * queda donde se publicó.
 */
class Cercania
{
    public const FEED = 'cerca';

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public static function filtrar(Builder $query, int $provinceId): Builder
    {
        return $query->where('posts.province_id', $provinceId);
    }
}
