<?php
/**
 * External Generation Repository
 *
 * Handles database operations for the 'external_generations' table.
 */

require_once dirname(__DIR__) . '/services/Database.php';

class ExternalGenerationRepository {
    /**
     * Retrieve paginated, filtered, and sorted external generations joined with base_models.
     *
     * @param array $options
     * @return array
     */
    public static function getPaginated(array $options = []): array {
        $search      = trim((string) ($options['search'] ?? ''));
        $baseModelId = max(0, (int) ($options['base_model_id'] ?? 0));

        $sortColumns = [
            'id'              => 'eg.id',
            'base_model_name' => 'bm.name',
            'style'           => 'eg.style',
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
            'search'        => $search,
            'base_model_id' => $baseModelId,
        ];

        $pdo = Database::getConnection();
        if (!$pdo) {
            return $emptyResult;
        }

        try {
            $conditions = [];
            $params = [];

            if ($search !== '') {
                $conditions[] = '(eg.`style` LIKE :search OR eg.`positive_prompt` LIKE :search2)';
                $like = '%' . $search . '%';
                $params[':search']  = ['val' => $like, 'type' => PDO::PARAM_STR];
                $params[':search2'] = ['val' => $like, 'type' => PDO::PARAM_STR];
            }

            if ($baseModelId > 0) {
                $conditions[] = 'eg.`base_model_id` = :base_model_id';
                $params[':base_model_id'] = ['val' => $baseModelId, 'type' => PDO::PARAM_INT];
            }

            $whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';
            $joins = "FROM `external_generations` eg
                      INNER JOIN `base_models` bm ON eg.`base_model_id` = bm.`id`";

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
            $dataSql = "SELECT eg.`id`,
                               eg.`base_model_id`,
                               eg.`style`,
                               eg.`image_guid`,
                               eg.`has_image`,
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
            error_log("Failed to fetch paginated external generations: " . $e->getMessage());
            return $emptyResult;
        }
    }

    /**
     * Find a single external generation record by ID.
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return null;
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM `external_generations` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log("Failed to find external generation ID {$id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new external generation record.
     */
    public static function create(array $data): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "INSERT INTO `external_generations` (
                    `base_model_id`, `style`, `positive_prompt`, `negative_prompt`, `image_guid`, `has_image`
                ) VALUES (
                    :base_model_id, :style, :positive_prompt, :negative_prompt, :image_guid, :has_image
                )";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'base_model_id'   => (int) $data['base_model_id'],
            'style'           => $data['style'] !== '' ? $data['style'] : null,
            'positive_prompt' => $data['positive_prompt'] !== '' ? $data['positive_prompt'] : null,
            'negative_prompt' => $data['negative_prompt'] !== '' ? $data['negative_prompt'] : null,
            'image_guid'      => $data['image_guid'],
            'has_image'       => !empty($data['has_image']) ? 1 : 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing external generation record (never overwrites image_guid).
     */
    public static function update(int $id, array $data): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "UPDATE `external_generations` SET
                    `base_model_id` = :base_model_id,
                    `style` = :style,
                    `positive_prompt` = :positive_prompt,
                    `negative_prompt` = :negative_prompt,
                    `has_image` = :has_image
                WHERE `id` = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'id'              => $id,
            'base_model_id'   => (int) $data['base_model_id'],
            'style'           => $data['style'] !== '' ? $data['style'] : null,
            'positive_prompt' => $data['positive_prompt'] !== '' ? $data['positive_prompt'] : null,
            'negative_prompt' => $data['negative_prompt'] !== '' ? $data['negative_prompt'] : null,
            'has_image'       => !empty($data['has_image']) ? 1 : 0,
        ]);
    }

    /**
     * Delete an external generation record by ID.
     */
    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $stmt = $pdo->prepare("DELETE FROM `external_generations` WHERE `id` = :id");
        return $stmt->execute(['id' => $id]);
    }
}
