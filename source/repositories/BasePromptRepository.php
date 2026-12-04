<?php
/**
 * Base Prompt Repository
 *
 * Handles database operations for the 'base_prompts' table.
 */

require_once dirname(__DIR__) . '/services/Database.php';

class BasePromptRepository {
    /**
     * Retrieve paginated, filtered, and sorted base prompts joined with base_models.
     *
     * @param array $options ['image_number' => string|int, 'base_model_id' => int, 'sort' => string, 'dir' => string, 'page' => int, 'per_page' => int]
     * @return array
     */
    public static function getPaginated(array $options = []): array {
        $imageNumberRaw = trim((string) ($options['image_number'] ?? ''));
        $imageNumber = ($imageNumberRaw !== '' && is_numeric($imageNumberRaw)) ? (int) $imageNumberRaw : null;
        $baseModelId = max(0, (int) ($options['base_model_id'] ?? 0));

        $sortColumns = [
            'id'              => 'bp.id',
            'base_model_name' => 'bm.name',
            'image_number'    => 'bp.image_number',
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

        $emptyResult = [
            'items'         => [],
            'total'         => 0,
            'page'          => 1,
            'per_page'      => $perPage,
            'total_pages'   => 1,
            'sort'          => $sort,
            'dir'           => $dir,
            'image_number'  => $imageNumber !== null ? (string) $imageNumber : '',
            'base_model_id' => $baseModelId,
        ];

        $pdo = Database::getConnection();
        if (!$pdo) {
            return $emptyResult;
        }

        try {
            $conditions = [];
            $params = [];

            if ($imageNumber !== null) {
                $conditions[] = 'bp.`image_number` = :image_number';
                $params[':image_number'] = ['val' => $imageNumber, 'type' => PDO::PARAM_INT];
            }

            if ($baseModelId > 0) {
                $conditions[] = 'bp.`base_model_id` = :base_model_id';
                $params[':base_model_id'] = ['val' => $baseModelId, 'type' => PDO::PARAM_INT];
            }

            $whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';
            $joins = "FROM `base_prompts` bp
                      INNER JOIN `base_models` bm ON bp.`base_model_id` = bm.`id`";

            $countSql = "SELECT COUNT(*) {$joins} {$whereSql}";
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
            $dataSql = "SELECT bp.`id`, bp.`base_model_id`, bp.`image_number`,
                               bm.`name` AS `base_model_name`
                        {$joins}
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

            return array_merge($emptyResult, [
                'items'       => $items,
                'total'       => $total,
                'page'        => $page,
                'total_pages' => $totalPages,
            ]);
        } catch (Throwable $e) {
            error_log("Failed to fetch paginated base prompts: " . $e->getMessage());
            return $emptyResult;
        }
    }

    /**
     * Retrieve all base prompts for a given base_model_id ordered by image_number ascending.
     *
     * @param int $baseModelId
     * @return array
     */
    public static function getByBaseModelId(int $baseModelId): array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return [];
        }

        try {
            $sql = "SELECT `id`, `base_model_id`, `image_number`, `positive`, `negative`
                    FROM `base_prompts`
                    WHERE `base_model_id` = :base_model_id
                    ORDER BY `image_number` ASC, `id` ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['base_model_id' => $baseModelId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log("Failed to fetch base prompts for base_model_id {$baseModelId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find a single base prompt by ID.
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return null;
        }

        try {
            $sql = "SELECT bp.`id`, bp.`base_model_id`, bp.`image_number`, bp.`positive`, bp.`negative`,
                           bm.`name` AS `base_model_name`
                    FROM `base_prompts` bp
                    INNER JOIN `base_models` bm ON bp.`base_model_id` = bm.`id`
                    WHERE bp.`id` = :id
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log("Failed to find base prompt ID {$id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new base prompt record.
     */
    public static function create(array $data): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "INSERT INTO `base_prompts` (`base_model_id`, `image_number`, `positive`, `negative`)
                VALUES (:base_model_id, :image_number, :positive, :negative)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'base_model_id' => (int) $data['base_model_id'],
            'image_number'  => (int) $data['image_number'],
            'positive'      => $data['positive'],
            'negative'      => $data['negative'] !== '' ? $data['negative'] : null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing base prompt record.
     */
    public static function update(int $id, array $data): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "UPDATE `base_prompts`
                SET `base_model_id` = :base_model_id,
                    `image_number` = :image_number,
                    `positive` = :positive,
                    `negative` = :negative
                WHERE `id` = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'id'            => $id,
            'base_model_id' => (int) $data['base_model_id'],
            'image_number'  => (int) $data['image_number'],
            'positive'      => $data['positive'],
            'negative'      => $data['negative'] !== '' ? $data['negative'] : null,
        ]);
    }

    /**
     * Delete a base prompt record by ID.
     */
    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $stmt = $pdo->prepare("DELETE FROM `base_prompts` WHERE `id` = :id");
        return $stmt->execute(['id' => $id]);
    }
}
