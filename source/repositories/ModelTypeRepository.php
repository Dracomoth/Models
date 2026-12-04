<?php
/**
 * Model Type Repository
 *
 * Handles database operations for the 'model_types' table.
 */

require_once dirname(__DIR__) . '/services/Database.php';

class ModelTypeRepository {
    /**
     * Retrieve paginated, filtered, and sorted model types.
     *
     * @param array $options ['search' => string, 'sort' => string, 'dir' => string, 'page' => int, 'per_page' => int]
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int, sort: string, dir: string, search: string}
     */
    public static function getPaginated(array $options = []): array {
        $search = trim((string) ($options['search'] ?? ''));
        $allowedSorts = ['id', 'name'];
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

            $countSql = "SELECT COUNT(*) FROM `model_types` {$whereSql}";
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
            $dataSql = "SELECT `id`, `name`
                        FROM `model_types`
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
            error_log("Failed to fetch paginated model types: " . $e->getMessage());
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
     * Retrieve all model types ordered by name ascending.
     *
     * @return array
     */
    public static function getAll(): array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return [];
        }

        try {
            $stmt = $pdo->query("SELECT `id`, `name` FROM `model_types` ORDER BY `name` ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log("Failed to fetch model types: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find a single model type by ID.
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
            $stmt = $pdo->prepare("SELECT `id`, `name` FROM `model_types` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log("Failed to find model type ID {$id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if a model type name already exists (optionally excluding an ID).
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

        $sql = "SELECT COUNT(*) FROM `model_types` WHERE `name` = :name";
        $params = ['name' => $name];

        if ($excludeId !== null) {
            $sql .= " AND `id` != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a new model type record.
     *
     * @param string $name
     * @return int Inserted ID
     * @throws Exception
     */
    public static function create(string $name): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $stmt = $pdo->prepare("INSERT INTO `model_types` (`name`) VALUES (:name)");
        $stmt->execute(['name' => $name]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing model type record.
     *
     * @param int $id
     * @param string $name
     * @return bool
     * @throws Exception
     */
    public static function update(int $id, string $name): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $stmt = $pdo->prepare("UPDATE `model_types` SET `name` = :name WHERE `id` = :id");
        return $stmt->execute([
            'id'   => $id,
            'name' => $name,
        ]);
    }

    /**
     * Delete a model type record by ID.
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

        $stmt = $pdo->prepare("DELETE FROM `model_types` WHERE `id` = :id");
        return $stmt->execute(['id' => $id]);
    }
}
