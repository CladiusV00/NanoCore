<?php

declare(strict_types=1);

namespace App\Http\Models\Relations;

/**
 * MorphMany - Relación polimórfica uno-a-muchos.
 *
 * Representa el lado "padre" de una relación polimórfica.
 * Ej: Un Post tiene muchos Comments (commentable).
 *
 * Se construye desde el modelo padre:
 *   $post->morphMany(Comment::class, 'commentable');
 *
 * Genera: SELECT * FROM comments WHERE commentable_id = ? AND commentable_type = ?
 */
class MorphMany
{
    /** Modelo padre (Post) */
    private \App\Http\Models\Model $parent;

    /** Clase del modelo hijo (Comment::class) */
    private string $relatedClass;

    /** Nombre de la relación (ej: 'commentable') */
    private string $name;

    /** Tipo polimórfico a filtrar (FQCN del padre) */
    private string $morphClass;

    /** Resultados cacheados */
    private ?array $results = null;

    public function __construct(
        \App\Http\Models\Model $parent,
        string $relatedClass,
        string $name
    ) {
        $this->parent       = $parent;
        $this->relatedClass = $relatedClass;
        $this->name         = $name;
        $this->morphClass   = get_class($parent);
    }

    /**
     * Ejecuta la consulta y retorna todos los registros hijos.
     *
     * @return array
     */
    public function getResults(): array
    {
        if ($this->results !== null) {
            return $this->results;
        }

        /** @var \App\Http\Models\Model $related */
        $related = new $this->relatedClass();

        $parentId = $this->parent->toArray()[$this->parent->getKeyName()] ?? null;

        if ($parentId === null) {
            return $this->results = [];
        }

        $sql = sprintf(
            "SELECT * FROM `%s` WHERE `%s_id` = ? AND `%s_type` = ?",
            $related->getTable(),
            $this->name,
            $this->name
        );

        $stmt = $related->getConnection()->prepare($sql);
        $stmt->bind_param('is', $parentId, $this->morphClass);
        $stmt->execute();
        $result = $stmt->get_result();

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        return $this->results = $rows;
    }

    public function __call(string $method, array $args)
    {
        if ($method === 'getResults') {
            return $this->getResults();
        }
        throw new \BadMethodCallException("Método {$method} no existe en MorphMany");
    }
}
