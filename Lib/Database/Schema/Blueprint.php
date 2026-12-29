<?php
/**
 * NanoCore - Database / Schema / Blueprint
 *
 * Define la estructura de una tabla mediante una API fluida estilo Laravel.
 * Acumula columnas, índices y claves foráneas para luego generar el SQL DDL.
 *
 * Uso típico:
 *   $bp = new Blueprint('users');
 *   $bp->id();
 *   $bp->uuid('public_id')->unique();
 *   $bp->string('email')->unique();
 *   $bp->timestamps();
 *   $bp->foreign('role_id')->references('id')->on('roles');
 */

declare(strict_types=1);

namespace Lib\Database\Schema;

final class Blueprint
{
    private string $table;
    private string $action; // 'create' | 'alter'

    /** @var Column[] */
    private array $columns = [];

    /** @var array<int, array{type:string, columns:array, name?:string}> */
    private array $indexes = [];

    /** @var ForeignKey[] */
    private array $foreigns = [];

    /** @var string[] */
    private array $dropColumns = [];

    private bool $useTimestamps = false;
    private bool $useSoftDeletes = false;

    public function __construct(string $table, string $action = 'create')
    {
        $this->table  = $table;
        $this->action = $action;
    }

    // ─── Tipos de columna (fluent) ───────────────────────────────────

    public function id(string $column = 'id'): Column
    {
        return $this->addColumn(Column::id($column));
    }

    public function bigIncrements(string $column = 'id'): Column
    {
        $col = Column::make($column, 'bigIncrements');
        $col->autoIncrement = true;
        $col->unsigned      = true;
        $col->primary       = true;
        return $this->addColumn($col);
    }

    public function increments(string $column = 'id'): Column
    {
        $col = Column::make($column, 'increments');
        $col->autoIncrement = true;
        $col->unsigned      = true;
        $col->primary       = true;
        return $this->addColumn($col);
    }

    public function string(string $column, int $length = 255): Column
    {
        return $this->addColumn(Column::make($column, 'string')->length($length));
    }

    public function char(string $column, int $length = 255): Column
    {
        return $this->addColumn(Column::make($column, 'char')->length($length));
    }

    public function text(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'text'));
    }

    public function mediumText(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'mediumText'));
    }

    public function longText(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'longText'));
    }

    public function integer(string $column, bool $unsigned = false): Column
    {
        $col = Column::make($column, 'integer');
        if ($unsigned) $col->unsigned();
        return $this->addColumn($col);
    }

    public function tinyInteger(string $column, bool $unsigned = false): Column
    {
        $col = Column::make($column, 'tinyInteger');
        if ($unsigned) $col->unsigned();
        return $this->addColumn($col);
    }

    public function smallInteger(string $column, bool $unsigned = false): Column
    {
        $col = Column::make($column, 'smallInteger');
        if ($unsigned) $col->unsigned();
        return $this->addColumn($col);
    }

    public function mediumInteger(string $column, bool $unsigned = false): Column
    {
        $col = Column::make($column, 'mediumInteger');
        if ($unsigned) $col->unsigned();
        return $this->addColumn($col);
    }

    public function bigInteger(string $column, bool $unsigned = false): Column
    {
        $col = Column::make($column, 'bigInteger');
        if ($unsigned) $col->unsigned();
        return $this->addColumn($col);
    }

    /**
     * Crea una columna UNSIGNED BIGINT (equivalente a foreignId en Laravel).
     * Útil para claves foráneas.
     */
    public function foreignId(string $column): Column
    {
        return $this->unsignedBigInteger($column);
    }

    /**
     * Alias para foreignId().
     */
    public function unsignedBigInteger(string $column): Column
    {
        $col = Column::make($column, 'bigInteger');
        $col->unsigned(true);
        return $this->addColumn($col);
    }

    public function unsignedInteger(string $column): Column
    {
        $col = Column::make($column, 'integer');
        $col->unsigned(true);
        return $this->addColumn($col);
    }

    public function decimal(string $column, int $precision = 8, int $scale = 2): Column
    {
        $col = Column::make($column, 'decimal');
        $col->precision($precision);
        $col->scale($scale);
        return $this->addColumn($col);
    }

    public function float(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'float'));
    }

    public function double(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'double'));
    }

    public function boolean(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'boolean'));
    }

    public function date(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'date'));
    }

    public function dateTime(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'datetime'));
    }

    public function time(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'time'));
    }

    public function timestamp(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'timestamp'));
    }

    public function year(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'year'));
    }

    public function json(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'json'));
    }

    public function binary(string $column, int $length = 255): Column
    {
        return $this->addColumn(Column::make($column, 'binary')->length($length));
    }

    public function blob(string $column): Column
    {
        return $this->addColumn(Column::make($column, 'blob'));
    }

    public function enum(string $column, array $values): Column
    {
        $col = Column::make($column, 'enum');
        $col->enumValues(array_values($values));
        return $this->addColumn($col);
    }

    public function set(string $column, array $values): Column
    {
        $col = Column::make($column, 'set');
        $col->enumValues(array_values($values));
        return $this->addColumn($col);
    }

    // ─── Identificadores únicos no incrementables ────────────────────

    /**
     * Columna UUID (CHAR(36)) con DEFAULT (UUID()) nativo de MySQL 8+.
     * Ideal para exponer identificadores públicos no enumerables.
     */
    public function uuid(string $column = 'uuid'): Column
    {
        return $this->addColumn(Column::uuid($column));
    }

    /**
     * Columna ULID (CHAR(26)). MySQL no tiene ULID nativo,
     * por lo que el valor debe generarse en aplicación.
     */
    public function ulid(string $column = 'ulid'): Column
    {
        return $this->addColumn(Column::ulid($column));
    }

    // ─── Atajos de columnas de tiempo ────────────────────────────────

    public function timestamps(): void
    {
        $this->useTimestamps = true;
        $this->timestamp('created_at')->useCurrent();
        $this->timestamp('updated_at')->useCurrent();
    }

    public function softDeletes(): void
    {
        $this->useSoftDeletes = true;
        $this->timestamp('deleted_at')->nullable();
    }

    /**
     * Crea una columna TIMESTAMP con DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
     * Útil para columnas de "última actividad" que se actualizan automáticamente.
     * 
     * @param string $column Nombre de la columna
     * @return Column
     */
    public function timestampUseCurrentOnUpdate(string $column): Column
    {
        return $this->timestamp($column)->useCurrentOnUpdate();
    }

    // ─── Índices ─────────────────────────────────────────────────────

    public function unique(array|string $columns, ?string $name = null): void
    {
        $cols = (array) $columns;
        $this->indexes[] = [
            'type'    => 'unique',
            'columns' => $cols,
            'name'    => $name,
        ];
    }

    public function index(array|string $columns, ?string $name = null): void
    {
        $cols = (array) $columns;
        $this->indexes[] = [
            'type'    => 'index',
            'columns' => $cols,
            'name'    => $name,
        ];
    }

    public function primary(array|string $columns, ?string $name = null): void
    {
        $cols = (array) $columns;
        $this->indexes[] = [
            'type'    => 'primary',
            'columns' => $cols,
            'name'    => $name,
        ];
    }

    // ─── Claves foráneas ─────────────────────────────────────────────

    public function foreign(string|array $columns): ForeignKey
    {
        $fk = new ForeignKey((array) $columns);
        $this->foreigns[] = $fk;
        return $fk;
    }

    // ─── Relaciones polimórficas ─────────────────────────────────────

    /**
     * Crea dos columnas para una relación polimórfica:
     *   {name}_id   UNSIGNED BIGINT
     *   {name}_type VARCHAR(255)  (nombre del modelo relacionado)
     *
     * Además crea un índice compuesto sobre ambas columnas para
     * acelerar las búsquedas polimórficas.
     *
     * Ej: $table->morphs('commentable');
     *     → commentable_id BIGINT UNSIGNED
     *     → commentable_type VARCHAR(255)
     *     → INDEX(commentable_id, commentable_type)
     */
    public function morphs(string $name, ?string $indexName = null): void
    {
        $this->bigInteger("{$name}_id", true);
        $this->string("{$name}_type");

        $this->index(
            ["{$name}_id", "{$name}_type"],
            $indexName ?? "{$this->table}_{$name}_morph_index"
        );
    }

    /**
     * Variante nullable de morphs(): ambas columnas aceptan NULL.
     * Útil cuando la relación polimórfica es opcional.
     */
    public function nullableMorphs(string $name, ?string $indexName = null): void
    {
        $this->bigInteger("{$name}_id", true)->nullable();
        $this->string("{$name}_type")->nullable();

        $this->index(
            ["{$name}_id", "{$name}_type"],
            $indexName ?? "{$this->table}_{$name}_morph_index"
        );
    }

    /**
     * Variante UUID de morphs(): usa CHAR(36) en lugar de BIGINT.
     * Útil cuando el modelo padre usa UUIDs como clave pública.
     */
    public function uuidMorphs(string $name, ?string $indexName = null): void
    {
        $this->uuid("{$name}_id");
        $this->string("{$name}_type");

        $this->index(
            ["{$name}_id", "{$name}_type"],
            $indexName ?? "{$this->table}_{$name}_morph_index"
        );
    }

    /**
     * Elimina las columnas e índice de una relación polimórfica.
     */
    public function dropMorphs(string $name): void
    {
        $this->dropColumn(["{$name}_id", "{$name}_type"]);
        $this->dropIndex("{$this->table}_{$name}_morph_index");
    }

    // ─── Modificaciones (ALTER) ──────────────────────────────────────

    public function dropColumn(string|array $columns): void
    {
        foreach ((array) $columns as $col) {
            $this->dropColumns[] = $col;
        }
    }

    public function dropUnique(string|array $index): void
    {
        $this->indexes[] = [
            'type'    => 'dropUnique',
            'columns' => (array) $index,
            'name'    => null,
        ];
    }

    public function dropIndex(string|array $index): void
    {
        $this->indexes[] = [
            'type'    => 'dropIndex',
            'columns' => (array) $index,
            'name'    => null,
        ];
    }

    // ─── Generación SQL ──────────────────────────────────────────────

    public function toSql(): string
    {
        return match ($this->action) {
            'create' => $this->buildCreateSql(),
            'alter'  => $this->buildAlterSql(),
            default  => throw new \InvalidArgumentException("Acción no soportada: {$this->action}"),
        };
    }

    private function buildCreateSql(): string
    {
        $parts = [];

        foreach ($this->columns as $col) {
            $parts[] = $col->toCreateSql();
            
            // Auto-crear FK si la columna tiene metadatos de constrained()
            $fkData = $col->getForeignKeyData();
            if ($fkData !== null) {
                $this->foreigns[] = new ForeignKey([$col->getName()]);
                $fk = $this->foreigns[count($this->foreigns) - 1];
                $fk->references($fkData['column']);
                $fk->on($fkData['table']);
                if (!empty($fkData['onDelete'])) {
                    $fk->onDelete($fkData['onDelete']);
                }
                if (!empty($fkData['onUpdate'])) {
                    $fk->onUpdate($fkData['onUpdate']);
                }
            }
        }

        foreach ($this->indexes as $idx) {
            $parts[] = $this->buildIndexSql($idx);
        }

        foreach ($this->foreigns as $fk) {
            $parts[] = $this->buildForeignSql($fk->toArray());
        }

        $engine = $this->resolveEngine();
        $charset = $this->resolveCharset();

        return sprintf(
            "CREATE TABLE `%s` (\n  %s\n) ENGINE=%s DEFAULT CHARSET=%s",
            $this->table,
            implode(",\n  ", $parts),
            $engine,
            $charset
        );
    }

    private function buildAlterSql(): string
    {
        $parts = [];

        foreach ($this->columns as $col) {
            $parts[] = $col->toAddSql();
        }

        foreach ($this->dropColumns as $col) {
            $parts[] = "DROP COLUMN `{$col}`";
        }

        foreach ($this->indexes as $idx) {
            $parts[] = $this->buildAlterIndexSql($idx);
        }

        foreach ($this->foreigns as $fk) {
            $parts[] = 'ADD ' . $this->buildForeignSql($fk->toArray());
        }

        return sprintf("ALTER TABLE `%s`\n  %s", $this->table, implode(",\n  ", $parts));
    }

    private function buildIndexSql(array $idx): string
    {
        $cols = implode(', ', array_map(fn($c) => "`{$c}`", $idx['columns']));
        $name = $idx['name'] ?? $this->table . '_' . implode('_', $idx['columns']) . '_' . $idx['type'];

        return match ($idx['type']) {
            'unique'  => "UNIQUE KEY `{$name}` ({$cols})",
            'index'   => "KEY `{$name}` ({$cols})",
            'primary' => "PRIMARY KEY ({$cols})",
            default   => '',
        };
    }

    private function buildAlterIndexSql(array $idx): string
    {
        $name = $idx['name'] ?? $this->table . '_' . implode('_', $idx['columns']) . '_' . $idx['type'];

        return match ($idx['type']) {
            'dropUnique' => "DROP INDEX `{$name}`",
            'dropIndex'  => "DROP INDEX `{$name}`",
            'unique'     => "ADD UNIQUE KEY `{$name}` (" . implode(', ', array_map(fn($c) => "`{$c}`", $idx['columns'])) . ')',
            'index'      => "ADD KEY `{$name}` (" . implode(', ', array_map(fn($c) => "`{$c}`", $idx['columns'])) . ')',
            'primary'    => "ADD PRIMARY KEY (" . implode(', ', array_map(fn($c) => "`{$c}`", $idx['columns'])) . ')',
            default      => '',
        };
    }

    private function buildForeignSql(array $fk): string
    {
        $cols = implode(', ', array_map(fn($c) => "`{$c}`", $fk['columns']));
        $refs = implode(', ', array_map(fn($c) => "`{$c}`", $fk['references']));

        $sql = "FOREIGN KEY ({$cols}) REFERENCES `{$fk['on']}` ({$refs})";
        if (!empty($fk['onDelete'])) {
            $sql .= " ON DELETE {$fk['onDelete']}";
        }
        if (!empty($fk['onUpdate'])) {
            $sql .= " ON UPDATE {$fk['onUpdate']}";
        }
        return $sql;
    }

    private function resolveEngine(): string
    {
        return config('database.engine', 'InnoDB');
    }

    private function resolveCharset(): string
    {
        return config('database.charset', 'utf8mb4');
    }

    // ─── Helpers internos ────────────────────────────────────────────

    private function addColumn(Column $col): Column
    {
        $this->columns[] = $col;
        return $col;
    }

    // ─── Getters ─────────────────────────────────────────────────────

    public function getTable(): string { return $this->table; }
    public function getAction(): string { return $this->action; }
    public function getColumns(): array { return $this->columns; }
    public function getIndexes(): array { return $this->indexes; }
    public function getForeigns(): array { return $this->foreigns; }
    public function getDropColumns(): array { return $this->dropColumns; }
}
