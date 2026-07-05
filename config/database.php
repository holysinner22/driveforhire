<?php
/**
 * DriveForHire - Database Connection (PDO Singleton)
 */

class Database {
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct() {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('DB Connection Failed: ' . $e->getMessage());
            die(json_encode(['error' => 'Database connection failed. Please check config.php']));
        }
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): PDO {
        return $this->pdo;
    }

    // ── Query helpers ─────────────────────────────────────────────────────────

    /**
     * Execute a prepared statement and return the PDOStatement
     */
    public function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch single row
     */
    public function fetchOne(string $sql, array $params = []): ?array {
        $row = $this->query($sql, $params)->fetch();
        return $row ?: null;
    }

    /**
     * Fetch all rows
     */
    public function fetchAll(string $sql, array $params = []): array {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Fetch single column value
     */
    public function fetchColumn(string $sql, array $params = []): mixed {
        return $this->query($sql, $params)->fetchColumn();
    }

    /**
     * Insert and return last insert ID
     */
    public function insert(string $sql, array $params = []): int {
        $this->query($sql, $params);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Execute update/delete and return affected rows
     */
    public function execute(string $sql, array $params = []): int {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Begin transaction
     */
    public function beginTransaction(): void {
        $this->pdo->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit(): void {
        $this->pdo->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback(): void {
        $this->pdo->rollBack();
    }

    /**
     * Paginate query
     */
    public function paginate(string $sql, array $params, int $page, int $perPage): array {
        $countSql = "SELECT COUNT(*) FROM ({$sql}) AS sub";
        $total    = (int)$this->fetchColumn($countSql, $params);
        $pages    = (int)ceil($total / $perPage);
        $offset   = ($page - 1) * $perPage;
        $rows     = $this->fetchAll("{$sql} LIMIT {$perPage} OFFSET {$offset}", $params);
        return [
            'data'        => $rows,
            'total'       => $total,
            'pages'       => $pages,
            'current'     => $page,
            'per_page'    => $perPage,
        ];
    }

    // Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup() { throw new Exception('Cannot unserialize singleton'); }
}

// Global helper: get DB instance
function db(): Database {
    return Database::getInstance();
}
