<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for MissionaryService.
 */
namespace App\Services;

use App\Core\Auth;
use DateTimeImmutable;
use PDO;

class MissionaryService
{
    private PDO $pdo;
    private Auth $auth;

    public function __construct(PDO $pdo, Auth $auth)
    {
        $this->pdo = $pdo;
        $this->auth = $auth;
    }

    public function all(bool $onlyActive = true): array
    {
        $sql = "
            SELECT m.*,
                   c.country AS country_label,
                   c.image AS country_image,
                   c.continent AS country_continent,
                   c.map AS country_map
            FROM missionaries m
            LEFT JOIN countries c ON c.country COLLATE utf8mb4_unicode_ci = m.country COLLATE utf8mb4_unicode_ci
            WHERE m.deleted_at IS NULL";
        if ($onlyActive) {
            $sql .= " AND m.is_active = 1";
        }
        $sql .= " ORDER BY m.country ASC, m.name ASC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT m.*,
                   c.country AS country_label,
                   c.image AS country_image,
                   c.continent AS country_continent,
                   c.map AS country_map
            FROM missionaries m
            LEFT JOIN countries c ON c.country COLLATE utf8mb4_unicode_ci = m.country COLLATE utf8mb4_unicode_ci
            WHERE m.id = :id AND m.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $payload): int
    {
        $data = $this->validate($payload);
        $stmt = $this->pdo->prepare("
            INSERT INTO missionaries (name, family, email, phone, sending_church, country, field, first_supported_at, bio, is_active, created_by, updated_by)
            VALUES (:name, :family, :email, :phone, :sending_church, :country, :field, :first_supported_at, :bio, :is_active, :user, :user)
        ");
        $stmt->execute([
            'name' => $data['name'],
            'family' => $data['family'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'sending_church' => $data['sending_church'],
            'country' => $data['country'],
            'field' => $data['field'],
            'first_supported_at' => $data['first_supported_at'],
            'bio' => $data['bio'],
            'is_active' => $data['is_active'],
            'user' => $this->currentUserId(),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $payload): void
    {
        $existing = $this->find($id);
        if (!$existing) {
            throw new \RuntimeException('Missionary not found.');
        }
        $data = $this->validate($payload);
        $stmt = $this->pdo->prepare("
            UPDATE missionaries
            SET name = :name,
                family = :family,
                email = :email,
                phone = :phone,
                sending_church = :sending_church,
                country = :country,
                field = :field,
                first_supported_at = :first_supported_at,
                bio = :bio,
                is_active = :is_active,
                updated_by = :user
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'name' => $data['name'],
            'family' => $data['family'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'sending_church' => $data['sending_church'],
            'country' => $data['country'],
            'field' => $data['field'],
            'first_supported_at' => $data['first_supported_at'],
            'bio' => $data['bio'],
            'is_active' => $data['is_active'],
            'user' => $this->currentUserId(),
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare("UPDATE missionaries SET deleted_at = NOW(), is_active = 0 WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    private function validate(array $payload): array
    {
        $name = trim($payload['name'] ?? '');
        $family = trim($payload['family'] ?? '');
        $email = trim($payload['email'] ?? '');
        $phone = trim($payload['phone'] ?? '');
        $sendingChurch = trim($payload['sending_church'] ?? '');
        $country = trim($payload['country'] ?? '');
        $field = trim($payload['field'] ?? '');
        $bio = trim($payload['bio'] ?? '');
        $isActive = !empty($payload['is_active']) ? 1 : 0;

        if ($country === '') {
            throw new \InvalidArgumentException('Country is required.');
        }

        $firstSupported = null;
        if (!empty($payload['first_supported_at'])) {
            try {
                $firstSupported = (new DateTimeImmutable($payload['first_supported_at']))->format('Y-m-d');
            } catch (\Throwable $e) {
                throw new \InvalidArgumentException('Invalid first supported date.');
            }
        }

        return [
            'name' => $name ?: null,
            'family' => $family ?: null,
            'email' => $email !== '' ? $this->sanitizeEmail($email) : null,
            'phone' => $phone !== '' ? $phone : null,
            'sending_church' => $sendingChurch !== '' ? $sendingChurch : null,
            'country' => $country,
            'field' => $field ?: null,
            'first_supported_at' => $firstSupported,
            'bio' => $bio ?: null,
            'is_active' => $isActive,
        ];
    }

    private function sanitizeEmail(string $email): string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email address.');
        }
        return strtolower($email);
    }

    private function currentUserId(): ?int
    {
        return $this->auth->currentUser()['id'] ?? null;
    }
}
