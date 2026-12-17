<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('GOOGLE_CLIENT_ID', '876749395907-mri4gk72uanqmob9kbb97qm8ne0bdv26.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', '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');
define('GOOGLE_REDIRECT_URI', 'https://bantukawan.fwh.is/google_callback.php');

function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

class Database
{
    private $db = null;
    private $servername = "sql310.infinityfree.com";
    private $username = "if0_43718821";
    private $password = "T1anGz5JsZcFbA";
    private $dbname = "if0_43718821_bantukawan";
    private $port = "3306";

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host={$this->servername};port={$this->port};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (Exception $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    public function getConnection()
    {
        return $this->db;
    }

    public function sql($query, $params = [])
    {
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function assertIdentifier(string $ident): string
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $ident)) {
            throw new InvalidArgumentException("Identifier SQL tidak valid: {$ident}");
        }
        return "`{$ident}`";
    }

    public function get(string $table, array $where)
    {
        if (empty($where)) {
            return false;
        }
        $tbl = $this->assertIdentifier($table);
        $clauses = [];
        $params = [];
        foreach ($where as $col => $val) {
            $clauses[] = $this->assertIdentifier((string) $col) . " = ?";
            $params[] = $val;
        }
        $stmt = $this->db->prepare("SELECT * FROM {$tbl} WHERE " . implode(' AND ', $clauses) . " LIMIT 1");
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    public function insert(string $table, array $data): bool
    {
        if (empty($data)) {
            return false;
        }
        $tbl = $this->assertIdentifier($table);
        $cols = [];
        $placeholders = [];
        $params = [];
        foreach ($data as $col => $val) {
            $cols[] = $this->assertIdentifier((string) $col);
            $placeholders[] = '?';
            $params[] = $val;
        }
        $stmt = $this->db->prepare("INSERT INTO {$tbl} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")");
        return $stmt->execute($params);
    }

    public function save(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }
        $tbl = $this->assertIdentifier($table);
        $setParts = [];
        $params = [];
        foreach ($data as $col => $val) {
            $setParts[] = $this->assertIdentifier((string) $col) . " = ?";
            $params[] = $val;
        }
        $whereParts = [];
        foreach ($where as $col => $val) {
            $whereParts[] = $this->assertIdentifier((string) $col) . " = ?";
            $params[] = $val;
        }
        $stmt = $this->db->prepare("UPDATE {$tbl} SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts));
        return $stmt->execute($params);
    }
}