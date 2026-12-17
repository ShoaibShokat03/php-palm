<?php

namespace App\Database;

use App\Core\App;
use App\Core\Cache\AutoCache;
use App\Database\Adapters\DatabaseAdapter;
use App\Database\Adapters\MySQLAdapter;
use App\Database\Adapters\PostgreSQLAdapter;
use App\Database\Adapters\SQLiteAdapter;
use App\Database\Adapters\SQLServerAdapter;
use Exception;
use PDO;
use PDOException;

/**
 * Modern PDO database wrapper with multi-database support and prepared statements.
 * Supports MySQL, PostgreSQL, SQLite, and SQL Server with secure parameter binding.
 *
 * query() reads fresh data. A site can let it cache SELECTs with
 * 'db_query_cache' => <seconds> in config/app.config.php; writes made through
 * Db and the models clear the affected queries. Writes made directly on
 * getConnection() are not seen: call AutoCache::invalidateTable() after them.
 */
class Db
{
    /** Regex for a table name, optionally quoted and with a database name in front */
    private const TABLE_NAME = '(?:[`"]?\w+[`"]?\.)?[`"]?(\w+)[`"]?';

    private string $driver;
    private string $host;
    private string $username;
    private string $password;
    private string $database;
    private string $charset;
    private ?int $port = null;
    private ?PDO $conn = null;
    /** @var array<string, PDO> One shared connection per DSN/user for the whole request */
    private static array $sharedConnections = [];
    public string $db_name;

    private DatabaseAdapter $adapter;
    /** @var array<string, true> Tables written inside a transaction, invalidated again once it ends */
    private static array $pendingTables = [];
    private ?string $lastError = null;
    private int $lastAffectedRows = 0;

    public function __construct()
    {
        // Determ database driver
        $this->driver = strtolower($_ENV['DATABASE_DRIVER'] ?? 'mysql');

        // Initialize appropriate adapter
        $this->adapter = $this->createAdapter();

        // Load configuration
        $this->host = $_ENV['DATABASE_SERVER_NAME'] ?? 'localhost';
        $this->username = $_ENV['DATABASE_USERNAME'] ?? 'root';
        $this->password = $_ENV['DATABASE_PASSWORD'] ?? ($_ENV['DB_PASSWORD'] ?? '');
        $this->database = $_ENV['DATABASE_NAME'] ?? 'test';
        $this->charset = $_ENV['DATABASE_CHARSET'] ?? 'utf8mb4';
        $this->port = isset($_ENV['DATABASE_PORT']) ? (int)$_ENV['DATABASE_PORT'] : null;
        $this->db_name = $this->database;
    }

    /**
     * Create appropriate database adapter based on driver
     */
    protected function createAdapter(): DatabaseAdapter
    {
        switch ($this->driver) {
            case 'mysql':
                return new MySQLAdapter();
            case 'pgsql':
            case 'postgres':
            case 'postgresql':
                return new PostgreSQLAdapter();
            case 'sqlite':
            case 'sqlite3':
                return new SQLiteAdapter();
            case 'sqlsrv':
            case 'mssql':
            case 'dblib':
                return new SQLServerAdapter();
            default:
                throw new Exception("Unsupported database driver: {$this->driver}");
        }
    }

    /**
     * Get the database adapter
     */
    public function getAdapter(): DatabaseAdapter
    {
        return $this->adapter;
    }

    /**
     * Establish a PDO connection if not already connected.
     *
     * @throws Exception
     */
    public function connect(): void
    {
        if ($this->conn !== null) {
            return;
        }

        if (!\App\Core\App::databaseEnabled()) {
            throw new Exception('The database is turned off. Set DATABASE_ENABLED=true in config/.env to use it.');
        }

        // Build DSN using adapter
        $dsn = $this->adapter->buildDSN([
            'host' => $this->host,
            'database' => $this->database,
            'charset' => $this->charset,
            'port' => $this->port ?? $this->adapter->getDefaultPort(),
        ]);

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => (bool)($_ENV['DATABASE_PERSISTENT'] ?? false),
        ];

        // Add SSL/TLS support for MySQL
        if ($this->driver === 'mysql' && isset($_ENV['DATABASE_SSL_CA'])) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $_ENV['DATABASE_SSL_CA'];
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] =
                (bool)($_ENV['DATABASE_SSL_VERIFY'] ?? true);

            // Optional: SSL cert and key
            if (isset($_ENV['DATABASE_SSL_CERT'])) {
                $options[PDO::MYSQL_ATTR_SSL_CERT] = $_ENV['DATABASE_SSL_CERT'];
            }
            if (isset($_ENV['DATABASE_SSL_KEY'])) {
                $options[PDO::MYSQL_ATTR_SSL_KEY] = $_ENV['DATABASE_SSL_KEY'];
            }
        }

        // Reuse one PDO connection per request for the same DSN/user.
        // Every Model instance creates its own Db, so without this a single request
        // (e.g. saving ~25 admin settings) opened 25+ MySQL connections and hit the
        // host's "20 new connections per second" limit, failing intermittently.
        $sharedKey = $dsn . '|' . $this->username;
        if (isset(self::$sharedConnections[$sharedKey])) {
            $this->conn = self::$sharedConnections[$sharedKey];
            return;
        }

        try {
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            self::$sharedConnections[$sharedKey] = $this->conn;
        } catch (PDOException $e) {
            throw new Exception(
                "Database connection failed ({$this->driver}): " . $e->getMessage(),
                (int)$e->getCode(),
                $e
            );
        }
    }

    public function getConnection(): PDO
    {
        $this->connect();
        return $this->conn;
    }

    /**
     * Execute a prepared statement with parameter binding (SECURE)
     * This is the recommended method for all database operations.
     *
     * @param string $sql SQL query with placeholders (?)
     * @param array $bindings Parameter values to bind
     * @return DbResult|bool DbResult for SELECT, bool for INSERT/UPDATE/DELETE
     * @throws PDOException
     */
    public function prepare(string $sql, array $bindings = [])
    {
        $this->connect();

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($bindings);

            // For SELECT queries, return DbResult
            if ($stmt->columnCount() > 0) {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                return new DbResult($rows);
            }

            // For INSERT/UPDATE/DELETE, store affected rows and return success status
            $this->lastAffectedRows = $stmt->rowCount();
            $this->invalidateTables($sql);
            return true;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            throw $e;
        }
    }

    /**
     * Run a SQL query. SELECTs are cached only if the site sets 'db_query_cache'.
     * Returns DbResult for reads, bool for writes.
     * 
     * @deprecated Use prepare() for queries with user input to prevent SQL injection
     */
    public function query(string $sql)
    {
        $this->connect();

        $command = $this->detectCommand($sql);

        if ($this->isReadCommand($command)) {
            return $this->runReadQuery($sql, $command);
        }

        return $this->runWriteQuery($sql, $command);
    }

    /**
     * Get the last inserted ID.
     */
    public function insert_id(): int
    {
        $this->connect();
        return (int)$this->conn->lastInsertId();
    }

    /**
     * Get the number of rows affected by the last INSERT, UPDATE, or DELETE query.
     */
    public function affected_rows(): int
    {
        return $this->lastAffectedRows;
    }

    /**
     * Close the PDO connection.
     */
    public function close(): void
    {
        $this->conn = null;
    }

    /**
     * Return the last error message (if any).
     */
    public function error(): ?string
    {
        return $this->lastError;
    }

    /**
     * Escape a value for use in manual SQL fragments.
     * (Prefer parameter binding when possible.)
     */
    public function escape($value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_numeric($value)) {
            return (string)$value;
        }

        $this->connect();
        $quoted = $this->conn->quote((string)$value);

        // Strip surrounding quotes because callers wrap it themselves.
        return substr($quoted, 1, -1);
    }

    /**
     * Determine SQL command (SELECT/INSERT/etc).
     */
    protected function detectCommand(string $sql): string
    {
        $trimmed = ltrim($sql);
        $command = strtoupper(strtok($trimmed, " \t\n\r"));
        return $command ?: 'UNKNOWN';
    }

    protected function isReadCommand(string $command): bool
    {
        return in_array($command, ['SELECT', 'SHOW', 'DESCRIBE', 'EXPLAIN'], true);
    }

    protected function runReadQuery(string $sql, string $command): DbResult
    {
        $read = function () use ($sql) {
            try {
                $stmt = $this->conn->query($sql);
                return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (PDOException $e) {
                $this->lastError = $e->getMessage();
                throw $e;
            }
        };

        $ttl = (int)App::config('db_query_cache', 0);
        $tables = $ttl > 0 && $command === 'SELECT' ? $this->cacheableTables($sql) : [];
        if (!$tables || $this->conn->inTransaction()) {
            return new DbResult($read());
        }

        self::flushPendingTables();
        $scope = implode('|', [$this->driver, $this->host, $this->port, $this->database, $this->username]);
        return new DbResult(AutoCache::cacheQuery($sql, $tables, $read, $ttl, $scope));
    }

    protected function runWriteQuery(string $sql, string $command): bool
    {
        try {
            $affected = $this->conn->exec($sql);
            $this->lastAffectedRows = $affected === false ? 0 : (int)$affected;
            $this->invalidateTables($sql);
            return $affected !== false;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            throw $e;
        }
    }

    /**
     * Tables a SELECT reads, or none when its result must not be cached:
     * locking reads, values that change by themselves, and table lists that
     * cannot be read reliably.
     */
    private function cacheableTables(string $sql): array
    {
        if (preg_match('/\bfor\s+(update|share)\b|\block\s+in\s+share\b|\bsql_no_cache\b|\binformation_schema\b|@'
            . '|\bcurrent_(date|time|timestamp|user)\b'
            . '|\b(now|curdate|curtime|sysdate|localtime|localtimestamp|utc_\w+|unix_timestamp|rand|random|uuid\w*|last_insert_id'
            . '|found_rows|row_count|connection_id|user|session_user|database|get_lock|release_lock|is_free_lock|sleep|datetime|date|time|strftime|julianday)\s*\(/i', $sql)
            // a comma in the table list: FROM a, b
            || preg_match('/\bfrom\b(?:(?!\b(?:where|group|having|order|limit|union)\b).)*,/is', $sql)) {
            return [];
        }
        $found = preg_match_all('/\b(?:from|join)\s+' . self::TABLE_NAME . '/i', $sql, $matches);
        // Every FROM/JOIN must name a table or open a subquery
        $expected = preg_match_all('/\b(?:from|join)\b(?!\s*\()/i', $sql);
        return $found && $found === $expected ? array_values(array_unique(array_map('strtolower', $matches[1]))) : [];
    }

    /**
     * Clear cached queries on the tables a write touches. When the tables are
     * not certain, all cached queries are cleared.
     */
    private function invalidateTables(string $sql): void
    {
        $command = $this->detectCommand($sql);
        if (in_array(rtrim($command, ';'), ['SET', 'START', 'BEGIN', 'COMMIT', 'ROLLBACK', 'SAVEPOINT', 'RELEASE', 'USE', 'LOCK', 'UNLOCK', 'PRAGMA'], true)) {
            return;
        }

        $patterns = [
            'INSERT' => '/^\s*insert\s+(?:\w+\s+)*?into\s+' . self::TABLE_NAME . '/i',
            'REPLACE' => '/^\s*replace\s+(?:\w+\s+)*?into\s+' . self::TABLE_NAME . '/i',
            'UPDATE' => '/^\s*update\s+(?:(?:low_priority|ignore)\s+)*' . self::TABLE_NAME . '\s+set\b/i',
            'DELETE' => '/^\s*delete\s+(?:(?:low_priority|quick|ignore)\s+)*from\s+' . self::TABLE_NAME . '\s*(?:where\b|order\b|limit\b|;|$)/i',
        ];
        $table = isset($patterns[$command]) && preg_match($patterns[$command], $sql, $match) ? strtolower($match[1]) : '*';

        self::forget($table);
        if ($this->conn->inTransaction()) {
            // Others still read the old rows until the commit, so clear again after it
            if (!self::$pendingTables) {
                register_shutdown_function([self::class, 'flushPendingTables']);
            }
            self::$pendingTables[$table] = true;
        }
    }

    /**
     * Clear what was written inside a transaction that has now ended.
     * Called by Transaction::commit(), the next cached read and at shutdown.
     */
    public static function flushPendingTables(): void
    {
        $tables = array_keys(self::$pendingTables);
        self::$pendingTables = [];
        foreach ($tables as $table) {
            self::forget((string)$table);
        }
    }

    private static function forget(string $table): void
    {
        $table === '*' ? AutoCache::invalidateAllTables() : AutoCache::invalidateTable($table);
    }
}
