<?php

class Database
{
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "tugas_pw2_crud";
    private $port = 3306;
    public $conn;

    public function getConnection()
    {
        $this->conn = null;
        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database, $this->port);
            $this->conn->set_charset("utf8mb4");
            return $this->conn;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("Koneksi Database Gagal: " . $e->getMessage(), $e->getCode());
        }
    }

    public function getBaseConnection()
    {
        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $base_conn = new mysqli($this->host, $this->username, $this->password, "", $this->port);
            $base_conn->set_charset("utf8mb4");
            return $base_conn;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("Gagal Menghubungi Server MySQL: " . $e->getMessage(), $e->getCode());
        }
    }

    public function getDatabaseName()
    {
        return $this->database;
    }
}
?>