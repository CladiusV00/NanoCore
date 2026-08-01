<?php
/**
 * NanoCore - Database / Schema / ForeignKey
 *
 * Constructor fluido para restricciones de clave foránea.
 * Se usa desde Blueprint::foreign() y se enlaza al blueprint padre.
 */

declare(strict_types=1);

namespace Lib\Database\Schema;

final class ForeignKey
{
    private array $columns;
    private ?string $onTable = null;
    private array $references = [];
    private ?string $onDelete = null;
    private ?string $onUpdate = null;
    private ?Blueprint $boundTo = null;

    public function __construct(array $columns)
    {
        $this->columns = $columns;
    }

    public function bindTo(Blueprint $bp): void
    {
        $this->boundTo = $bp;
    }

    public function references(string|array $columns): self
    {
        $this->references = (array) $columns;
        return $this;
    }

    public function on(string $table): self
    {
        $this->onTable = $table;
        return $this;
    }

    public function onDelete(string $action): self
    {
        $this->onDelete = strtoupper($action);
        return $this;
    }

    public function onUpdate(string $action): self
    {
        $this->onUpdate = strtoupper($action);
        return $this;
    }

    public function cascadeOnDelete(): self { return $this->onDelete('CASCADE'); }
    public function cascadeOnUpdate(): self { return $this->onUpdate('CASCADE'); }
    public function nullOnDelete(): self    { return $this->onDelete('SET NULL'); }
    public function restrictOnDelete(): self { return $this->onDelete('RESTRICT'); }

    public function toArray(): array
    {
        return [
            'columns'   => $this->columns,
            'on'        => $this->onTable ?? '',
            'references'=> $this->references,
            'onDelete'  => $this->onDelete,
            'onUpdate'  => $this->onUpdate,
        ];
    }
}
