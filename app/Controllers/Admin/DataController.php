<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers\Admin;

use App\Core\App;
use App\Core\Config;
use Exception;
use PDO;

/**
 * Controller for DataController.
 */
class DataController extends BaseController
{
    private PDO $pdo;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
    }

    /**
     * Handle index.
     * @param string $resource
     * @return void
     */
    public function index(string $resource): void
    {
        $definition = $this->definition($resource);
        $this->enforcePermission($resource, $definition);

        $query = $this->request->query();
        $page = max(1, (int)($query['page'] ?? 1));
        $perPage = $this->resolvePerPage($definition, $query['per_page'] ?? null);
        [$conditions, $params] = $this->buildFilters($definition, $query);
        [$sortColumn, $sortDirection] = $this->resolveSort($definition, $query['sort'] ?? null, $query['direction'] ?? null);

        $select = $this->selectColumns($definition);
        $table = $this->quoteIdentifier($definition['table']);

        $sql = "SELECT {$select} FROM {$table}";
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= sprintf(' ORDER BY %s %s', $this->quoteIdentifier($sortColumn), $sortDirection);
        $sql .= ' LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countSql = "SELECT COUNT(*) FROM {$table}";
        if ($conditions) {
            $countSql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $this->json([
            'data' => $rows,
            'meta' => [
                'resource' => $resource,
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int)max(1, ceil($total / $perPage)),
                'sort' => [
                    'column' => $sortColumn,
                    'direction' => $sortDirection,
                ],
            ],
        ]);
    }

    /**
     * Handle show.
     * @param string $resource
     * @param mixed $id
     * @return void
     */
    public function show(string $resource, $id): void
    {
        $definition = $this->definition($resource);
        $this->enforcePermission($resource, $definition);
        $record = $this->findRecord($definition, $id);
        if (!$record) {
            $this->json(['error' => 'Record not found.'], 404);
            return;
        }

        $this->json(['data' => $record]);
    }

    /**
     * Handle store.
     * @param string $resource
     * @return void
     */
    public function store(string $resource): void
    {
        $definition = $this->definition($resource);
        $this->enforcePermission($resource, $definition);

        [$payload, $payloadError] = $this->payload();
        if ($payloadError) {
            $this->json(['error' => $payloadError], 400);
            return;
        }

        [$data, $errors] = $this->validatePayload($definition, $payload, false);
        if ($errors) {
            $this->json(['errors' => $errors], 422);
            return;
        }
        if (empty($data)) {
            $this->json(['error' => 'No writable fields were provided.'], 400);
            return;
        }

        $columns = array_keys($data);
        $placeholders = array_map(fn ($column) => ':' . $column, $columns);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quoteIdentifier($definition['table']),
            implode(', ', array_map([$this, 'quoteIdentifier'], $columns)),
            implode(', ', $placeholders)
        );

        $stmt = $this->pdo->prepare($sql);
        foreach ($data as $column => $value) {
            $stmt->bindValue(':' . $column, $value);
        }
        $stmt->execute();

        $primaryKey = $definition['primary_key'];
        $primaryValue = $data[$primaryKey] ?? $this->pdo->lastInsertId();
        $record = $this->findRecord($definition, $primaryValue);

        $this->logger->log(
            $this->currentUsername(),
            sprintf('Created %s record [%s=%s]', $definition['label'], $primaryKey, $primaryValue)
        );

        $this->json(['data' => $record], 201);
    }

    /**
     * Handle update.
     * @param string $resource
     * @param mixed $id
     * @return void
     */
    public function update(string $resource, $id): void
    {
        $definition = $this->definition($resource);
        $this->enforcePermission($resource, $definition);

        $record = $this->findRecord($definition, $id);
        if (!$record) {
            $this->json(['error' => 'Record not found.'], 404);
            return;
        }

        [$payload, $payloadError] = $this->payload();
        if ($payloadError) {
            $this->json(['error' => $payloadError], 400);
            return;
        }

        [$data, $errors] = $this->validatePayload($definition, $payload, true);
        if ($errors) {
            $this->json(['errors' => $errors], 422);
            return;
        }
        if (empty($data)) {
            $this->json(['error' => 'No writable fields were provided.'], 400);
            return;
        }

        $assignments = [];
        foreach (array_keys($data) as $column) {
            $assignments[] = sprintf('%s = :%s', $this->quoteIdentifier($column), $column);
        }

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s = :__pk LIMIT 1',
            $this->quoteIdentifier($definition['table']),
            implode(', ', $assignments),
            $this->quoteIdentifier($definition['primary_key'])
        );

        $stmt = $this->pdo->prepare($sql);
        foreach ($data as $column => $value) {
            $stmt->bindValue(':' . $column, $value);
        }
        $stmt->bindValue(':__pk', $this->castPrimaryKey($definition, $id));
        $stmt->execute();

        $updated = $this->findRecord($definition, $id);
        $this->logger->log(
            $this->currentUsername(),
            sprintf('Updated %s record [%s=%s]', $definition['label'], $definition['primary_key'], $id)
        );

        $this->json(['data' => $updated]);
    }

    /**
     * Handle destroy.
     * @param string $resource
     * @param mixed $id
     * @return void
     */
    public function destroy(string $resource, $id): void
    {
        $definition = $this->definition($resource);
        $this->enforcePermission($resource, $definition);

        if (!$definition['allow_delete']) {
            $this->json(['error' => 'Deletion is not allowed for this resource.'], 405);
            return;
        }

        $record = $this->findRecord($definition, $id);
        if (!$record) {
            $this->json(['error' => 'Record not found.'], 404);
            return;
        }

        $sql = sprintf(
            'DELETE FROM %s WHERE %s = :__pk LIMIT 1',
            $this->quoteIdentifier($definition['table']),
            $this->quoteIdentifier($definition['primary_key'])
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':__pk', $this->castPrimaryKey($definition, $id));
        $stmt->execute();

        $this->logger->log(
            $this->currentUsername(),
            sprintf('Deleted %s record [%s=%s]', $definition['label'], $definition['primary_key'], $id)
        );

        $this->json(['status' => 'deleted']);
    }

    private function definition(string $resource): array
    {
        $definitions = Config::get('crud.resources', []);
        if (!isset($definitions[$resource])) {
            $this->json(['error' => 'Unknown data resource.'], 404);
            exit;
        }

        $definition = $definitions[$resource];
        $definition['table'] = $definition['table'] ?? null;
        $definition['primary_key'] = $definition['primary_key'] ?? 'id';
        $definition['permission'] = $definition['permission'] ?? 'admin/data/' . $resource;
        $definition['label'] = $definition['label'] ?? ucfirst(str_replace('_', ' ', $resource));
        $definition['per_page'] = max(1, (int)($definition['per_page'] ?? 25));
        $definition['default_sort'] = $definition['default_sort'] ?? [
            'column' => $definition['primary_key'],
            'direction' => 'desc',
        ];
        $definition['allow_delete'] = $definition['allow_delete'] ?? true;

        if (!$definition['table'] || empty($definition['columns']) || !is_array($definition['columns'])) {
            throw new Exception('Invalid CRUD definition for resource: ' . $resource);
        }

        if (!isset($definition['columns'][$definition['primary_key']])) {
            $definition['columns'][$definition['primary_key']] = [
                'type' => 'int',
                'writable' => false,
                'required' => false,
                'nullable' => false,
            ];
        }

        foreach ($definition['columns'] as $column => &$columnDefinition) {
            $columnDefinition['type'] = $columnDefinition['type'] ?? 'string';
            $columnDefinition['required'] = (bool)($columnDefinition['required'] ?? false);
            $columnDefinition['nullable'] = (bool)($columnDefinition['nullable'] ?? false);
            $columnDefinition['writable'] = (bool)($columnDefinition['writable'] ?? ($column !== $definition['primary_key']));
            $columnDefinition['searchable'] = (bool)($columnDefinition['searchable'] ?? false);
        }
        unset($columnDefinition);

        return $definition;
    }

    private function enforcePermission(string $resource, array $definition): void
    {
        $this->requirePermission($definition['permission']);
    }

    private function resolvePerPage(array $definition, $requested): int
    {
        $perPage = $definition['per_page'];
        if ($requested !== null) {
            $perPage = (int)$requested;
        }
        $perPage = max(1, min(200, $perPage));
        return $perPage;
    }

    private function buildFilters(array $definition, array $query): array
    {
        $conditions = [];
        $params = [];
        $index = 0;

        foreach ($definition['columns'] as $column => $rules) {
            if (!array_key_exists($column, $query) || $query[$column] === '') {
                continue;
            }

            $placeholder = ':f_' . $index++;
            $conditions[] = sprintf('%s = %s', $this->quoteIdentifier($column), $placeholder);
            $params[$placeholder] = $this->castFilterValue($rules['type'], $query[$column]);
        }

        if (!empty($query['q'])) {
            $searchableColumns = [];
            foreach ($definition['columns'] as $column => $rules) {
                if (!empty($rules['searchable'])) {
                    $searchableColumns[] = $column;
                }
            }

            if ($searchableColumns) {
                $placeholder = ':search';
                $likes = array_map(
                    fn ($column) => sprintf('%s LIKE %s', $this->quoteIdentifier($column), $placeholder),
                    $searchableColumns
                );
                $conditions[] = '(' . implode(' OR ', $likes) . ')';
                $params[$placeholder] = '%' . $query['q'] . '%';
            }
        }

        return [$conditions, $params];
    }

    private function resolveSort(array $definition, ?string $column, ?string $direction): array
    {
        $defaultColumn = $definition['default_sort']['column'] ?? $definition['primary_key'];
        $defaultDirection = strtoupper($definition['default_sort']['direction'] ?? 'DESC');

        $column = $column ?: $defaultColumn;
        if (!array_key_exists($column, $definition['columns'])) {
            $column = $defaultColumn;
        }

        $direction = strtoupper($direction ?: $defaultDirection);
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            $direction = $defaultDirection;
        }

        return [$column, $direction];
    }

    private function selectColumns(array $definition): string
    {
        $columns = array_keys($definition['columns']);
        $quoted = array_map([$this, 'quoteIdentifier'], $columns);
        return implode(', ', $quoted);
    }

    private function findRecord(array $definition, $id): ?array
    {
        $table = $this->quoteIdentifier($definition['table']);
        $primaryKey = $this->quoteIdentifier($definition['primary_key']);
        $sql = sprintf('SELECT %s FROM %s WHERE %s = :id LIMIT 1', $this->selectColumns($definition), $table, $primaryKey);

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $this->castPrimaryKey($definition, $id));
        $stmt->execute();
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        return $record ?: null;
    }

    private function payload(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $raw = $this->request->rawBody();
            if ($raw === '') {
                return [[], null];
            }

            $decoded = json_decode($raw, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [null, 'Invalid JSON payload.'];
            }

            return [is_array($decoded) ? $decoded : [], null];
        }

        $body = $this->request->input();
        if (!empty($body)) {
            return [$body, null];
        }

        $raw = $this->request->rawBody();
        if ($raw !== '') {
            parse_str($raw, $form);
            return [$form ?: [], null];
        }

        return [[], null];
    }

    private function validatePayload(array $definition, array $payload, bool $partial): array
    {
        $data = [];
        $errors = [];

        foreach ($definition['columns'] as $column => $rules) {
            $isProvided = array_key_exists($column, $payload);
            $value = $isProvided ? $payload[$column] : null;
            $writable = (bool)($rules['writable'] ?? true);
            $hasDefault = array_key_exists('default', $rules);

            if (!$isProvided) {
                if (!$partial) {
                    if (!empty($rules['required']) && !$hasDefault && !$rules['nullable']) {
                        $errors[$column][] = 'This field is required.';
                    } elseif ($hasDefault) {
                        $data[$column] = $rules['default'];
                    }
                }
                continue;
            }

            if (!$writable) {
                $errors[$column][] = 'This field is read-only.';
                continue;
            }

            if ($value === '' || $value === null) {
                if ($rules['nullable']) {
                    $data[$column] = null;
                } else {
                    $errors[$column][] = 'A value is required.';
                }
                continue;
            }

            $normalized = $this->normalizeValue($column, $value, $rules, $errors);
            if ($normalized instanceof ValidationFailure) {
                continue;
            }

            $data[$column] = $normalized;
        }

        return [$data, $errors];
    }

    private function normalizeValue(string $column, $value, array $rules, array &$errors)
    {
        $type = strtolower($rules['type'] ?? 'string');
        $normalized = null;

        switch ($type) {
            case 'int':
            case 'integer':
                if (!is_numeric($value)) {
                    $errors[$column][] = 'Must be a numeric value.';
                    return new ValidationFailure();
                }
                $normalized = (int)$value;
                break;
            case 'float':
            case 'double':
            case 'decimal':
                if (!is_numeric($value)) {
                    $errors[$column][] = 'Must be a numeric value.';
                    return new ValidationFailure();
                }
                $normalized = (float)$value;
                break;
            case 'bool':
            case 'boolean':
                $normalized = $this->toBool($value);
                break;
            case 'datetime':
                $timestamp = strtotime((string)$value);
                if ($timestamp === false) {
                    $errors[$column][] = 'Invalid date/time value.';
                    return new ValidationFailure();
                }
                $normalized = date('Y-m-d H:i:s', $timestamp);
                break;
            default:
                $normalized = trim((string)$value);
                if (isset($rules['max']) && strlen($normalized) > (int)$rules['max']) {
                    $errors[$column][] = 'Value exceeds maximum length of ' . (int)$rules['max'] . '.';
                    return new ValidationFailure();
                }
                break;
        }

        if (!empty($rules['enum']) && is_array($rules['enum'])) {
            if (!in_array($normalized, $rules['enum'], true)) {
                $errors[$column][] = 'Value is not allowed.';
                return new ValidationFailure();
            }
        }

        return $normalized;
    }

    private function castFilterValue(string $type, $value)
    {
        switch (strtolower($type)) {
            case 'int':
            case 'integer':
                return (int)$value;
            case 'float':
            case 'double':
            case 'decimal':
                return (float)$value;
            case 'bool':
            case 'boolean':
                return $this->toBool($value);
            default:
                return $value;
        }
    }

    private function castPrimaryKey(array $definition, $value)
    {
        $primary = $definition['columns'][$definition['primary_key']] ?? ['type' => 'int'];
        return $this->castFilterValue($primary['type'] ?? 'int', $value);
    }

    private function quoteIdentifier(string $identifier): string
    {
        $escaped = str_replace('`', '``', $identifier);
        return '`' . $escaped . '`';
    }

    private function toBool($value): int
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        $truthy = ['1', 1, 'true', 'on', 'yes'];
        return in_array($value, $truthy, true) ? 1 : 0;
    }

    private function currentUsername(): string
    {
        $user = $this->app->auth()->currentUser();
        return $user['username'] ?? 'system';
    }
}

/**
 * Controller for ValidationFailure.
 */
class ValidationFailure
{
}
