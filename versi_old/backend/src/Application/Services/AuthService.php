<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;

final class AuthService
{
    public function __construct(private PDO $db) {}

    public function attempt(string $email, string $password): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id,name,email,password_hash,role,is_active FROM users
             WHERE email = ? AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([strtolower(trim($email))]);
        $u = $stmt->fetch();
        if (!$u || !$u['is_active'] || !password_verify($password, $u['password_hash'])) {
            return null;
        }
        unset($u['password_hash']);
        return $u;
    }

    public function changePassword(int $userId, string $old, string $new): bool
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($old, $hash)) return false;
        $newHash = password_hash($new, PASSWORD_BCRYPT);
        $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([$newHash, $userId]);
        return true;
    }
}