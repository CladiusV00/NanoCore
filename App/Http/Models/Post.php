<?php

declare(strict_types=1);

namespace App\Http\Models;

use App\Http\Models\Relations\MorphMany;

/**
 * Modelo Post - ejemplo de lado PADRE de relación polimórfica.
 *
 * Un Post tiene muchos Comments (polimórfico via "commentable").
 */
class Post extends Model
{
    protected $table = 'posts';
    protected $id    = 'id';

    /**
     * Define la relación: este Post tiene muchos Comments.
     *
     * Uso: $post->comments()->getResults();
     *
     * @return MorphMany
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
