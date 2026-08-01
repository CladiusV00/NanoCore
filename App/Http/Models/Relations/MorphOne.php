<?php

declare(strict_types=1);

namespace App\Http\Models\Relations;

/**
 * MorphOne - Relación polimórfica uno-a-uno.
 *
 * Variante de MorphMany que retorna solo el primer registro.
 * Ej: Un Post tiene un único CoverImage (imageable).
 *
 *   $post->morphOne(CoverImage::class, 'imageable');
 */
class MorphOne extends MorphMany
{
    /**
     * Retorna solo el primer registro (o null).
     *
     * @return array|null
     */
    public function getResults(): ?array
    {
        $results = parent::getResults();
        return $results[0] ?? null;
    }
}
