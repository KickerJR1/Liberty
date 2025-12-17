<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Models
 * @brief    Model for BaseModel.
 */
namespace App\Models;

use InvalidArgumentException;
use PDO;

abstract class BaseModel
{
    protected PDO $pdo;
    protected string $table;
    protected array $fillable = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM {$this->table}");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $payload = $this->filterData($data);
        if (empty($payload)) {
            throw new InvalidArgumentException('No valid fields provided for insert.');
        }

        $columns = array_keys($payload);
        $placeholders = array_map(fn($c) => ':' . $c, $columns);
        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $this->table,
            implode(',', $columns),
            implode(',', $placeholders)
        );
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($payload);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $payload = $this->filterData($data);
        if (empty($payload)) {
            return false;
        }

        $setParts = [];
        foreach (array_keys($payload) as $column) {
            $setParts[] = "{$column} = :{$column}";
        }

        $payload['id'] = $id;
        $sql = sprintf(
            "UPDATE %s SET %s WHERE id = :id",
            $this->table,
            implode(',', $setParts)
        );
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($payload);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    protected function filterData(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
