<?php
// config/database.php
// This file ONLY handles the connection.

class Database {
    private $host = "localhost";
    private $db_name = "incowgnito_db"; // Connects to the database we just set up
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch (PDOException $exception) {
            echo "<div style='padding: 20px; font-family: Arial, sans-serif; background: #fff8f8; border: 2px solid #d00; color: #d00;'>";
            echo "<h1>Database Connection Error</h1>";
            echo "<p><strong>Message:</strong> " . $exception->getMessage() . "</p>";
            echo "<p><strong>Error Code:</strong> " . $exception->getCode() . "</p>";
            echo "<hr>";
            echo "<p><strong>Common Fixes:</strong></p>";
            echo "<ul>";

            if ($exception->getCode() == 1049) {
                echo "<li>The database '<strong>{$this->db_name}</strong>' does not exist. Please run the <strong>install.php</strong> script.</li>";
            } elseif ($exception->getCode() == 1045) {
                echo "<li>Access denied. Your <strong>username or password</strong> in 'config/database.php' is incorrect.</li>";
            } elseif ($exception->getCode() == 2002) {
                echo "<li>Connection failed. Is the <strong>MySQL server running</strong>?</li>";
            }

            echo "<li>Check the <strong>host, db_name, username,</strong> and <strong>password</strong> variables in 'config/database.php'.</li>";
            echo "</ul>";
            echo "</div>";

            return null;
        }

        return $this->conn;
    }
}
?>
