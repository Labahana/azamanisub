<?php
/**
 * Database Connection Class
 *
 * Handles the database connection using PDO.
 * Implements the Singleton pattern to ensure only one connection is made.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

class Database {
    private static $instance = null;
    private $pdo;
    private $host = DB_HOST;
    private $dbname = DB_NAME;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $charset = DB_CHARSET;

    /**
     * Private constructor to prevent direct instantiation.
     */
    private function __construct() {
        $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            // In a real application, you would log this error and show a generic message.
            // For development, it's fine to show the error.
            throw new PDOException("Database connection failed: " . $e->getMessage());
        }
    }

    /**
     * Get the singleton instance of the Database connection.
     *
     * @return Database The singleton instance.
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get the PDO connection object.
     *
     * @return PDO The PDO connection object.
     */
    public function getConnection() {
        return $this->pdo;
    }

    /**
     * Prevents cloning of the instance.
     */
    private function __clone() {}

    /**
     * Prevents unserialization of the instance.
     */
    public function __wakeup() {}
}
