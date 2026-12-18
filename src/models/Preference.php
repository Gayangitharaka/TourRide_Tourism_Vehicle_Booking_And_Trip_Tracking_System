<?php

require_once __DIR__ . '/../config/database.php';

class Preference
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? getDB();
    }

    public function forUser(int $userId): array
    {
        $this->ensure();
        $stmt = $this->db->prepare(
            'SELECT email_alerts, sms_alerts, travel_reminders, pending_alerts, service_alerts, daily_summary
             FROM user_preferences
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: [
            'email_alerts' => 1,
            'sms_alerts' => 1,
            'travel_reminders' => 0,
            'pending_alerts' => 1,
            'service_alerts' => 1,
            'daily_summary' => 0,
        ];
    }

    public function saveCustomer(int $userId, bool $emailAlerts, bool $smsAlerts, bool $reminders): void
    {
        $this->ensure();
        $stmt = $this->db->prepare(
            'INSERT INTO user_preferences (user_id, email_alerts, sms_alerts, travel_reminders)
             VALUES (:user_id, :email_alerts, :sms_alerts, :travel_reminders)
             ON DUPLICATE KEY UPDATE
                email_alerts = :email_alerts_update,
                sms_alerts = :sms_alerts_update,
                travel_reminders = :travel_reminders_update'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':email_alerts' => $emailAlerts ? 1 : 0,
            ':sms_alerts' => $smsAlerts ? 1 : 0,
            ':travel_reminders' => $reminders ? 1 : 0,
            ':email_alerts_update' => $emailAlerts ? 1 : 0,
            ':sms_alerts_update' => $smsAlerts ? 1 : 0,
            ':travel_reminders_update' => $reminders ? 1 : 0,
        ]);
    }

    public function saveOfficer(int $userId, bool $pending, bool $service, bool $summary): void
    {
        $this->ensure();
        $stmt = $this->db->prepare(
            'INSERT INTO user_preferences (user_id, pending_alerts, service_alerts, daily_summary)
             VALUES (:user_id, :pending_alerts, :service_alerts, :daily_summary)
             ON DUPLICATE KEY UPDATE
                pending_alerts = :pending_alerts_update,
                service_alerts = :service_alerts_update,
                daily_summary = :daily_summary_update'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':pending_alerts' => $pending ? 1 : 0,
            ':service_alerts' => $service ? 1 : 0,
            ':daily_summary' => $summary ? 1 : 0,
            ':pending_alerts_update' => $pending ? 1 : 0,
            ':service_alerts_update' => $service ? 1 : 0,
            ':daily_summary_update' => $summary ? 1 : 0,
        ]);
    }

    private function ensure(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS user_preferences (
                user_id INT PRIMARY KEY,
                email_alerts TINYINT(1) NOT NULL DEFAULT 1,
                sms_alerts TINYINT(1) NOT NULL DEFAULT 1,
                travel_reminders TINYINT(1) NOT NULL DEFAULT 0,
                pending_alerts TINYINT(1) NOT NULL DEFAULT 1,
                service_alerts TINYINT(1) NOT NULL DEFAULT 1,
                daily_summary TINYINT(1) NOT NULL DEFAULT 0,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
            ) ENGINE=InnoDB'
        );
    }
}
