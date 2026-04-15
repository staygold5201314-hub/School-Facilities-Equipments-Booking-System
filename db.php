<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 1 for debugging, 0 for production
ini_set('log_errors', 1);

// SQLite database path
define('SQLITE_DB_PATH', __DIR__ . DIRECTORY_SEPARATOR . 'booking.sqlite');

class SQLiteMysqliResult
{
    public $num_rows = 0;
    private $rows = [];
    private $index = 0;

    public function __construct(PDOStatement $statement)
    {
        $this->rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc()
    {
        if ($this->index >= $this->num_rows) {
            return null;
        }
        $row = $this->rows[$this->index];
        $this->index++;
        return $row;
    }

    public function close()
    {
        $this->rows = [];
        $this->num_rows = 0;
        $this->index = 0;
    }
}

class SQLiteMysqliStmt
{
    public $error = '';
    private $statement;
    private $connection;
    private $types = '';
    private $boundValues = [];

    public function __construct(PDOStatement $statement, SQLiteMysqliCompatConnection $connection)
    {
        $this->statement = $statement;
        $this->connection = $connection;
    }

    public function bind_param($types, &...$values)
    {
        $this->types = (string)$types;
        $this->boundValues = $values;
        return true;
    }

    public function execute()
    {
        try {
            $params = [];
            foreach ($this->boundValues as $i => $value) {
                $type = $this->types[$i] ?? 's';
                if ($type === 'i') {
                    $params[] = (int)$value;
                } elseif ($type === 'd') {
                    $params[] = (float)$value;
                } else {
                    $params[] = $value;
                }
            }
            return $this->statement->execute($params);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            $this->connection->error = $this->error;
            return false;
        }
    }

    public function get_result()
    {
        return new SQLiteMysqliResult($this->statement);
    }

    public function close()
    {
        $this->statement = null;
        $this->boundValues = [];
    }
}

class SQLiteMysqliCompatConnection
{
    public $connect_error = '';
    public $error = '';
    public $server_info = 'SQLite';
    public $host_info = 'local sqlite file';
    private $pdo = null;

    public function __construct($dbPath)
    {
        try {
            $this->pdo = new PDO('sqlite:' . $dbPath);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->exec('PRAGMA foreign_keys = ON;');
        } catch (Throwable $e) {
            $this->connect_error = $e->getMessage();
            $this->error = $e->getMessage();
        }
    }

    public function set_charset($charset)
    {
        return true;
    }

    public function query($sql)
    {
        if (!$this->pdo) {
            $this->error = 'No database connection available';
            return false;
        }

        try {
            $translatedSql = $this->translateSql($sql);
            $statement = $this->pdo->query($translatedSql);
            return new SQLiteMysqliResult($statement);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function prepare($sql)
    {
        if (!$this->pdo) {
            $this->error = 'No database connection available';
            return false;
        }

        try {
            $statement = $this->pdo->prepare($sql);
            return new SQLiteMysqliStmt($statement, $this);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function exec($sql)
    {
        if (!$this->pdo) {
            $this->error = 'No database connection available';
            return false;
        }

        try {
            $this->pdo->exec($sql);
            return true;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function close()
    {
        $this->pdo = null;
    }

    private function translateSql($sql)
    {
        // Keep compatibility with old MySQL checks used across the app.
        if (preg_match("/^\\s*SHOW\\s+TABLES\\s+LIKE\\s+'([^']+)'\\s*;?\\s*$/i", $sql, $matches)) {
            $table = str_replace("'", "''", $matches[1]);
            return "SELECT name FROM sqlite_master WHERE type = 'table' AND name = '" . $table . "'";
        }

        return $sql;
    }
}

function initializeSqliteSchema(SQLiteMysqliCompatConnection $conn)
{
    $schemaPath = __DIR__ . DIRECTORY_SEPARATOR . 'sqlite_schema.sql';
    if (!file_exists($schemaPath)) {
        return;
    }

    $schemaSql = file_get_contents($schemaPath);
    if ($schemaSql === false || trim($schemaSql) === '') {
        return;
    }

    if (!$conn->exec($schemaSql)) {
        error_log('SQLite schema initialization failed: ' . $conn->error);
    }

    seedDefaultUsersIfEmpty($conn);
}

function seedDefaultUsersIfEmpty(SQLiteMysqliCompatConnection $conn)
{
    $countResult = $conn->query("SELECT COUNT(*) AS total FROM users");
    if (!$countResult) {
        return;
    }

    $countRow = $countResult->fetch_assoc();
    $totalUsers = (int)($countRow['total'] ?? 0);

    // Only seed defaults for a brand new/empty database.
    if ($totalUsers > 0) {
        return;
    }

    $adminHash = '$2y$10$XVirIU23KdTXgXN.kI8Y8e4p/8QJwgKb0s0VA39eN63hm/1FWov/G'; // admin123
    $userHash = '$2y$10$6Ea4IO0us.jWJ7iLTjNhCewtz4MbIlprW5XH/VJDilYCmGGBh5Xsi';  // user123

    $adminStmt = $conn->prepare("INSERT INTO users (username, fullname, role, password) VALUES (?, ?, ?, ?)");
    if ($adminStmt) {
        $adminUsername = 'admin';
        $adminFullname = 'Administrator';
        $adminRole = 'admin';
        $adminStmt->bind_param("ssss", $adminUsername, $adminFullname, $adminRole, $adminHash);
        $adminStmt->execute();
        $adminStmt->close();
    }

    $userStmt = $conn->prepare("INSERT INTO users (username, fullname, role, password) VALUES (?, ?, ?, ?)");
    if ($userStmt) {
        $normalUsername = 'user';
        $normalFullname = 'Regular User';
        $normalRole = 'user';
        $userStmt->bind_param("ssss", $normalUsername, $normalFullname, $normalRole, $userHash);
        $userStmt->execute();
        $userStmt->close();
    }
}

// Initialize connection variable
$conn = null;

try {
    $conn = new SQLiteMysqliCompatConnection(SQLITE_DB_PATH);

    if ($conn->connect_error) {
        error_log('Database connection failed: ' . $conn->connect_error);
        throw new Exception('Database connection failed');
    }

    initializeSqliteSchema($conn);
} catch (Throwable $e) {
    error_log('Database error: ' . $e->getMessage());
    $conn = null;
}
