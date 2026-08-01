<?php

declare(strict_types=1);

namespace App\Http\Models;

use App\Http\Models\Relations\MorphTo;

/**
 * Modelo Comment - ejemplo de lado HIJO de relación polimórfica.
 *
 * Un Comment pertenece a un Post O a un Video (polimórfico via "commentable").
 */
class Comment extends Model
{
    protected $table = 'comments';
    protected $id    = 'id';

    /**
     * Define la relación inversa: este Comment pertenece a un Post o Video.
     *
     * Uso: $comment->commentable()->getResults();
     *
     * @return MorphTo
     */
    public function commentable(): MorphTo
    {
        return $this->morphTo('commentable');
    }
}
