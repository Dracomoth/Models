<?php
/**
 * Base Model Repository
 *
 * Handles database operations for the 'base_models' table.
 */

require_once dirname(__DIR__) . '/services/Database.php';

class BaseModelRepository {
    /**
     * Retrieve paginated, filtered, and sorted base models.
     *
     * @param array $options ['search' => string, 'sort' => string, 'dir' => string, 'page' => int, 'per_page' => int]
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int, sort: string, dir: string, search: string}
     */
    public static function getPaginated(array $options = []): array {
        $search = trim((string) ($options['search'] ?? ''));
        $allowedSorts = ['id', 'name', 'external', 'created', 'updated'];
        $requestedSort = (string) ($options['sort'] ?? 'id');
        $sort = in_array($requestedSort, $allowedSorts, true) ? $requestedSort : 'id';
        $dir = strtolower((string) ($options['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) ($options['per_page'] ?? 25);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 25;
        }
        $page = max(1, (int) ($options['page'] ?? 1));

        $pdo = Database::getConnection();
        if (!$pdo) {
            return [
                'items'       => [],
                'total'       => 0,
                'page'        => 1,
                'per_page'    => $perPage,
                'total_pages' => 1,
                'sort'        => $sort,
                'dir'         => $dir,
                'search'      => $search,
            ];
        }

        try {
            $whereSql = '';
            $params = [];
            if ($search !== '') {
                $whereSql = 'WHERE `name` LIKE :search';
                $params[':search'] = '%' . $search . '%';
            }

            $countSql = "SELECT COUNT(*) FROM `base_models` {$whereSql}";
            $countStmt = $pdo->prepare($countSql);
            foreach ($params as $key => $val) {
                $countStmt->bindValue($key, $val, PDO::PARAM_STR);
            }
            $countStmt->execute();
            $total = (int) $countStmt->fetchColumn();

            $totalPages = max(1, (int) ceil($total / $perPage));
            if ($page > $totalPages) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $perPage;

            $orderDirSql = strtoupper($dir);
            $dataSql = "SELECT `id`, `name`, `url`, `external`, `created`, `updated`
                        FROM `base_models`
                        {$whereSql}
                        ORDER BY `{$sort}` {$orderDirSql}
                        LIMIT :limit OFFSET :offset";
            $dataStmt = $pdo->prepare($dataSql);
            foreach ($params as $key => $val) {
                $dataStmt->bindValue($key, $val, PDO::PARAM_STR);
            }
            $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $dataStmt->execute();

            $items = $dataStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return [
                'items'       => $items,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => $totalPages,
                'sort'        => $sort,
                'dir'         => $dir,
                'search'      => $search,
            ];
        } catch (Throwable $e) {
            error_log("Failed to fetch paginated base models: " . $e->getMessage());
            return [
                'items'       => [],
                'total'       => 0,
                'page'        => 1,
                'per_page'    => $perPage,
                'total_pages' => 1,
                'sort'        => $sort,
                'dir'         => $dir,
                'search'      => $search,
            ];
        }
    }

    /**
     * Retrieve base models ordered by name ascending (for dropdowns).
     * By default excludes external base models (external = 0).
     *
     * @param bool $onlyInternal
     * @return array
     */
    public static function getAll(bool $onlyInternal = true): array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return [];
        }

        try {
            $where = $onlyInternal ? 'WHERE `external` = 0' : '';
            $sql = "SELECT id, name, url, external, created, updated
                    FROM `base_models`
                    {$where}
                    ORDER BY name ASC";
            $stmt = $pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log("Failed to fetch base models: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve external base models (external = 1) ordered by name ascending.
     *
     * @return array
     */
    public static function getExternal(): array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return [];
        }

        try {
            $sql = "SELECT id, name, url, external, created, updated
                    FROM `base_models`
                    WHERE `external` = 1
                    ORDER BY name ASC";
            $stmt = $pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log("Failed to fetch external base models: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find a single base model by ID.
     *
     * @param int $id
     * @return array|null
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return null;
        }

        try {
            $sql = "SELECT id, name, url, external, created, updated
                    FROM `base_models`
                    WHERE id = :id
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log("Failed to find base model ID {$id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if a base model name already exists (optionally excluding an ID).
     *
     * @param string $name
     * @param int|null $excludeId
     * @return bool
     */
    public static function nameExists(string $name, ?int $excludeId = null): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return false;
        }

        $sql = "SELECT COUNT(*) FROM `base_models` WHERE name = :name";
        $params = ['name' => $name];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a new base model record.
     *
     * @param array $data ['name' => string, 'url' => string]
     * @return int Inserted ID
     * @throws Exception
     */
    public static function create(array $data): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "INSERT INTO `base_models` (`name`, `url`, `external`)
                VALUES (:name, :url, :external)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'name'     => $data['name'],
            'url'      => $data['url'],
            'external' => !empty($data['external']) ? 1 : 0,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing base model record.
     *
     * @param int $id
     * @param array $data ['name' => string, 'url' => string]
     * @return bool
     * @throws Exception
     */
    public static function update(int $id, array $data): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "UPDATE `base_models`
                SET `name` = :name,
                    `url` = :url,
                    `external` = :external
                WHERE `id` = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'id'       => $id,
            'name'     => $data['name'],
            'url'      => $data['url'],
            'external' => !empty($data['external']) ? 1 : 0,
        ]);
    }

    /**
     * Delete a base model record by ID.
     *
     * @param int $id
     * @return bool
     * @throws Exception
     */
    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "DELETE FROM `base_models` WHERE `id` = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
}
