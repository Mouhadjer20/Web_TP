<?php
declare(strict_types=1);

/**
 * Database Connection Helper (Singleton)
 * Returns a configured PDO instance with strict error reporting and associative fetching.
 */
class Database
{
    private static ?Database $instance = null;
    private ?PDO $pdo = null;

    private string $host;
    private int $port;
    private string $dbName;
    private string $user;
    private string $pass;

    // 1.Créer une connexion PDO avec gestion des exceptions.
    private function __construct()
    {
        $this->host   = (string)($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: 'db');
        $this->port   = (int)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306);
        $this->dbName = (string)($_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: 'sqli_lab');
        $this->user   = (string)($_ENV['DB_USER'] ?? getenv('DB_USER') ?: 'sqli_user');
        $this->pass   = (string)($_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: 'sqli_password_2026');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $this->host, $this->port, $this->dbName);

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ];

        try {
            $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            // Re-throw with sanitized, actionable technical message for lab setup diagnosis
            throw new RuntimeException(
                sprintf('Database connection failed to %s:%d/%s - %s', $this->host, $this->port, $this->dbName, $e->getMessage()),
                (int)$e->getCode(),
                $e
            );
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        if ($this->pdo === null) {
            throw new RuntimeException('PDO instance is uninitialized.');
        }
        return $this->pdo;
    }

    public static function getPdo(): PDO
    {
        return self::getInstance()->getConnection();
    }

    /**
     * Diagnostic helper checking connectivity and database configuration
     */
    public static function ping(): array
    {
        try {
            $pdo = self::getPdo();
            $serverVersion = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            $currentUser   = $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
            return [
                'status'         => 'connected',
                'server_version' => $serverVersion,
                'current_user'   => $currentUser,
                'driver'         => 'mysql',
            ];
        } catch (Throwable $e) {
            return [
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    // Prevent cloning and serialization
    private function __clone() {}
    public function __wakeup() {
        throw new LogicException('Cannot unserialize singleton.');
    }
}
