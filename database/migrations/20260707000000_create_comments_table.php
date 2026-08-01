<?php

declare(strict_types=1);

/**
 * Ejemplo de migración polimórfica.
 *
 * Crea una tabla "comments" donde cada comentario puede pertenecer
 * a un Post O a un Video (relación polimórfica "commentable").
 *
 * SQL generado:
 *   CREATE TABLE comments (
 *     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 *     body TEXT NOT NULL,
 *     commentable_id BIGINT UNSIGNED NOT NULL,
 *     commentable_type VARCHAR(255) NOT NULL,
 *     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 *     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 *     KEY comments_commentable_morph_index (commentable_id, commentable_type)
 *   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
 */

namespace Database\Migrations;

use Lib\Database\Migration;

final class CreateCommentsTable extends Migration
{
    public function up(): void
    {
        $this->create('comments', function ($table) {
            $table->id();
            $table->text('body');
            $table->morphs('commentable'); // ← polimórfica
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $this->dropIfExists('comments');
    }
}
