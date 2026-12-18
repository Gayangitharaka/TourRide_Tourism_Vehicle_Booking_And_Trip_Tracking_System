<?php

require_once __DIR__ . '/../config/database.php';

class ContactMessage
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? getDB();
    }

    public function save(string $name, string $email, string $message): void
    {
        $this->ensure();
        $stmt = $this->db->prepare(
            'INSERT INTO contact_messages (full_name, email, message)
             VALUES (:full_name, :email, :message)'
        );
        $stmt->execute([
            ':full_name' => $name,
            ':email' => $email,
            ':message' => $message,
        ]);
    }

    public function all(): array
    {
        $this->ensure();
        $stmt = $this->db->query(
            'SELECT message_id, full_name, email, message, created_at
             FROM contact_messages
             ORDER BY message_id DESC'
        );

        return $stmt->fetchAll();
    }

    private function ensure(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS contact_messages (
                message_id INT AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB'
        );
    }
}
