<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;

final class NotificationService
{
    public function __construct(private PDO $db) {}

    public function broadcast(string $type, string $title, string $message, ?string $link = null): void
    {
        $this->db->prepare(
            'INSERT INTO notifications (user_id,type,title,message,link) VALUES (NULL,?,?,?,?)'
        )->execute([$type, $title, $message, $link]);
    }

    public function listFor(int $userId, int $limit = 30): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM notifications WHERE user_id IS NULL OR user_id = ?
             ORDER BY created_at DESC LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM notifications WHERE (user_id IS NULL OR user_id = ?) AND is_read = 0'
        );
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public function readAll(int $userId): void
    {
        $this->db->prepare(
            'UPDATE notifications SET is_read = 1 WHERE user_id IS NULL OR user_id = ?'
        )->execute([$userId]);
    }

    public function readOne(int $id, int $userId): void
    {
        $this->db->prepare(
            'UPDATE notifications SET is_read = 1 WHERE id = ? AND (user_id IS NULL OR user_id = ?)'
        )->execute([$id, $userId]);
    }
}