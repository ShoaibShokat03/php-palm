<?php

namespace App\Core;

use App\Database\Db;

/**
 * Query Builder for ActiveRecord-like queries
 * Supports fluent interface: Model::where()->andWhere()->orderBy()->all()
 */
class QueryBuilder
{
    protected Model $model;
    protected Db $db;
    protected string $table;
    protected array $where = [];
    protected array $whereParams = [];
    protected array $bindings = []; // Parameter bindings for prepared statements
    protected array $orderBy = [];
    protected ?int $limit = null;
    protected ?int $offset = null;
    protected array $select = ['*'];
    protected array $with = []; // For eager loading relationships
    protected ?string $cachedSql = null; // Cache built SQL until query changes
    protected bool $sqlDirty = true; // Flag to rebuild SQL
    protected string $returnFormat = 'object'; // object|array|model

    public function __construct(Model $model)
    {
        $this->model = $model;
        $this->db = $model->getDb();
        $this->table = $model->getTable();
    }

    /**
     * Return hydrated model instances (default for ActiveRecord entry points)
     */
    public function asModels(): self
    {
        $this->returnFormat = 'model';
        return $this;
    }

    /**
     * Return stdClass objects (default when using builder directly)
     */
    public function asObjects(): self
    {
        $this->returnFormat = 'object';
        return $this;
    }

    /**
     * Return raw associative arrays
     */
    public function asArrays(): self
    {
        $this->returnFormat = 'array';
        return $this;
    }

    /**
     * Add WHERE condition
     * Optimized: Marks SQL as dirty when query changes
     */
    public function where(string $column, $operator = null, $value = null): self
    {
        // Support: where('id', 1) or where('id', '=', 1) or where(['id' => 1])
        if (is_array($column)) {
            foreach ($column as $key => $val) {
                $this->where($key, '=', $val);
            }
            return $this;
        }

        if ($value === null && $operator !== null) {
            // where('id', 1) -> where id = 1
            $value = $operator;
            $operator = '=';
        }

        $this->where[] = [
            'column' => $column,
            'operator' => $operator ?? '=',
            'value' => $value,
            'logic' => 'AND'
        ];

        $this->sqlDirty = true; // Mark SQL as needing rebuild

        return $this;
    }

    /**
     * Filter method - supports multiple formats for better readability
     * Usage: 
     *   ->filter('name', 'John')
     *   ->filter('age', '>', 20)
     *   ->filter(['name' => 'John', 'status' => 'active'])
     *   ->filter('age', '>20')  // Operator and value combined
     */
    public function filter($column, $operator = null, $value = null): self
    {
        // Support array format: filter(['name' => 'John', 'age' => '>20'])
        if (is_array($column)) {
            foreach ($column as $key => $val) {
                // Check if value contains operator (e.g., '>20', '<=100')
                if (is_string($val) && preg_match('/^(>=|<=|>|<|!=|<>)\s*(.+)$/', $val, $matches)) {
                    $this->filter($key, $matches[1], $matches[2]);
                } else {
                    $this->filter($key, '=', $val);
                }
            }
            return $this;
        }

        // Support combined operator+value: filter('age', '>20')
        if ($value === null && $operator !== null && is_string($operator) && preg_match('/^(>=|<=|>|<|!=|<>)\s*(.+)$/', $operator, $matches)) {
            return $this->where($column, $matches[1], $matches[2]);
        }

        // Standard format: filter('name', 'John') or filter('age', '>', 20)
        return $this->where($column, $operator, $value);
    }

    /**
     * Add AND WHERE condition
     */
    public function andWhere(string $column, $operator = null, $value = null): self
    {
        return $this->where($column, $operator, $value);
    }

    /**
     * Add OR WHERE condition
     * Optimized: Marks SQL as dirty when query changes
     */
    public function orWhere(string $column, $operator = null, $value = null): self
    {
        if (is_array($column)) {
            foreach ($column as $key => $val) {
                $this->orWhere($key, '=', $val);
            }
            return $this;
        }

        if ($value === null && $operator !== null) {
            $value = $operator;
            $operator = '=';
        }

        $this->where[] = [
            'column' => $column,
            'operator' => $operator ?? '=',
            'value' => $value,
            'logic' => 'OR'
        ];

        $this->sqlDirty = true; // Mark SQL as needing rebuild

        return $this;
    }

    /**
     * Add WHERE IN condition
     * Optimized: Marks SQL as dirty when query changes
     */
    public function whereIn(string $column, array $values): self
    {
        if (empty($values)) {
            // Empty IN clause - return no results
            $this->where[] = [
                'column' => '1',
                'operator' => '=',
                'value' => '0',
                'logic' => 'AND'
            ];
            $this->sqlDirty = true;
            return $this;
        }

        $escaped = array_map(function ($val) {
            return is_numeric($val) ? (int)$val : "'" . $this->db->escape($val) . "'";
        }, $values);

        $this->where[] = [
            'column' => $column,
            'operator' => 'IN',
            'value' => '(' . implode(', ', $escaped) . ')',
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;

        return $this;
    }

    /**
     * Add WHERE NOT IN condition
     * Optimized: Marks SQL as dirty when query changes
     */
    public function whereNotIn(string $column, array $values): self
    {
        $escaped = array_map(function ($val) {
            return is_numeric($val) ? (int)$val : "'" . $this->db->escape($val) . "'";
        }, $values);

        $this->where[] = [
            'column' => $column,
            'operator' => 'NOT IN',
            'value' => '(' . implode(', ', $escaped) . ')',
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;

        return $this;
    }

    /**
     * Add ORDER BY clause
     * Optimized: Marks SQL as dirty when query changes
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        // Safety: Prevent virtual aliases from leaking into ORDER BY clause
        $virtualAliases = ['newest', 'oldest', 'price_asc', 'price_desc', 'rating', 'relevance', 'trending', 'popularity', 'name_asc', 'name_desc'];
        if (in_array(strtolower($column), $virtualAliases)) {
            $column = 'id';
        }

        $this->orderBy[] = [
            'column' => $column,
            'direction' => strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add LIMIT clause
     * Optimized: Marks SQL as dirty when query changes
     */
    public function limit(int $limit): self
    {
        $this->limit = $limit;
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add OFFSET clause
     * Optimized: Marks SQL as dirty when query changes
     */
    public function offset(int $offset): self
    {
        $this->offset = $offset;
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Set items per page (alias for limit with validation)
     * 
     * Usage: ->perPage(10) or ->perPage(25)
     * Max: 100 items per page (configurable)
     */
    public function perPage(int $perPage, int $max = 100): self
    {
        $this->limit = min($max, max(1, $perPage));
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Set current page number (auto-calculates offset)
     * Must call perPage() first or pass perPage as second param
     * 
     * Usage: ->perPage(10)->page(2)  // Gets items 11-20
     *        ->page(2, 10)           // Same as above
     */
    public function page(int $page, ?int $perPage = null): self
    {
        $page = max(1, $page);

        if ($perPage !== null) {
            $this->perPage($perPage);
        }

        // Calculate offset from page number
        $limit = $this->limit ?? 10;
        $this->offset = ($page - 1) * $limit;
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Full pagination setup in one call
     * 
     * Usage: ->paginate(page: 2, perPage: 10)
     *        ->paginate()  // Uses $_GET['page'] and $_GET['per_page']
     */
    public function paginate(?int $page = null, ?int $perPage = null): self
    {
        // Auto-read from request if not provided
        $page = $page ?? max(1, (int)($_GET['page'] ?? 1));
        $perPage = $perPage ?? min(100, max(1, (int)($_GET['per_page'] ?? 10)));

        return $this->perPage($perPage)->page($page);
    }

    /**
     * Auto-apply filters from $_GET parameters
     * Only applies filters for columns that exist in the allowed list
     * 
     * Usage: 
     *   ->autoFilter()                              // Auto-detect from Model $filterable
     *   ->autoFilter(['status', 'type', 'role'])   // Specify allowed columns
     *   ->autoFilter(['status' => 'active'])        // Direct filter values
     */
    public function autoFilter(array $allowedOrValues = []): self
    {
        // If associative array, apply as direct filters
        if (!empty($allowedOrValues) && array_keys($allowedOrValues) !== range(0, count($allowedOrValues) - 1)) {
            foreach ($allowedOrValues as $column => $value) {
                if ($value !== '' && $value !== null) {
                    $this->where($column, '=', $value);
                }
            }
            return $this;
        }

        // Get filterable columns (from param or model property)
        $filterableColumns = !empty($allowedOrValues)
            ? $allowedOrValues
            : (property_exists($this->model, 'filterable') ? $this->model->filterable : []);

        // Auto-apply filters from $_GET for each allowed column
        foreach ($filterableColumns as $column) {
            if (isset($_GET[$column]) && $_GET[$column] !== '') {
                $value = $_GET[$column];

                // Support operators in value: ">10", "<=5", "!=draft"
                if (preg_match('/^(>=|<=|!=|<>|>|<)(.+)$/', $value, $matches)) {
                    $this->where($column, $matches[1], $matches[2]);
                } else {
                    $this->where($column, '=', $value);
                }
            }
        }

        return $this;
    }

    /**
     * Apply sorting from request or defaults
     * 
     * Usage:
     *   ->sort()                    // Uses $_GET['sort'] and $_GET['order']
     *   ->sort('created_at', 'desc') // Explicit
     */
    public function sort(?string $column = null, ?string $direction = null): self
    {
        $column = $column ?? ($_GET['sort'] ?? 'id');
        $direction = $direction ?? ($_GET['order'] ?? 'desc');

        // Prevent virtual aliases (newest, price_asc, etc.) from leaking into SQL
        $virtualAliases = ['newest', 'oldest', 'price_asc', 'price_desc', 'rating', 'relevance', 'trending', 'popularity', 'name_asc', 'name_desc'];
        if (in_array($column, $virtualAliases)) {
            $column = 'id';
        }
        // ?sort= comes straight from the URL: only allow a plain column name
        // (optionally table.column); anything else falls back to id.
        if (!is_string($column) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $column)) {
            $column = 'id';
        }

        return $this->orderBy($column, $direction);
    }

    /**
     * Set columns to select
     * Optimized: Marks SQL as dirty when query changes
     */
    public function select(array|string $columns): self
    {
        $this->select = is_array($columns) ? $columns : [$columns];
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Eager load relationships
     */
    public function with(array|string $relations): self
    {
        $this->with = is_array($relations) ? $relations : [$relations];
        return $this;
    }

    /**
     * Search across multiple columns
     * Usage: 
     *   ->search('john', ['name', 'email'])
     *   ->search('john', 'name')  // Single column
     * 
     * Creates: WHERE (name LIKE '%john%' OR email LIKE '%john%')
     */
    public function search(?string $term, array|string $columns): self
    {
        if ($term === null || $term === '') {
            return $this;
        }

        // Convert single column to array
        $searchColumns = is_array($columns) ? $columns : [$columns];

        if (empty($searchColumns)) {
            return $this;
        }

        $db = $this->db;
        $escapedTerm = $db->escape($term);
        $searchTerm = "%{$escapedTerm}%";

        // Build OR conditions for each column
        $conditions = [];
        $adapter = $this->db->getAdapter();
        foreach ($searchColumns as $column) {
            $quoted = $adapter->quote($column);
            $conditions[] = "{$quoted} LIKE '{$searchTerm}'";
        }

        // Add as a grouped OR condition
        $this->where[] = [
            'column' => '(' . implode(' OR ', $conditions) . ')',
            'operator' => '',
            'value' => '',
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;

        return $this;
    }

    /**
     * Skip records (alias for offset) - better for pagination readability
     * Usage: ->skip(10)  // Skip first 10 records
     */
    public function skip(int $count): self
    {
        return $this->offset($count);
    }

    /**
     * Get records from a range (for pagination)
     * Usage: 
     *   ->fromTo(0, 10)   // Get records 0-10 (first page, 10 items)
     *   ->fromTo(10, 20)  // Get records 10-20 (second page, 10 items)
     * 
     * This sets offset and limit automatically
     */
    public function fromTo(int $from, int $to): self
    {
        $offset = $from;
        $limit = $to - $from;

        if ($limit < 0) {
            $limit = 0;
        }

        $this->offset($offset);
        $this->limit($limit);

        return $this;
    }

    /**
     * Build WHERE clause SQL with parameter bindings (SECURE)
     * Returns array with SQL and bindings for prepared statements
     */
    protected function buildWhere(): array
    {
        if (empty($this->where)) {
            return ['sql' => '', 'bindings' => []];
        }

        $conditions = [];
        $bindings = [];
        $adapter = $this->db->getAdapter();

        foreach ($this->where as $index => $condition) {
            $column = $condition['column'];
            $operator = $condition['operator'];
            $value = $condition['value'];
            $logic = $index > 0 ? $condition['logic'] : '';
            $isRaw = $condition['raw'] ?? false;

            // Quote column name using adapter
            $quotedColumn = $adapter->quote($column);

            // Handle grouped conditions (from search method)
            if (empty($operator) && empty($value) && strpos($column, '(') === 0) {
                // This is a grouped condition - already contains placeholders/values
                $conditions[] = ($logic ? $logic . ' ' : '') . $column;
            } elseif ($operator === 'IN' || $operator === 'NOT IN') {
                // IN clauses - value is already formatted as (?, ?, ?)
                $conditions[] = ($logic ? $logic . ' ' : '') . "{$quotedColumn} {$operator} {$value}";
            } elseif ($operator === 'BETWEEN' || $operator === 'NOT BETWEEN') {
                // BETWEEN - value is already formatted as ? AND ?
                $conditions[] = ($logic ? $logic . ' ' : '') . "{$quotedColumn} {$operator} {$value}";
            } elseif ($operator === 'IS NULL' || $operator === 'IS NOT NULL') {
                // NULL checks - no value needed
                $conditions[] = ($logic ? $logic . ' ' : '') . "{$quotedColumn} {$operator}";
            } elseif ($isRaw) {
                // Raw comparison - value is already a quoted column
                $conditions[] = ($logic ? $logic . ' ' : '') . "{$column} {$operator} {$value}";
            } else {
                if ($value === null) {
                    $nullOperator = in_array($operator, ['!=', '<>'], true) ? 'IS NOT NULL' : 'IS NULL';
                    $conditions[] = ($logic ? $logic . ' ' : '') . "{$quotedColumn} {$nullOperator}";
                } else {
                    // Use placeholder for prepared statement
                    $conditions[] = ($logic ? $logic . ' ' : '') . "{$quotedColumn} {$operator} ?";
                    $bindings[] = $value;
                }
            }
        }

        return [
            'sql' => 'WHERE ' . implode(' ', $conditions),
            'bindings' => $bindings
        ];
    }

    /**
     * Build ORDER BY clause SQL
     */
    protected function buildOrderBy(): string
    {
        if (empty($this->orderBy)) {
            return '';
        }

        $adapter = $this->db->getAdapter();
        $orders = [];
        foreach ($this->orderBy as $order) {
            $quoted = $adapter->quote($order['column']);
            $orders[] = "{$quoted} {$order['direction']}";
        }

        return 'ORDER BY ' . implode(', ', $orders);
    }

    /**
     * Build LIMIT clause SQL
     */
    protected function buildLimit(): string
    {
        if ($this->limit === null) {
            return '';
        }

        $sql = "LIMIT {$this->limit}";
        if ($this->offset !== null) {
            $sql = "LIMIT {$this->offset}, {$this->limit}";
        }

        return $sql;
    }

    /**
     * Build SELECT clause SQL
     */
    protected function buildSelect(): string
    {
        if (in_array('*', $this->select)) {
            return '*';
        }

        $adapter = $this->db->getAdapter();
        return implode(', ', array_map(function ($col) use ($adapter) {
            // Don't wrap SQL expressions (functions, AS aliases, etc.) in backticks
            // Check if it contains SQL functions, AS keyword, or other SQL expressions
            if (
                preg_match('/\b(COUNT|SUM|AVG|MAX|MIN|CONCAT|CASE|WHEN|THEN|ELSE|END|AS|DISTINCT)\b/i', $col)
                || preg_match('/[()]/', $col)
            ) {
                return $col;
            }
            return $adapter->quote($col);
        }, $this->select));
    }


    /**
     * Build complete SQL query with parameter bindings
     * Returns array with 'sql' and 'bindings' for prepared statements
     */
    protected function buildSql(): array
    {
        $adapter = $this->db->getAdapter();
        $select = $this->buildSelect();
        $joins = $this->buildJoins();
        $whereData = $this->buildWhere();
        $groupBy = $this->buildGroupBy();
        $having = $this->buildHaving();
        $orderBy = $this->buildOrderBy();
        $limit = $this->buildLimit();

        // Quote table name using adapter
        $quotedTable = $adapter->quote($this->table);

        $sql = "SELECT {$select} FROM {$quotedTable}";
        if ($joins) $sql .= $joins;
        if ($whereData['sql']) $sql .= ' ' . $whereData['sql'];
        if ($groupBy) $sql .= ' ' . $groupBy;
        if ($having) $sql .= ' ' . $having;
        if ($orderBy) $sql .= ' ' . $orderBy;
        if ($limit) $sql .= ' ' . $limit;

        return [
            'sql' => $sql,
            'bindings' => $whereData['bindings'] ?? []
        ];
    }

    /**
     * Execute query and return all results (SECURE with prepared statements)
     * Returns ModelCollection for model hydration, or array for other formats
     */
    public function all()
    {
        $query = $this->buildSql();
        $result = $this->db->prepare($query['sql'], $query['bindings']);

        $records = [];
        $models = [];

        if ($result) {
            // Optimize: Pre-fetch all rows into array first
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }

            // Batch create instances / objects / arrays
            if ($this->returnFormat === 'model') {
                foreach ($rows as $row) {
                    $models[] = $this->model->newInstance($row);
                }
            } elseif ($this->returnFormat === 'object') {
                foreach ($rows as $row) {
                    $records[] = (object)$row;
                }
            } else {
                $records = $rows;
            }
        }

        if ($this->returnFormat === 'model') {
            if (!empty($this->with) && !empty($models)) {
                $this->loadRelations($models);
            }

            return new ModelCollection($models);
        }

        return $records;
    }

    /**
     * Execute query and return first result
     */
    public function one()
    {
        $this->limit(1);
        $results = $this->all();

        if ($this->returnFormat === 'model') {
            return $results instanceof ModelCollection ? $results->first() : null;
        }

        return $results[0] ?? null;
    }

    /**
     * Execute query and return count
     */
    public function count(): int
    {
        $adapter = $this->db->getAdapter();
        $quotedTable = $adapter->quote($this->table);
        $joins = $this->buildJoins();
        
        $sql = "SELECT COUNT(*) as count FROM {$quotedTable}";
        if ($joins) $sql .= $joins;
        
        $whereData = $this->buildWhere();

        // buildWhere returns array with 'sql' and 'bindings'
        if (!empty($whereData['sql'])) {
            $sql .= ' ' . $whereData['sql'];
        }

        // Use prepared statement with bindings
        $result = $this->db->prepare($sql, $whereData['bindings'] ?? []);
        if ($result && $row = $result->fetch_assoc()) {
            return (int)$row['count'];
        }

        return 0;
    }

    /**
     * Check if record exists
     */
    public function exists(): bool
    {
        return $this->count() > 0;
    }

    /**
     * Eager load relationships for records
     */
    protected function loadRelations(array $records): void
    {
        foreach ($this->with as $relationName) {
            if (method_exists($this->model, $relationName)) {
                $relation = $this->model->$relationName();

                if (is_array($relation) && isset($relation['type'], $relation['class'], $relation['foreignKey'])) {
                    $this->loadRelation($records, $relationName, $relation);
                }
            }
        }
    }

    /**
     * Load a specific relationship
     */
    protected function loadRelation(array $records, string $relationName, array $relation): void
    {
        $type = $relation['type'];
        $relatedClass = $relation['class'];
        $foreignKey = $relation['foreignKey'];
        $localKey = $relation['localKey'] ?? 'id';

        // Choose which key to collect from parent records based on relation type
        // belongsTo: Parent (Product) has the foreign key (category_id)
        // hasMany/hasOne: Parent (Category) has the local key (id)
        $lookupKeyOnParent = ($type === 'belongsTo') ? $foreignKey : $localKey;
        
        $collectedKeys = array_filter(array_map(function ($record) use ($lookupKeyOnParent) {
            return $record->getAttribute($lookupKeyOnParent);
        }, $records));

        if (empty($collectedKeys)) {
            return;
        }

        $collectedKeys = array_unique($collectedKeys);

        // Load related records
        $relatedRecords = [];
        if ($type === 'hasMany' || $type === 'hasOne') {
            // For hasMany/hasOne: related table (Product) has foreignKey pointing to parent's (Category) localKey
            $relatedRecords = $relatedClass::whereIn($foreignKey, $collectedKeys)->all();
        } elseif ($type === 'belongsTo') {
            // For belongsTo: parent table (Product) has foreignKey pointing to related's (Category) localKey
            $relatedLocalKey = $relation['localKey'] ?? 'id';
            $relatedRecords = $relatedClass::whereIn($relatedLocalKey, $collectedKeys)->all();
        }

        // Map related records to their lookup key (so we can attach them back to parents)
        $relatedMap = [];
        foreach ($relatedRecords as $related) {
            if ($type === 'belongsTo') {
                // For belongsTo: match value is related's localKey (the key we searched with)
                $relatedLocalKey = $relation['localKey'] ?? 'id';
                $key = $related->getAttribute($relatedLocalKey);
            } else {
                // For hasMany/hasOne: match value is related's foreignKey
                $key = $related->getAttribute($foreignKey);
            }

            if ($type === 'hasMany') {
                if (!isset($relatedMap[$key])) {
                    $relatedMap[$key] = [];
                }
                $relatedMap[$key][] = $related;
            } else {
                $relatedMap[$key] = $related;
            }
        }

        // Attach related records back to parents
        foreach ($records as $record) {
            $key = $record->getAttribute($lookupKeyOnParent);
            if (isset($relatedMap[$key])) {
                $record->setRelation($relationName, $relatedMap[$key]);
            } else {
                $record->setRelation($relationName, ($type === 'hasMany' ? [] : null));
            }
        }
    }

    // ============================================
    // LINQ-STYLE AGGREGATE METHODS
    // ============================================

    /**
     * Get the sum of a column
     * Usage: Product::sum('price')
     */
    public function sum(string $column)
    {
        return $this->aggregate('SUM', $column);
    }

    /**
     * Get the average of a column
     * Usage: Employee::avg('salary')
     */
    public function avg(string $column)
    {
        return $this->aggregate('AVG', $column);
    }

    /**
     * Get the maximum value of a column
     * Usage: Order::max('amount')
     */
    public function max(string $column)
    {
        return $this->aggregate('MAX', $column);
    }

    /**
     * Get the minimum value of a column
     * Usage: Order::min('amount')
     */
    public function min(string $column)
    {
        return $this->aggregate('MIN', $column);
    }

    /**
     * Get the SQL query string (for debugging)
     * Returns only SQL without bindings for display purposes
     */
    public function toSql(): string
    {
        $query = $this->buildSql();
        return $query['sql'];
    }

    /**
     * Get the SQL query with bindings (for debugging)
     */
    public function toSqlWithBindings(): array
    {
        return $this->buildSql();
    }

    /**
     * Execute aggregate function (SECURE with prepared statements)
     */
    protected function aggregate(string $function, string $column)
    {
        $adapter = $this->db->getAdapter();
        $quotedTable = $adapter->quote($this->table);
        $quotedColumn = $adapter->quote($column);
        $joins = $this->buildJoins();

        $sql = "SELECT {$function}({$quotedColumn}) as aggregate FROM {$quotedTable}";
        if ($joins) $sql .= $joins;

        $whereData = $this->buildWhere();

        $bindings = [];
        if ($whereData['sql']) {
            $sql .= ' ' . $whereData['sql'];
            $bindings = $whereData['bindings'];
        }

        $result = $this->db->prepare($sql, $bindings);
        if ($result && $row = $result->fetch_assoc()) {
            return $row['aggregate'];
        }

        return null;
    }

    // ============================================
    // ADVANCED WHERE CONDITIONS
    // ============================================

    /**
     * Add WHERE BETWEEN condition
     * Usage: Product::whereBetween('price', [10, 100])->get()
     */
    public function whereBetween(string $column, array $range): self
    {
        if (count($range) !== 2) {
            throw new \InvalidArgumentException('whereBetween expects an array with exactly 2 elements');
        }

        $min = is_numeric($range[0]) ? $range[0] : "'" . $this->db->escape($range[0]) . "'";
        $max = is_numeric($range[1]) ? $range[1] : "'" . $this->db->escape($range[1]) . "'";

        $this->where[] = [
            'column' => $column,
            'operator' => 'BETWEEN',
            'value' => "{$min} AND {$max}",
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE NOT BETWEEN condition
     * Usage: Product::whereNotBetween('price', [10, 100])->get()
     */
    public function whereNotBetween(string $column, array $range): self
    {
        if (count($range) !== 2) {
            throw new \InvalidArgumentException('whereNotBetween expects an array with exactly 2 elements');
        }

        $min = is_numeric($range[0]) ? $range[0] : "'" . $this->db->escape($range[0]) . "'";
        $max = is_numeric($range[1]) ? $range[1] : "'" . $this->db->escape($range[1]) . "'";

        $this->where[] = [
            'column' => $column,
            'operator' => 'NOT BETWEEN',
            'value' => "{$min} AND {$max}",
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE NULL condition
     * Usage: User::whereNull('deleted_at')->get()
     */
    public function whereNull(string $column): self
    {
        $this->where[] = [
            'column' => $column,
            'operator' => 'IS NULL',
            'value' => null,
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE NOT NULL condition
     * Usage: User::whereNotNull('email')->get()
     */
    public function whereNotNull(string $column): self
    {
        $this->where[] = [
            'column' => $column,
            'operator' => 'IS NOT NULL',
            'value' => null,
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE DATE condition
     * Usage: Order::whereDate('created_at', '2024-01-15')->get()
     */
    public function whereDate(string $column, string $operator, ?string $date = null): self
    {
        // Support whereDate('created_at', '2024-01-15') or whereDate('created_at', '>', '2024-01-15')
        if ($date === null) {
            $date = $operator;
            $operator = '=';
        }

        $this->where[] = [
            'column' => "DATE(`{$column}`)",
            'operator' => $operator,
            'value' => "'" . $this->db->escape($date) . "'",
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE MONTH condition
     * Usage: Order::whereMonth('created_at', 12)->get()
     */
    public function whereMonth(string $column, int $month): self
    {
        $this->where[] = [
            'column' => "MONTH(`{$column}`)",
            'operator' => '=',
            'value' => $month,
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE YEAR condition
     * Usage: Order::whereYear('created_at', 2024)->get()
     */
    public function whereYear(string $column, int $year): self
    {
        $this->where[] = [
            'column' => "YEAR(`{$column}`)",
            'operator' => '=',
            'value' => $year,
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE column comparison
     * Usage: User::whereColumn('first_name', '=', 'last_name')->get()
     */
    public function whereColumn(string $column1, string $operator, string $column2): self
    {
        $this->where[] = [
            'column' => "`{$column1}`",
            'operator' => $operator,
            'value' => "`{$column2}`",
            'logic' => 'AND',
            'raw' => true  // Flag to prevent quoting the value
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add raw WHERE condition
     * Usage: User::whereRaw('age > ? AND status = ?', [18, 'active'])->get()
     */
    public function whereRaw(string $sql, array $bindings = []): self
    {
        // Replace ? with escaped values
        foreach ($bindings as $binding) {
            $escaped = is_numeric($binding) ? $binding : "'" . $this->db->escape($binding) . "'";
            $sql = preg_replace('/\?/', $escaped, $sql, 1);
        }

        $this->where[] = [
            'column' => "({$sql})",
            'operator' => '',
            'value' => '',
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    // ============================================
    // JOIN SUPPORT
    // ============================================

    protected array $joins = [];

    /**
     * Add INNER JOIN
     * Usage: Order::join('users', 'orders.user_id', '=', 'users.id')->get()
     */
    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): self
    {
        $this->joins[] = [
            'type' => $type,
            'table' => $table,
            'first' => $first,
            'operator' => $operator,
            'second' => $second
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add LEFT JOIN
     * Usage: Order::leftJoin('users', 'orders.user_id', '=', 'users.id')->get()
     */
    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    /**
     * Add RIGHT JOIN
     * Usage: Order::rightJoin('users', 'orders.user_id', '=', 'users.id')->get()
     */
    public function rightJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'RIGHT');
    }

    /**
     * Add CROSS JOIN
     * Usage: Product::crossJoin('categories')->get()
     */
    public function crossJoin(string $table): self
    {
        $this->joins[] = [
            'type' => 'CROSS',
            'table' => $table
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Build JOIN clause SQL
     */
    protected function buildJoins(): string
    {
        if (empty($this->joins)) {
            return '';
        }

        $adapter = $this->db->getAdapter();
        $sql = '';
        foreach ($this->joins as $join) {
            $quotedTable = $adapter->quote($join['table']);
            $sql .= " {$join['type']} JOIN {$quotedTable}";

            if (isset($join['first'])) {
                $quotedFirst = $adapter->quote($join['first']);
                $quotedSecond = $adapter->quote($join['second']);
                $sql .= " ON {$quotedFirst} {$join['operator']} {$quotedSecond}";
            }
        }

        return $sql;
    }

    // ============================================
    // GROUP BY AND HAVING
    // ============================================

    protected array $groupBy = [];
    protected array $having = [];

    /**
     * Add GROUP BY clause
     * Usage: Order::groupBy('user_id')->get()
     */
    public function groupBy(string $column): self
    {
        $this->groupBy[] = $column;
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add HAVING clause
     * Usage: Order::groupBy('user_id')->having('COUNT(*)', '>', 5)->get()
     */
    public function having(string $column, string $operator, $value): self
    {
        $this->having[] = [
            'column' => $column,
            'operator' => $operator,
            'value' => $value
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Build GROUP BY clause SQL
     */
    protected function buildGroupBy(): string
    {
        if (empty($this->groupBy)) {
            return '';
        }

        $adapter = $this->db->getAdapter();
        $columns = array_map(function ($col) use ($adapter) {
            return $adapter->quote($col);
        }, $this->groupBy);

        return 'GROUP BY ' . implode(', ', $columns);
    }

    /**
     * Build HAVING clause SQL
     */
    protected function buildHaving(): string
    {
        if (empty($this->having)) {
            return '';
        }

        $conditions = [];
        foreach ($this->having as $condition) {
            $value = is_numeric($condition['value']) ? $condition['value'] : "'" . $this->db->escape($condition['value']) . "'";
            $conditions[] = "{$condition['column']} {$condition['operator']} {$value}";
        }

        return 'HAVING ' . implode(' AND ', $conditions);
    }

    // ============================================
    // CHUNK PROCESSING
    // ============================================

    /**
     * Process records in chunks to avoid memory issues
     * Usage: User::chunk(100, function($users) { ... })
     */
    public function chunk(int $size, \Closure $callback): bool
    {
        $page = 1;

        do {
            $results = $this->forPage($page, $size)->all();

            $count = $results instanceof ModelCollection ? $results->count() : count($results);

            if ($count == 0) {
                break;
            }

            // Process chunk
            if ($callback($results) === false) {
                return false;
            }

            $page++;
        } while ($count == $size);

        return true;
    }

    /**
     * Get results for a specific page
     */
    protected function forPage(int $page, int $perPage): self
    {
        return $this->skip(($page - 1) * $perPage)->limit($perPage);
    }

    /**
     * Process records in chunks using ID for better performance
     * Usage: User::chunkById(100, function($users) { ... })
     */
    public function chunkById(int $size, \Closure $callback, string $column = 'id'): bool
    {
        $lastId = 0;

        do {
            $clone = clone $this;
            $results = $clone->where($column, '>', $lastId)
                ->orderBy($column, 'ASC')
                ->limit($size)
                ->all();

            $count = $results instanceof ModelCollection ? $results->count() : count($results);

            if ($count == 0) {
                break;
            }

            // Process chunk
            if ($callback($results) === false) {
                return false;
            }

            // Get last ID
            $lastResult = $results instanceof ModelCollection ? $results->last() : end($results);
            $lastId = $lastResult instanceof Model ? $lastResult->getAttribute($column) : $lastResult[$column];
        } while ($count == $size);

        return true;
    }

    // ============================================
    // SUBQUERIES
    // ============================================

    /**
     * Add WHERE IN with subquery
     * Usage: User::whereInSub('id', function($q) { 
     *            $q->table('orders')->select(['user_id'])->where('total', '>', 100);
     *        })->all()
     * 
     * @param string $column Column to compare
     * @param \Closure $callback Callback that receives a fresh QueryBuilder
     * @return self
     */
    public function whereInSub(string $column, \Closure $callback): self
    {
        $subQuery = new self($this->model);
        $callback($subQuery);

        $subSql = $subQuery->buildSubSelect();

        $this->where[] = [
            'column' => $column,
            'operator' => 'IN',
            'value' => "({$subSql})",
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE NOT IN with subquery
     */
    public function whereNotInSub(string $column, \Closure $callback): self
    {
        $subQuery = new self($this->model);
        $callback($subQuery);

        $subSql = $subQuery->buildSubSelect();

        $this->where[] = [
            'column' => $column,
            'operator' => 'NOT IN',
            'value' => "({$subSql})",
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE EXISTS with subquery
     * Usage: User::whereExists(function($q) { 
     *            $q->table('orders')->whereRaw('orders.user_id = users.id');
     *        })->all()
     */
    public function whereExists(\Closure $callback): self
    {
        $subQuery = new self($this->model);
        $callback($subQuery);

        $subSql = $subQuery->buildSubSelect();

        $this->where[] = [
            'column' => "EXISTS ({$subSql})",
            'operator' => '',
            'value' => '',
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add WHERE NOT EXISTS with subquery
     */
    public function whereNotExists(\Closure $callback): self
    {
        $subQuery = new self($this->model);
        $callback($subQuery);

        $subSql = $subQuery->buildSubSelect();

        $this->where[] = [
            'column' => "NOT EXISTS ({$subSql})",
            'operator' => '',
            'value' => '',
            'logic' => 'AND'
        ];

        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Set the table for subqueries
     */
    public function table(string $table): self
    {
        $this->table = $table;
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Build SQL for use as a subquery (without bindings interpolation)
     */
    protected function buildSubSelect(): string
    {
        $query = $this->buildSql();
        return $query['sql'];
    }

    // ============================================
    // RAW EXPRESSIONS
    // ============================================

    /**
     * Add raw SELECT expression
     * Usage: Order::selectRaw('COUNT(*) as count, DATE(created_at) as day')
     *              ->groupBy('day')->all()
     * 
     * @param string $expression Raw SQL expression
     * @param array $bindings Parameter bindings
     * @return self
     */
    public function selectRaw(string $expression, array $bindings = []): self
    {
        // Interpolate bindings
        foreach ($bindings as $binding) {
            $escaped = is_numeric($binding) ? $binding : "'" . $this->db->escape($binding) . "'";
            $expression = preg_replace('/\?/', $escaped, $expression, 1);
        }

        if ($this->select === ['*']) {
            $this->select = [];
        }

        $this->select[] = $expression;
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add to SELECT clause with raw expression
     */
    public function addSelectRaw(string $expression, array $bindings = []): self
    {
        foreach ($bindings as $binding) {
            $escaped = is_numeric($binding) ? $binding : "'" . $this->db->escape($binding) . "'";
            $expression = preg_replace('/\?/', $escaped, $expression, 1);
        }

        if ($this->select === ['*']) {
            $this->select = [];
        }

        $this->select[] = $expression;
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add raw ORDER BY expression
     * Usage: User::orderByRaw('FIELD(status, "active", "pending", "inactive")')
     */
    public function orderByRaw(string $expression): self
    {
        $this->orderBy[] = [
            'column' => $expression,
            'direction' => '',
            'raw' => true
        ];
        $this->sqlDirty = true;
        return $this;
    }

    // ============================================
    // UNION QUERIES
    // ============================================

    protected array $unions = [];

    /**
     * Add UNION query
     * Usage: User::where('type', 'admin')
     *            ->union(User::where('type', 'moderator'))
     *            ->all()
     * 
     * @param QueryBuilder $query Another query to union
     * @param bool $all Use UNION ALL (keeps duplicates)
     * @return self
     */
    public function union(QueryBuilder $query, bool $all = false): self
    {
        $this->unions[] = [
            'query' => $query,
            'all' => $all
        ];
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add UNION ALL query (keeps duplicates)
     */
    public function unionAll(QueryBuilder $query): self
    {
        return $this->union($query, true);
    }

    // ============================================
    // UPSERT (INSERT OR UPDATE)
    // ============================================

    /**
     * Insert or update records (upsert)
     * Uses INSERT ... ON DUPLICATE KEY UPDATE for MySQL
     * 
     * Usage: User::upsert(
     *            ['email' => 'john@example.com', 'name' => 'John'],
     *            ['email'],  // Unique keys to match on
     *            ['name']    // Columns to update if exists
     *        )
     * 
     * @param array $values Values to insert
     * @param array $uniqueBy Columns that define uniqueness
     * @param array $update Columns to update on duplicate (null = all non-unique)
     * @return bool Success
     */
    public function upsert(array $values, array $uniqueBy, ?array $update = null): bool
    {
        if (empty($values)) {
            return false;
        }

        // Normalize to array of arrays
        if (!isset($values[0]) || !is_array($values[0])) {
            $values = [$values];
        }

        $columns = array_keys($values[0]);
        $update = $update ?? array_diff($columns, $uniqueBy);

        // Build column list
        $columnList = implode(', ', array_map(fn($c) => "`{$c}`", $columns));

        // Build values list
        $valueSets = [];
        foreach ($values as $row) {
            $escaped = [];
            foreach ($columns as $col) {
                $val = $row[$col] ?? null;
                $escaped[] = $val === null ? 'NULL' : "'" . $this->db->escape($val) . "'";
            }
            $valueSets[] = '(' . implode(', ', $escaped) . ')';
        }

        // Build update clause
        $updateParts = [];
        foreach ($update as $col) {
            $updateParts[] = "`{$col}` = VALUES(`{$col}`)";
        }

        $sql = "INSERT INTO `{$this->table}` ({$columnList}) VALUES " . implode(', ', $valueSets);

        if (!empty($updateParts)) {
            $sql .= " ON DUPLICATE KEY UPDATE " . implode(', ', $updateParts);
        }

        return $this->db->query($sql) !== false;
    }

    // ============================================
    // BATCH INSERT
    // ============================================

    /**
     * Insert multiple records efficiently with chunking
     * 
     * Usage: User::insertMany([
     *            ['name' => 'John', 'email' => 'john@example.com'],
     *            ['name' => 'Jane', 'email' => 'jane@example.com'],
     *        ])
     * 
     * @param array $records Array of records to insert
     * @param int $chunkSize Records per query (default 500)
     * @return int Number of records inserted
     */
    public function insertMany(array $records, int $chunkSize = 500): int
    {
        if (empty($records)) {
            return 0;
        }

        $inserted = 0;
        $chunks = array_chunk($records, $chunkSize);

        foreach ($chunks as $chunk) {
            $columns = array_keys($chunk[0]);
            $columnList = implode(', ', array_map(fn($c) => "`{$c}`", $columns));

            $valueSets = [];
            foreach ($chunk as $row) {
                $escaped = [];
                foreach ($columns as $col) {
                    $val = $row[$col] ?? null;
                    $escaped[] = $val === null ? 'NULL' : "'" . $this->db->escape($val) . "'";
                }
                $valueSets[] = '(' . implode(', ', $escaped) . ')';
            }

            $sql = "INSERT INTO `{$this->table}` ({$columnList}) VALUES " . implode(', ', $valueSets);

            if ($this->db->query($sql) !== false) {
                $inserted += count($chunk);
            }
        }

        return $inserted;
    }

    /**
     * Insert a single record and return the inserted ID
     * 
     * @param array $values Column => value pairs
     * @return int|false Inserted ID or false on failure
     */
    public function insertGetId(array $values): int|false
    {
        $columns = array_keys($values);
        $columnList = implode(', ', array_map(fn($c) => "`{$c}`", $columns));

        $escaped = [];
        foreach ($values as $val) {
            $escaped[] = $val === null ? 'NULL' : "'" . $this->db->escape($val) . "'";
        }
        $valueList = implode(', ', $escaped);

        $sql = "INSERT INTO `{$this->table}` ({$columnList}) VALUES ({$valueList})";

        if ($this->db->query($sql) !== false) {
            return $this->db->insert_id();
        }

        return false;
    }

    // ============================================
    // CURSOR / LAZY COLLECTION
    // ============================================

    /**
     * Iterate over results lazily using a generator
     * Memory-efficient for large datasets
     * 
     * Usage: foreach (User::cursor() as $user) { ... }
     * 
     * @return \Generator
     */
    public function cursor(): \Generator
    {
        $query = $this->buildSql();
        $result = $this->db->prepare($query['sql'], $query['bindings']);

        if (!$result) {
            return;
        }

        while ($row = $result->fetch_assoc()) {
            if ($this->returnFormat === 'model') {
                yield $this->model->newInstance($row);
            } elseif ($this->returnFormat === 'object') {
                yield (object)$row;
            } else {
                yield $row;
            }
        }
    }

    /**
     * Get results as a lazy collection (alias for cursor)
     */
    public function lazy(): \Generator
    {
        return $this->cursor();
    }

    // ============================================
    // QUERY PROFILING / DEBUGGING
    // ============================================

    protected static bool $enableQueryLog = false;
    protected static array $queryLog = [];
    protected static ?float $slowQueryThreshold = null;

    /**
     * Enable query logging for debugging
     */
    public static function enableQueryLog(): void
    {
        self::$enableQueryLog = true;
    }

    /**
     * Disable query logging
     */
    public static function disableQueryLog(): void
    {
        self::$enableQueryLog = false;
    }

    /**
     * Get all logged queries
     * 
     * @return array Array of ['sql' => ..., 'bindings' => ..., 'time' => ...]
     */
    public static function getQueryLog(): array
    {
        return self::$queryLog;
    }

    /**
     * Clear the query log
     */
    public static function clearQueryLog(): void
    {
        self::$queryLog = [];
    }

    /**
     * Set slow query threshold (queries taking longer are logged as warnings)
     * 
     * @param float $seconds Threshold in seconds
     */
    public static function setSlowQueryThreshold(float $seconds): void
    {
        self::$slowQueryThreshold = $seconds;
    }

    /**
     * Log a query execution
     */
    protected function logQuery(string $sql, array $bindings, float $time): void
    {
        if (self::$enableQueryLog) {
            self::$queryLog[] = [
                'sql' => $sql,
                'bindings' => $bindings,
                'time' => round($time * 1000, 2), // Convert to milliseconds
            ];
        }

        // Log slow queries
        if (self::$slowQueryThreshold !== null && $time > self::$slowQueryThreshold) {
            error_log("[SLOW QUERY] {$time}s: {$sql}");
        }
    }

    // ============================================
    // FIRST OR CREATE / UPDATE OR CREATE
    // ============================================

    /**
     * Get first record matching attributes, or create it
     * 
     * Usage: User::firstOrCreate(['email' => 'john@example.com'], ['name' => 'John'])
     * 
     * @param array $attributes Attributes to search by
     * @param array $values Additional values for creation
     * @return Model
     */
    public function firstOrCreate(array $attributes, array $values = []): Model
    {
        foreach ($attributes as $key => $value) {
            $this->where($key, $value);
        }

        $model = $this->one();

        if ($model !== null) {
            return $model;
        }

        // Create new record
        $createData = array_merge($attributes, $values);
        return $this->model::create($createData);
    }

    /**
     * Get first record matching attributes, or create a new instance (not saved)
     * 
     * @param array $attributes Attributes to search by
     * @param array $values Additional values for new instance
     * @return Model
     */
    public function firstOrNew(array $attributes, array $values = []): Model
    {
        foreach ($attributes as $key => $value) {
            $this->where($key, $value);
        }

        $model = $this->one();

        if ($model !== null) {
            return $model;
        }

        // Create new instance (not saved)
        $createData = array_merge($attributes, $values);
        return $this->model->newInstance($createData);
    }

    /**
     * Update existing record or create new one
     * 
     * Usage: User::updateOrCreate(['email' => 'john@example.com'], ['name' => 'John Updated'])
     * 
     * @param array $attributes Attributes to search by
     * @param array $values Values to update/create with
     * @return Model
     */
    public function updateOrCreate(array $attributes, array $values = []): Model
    {
        foreach ($attributes as $key => $value) {
            $this->where($key, $value);
        }

        $model = $this->one();

        if ($model !== null) {
            $model->update($values);
            return $model;
        }

        // Create new record
        $createData = array_merge($attributes, $values);
        return $this->model::create($createData);
    }

    // ============================================
    // LOCKING
    // ============================================

    protected ?string $lockType = null;

    /**
     * Add FOR UPDATE lock (pessimistic write lock)
     * Use within a transaction to lock rows for update
     * 
     * Usage: DB::transaction(function() {
     *            $user = User::where('id', 1)->lockForUpdate()->one();
     *            $user->balance -= 100;
     *            $user->save();
     *        })
     */
    public function lockForUpdate(): self
    {
        $this->lockType = 'FOR UPDATE';
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Add FOR SHARE lock (pessimistic read lock)
     * Allows other transactions to read but not update
     */
    public function sharedLock(): self
    {
        $this->lockType = 'FOR SHARE';
        $this->sqlDirty = true;
        return $this;
    }

    /**
     * Alias for sharedLock()
     */
    public function forShare(): self
    {
        return $this->sharedLock();
    }

    // ============================================
    // PLUCK / VALUE HELPERS
    // ============================================

    /**
     * Get an array of values for a single column
     * 
     * Usage: $emails = User::where('active', 1)->pluck('email');
     *        $namesByEmail = User::pluck('name', 'email'); // keyed by email
     * 
     * @param string $column Column to pluck
     * @param string|null $key Column to use as array key
     * @return array
     */
    public function pluck(string $column, ?string $key = null): array
    {
        $originalSelect = $this->select;

        $this->select = $key ? [$column, $key] : [$column];
        $results = $this->asArrays()->all();

        $this->select = $originalSelect;

        $plucked = [];
        foreach ($results as $row) {
            if ($key !== null) {
                $plucked[$row[$key]] = $row[$column];
            } else {
                $plucked[] = $row[$column];
            }
        }

        return $plucked;
    }

    /**
     * Get a single column value from the first result
     * 
     * Usage: $email = User::where('id', 1)->value('email');
     * 
     * @param string $column Column to get
     * @return mixed
     */
    public function value(string $column): mixed
    {
        $originalSelect = $this->select;

        $this->select = [$column];
        $result = $this->asArrays()->one();

        $this->select = $originalSelect;

        return $result[$column] ?? null;
    }

    // ============================================
    // INCREMENT / DECREMENT
    // ============================================

    /**
     * Increment a column's value
     * 
     * Usage: User::where('id', 1)->increment('login_count');
     *        Product::where('id', 1)->increment('stock', 10);
     * 
     * @param string $column Column to increment
     * @param int|float $amount Amount to increment by
     * @param array $extra Additional columns to update
     * @return int Affected rows
     */
    public function increment(string $column, int|float $amount = 1, array $extra = []): int
    {
        $updates = ["`{$column}` = `{$column}` + {$amount}"];

        foreach ($extra as $key => $value) {
            $escaped = is_numeric($value) ? $value : "'" . $this->db->escape($value) . "'";
            $updates[] = "`{$key}` = {$escaped}";
        }

        $whereData = $this->buildWhere();
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $updates);
        if ($whereData['sql']) {
            $sql .= ' ' . $whereData['sql'];
        }

        $this->db->prepare($sql, $whereData['bindings']);
        return $this->db->affected_rows();
    }

    /**
     * Decrement a column's value
     * 
     * Usage: Product::where('id', 1)->decrement('stock', 5);
     */
    public function decrement(string $column, int|float $amount = 1, array $extra = []): int
    {
        return $this->increment($column, -$amount, $extra);
    }

    // ============================================
    // DELETE OPERATIONS
    // ============================================

    /**
     * Delete records matching the query
     * 
     * Usage: User::where('status', 'inactive')->delete();
     * 
     * @return int Number of deleted rows
     */
    public function delete(): int
    {
        $whereData = $this->buildWhere();

        $sql = "DELETE FROM `{$this->table}`";
        if ($whereData['sql']) {
            $sql .= ' ' . $whereData['sql'];
        }

        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        $this->db->prepare($sql, $whereData['bindings']);
        return $this->db->affected_rows();
    }

    /**
     * Truncate the table (delete all records, reset auto-increment)
     * 
     * Usage: User::truncate();
     * 
     * @return bool Success
     */
    public function truncate(): bool
    {
        return $this->db->query("TRUNCATE TABLE `{$this->table}`") !== false;
    }
}
