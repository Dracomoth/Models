<?php
/**
 * Style Repository
 *
 * Handles database operations for the 'styles' table.
 */

require_once dirname(__DIR__) . '/services/Database.php';

class StyleRepository {
    /**
     * Retrieve paginated, filtered, and sorted styles joined with model_types.
     *
     * @param array $options ['search' => string, 'model_type_id' => int, 'sort' => string, 'dir' => string, 'page' => int, 'per_page' => int]
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int, sort: string, dir: string, search: string, model_type_id: int}
     */
    public static function getPaginated(array $options = []): array {
        $search = trim((string) ($options['search'] ?? ''));
        $modelTypeId = max(0, (int) ($options['model_type_id'] ?? 0));

        $sortColumns = [
            'id'              => 's.id',
            'name'            => 's.name',
            'model_type_name' => 'mt.name',
        ];
        $requestedSort = (string) ($options['sort'] ?? 'id');
        $sort = array_key_exists($requestedSort, $sortColumns) ? $requestedSort : 'id';
        $orderExpr = $sortColumns[$sort];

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
                'items'         => [],
                'total'         => 0,
                'page'          => 1,
                'per_page'      => $perPage,
                'total_pages'   => 1,
                'sort'          => $sort,
                'dir'           => $dir,
                'search'        => $search,
                'model_type_id' => $modelTypeId,
            ];
        }

        try {
            $conditions = [];
            $params = [];

            if ($search !== '') {
                $conditions[] = 's.`name` LIKE :search';
                $params[':search'] = ['val' => '%' . $search . '%', 'type' => PDO::PARAM_STR];
            }

            if ($modelTypeId > 0) {
                $conditions[] = 's.`model_type_id` = :model_type_id';
                $params[':model_type_id'] = ['val' => $modelTypeId, 'type' => PDO::PARAM_INT];
            }

            $whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';

            $countSql = "SELECT COUNT(*)
                         FROM `styles` s
                         INNER JOIN `model_types` mt ON s.`model_type_id` = mt.`id`
                         {$whereSql}";
            $countStmt = $pdo->prepare($countSql);
            foreach ($params as $key => $meta) {
                $countStmt->bindValue($key, $meta['val'], $meta['type']);
            }
            $countStmt->execute();
            $total = (int) $countStmt->fetchColumn();

            $totalPages = max(1, (int) ceil($total / $perPage));
            if ($page > $totalPages) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $perPage;

            $orderDirSql = strtoupper($dir);
            $dataSql = "SELECT s.`id`, s.`model_type_id`, s.`name`, mt.`name` AS `model_type_name`
                        FROM `styles` s
                        INNER JOIN `model_types` mt ON s.`model_type_id` = mt.`id`
                        {$whereSql}
                        ORDER BY {$orderExpr} {$orderDirSql}
                        LIMIT :limit OFFSET :offset";
            $dataStmt = $pdo->prepare($dataSql);
            foreach ($params as $key => $meta) {
                $dataStmt->bindValue($key, $meta['val'], $meta['type']);
            }
            $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $dataStmt->execute();

            $items = $dataStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return [
                'items'         => $items,
                'total'         => $total,
                'page'          => $page,
                'per_page'      => $perPage,
                'total_pages'   => $totalPages,
                'sort'          => $sort,
                'dir'           => $dir,
                'search'        => $search,
                'model_type_id' => $modelTypeId,
            ];
        } catch (Throwable $e) {
            error_log("Failed to fetch paginated styles: " . $e->getMessage());
            return [
                'items'         => [],
                'total'         => 0,
                'page'          => 1,
                'per_page'      => $perPage,
                'total_pages'   => 1,
                'sort'          => $sort,
                'dir'           => $dir,
                'search'        => $search,
                'model_type_id' => $modelTypeId,
            ];
        }
    }

    /**
     * Retrieve all styles joined with model_types ordered by name ascending.
     *
     * @return array
     */
    public static function getAll(): array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return [];
        }

        try {
            $sql = "SELECT s.`id`, s.`model_type_id`, s.`name`, mt.`name` AS `model_type_name`
                    FROM `styles` s
                    INNER JOIN `model_types` mt ON s.`model_type_id` = mt.`id`
                    ORDER BY s.`name` ASC";
            $stmt = $pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log("Failed to fetch styles: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find a single style by ID.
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
            $sql = "SELECT s.`id`, s.`model_type_id`, s.`name`, mt.`name` AS `model_type_name`
                    FROM `styles` s
                    INNER JOIN `model_types` mt ON s.`model_type_id` = mt.`id`
                    WHERE s.`id` = :id
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log("Failed to find style ID {$id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if a style name already exists within a given model type.
     *
     * @param string $name
     * @param int $modelTypeId
     * @param int|null $excludeId
     * @return bool
     */
    public static function nameExistsInModelType(string $name, int $modelTypeId, ?int $excludeId = null): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return false;
        }

        $sql = "SELECT COUNT(*) FROM `styles` WHERE `name` = :name AND `model_type_id` = :model_type_id";
        $params = [
            'name'          => $name,
            'model_type_id' => $modelTypeId,
        ];

        if ($excludeId !== null) {
            $sql .= " AND `id` != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a new style record.
     *
     * @param array $data ['model_type_id' => int, 'name' => string]
     * @return int Inserted ID
     * @throws Exception
     */
    public static function create(array $data): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $stmt = $pdo->prepare("INSERT INTO `styles` (`model_type_id`, `name`) VALUES (:model_type_id, :name)");
        $stmt->execute([
            'model_type_id' => (int) $data['model_type_id'],
            'name'          => $data['name'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing style record.
     *
     * @param int $id
     * @param array $data ['model_type_id' => int, 'name' => string]
     * @return bool
     * @throws Exception
     */
    public static function update(int $id, array $data): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $stmt = $pdo->prepare("UPDATE `styles` SET `model_type_id` = :model_type_id, `name` = :name WHERE `id` = :id");
        return $stmt->execute([
            'id'            => $id,
            'model_type_id' => (int) $data['model_type_id'],
            'name'          => $data['name'],
        ]);
    }

    /**
     * Delete a style record by ID.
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

        $stmt = $pdo->prepare("DELETE FROM `styles` WHERE `id` = :id");
        return $stmt->execute(['id' => $id]);
    }
}
