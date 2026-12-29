<?php

namespace App\Http\Models;

use App\Core\MySQLConnection;

use mysqli;

/**
 * Model - Clase base para todos los modelos de datos.
 * 
 * Proporciona una interfaz fluida para:
 * - Ejecutar consultas SQL con sentencias preparadas.
 * - Realizar operaciones CRUD (Create, Read, Update, Delete).
 * - Paginar resultados.
 * 
 * Utiliza inyección de dependencias (DI) para recibir la conexión mysqli.
 */
class Model
{
    /**
     * Nombre de la tabla en la base de datos.
     * Debe ser definido en cada modelo hijo (ej: protected $table = 'users').
     */
    protected $table;

    /**
     * Nombre del campo id
     * Debe ser definido en cada modelo hijo (ej: protected $table = 'users').
     */
    protected $id = 'id';

    /**
     * Conexión mysqli inyectada por el contenedor de dependencias.
     * Es una instancia Singleton compartida por toda la aplicación.
     */
    protected mysqli $connection;

    /**
     * Almacena el resultado de la última consulta ejecutada.
     * Usado internamente por métodos como first(), get(), etc.
     */
    protected $query;


    /**
     * Constructor con inyección de dependencias.
     * 
     * Recibe una instancia Singleton de mysqli desde el contenedor.
     * Esto garantiza una única conexión a la base de datos en toda la aplicación.
     * 
     * @param mysqli $connection Instancia Singleton de la conexión a DB.
     */
    public function __construct()
    {
        //$this->connection = $connection;
        //$this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $this->connection = MySQLConnection::get();
    }

    /**
     * Escapa una cadena para su uso en una consulta SQL.
     * 
     * @param string|null $value
     * @return string
     */
    public function escape($value)
    {
        return $this->connection->real_escape_string((string)$value);
    }


    /**
     * Ejecuta una consulta SQL con soporte para sentencias preparadas.
     * 
     * Si se proporcionan datos ($data), usa sentencias preparadas para
     * prevenir inyección SQL. Si no, ejecuta la consulta directamente.
     * 
     * Soporta encadenamiento de métodos (fluent interface):
     *   $model->query($sql, $data)->get();
     * 
     * @param string $sql Consulta SQL (ej: "SELECT * FROM users WHERE id = ?").
     * @param array $data Valores a enlazar en la consulta preparada.
     * @param string|null $params Tipos de parámetros (ej: 'sii' = string, int, int).
     *                            Si es null, asume 's' (string) para todos.
     * @return self Retorna $this para permitir encadenamiento.
     * @throws \Exception Si la consulta falla (sintaxis incorrecta, etc).
     */
    public function query($sql, $data = [], $params = null)
    {
        // Camino 1: Consulta preparada (con datos y protección contra inyección SQL).
        if ($data) {
            
            // Si no se especifica tipos de parámetros, asume 's' (string) para todos.
            if ($params == null) {
                $params = str_repeat('s', count($data)); 
            }

            // Prepara la consulta: el ? se reemplazará con valores enlazados.
            $stmt = $this->connection->prepare($sql);
            
            if (!$stmt) {
                throw new \Exception("Error al preparar la consulta: " . $this->connection->error . " SQL: " . $sql);
            }
            
            // Enlaza los valores a los placeholders (?) usando el operador spread.
            // Ej: bind_param('sii', ...$data) expande a bind_param('sii', $data[0], $data[1], $data[2])
            $stmt->bind_param($params, ...$data); 
            
            // Ejecuta la consulta con los valores enlazados.
            $stmt->execute();
            
            // Almacena el resultado para luego ser recuperado con first() o get().
            $this->query = $stmt->get_result();

        } else {
            
            // Camino 2: Consulta simple (sin preparación, sin datos que enlazar).
            $this->query = $this->connection->query($sql);
            
            if (!$this->query) {
                throw new \Exception("Error al ejecutar consulta: " . $this->connection->error . " SQL: " . $sql);
            }
        }

        return $this;
    }


    // =========================================================================
    // MÉTODOS DE RESULTADOS (Recuperan datos de la última consulta)
    // =========================================================================

    /**
     * Obtiene el primer resultado como array asociativo.
     * 
     * Útil para consultas que esperan una sola fila.
     * Ej: $user = $model->find(1); // Obtiene un usuario
     * 
     * @return array|null Array asociativo con la fila, o null si no hay resultados.
     */
    public function first()
    {
        if (!$this->query) return null;
        return $this->query->fetch_assoc();
    }

    /**
     * Obtiene todos los resultados como array de arrays asociativos.
     * 
     * Útil para consultas que retornan múltiples filas.
     * Ej: $users = $model->all(); // Obtiene todos los usuarios
     * 
     * @return array Array de filas, o array vacío si no hay resultados.
     */
    public function get()
    {
        if (!$this->query) return [];
        return $this->query->fetch_all(MYSQLI_ASSOC);
    }
    

    // =========================================================================
    // MÉTODOS CRUD BÁSICOS
    // =========================================================================

    /**
     * Obtiene todos los registros de la tabla.
     * 
     * @return array Todos los registros.
     */
    public function all()
    {
        $sql = "SELECT * FROM {$this->table}";
        return $this->query($sql)->get();
    }
    
    /**
     * Busca un registro por su ID.
     * 
     * @param int $id El ID del registro.
     * @return array|null El registro encontrado, o null si no existe.
     */
    public function find($id)
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->id} = ? ";
        return $this->query($sql, [$id], 'i')->first(); 
    }

    /**
     * Construye una cláusula WHERE para filtrar registros.
     * 
     * Soporta dos sintaxis:
     * - where('email', 'john@example.com')  → WHERE email = ?
     * - where('age', '>', 18)               → WHERE age > ?
     * 
     * Soporta encadenamiento: where('col1', 'val1')->where('col2', 'val2')
     * 
     * @param string $column Nombre de la columna.
     * @param string $operator Operador (=, >, <, >=, <=, !=, LIKE, etc).
     *                         Si se omite y hay un $value, $operator es el valor y se usa '='.
     * @param mixed $value Valor a comparar.
     * @return self Retorna $this para encadenamiento.
     */
    public function where($column, $operator, $value = null)
    {
        // Si solo se pasan 2 argumentos, el segundo es el valor y operador es '='.
        if ($value == null) {
            $value = $operator;
            $operator = "=";
        }

        $sql = "SELECT * FROM {$this->table} WHERE {$column} {$operator} ?";
        $this->query($sql, [$value]);

        return $this;
    }

    /**
     * Crea un nuevo registro en la tabla.
     * 
     * @param array $data Array asociativo con columnas => valores.
     *                    Ej: ['nombre' => 'Juan', 'email' => 'juan@example.com']
     * @return array|null El registro recién creado, o null si falla.
     */
    public function create(array $data)
    {
        // Extrae las claves (nombres de columnas).
        $columns = array_keys($data);
        $columns = implode(', ', $columns);

        // Genera placeholders "?, ?, ?" según el número de columnas.
        $placeholders = str_repeat('?, ', count($data) - 1) . '?';
        
        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";

        // Extrae los valores en el mismo orden que las columnas.
        $values = array_values($data);
        $this->query($sql, $values);

        // Obtiene el ID del registro recién insertado y retorna el registro completo.
        $insert_id = $this->connection->insert_id;
        return $this->find($insert_id);
    }

    /**
     * Actualiza un registro existente por su ID.
     * 
     * @param int $id El ID del registro a actualizar.
     * @param array $data Array asociativo con columnas => nuevos valores.
     * @return array|null El registro actualizado, o null si falla.
     */
    public function update($id, array $data)
    {
        // Construye la parte SET: "col1 = ?, col2 = ?, ..."
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = "{$key} = ?";
        }
        $fields = implode(", ", $fields);

        $sql = "UPDATE {$this->table} SET {$fields} WHERE {$this->id}=?";

        // Valores en el mismo orden de los campos SET, más el ID al final.
        $values = array_values($data);
        $values[] = $id;

        $this->query($sql, $values);

        // Retorna el registro actualizado.
        return $this->find($id);
    }

    /**
     * Elimina un registro por su ID.
     * 
     * @param int $id El ID del registro a eliminar.
     * @return self Retorna $this para encadenamiento.
     */
    public function delete($id)
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->id}=?";
        return $this->query($sql, [$id], 'i');
    }
    

    // =========================================================================
    // PAGINACIÓN
    // =========================================================================

    /**
     * Pagina los resultados de la tabla.
     * 
     * Usa el parámetro GET 'page' para determinar la página actual.
     * Calcula automáticamente el offset, total de registros y URLs de navegación.
     * 
     * Retorna un array con:
     * - data: registros de la página actual
     * - total: total de registros
     * - current_page: página actual
     * - last_page: última página disponible
     * - next_page_url: URL para ir a la siguiente página
     * - prev_page_url: URL para ir a la página anterior
     * 
     * @param int $cant Cantidad de registros por página.
     * @return array Array con datos paginados y metadatos de paginación.
     */
    public function paginate($cant)
    {
        // Obtiene el número de página desde GET, por defecto 1.
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        
        // Calcula el offset: cuántos registros saltar desde el inicio.
        $offset = ($page - 1) * $cant;
        
        // SQL_CALC_FOUND_ROWS: calcula automáticamente el total sin hacer otra consulta.
        $sql = "SELECT SQL_CALC_FOUND_ROWS * FROM {$this->table} LIMIT {$offset}, {$cant}";

        // Obtiene los registros de la página actual.
        $data = $this->query($sql)->get();

        // Obtiene el total de registros calculados por SQL_CALC_FOUND_ROWS.
        $totalResults = $this->query("SELECT FOUND_ROWS() AS total")->first();
        $total = (int)($totalResults['total'] ?? 0);
        
        // Obtiene la URI actual y la limpia de parámetros query string.
        $uri = $_SERVER['REQUEST_URI'];
        $uri = trim($uri, '/');
        
        if (strpos($uri, "?")) {
            $uri = substr($uri, 0, strpos($uri, '?'));
        }

        // Calcula la última página disponible.
        $lastPage = ceil($total / $cant);
        
        // URL base para paginación: ej: "/users?page="
        $baseUrl = '/' . $uri . '?page=';

        // Retorna array con datos paginados y metadatos de navegación.
        return [
            'total' => $total,
            'from' => ($offset) + 1,
            'to' => ($offset) + count($data),
            'last_page' => (int)$lastPage,
            'current_page' => $page,
            'next_page_url' => $page < $lastPage ? $baseUrl . ($page + 1) : null,
            'prev_page_url' => $page > 1 ? $baseUrl . ($page - 1) : null,
            'data' => $data,
        ];
    }

        // =========================================================================
    // JOINS (Múltiples INNER JOINs fluidos)
    // =========================================================================

    /**
     * Realiza INNER JOINs con múltiples tablas.
     * 
     * Permite encadenamiento de múltiples joins:
     *   $model->select(['users.id', 'users.name', 'posts.title'])
     *          ->join('posts', 'posts.user_id', 'users.id')
     *          ->join('comments', 'comments.post_id', 'posts.id')
     *          ->get();
     * 
     * @param string $table Nombre de la tabla a unir.
     * @param string $foreignKey Columna de la tabla actual (ej: 'posts.user_id').
     * @param string $localKey Columna de referencia (ej: 'users.id').
     * @param string $joinType Tipo de join (INNER, LEFT, RIGHT). Default: INNER.
     * @return self Retorna $this para encadenamiento.
     */
    public function join($table, $foreignKey, $localKey, $joinType = 'INNER')
    {
        // Valida que el tipo de join sea válido.
        $validJoins = ['INNER', 'LEFT', 'RIGHT', 'FULL OUTER'];
        $joinType = strtoupper($joinType);
        
        if (!in_array($joinType, $validJoins)) {
            throw new \Exception("Tipo de JOIN inválido: {$joinType}");
        }

        // Si no hay SELECT previo, crea uno por defecto.
        if (empty($this->selectColumns)) {
            $this->selectColumns = ["{$this->table}.*"];
        }

        // Agrega el JOIN a la lista de JOINs.
        if (!isset($this->joins)) {
            $this->joins = [];
        }

        $this->joins[] = "{$joinType} JOIN {$table} ON {$foreignKey} = {$localKey}";

        return $this;
    }


    /**
     * Define columnas específicas a seleccionar.
     * 
     * Uso: $model->select(['users.id', 'users.name', 'posts.title'])->get()
     * 
     * @param array $columns Array de columnas con formato 'tabla.columna'.
     * @return self Retorna $this para encadenamiento.
     */
    public function select($columns = [])
    {
        if (empty($columns)) {
            $this->selectColumns = ["{$this->table}.*"];
        } else {
            $this->selectColumns = $columns;
        }

        return $this;
    }


    /**
     * Construye y ejecuta la consulta con los JOINs configurados.
     * 
     * Uso interno: genera la consulta SELECT con JOINS.
     * 
     * @return self Retorna $this para encadenamiento.
     */
    private function buildJoinQuery()
    {
        // Columnas a seleccionar (si no se especificó con select()).
        $select = isset($this->selectColumns) ? implode(', ', $this->selectColumns) : "{$this->table}.*";

        // Construye la consulta base.
        $sql = "SELECT {$select} FROM {$this->table}";

        // Agrega los JOINs si existen.
        if (isset($this->joins) && !empty($this->joins)) {
            $sql .= " " . implode(" ", $this->joins);
        }

        return $sql;
    }


    /**
     * Obtiene resultados de una consulta con JOINs.
     * 
     * Ejecuta la consulta construida y retorna todos los resultados.
     * 
     * Uso: $model->select([...])
     *            ->join('tabla2', 'fk', 'pk')
     *            ->getWithJoins()
     * 
     * @return array Array de registros con datos unidos.
     */
    public function getWithJoins()
    {
        $sql = $this->buildJoinQuery();
        return $this->query($sql)->get();
    }


    /**
     * Obtiene un resultado de una consulta con JOINs.
     * 
     * Similar a getWithJoins() pero retorna solo el primer registro.
     * 
     * @return array|null Primer registro o null.
     */
    public function firstWithJoins()
    {
        $sql = $this->buildJoinQuery();
        return $this->query($sql)->first();
    }


    /**
     * Filtra resultados de JOINs con WHERE.
     * 
     * Uso: $model->select([...])
     *            ->join('tabla2', 'fk', 'pk')
     *            ->whereJoin('users.status', '=', 'ACTIVO')
     *            ->getWithJoins()
     * 
     * @param string $column Columna con tabla (ej: 'users.id').
     * @param string $operator Operador (=, >, <, >=, <=, !=, LIKE).
     * @param mixed $value Valor a comparar.
     * @return self Retorna $this para encadenamiento.
     */
    public function whereJoin($column, $operator, $value = null)
    {
        // Si solo se pasan 2 argumentos, el segundo es el valor y operador es '='.
        if ($value === null) {
            $value = $operator;
            $operator = "=";
        }

        if (!isset($this->whereConditions)) {
            $this->whereConditions = [];
        }

        $this->whereConditions[] = [
            'column' => $column,
            'operator' => $operator,
            'value' => $value
        ];

        return $this;
    }


    /**
     * Construye la cláusula WHERE completa con todas las condiciones.
     * 
     * @return string WHERE clause o string vacío si no hay condiciones.
     */
    private function buildWhereClause()
    {
        if (!isset($this->whereConditions) || empty($this->whereConditions)) {
            return '';
        }

        $conditions = [];
        $values = [];

        foreach ($this->whereConditions as $condition) {
            $conditions[] = "{$condition['column']} {$condition['operator']} ?";
            $values[] = $condition['value'];
        }

        $this->whereValues = $values;
        return " WHERE " . implode(" AND ", $conditions);
    }


    /**
     * Ejecuta getWithJoins() aplicando WHERE conditions si existen.
     * 
     * Uso: $model->select([...])
     *            ->join('tabla2', 'fk', 'pk')
     *            ->whereJoin('users.status', 'ACTIVO')
     *            ->get()
     * 
     * @return array Resultados con JOINs y WHERE aplicados.
     */
    public function getWithJoinsAndWhere()
    {
        $sql = $this->buildJoinQuery();
        $sql .= $this->buildWhereClause();

        if (isset($this->whereValues) && !empty($this->whereValues)) {
            return $this->query($sql, $this->whereValues)->get();
        }

        return $this->query($sql)->get();
    }

    // =========================================================================
    // GETTERS PARA RELACIONES
    // =========================================================================

    /**
     * Retorna el nombre de la tabla del modelo.
     */
    public function getTable(): string
    {
        return $this->table;
    }

    /**
     * Retorna el nombre de la clave primaria.
     */
    public function getKeyName(): string
    {
        return $this->id ?? 'id';
    }

    /**
     * Retorna la conexión mysqli (para uso interno de las relaciones).
     */
    public function getConnection(): \mysqli
    {
        return $this->connection;
    }

    /**
     * Convierte el modelo a array asociativo.
     * Si hay un resultado de query pendiente, lo retorna.
     */
    public function toArray(): array
    {
        if (is_object($this->query) && method_exists($this->query, 'fetch_assoc')) {
            $row = $this->query->fetch_assoc();
            if ($row) return $row;
        }
        return [];
    }

    // =========================================================================
    // RELACIONES POLIMÓRFICAS
    // =========================================================================

    /**
     * Define una relación polimórfica inversa (lado hijo).
     *
     * Ej: $comment->morphTo('commentable');
     *     → retorna Post o Video según commentable_type
     *
     * @param string $name Nombre de la relación (prefijo de _id y _type).
     * @return \App\Http\Models\Relations\MorphTo
     */
    public function morphTo(string $name): \App\Http\Models\Relations\MorphTo
    {
        return new \App\Http\Models\Relations\MorphTo($this, $name);
    }

    /**
     * Define una relación polimórfica uno-a-muchos (lado padre).
     *
     * Ej: $post->morphMany(Comment::class, 'commentable');
     *
     * @param string $relatedClass FQCN del modelo hijo.
     * @param string $name         Nombre de la relación.
     * @return \App\Http\Models\Relations\MorphMany
     */
    public function morphMany(string $relatedClass, string $name): \App\Http\Models\Relations\MorphMany
    {
        return new \App\Http\Models\Relations\MorphMany($this, $relatedClass, $name);
    }

    /**
     * Define una relación polimórfica uno-a-uno (lado padre).
     *
     * Ej: $post->morphOne(CoverImage::class, 'imageable');
     *
     * @param string $relatedClass FQCN del modelo hijo.
     * @param string $name         Nombre de la relación.
     * @return \App\Http\Models\Relations\MorphOne
     */
    public function morphOne(string $relatedClass, string $name): \App\Http\Models\Relations\MorphOne
    {
        return new \App\Http\Models\Relations\MorphOne($this, $relatedClass, $name);
    }
}
