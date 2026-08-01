<?php

declare(strict_types=1);

namespace App\Http\Models\Relations;

/**
 * MorphTo - Relación polimórfica inversa.
 *
 * Representa el lado "hijo" de una relación polimórfica.
 * Ej: Un Comment pertenece a un Post O a un Video (commentable).
 *
 * Se construye desde el modelo hijo:
 *   $comment->morphTo('commentable');
 *
 * Resuelve dinámicamente el modelo padre leyendo {name}_type
 * y buscando el registro por {name}_id.
 */
class MorphTo
{
    /** Modelo hijo (el que tiene las columnas _id y _type) */
    private \App\Http\Models\Model $child;

    /** Nombre de la relación (ej: 'commentable') */
    private string $name;

    /** Tipo de la columna _type (ej: 'App\Http\Models\Post') */
    private ?string $morphType = null;

    /** ID de la columna _id */
    private mixed $morphId = null;

    /** Modelo ya resuelto (cacheado) */
    private ?\App\Http\Models\Model $result = null;

    public function __construct(\App\Http\Models\Model $child, string $name)
    {
        $this->child = $child;
        $this->name  = $name;
    }

    /**
     * Lee las columnas polimórficas del modelo hijo.
     */
    private function resolveKeys(): void
    {
        if ($this->morphType !== null) {
            return; // ya resuelto
        }

        $typeCol = "{$this->name}_type";
        $idCol   = "{$this->name}_id";

        $data = $this->child->toArray();

        $this->morphType = $data[$typeCol] ?? null;
        $this->morphId   = $data[$idCol]   ?? null;
    }

    /**
     * Ejecuta la relación y retorna el modelo padre (o null).
     *
     * @return \App\Http\Models\Model|null
     */
    public function getResults(): ?\App\Http\Models\Model
    {
        $this->resolveKeys();

        // Si no hay tipo o id, no hay relación
        if ($this->morphType === null || $this->morphId === null) {
            return null;
        }

        // Cachear para evitar múltiples consultas
        if ($this->result !== null) {
            return $this->result;
        }

        // Verificar que la clase del modelo existe
        if (!class_exists($this->morphType)) {
            return null;
        }

        /** @var \App\Http\Models\Model $instance */
        $instance = new $this->morphType();
        $this->result = $instance->find($this->morphId);

        return $this->result;
    }

    /**
     * Acceso mágico: $comment->commentable ejecuta getResults().
     */
    public function __call(string $method, array $args)
    {
        if ($method === 'getResults') {
            return $this->getResults();
        }
        throw new \BadMethodCallException("Método {$method} no existe en MorphTo");
    }
}
