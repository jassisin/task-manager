<?php
/**
 * Database Configuration
 * Task Manager Hub - PHP + MySQL Version
 */

class Database {
    // Database connection parameters
    private $host = 'localhost';        // MySQL server host
    private $port = '3306';             // MySQL server port
    private $db_name = 'task_manager_hub'; // Database name
    private $username = 'root';         // MySQL username (XAMPP default)
    private $password = '';             // MySQL password (XAMPP default - empty)
    private $conn;

    /**
     * Get database connection
     * @return PDO|null Database connection or null on failure
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            
            $this->conn = new PDO($dsn, $this->username, $this->password);
            
            // Set PDO error mode to exception
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Set default fetch mode to associative array
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Set charset
            $this->conn->exec("set names utf8mb4");
            
        } catch(PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            return null;
        }
        
        return $this->conn;
    }

    /**
     * Test database connection
     * @return array Connection status and info
     */
    public function testConnection() {
        try {
            $conn = $this->getConnection();
            if ($conn) {
                $stmt = $conn->query("SELECT VERSION() as version, DATABASE() as database");
                $result = $stmt->fetch();
                return [
                    'success' => true,
                    'message' => 'Database connection successful',
                    'mysql_version' => $result['version'],
                    'database_name' => $result['database']
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to establish database connection'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Database connection error: ' . $e->getMessage()
            ];
        }
    }
}
?>