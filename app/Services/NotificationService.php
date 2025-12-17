<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for NotificationService.
 */
namespace App\Services;

use PDO;

class NotificationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(int $userId, string $title, string $body = '', ?string $link = null): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO notifications (user_id, title, body, link, is_read, created_at)
            VALUES (:uid, :title, :body, :link, 0, NOW())
        ");
        $stmt->execute([
            'uid' => $userId,
            'title' => $title,
            'body' => $body,
            'link' => $link,
        ]);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
        $stmt->execute(['uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function recent(int $userId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, title, body, link, is_read, created_at
            FROM notifications
            WHERE user_id = :uid
            ORDER BY created_at DESC, id DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function markRead(int $userId, int $notificationId): void
    {
        $stmt = $this->pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $notificationId, 'uid' => $userId]);
    }
}
