<?php
/**
 * NanoCore - Database / Schema / Column
 *
 * Representa una columna individual dentro de un Blueprint.
 * Encapsula tipo, longitud, modificadores y genera el SQL DDL correspondiente.
 *
 * Soporta tipos escalares (id, string, integer, etc.) y tipos especiales
 * como uuid() y ulid() para identificadores únicos no incrementables.
 */

declare(strict_types=1);

namespace Lib\Database\Schema;

final class Column
{
    // ─── Tipos soportados ────────────────────────────────────────────
    public const TYPES = [
        'id', 'bigIncrements', 'increments',
        'string', 'char', 'text', 'mediumText', 'longText',
        'integer', 'tinyInteger', 'smallInteger', 'mediumInteger', 'bigInteger',
        'decimal', 'float', 'double',
        'boolean',
        'date', 'datetime', 'time', 'timestamp', 'year',
        'json',
        'uuid', 'ulid',
        'binary', 'blob',
        'enum', 'set',
    ];

    private string $name;
    private string $type;
    private ?int $length = null;
    private ?int $precision = null;
    private ?int $scale = null;

    private bool $nullable       = false;
    private bool $unique         = false;
    private bool $index          = false;
    private bool $primary        = false;
    private bool $autoIncrement  = false;
    private bool $unsigned       = false;
    private mixed $default       = null;
    private bool $hasDefault     = false;
    private ?string $comment     = null;
    private ?string $after       = null;
    private ?string $on          = null;
    private ?array $enumValues   = null;

    // Para uuid/ulid
    private bool $isUuid = false;
    private bool $isUlid = false;

    public function __construct(string $name, string $type)
    {
        $this->name = $name;
        $this->type = $type;
    }

    // ─── Fábricas estáticas ──────────────────────────────────────────

    public static function make(string $name, string $type): self
    {
        return new self($name, $type);
    }

    public static function id(string $name = 'id'): self
    {
        $col = new self($name, 'bigInteger');
        $col->primary       = true;
        $col->autoIncrement = true;
        $col->unsigned      = true;
        return $col;
    }

    public static function uuid(string $name = 'uuid'): self
    {
        $col = new self($name, 'char');
        $col->length     = 36;
        $col->isUuid     = true;
        $col->hasDefault = true;
        $col->default    = null;
        return $col;
    }

    public static function ulid(string $name = 'ulid'): self
    {
        $col = new self($name, 'char');
        $col->length     = 26;
        $col->isUlid     = true;
        $col->hasDefault = true;
        $col->default    = null;
        return $col;
    }

    // ─── Modificadores fluidos ───────────────────────────────────────

    public function nullable(bool $value = true): self
    {
        $this->nullable = $value;
        return $this;
    }

    public function unique(bool $value = true): self
    {
        $this->unique = $value;
        return $this;
    }

    public function index(bool $value = true): self
    {
        $this->index = $value;
        return $this;
    }

    public function primary(bool $value = true): self
    {
        $this->primary = $value;
        return $this;
    }

    public function autoIncrement(bool $value = true): self
    {
        $this->autoIncrement = $value;
        return $this;
    }

    public function unsigned(bool $value = true): self
    {
        $this->unsigned = $value;
        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default    = $value;
        $this->hasDefault = true;
        return $this;
    }

    public function comment(string $text): self
    {
        $this->comment = $text;
        return $this;
    }

    public function after(string $column): self
    {
        $this->after = $column;
        return $this;
    }

    /**
     * Establece los valores permitidos para columnas ENUM/SET.
     */
    public function enumValues(array $values): self
    {
        $this->enumValues = array_values($values);
        return $this;
    }

    public function useCurrent(): self
    {
        $this->on = 'CURRENT_TIMESTAMP';
        return $this;
    }

    /**
     * Configura la columna para usar CURRENT_TIMESTAMP en UPDATE (sliding window).
     * Genera: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
     */
    public function useCurrentOnUpdate(): self
    {
        $this->on = 'CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
        return $this;
    }

    /**
     * Configura la clave foránea para referenciar una tabla (estilo Laravel constrained()).
     * Ej: $table->foreignId('user_id')->constrained()->onDelete('cascade');
     * 
     * @param string|null $table Nombre de la tabla referenciada (por defecto plural del nombre de la columna sin _id)
     * @param string|null $column Columna referenciada (por defecto 'id')
     * @return self
     */
    public function constrained(?string $table = null, ?string $column = null): self
    {
        // Si no se especifica tabla, inferir del nombre de la columna (ej: user_id -> users)
        if ($table === null) {
            $table = self::pluralize(str_replace('_id', '', $this->name));
        }
        // Si no se especifica columna, usar 'id'
        if ($column === null) {
            $column = 'id';
        }
        
        // Guardar metadatos de FK en la columna para que el Blueprint los use
        $this->on = $table; // Reutilizar campo 'on' para almacenar tabla referenciada
        $this->comment = $column; // Reutilizar campo 'comment' para almacenar columna referenciada
        
        return $this;
    }

    /**
     * Pluralización simple para nombres de tablas.
     * Reglas básicas: +s, +es, y->ies, etc.
     */
    private static function pluralize(string $word): string
    {
        $word = strtolower($word);
        
        // Irregulares comunes
        $irregular = [
            'person' => 'people',
            'child' => 'children',
            'man' => 'men',
            'woman' => 'women',
            'tooth' => 'teeth',
            'foot' => 'feet',
            'mouse' => 'mice',
            'goose' => 'geese',
            'ox' => 'oxen',
        ];
        
        if (isset($irregular[$word])) {
            return $irregular[$word];
        }
        
        // Terminaciones especiales
        if (preg_match('/(s|x|z|ch|sh)$/', $word)) {
            return $word . 'es';
        }
        
        if (preg_match('/[^aeiou]y$/', $word)) {
            return substr($word, 0, -1) . 'ies';
        }
        
        if (preg_match('/(o|f|fe)$/', $word)) {
            if (substr($word, -2) === 'fe') {
                return substr($word, 0, -2) . 'ves';
            }
            if (substr($word, -1) === 'f') {
                return substr($word, 0, -1) . 'ves';
            }
            return $word . 'es';
        }
        
        // Default: +s
        return $word . 's';
    }

    /**
     * Define la acción ON DELETE para la clave foránea.
     * Ej: ->constrained()->onDelete('cascade')
     */
    public function onDelete(string $action): self
    {
        // Almacenar en una propiedad temporal (usamos comment para onDelete cuando ya hay FK)
        if ($this->on !== null && $this->comment !== null && $this->on !== 'CURRENT_TIMESTAMP' && $this->on !== 'CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP') {
            // Necesitamos una forma de almacenar onDelete/onUpdate
            // Por simplicidad, lo guardamos en una propiedad dinámica
            $this->onDeleteAction = strtoupper($action);
        }
        return $this;
    }

    /**
     * Define la acción ON UPDATE para la clave foránea.
     */
    public function onUpdate(string $action): self
    {
        if ($this->on !== null && $this->comment !== null && $this->on !== 'CURRENT_TIMESTAMP' && $this->on !== 'CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP') {
            $this->onUpdateAction = strtoupper($action);
        }
        return $this;
    }

    public function length(int $length): self
    {
        $this->length = $length;
        return $this;
    }

    /**
     * Establece la precisión total para columnas decimales.
     */
    public function precision(int $precision): self
    {
        $this->precision = $precision;
        return $this;
    }

    /**
     * Establece la escala (decimales) para columnas decimales.
     */
    public function scale(int $scale): self
    {
        $this->scale = $scale;
        return $this;
    }

    // ─── Generación de SQL DDL ───────────────────────────────────────

    /**
     * Genera el fragmento SQL para CREATE TABLE.
     */
    public function toCreateSql(): string
    {
        $sql = '`' . $this->name . '` ' . $this->resolveTypeSql();

        // UUID/ULID con default generado por la BD
        if ($this->isUuid && $this->hasDefault) {
            $sql .= ' DEFAULT (UUID())';
        } elseif ($this->isUlid && $this->hasDefault) {
            // MySQL 8.0+ no tiene ULID nativo; el usuario debe generarlo en app
        } elseif ($this->hasDefault) {
            $sql .= ' DEFAULT ' . $this->formatDefault($this->default);
        }

        if ($this->nullable) {
            $sql .= ' NULL';
        } else {
            $sql .= ' NOT NULL';
        }

        if ($this->autoIncrement) {
            $sql .= ' AUTO_INCREMENT';
        }

        if ($this->primary) {
            $sql .= ' PRIMARY KEY';
        }

        if ($this->unique) {
            $sql .= ' UNIQUE';
        }

        if ($this->comment !== null) {
            $sql .= " COMMENT '" . addslashes($this->comment) . "'";
        }

        return $sql;
    }

    /**
     * Genera el fragmento SQL para ALTER TABLE ... ADD COLUMN.
     */
    public function toAddSql(): string
    {
        $sql = 'ADD ' . $this->toCreateSql();
        if ($this->after !== null) {
            $sql .= ' AFTER `' . $this->after . '`';
        }
        return $sql;
    }

    // ─── Resolución del tipo SQL ─────────────────────────────────────

    private function resolveTypeSql(): string
    {
        return match ($this->type) {
            'id', 'bigIncrements' => 'BIGINT UNSIGNED',
            'increments'          => 'INT UNSIGNED',
            'string'              => 'VARCHAR(' . ($this->length ?? 255) . ')',
            'char'                => 'CHAR(' . ($this->length ?? 255) . ')',
            'text'                => 'TEXT',
            'mediumText'          => 'MEDIUMTEXT',
            'longText'            => 'LONGTEXT',
            'integer'             => 'INT' . ($this->unsigned ? ' UNSIGNED' : ''),
            'tinyInteger'         => 'TINYINT' . ($this->unsigned ? ' UNSIGNED' : ''),
            'smallInteger'        => 'SMALLINT' . ($this->unsigned ? ' UNSIGNED' : ''),
            'mediumInteger'       => 'MEDIUMINT' . ($this->unsigned ? ' UNSIGNED' : ''),
            'bigInteger'          => 'BIGINT' . ($this->unsigned ? ' UNSIGNED' : ''),
            'decimal'             => 'DECIMAL(' . ($this->precision ?? 8) . ',' . ($this->scale ?? 2) . ')',
            'float'               => 'FLOAT',
            'double'              => 'DOUBLE',
            'boolean'             => 'TINYINT(1)',
            'date'                => 'DATE',
            'datetime'            => 'DATETIME',
            'time'                => 'TIME',
            'timestamp'           => 'TIMESTAMP',
            'year'                => 'YEAR',
            'json'                => 'JSON',
            'uuid', 'ulid'        => 'CHAR(' . $this->length . ')',
            'binary'              => 'BINARY(' . ($this->length ?? 255) . ')',
            'blob'                => 'BLOB',
            'enum'                => $this->buildEnumSql(),
            'set'                 => $this->buildSetSql(),
            default               => strtoupper($this->type),
        };
    }

    private function buildEnumSql(): string
    {
        if (empty($this->enumValues)) {
            return "ENUM('')";
        }
        $vals = array_map(fn($v) => "'" . addslashes((string)$v) . "'", $this->enumValues);
        return 'ENUM(' . implode(',', $vals) . ')';
    }

    private function buildSetSql(): string
    {
        if (empty($this->enumValues)) {
            return "SET('')";
        }
        $vals = array_map(fn($v) => "'" . addslashes((string)$v) . "'", $this->enumValues);
        return 'SET(' . implode(',', $vals) . ')';
    }

    private function formatDefault(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        // Solo int/float reales se emiten sin comillas; cadenas numéricas
        // como '+58' deben preservarse como texto.
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_string($value) && strtoupper($value) === 'CURRENT_TIMESTAMP') {
            return 'CURRENT_TIMESTAMP';
        }
        return "'" . addslashes((string) $value) . "'";
    }

    // ─── Getters ─────────────────────────────────────────────────────

    public function getName(): string { return $this->name; }
    public function getType(): string { return $this->type; }
    public function isNullable(): bool { return $this->nullable; }
    public function isUnique(): bool { return $this->unique; }
    public function isPrimary(): bool { return $this->primary; }
    public function isAutoIncrement(): bool { return $this->autoIncrement; }
    public function isUuid(): bool { return $this->isUuid; }
    public function isUlid(): bool { return $this->isUlid; }
    public function hasIndex(): bool { return $this->index; }

    /**
     * Retorna los metadatos de clave foránea si la columna fue configurada con constrained().
     * 
     * @return array|null ['table' => string, 'column' => string, 'onDelete' => string|null, 'onUpdate' => string|null]
     */
    public function getForeignKeyData(): ?array
    {
        if ($this->on !== null && $this->comment !== null && $this->on !== 'CURRENT_TIMESTAMP' && $this->on !== 'CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP') {
            return [
                'table' => $this->on,
                'column' => $this->comment,
                'onDelete' => $this->onDeleteAction ?? null,
                'onUpdate' => $this->onUpdateAction ?? null,
            ];
        }
        return null;
    }
}
