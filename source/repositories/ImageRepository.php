<?php
/**
 * Image Repository
 *
 * Handles database operations for the 'images' table.
 */

require_once dirname(__DIR__) . '/services/Database.php';

class ImageRepository {
    /**
     * Retrieve paginated, filtered, and sorted images joined with lookup tables.
     *
     * @param array $options
     * @return array
     */
    public static function getPaginated(array $options = []): array {
        $baseModelId = max(0, (int) ($options['base_model_id'] ?? 0));
        $modelTypeId = max(0, (int) ($options['model_type_id'] ?? 0));
        $styleId     = max(0, (int) ($options['style_id'] ?? 0));
        $modelId     = max(0, (int) ($options['model_id'] ?? 0));

        $imageNumberRaw = trim((string) ($options['image_number'] ?? ''));
        $imageNumber = ($imageNumberRaw !== '' && is_numeric($imageNumberRaw)) ? (int) $imageNumberRaw : null;

        $sortColumns = [
            'id'              => 'i.id',
            'base_model_name' => 'bm.name',
            'model_type_name' => 'mt.name',
            'style_name'      => 'st.name',
            'model_name'      => 'm.name',
            'image_number'    => 'i.image_number',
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
            'base_model_id' => $baseModelId,
            'model_type_id' => $modelTypeId,
            'style_id'      => $styleId,
            'model_id'      => $modelId,
            'image_number'  => $imageNumber !== null ? (string) $imageNumber : '',
        ];

        $pdo = Database::getConnection();
        if (!$pdo) {
            return $emptyResult;
        }

        try {
            $conditions = [];
            $params = [];

            if ($baseModelId > 0) {
                $conditions[] = 'i.`base_model_id` = :base_model_id';
                $params[':base_model_id'] = ['val' => $baseModelId, 'type' => PDO::PARAM_INT];
            }
            if ($modelTypeId > 0) {
                $conditions[] = 'i.`model_type_id` = :model_type_id';
                $params[':model_type_id'] = ['val' => $modelTypeId, 'type' => PDO::PARAM_INT];
            }
            if ($styleId > 0) {
                $conditions[] = 'i.`style_id` = :style_id';
                $params[':style_id'] = ['val' => $styleId, 'type' => PDO::PARAM_INT];
            }
            if ($modelId > 0) {
                $conditions[] = 'i.`model_id` = :model_id';
                $params[':model_id'] = ['val' => $modelId, 'type' => PDO::PARAM_INT];
            }
            if ($imageNumber !== null) {
                $conditions[] = 'i.`image_number` = :image_number';
                $params[':image_number'] = ['val' => $imageNumber, 'type' => PDO::PARAM_INT];
            }

            $whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';
            $joins = "FROM `images` i
                      INNER JOIN `base_models` bm ON i.`base_model_id` = bm.`id`
                      INNER JOIN `model_types` mt ON i.`model_type_id` = mt.`id`
                      INNER JOIN `styles` st ON i.`style_id` = st.`id`
                      INNER JOIN `models` m ON i.`model_id` = m.`id`";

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
            $dataSql = "SELECT i.`id`,
                               i.`base_model_id`,
                               i.`model_type_id`,
                               i.`style_id`,
                               i.`model_id`,
                               i.`seed`,
                               i.`image_number`,
                               i.`image_guid`,
                               i.`has_image`,
                               bm.`name` AS `base_model_name`,
                               mt.`name` AS `model_type_name`,
                               st.`name` AS `style_name`,
                               m.`name` AS `model_name`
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
            error_log("Failed to fetch paginated images: " . $e->getMessage());
            return $emptyResult;
        }
    }

    /**
     * Count how many image records exist for a given model_id.
     */
    public static function countByModelId(int $modelId): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return 0;
        }

        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `images` WHERE `model_id` = :model_id");
            $stmt->execute(['model_id' => $modelId]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log("Failed to count images for model ID {$modelId}: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Retrieve all images belonging to a given model_id ordered by image_number ascending.
     */
    public static function getByModelId(int $modelId): array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return [];
        }

        try {
            $sql = "SELECT `id`, `image_number`, `image_guid`, `has_image`, `seed`
                    FROM `images`
                    WHERE `model_id` = :model_id
                    ORDER BY `image_number` ASC, `id` ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['model_id' => $modelId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log("Failed to fetch images for model ID {$modelId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Bulk-create empty image records for a model from base_prompts inside a transaction.
     */
    public static function bulkCreateForModel(array $model, array $basePrompts, callable $guidGenerator): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "INSERT INTO `images` (
                    `base_model_id`, `model_type_id`, `style_id`, `model_id`,
                    `positive`, `negative`, `seed`, `image_number`, `image_guid`, `has_image`
                ) VALUES (
                    :base_model_id, :model_type_id, :style_id, :model_id,
                    :positive, :negative, NULL, :image_number, :image_guid, 0
                )";

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare($sql);
            $created = 0;

            foreach ($basePrompts as $bp) {
                $stmt->execute([
                    'base_model_id' => (int) $model['base_model_id'],
                    'model_type_id' => (int) $model['model_type_id'],
                    'style_id'      => (int) $model['style_id'],
                    'model_id'      => (int) $model['id'],
                    'positive'      => ($bp['positive'] ?? '') !== '' ? $bp['positive'] : null,
                    'negative'      => ($bp['negative'] ?? '') !== '' ? $bp['negative'] : null,
                    'image_number'  => (int) $bp['image_number'],
                    'image_guid'    => $guidGenerator(),
                ]);
                $created++;
            }

            $pdo->commit();
            return $created;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new Exception("Failed to generate images: " . $e->getMessage());
        }
    }

    /**
     * Find a single image record by ID.
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return null;
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM `images` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log("Failed to find image ID {$id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new image record.
     */
    public static function create(array $data): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "INSERT INTO `images` (
                    `base_model_id`, `model_type_id`, `style_id`, `model_id`,
                    `positive`, `negative`, `seed`, `image_number`, `image_guid`, `has_image`
                ) VALUES (
                    :base_model_id, :model_type_id, :style_id, :model_id,
                    :positive, :negative, :seed, :image_number, :image_guid, :has_image
                )";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'base_model_id' => (int) $data['base_model_id'],
            'model_type_id' => (int) $data['model_type_id'],
            'style_id'      => (int) $data['style_id'],
            'model_id'      => (int) $data['model_id'],
            'positive'      => $data['positive'] !== '' ? $data['positive'] : null,
            'negative'      => $data['negative'] !== '' ? $data['negative'] : null,
            'seed'          => $data['seed'] !== '' ? $data['seed'] : null,
            'image_number'  => (int) $data['image_number'],
            'image_guid'    => $data['image_guid'],
            'has_image'     => !empty($data['has_image']) ? 1 : 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing image record (never overwrites image_guid).
     */
    public static function update(int $id, array $data): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "UPDATE `images` SET
                    `base_model_id` = :base_model_id,
                    `model_type_id` = :model_type_id,
                    `style_id` = :style_id,
                    `model_id` = :model_id,
                    `positive` = :positive,
                    `negative` = :negative,
                    `seed` = :seed,
                    `image_number` = :image_number,
                    `has_image` = :has_image
                WHERE `id` = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'id'            => $id,
            'base_model_id' => (int) $data['base_model_id'],
            'model_type_id' => (int) $data['model_type_id'],
            'style_id'      => (int) $data['style_id'],
            'model_id'      => (int) $data['model_id'],
            'positive'      => $data['positive'] !== '' ? $data['positive'] : null,
            'negative'      => $data['negative'] !== '' ? $data['negative'] : null,
            'seed'          => $data['seed'] !== '' ? $data['seed'] : null,
            'image_number'  => (int) $data['image_number'],
            'has_image'     => !empty($data['has_image']) ? 1 : 0,
        ]);
    }

    /**
     * Delete an image record by ID.
     */
    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $stmt = $pdo->prepare("DELETE FROM `images` WHERE `id` = :id");
        return $stmt->execute(['id' => $id]);
    }
}
