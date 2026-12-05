<?php
/**
 * Model Repository
 *
 * Handles database operations for the 'models' table.
 */

require_once dirname(__DIR__) . '/services/Database.php';

class ModelRepository {
    public const SCORE_FIELDS = [
        'score_human_mid_shot',
        'score_human_portrait_shot',
        'score_human_full_shot',
        'score_human_fantasy',
        'score_object_small',
        'score_object_big',
        'score_object_detail',
        'score_scene_fantasy',
        'score_scene_city',
        'score_scene_natural',
        'score_backgrounds',
        'score_text_interpretation',
    ];

    /**
     * Generate a UUID v4 string for image_guid.
     */
    public static function generateGuid(): string {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Retrieve paginated, filtered, and sorted models joined with lookup tables.
     *
     * @param array $options
     * @return array
     */
    public static function getPaginated(array $options = []): array {
        $search      = trim((string) ($options['search'] ?? ''));
        $baseModelId = max(0, (int) ($options['base_model_id'] ?? 0));
        $modelTypeId = max(0, (int) ($options['model_type_id'] ?? 0));
        $styleId     = max(0, (int) ($options['style_id'] ?? 0));
        $favorite    = (string) ($options['favorite'] ?? '');
        if (!in_array($favorite, ['', '0', '1'], true)) {
            $favorite = '';
        }

        $sortColumns = [
            'id'              => 'm.id',
            'name'            => 'm.name',
            'base_model_name' => 'bm.name',
            'model_type_name' => 'mt.name',
            'style_name'      => 'st.name',
            'favorite'        => 'm.favorite',
            'samples'         => 'COALESCE(img_stats.`generated_images`, 0)',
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
            'model_type_id' => $modelTypeId,
            'style_id'      => $styleId,
            'favorite'      => $favorite,
        ];

        $pdo = Database::getConnection();
        if (!$pdo) {
            return $emptyResult;
        }

        try {
            $conditions = [];
            $params = [];

            if ($search !== '') {
                $conditions[] = 'm.`name` LIKE :search';
                $params[':search'] = ['val' => '%' . $search . '%', 'type' => PDO::PARAM_STR];
            }
            if ($baseModelId > 0) {
                $conditions[] = 'm.`base_model_id` = :base_model_id';
                $params[':base_model_id'] = ['val' => $baseModelId, 'type' => PDO::PARAM_INT];
            }
            if ($modelTypeId > 0) {
                $conditions[] = 'm.`model_type_id` = :model_type_id';
                $params[':model_type_id'] = ['val' => $modelTypeId, 'type' => PDO::PARAM_INT];
            }
            if ($styleId > 0) {
                $conditions[] = 'm.`style_id` = :style_id';
                $params[':style_id'] = ['val' => $styleId, 'type' => PDO::PARAM_INT];
            }
            if ($favorite !== '') {
                $conditions[] = 'm.`favorite` = :favorite';
                $params[':favorite'] = ['val' => (int) $favorite, 'type' => PDO::PARAM_INT];
            }

            $whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';

            $joins = "FROM `models` m
                      INNER JOIN `base_models` bm ON m.`base_model_id` = bm.`id`
                      INNER JOIN `model_types` mt ON m.`model_type_id` = mt.`id`
                      INNER JOIN `styles` st ON m.`style_id` = st.`id`";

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
            $dataSql = "SELECT m.`id`,
                               m.`base_model_id`,
                               m.`model_type_id`,
                               m.`style_id`,
                               m.`name`,
                               m.`favorite`,
                               m.`image_guid`,
                               bm.`name` AS `base_model_name`,
                               mt.`name` AS `model_type_name`,
                               st.`name` AS `style_name`,
                               COALESCE(img_stats.`total_images`, 0) AS `total_images_count`,
                               COALESCE(img_stats.`generated_images`, 0) AS `generated_images_count`
                        {$joins}
                        LEFT JOIN (
                            SELECT `model_id`,
                                   COUNT(*) AS `total_images`,
                                   SUM(CASE WHEN `has_image` = 1 THEN 1 ELSE 0 END) AS `generated_images`
                            FROM `images`
                            GROUP BY `model_id`
                        ) img_stats ON img_stats.`model_id` = m.`id`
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
            error_log("Failed to fetch paginated models: " . $e->getMessage());
            return $emptyResult;
        }
    }

    /**
     * Retrieve all models with their foreign key IDs ordered by name ascending (for dropdowns).
     *
     * @return array
     */
    public static function getAll(): array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return [];
        }

        try {
            $sql = "SELECT `id`, `name`, `base_model_id`, `model_type_id`, `style_id`
                    FROM `models`
                    ORDER BY `name` ASC";
            $stmt = $pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log("Failed to fetch all models: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve paginated models for the Model Collection portal (supports letter picker, filters, avg score, and sorting).
     */
    public static function getCollectionPaginated(array $options = []): array {
        $search      = trim((string) ($options['search'] ?? ''));
        $baseModelId = max(0, (int) ($options['base_model_id'] ?? 0));
        $modelTypeId = max(0, (int) ($options['model_type_id'] ?? 0));
        $styleId     = max(0, (int) ($options['style_id'] ?? 0));
        $favorite    = (string) ($options['favorite'] ?? '');
        if (!in_array($favorite, ['', '0', '1'], true)) {
            $favorite = '';
        }

        $letter = strtoupper(trim((string) ($options['letter'] ?? 'ALL')));
        if ($letter !== 'ALL' && $letter !== '#' && !preg_match('/^[A-Z]$/', $letter)) {
            $letter = 'ALL';
        }

        $sort = (string) ($options['sort'] ?? 'name');
        if (!in_array($sort, ['name', 'avg_score'], true)) {
            $sort = 'name';
        }
        $dir = strtolower((string) ($options['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        $allowedPerPage = [12, 24, 48, 96];
        $perPage = (int) ($options['per_page'] ?? 24);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 24;
        }
        $page = max(1, (int) ($options['page'] ?? 1));

        $emptyResult = [
            'items'         => [],
            'total'         => 0,
            'grand_total'   => 0,
            'page'          => 1,
            'per_page'      => $perPage,
            'total_pages'   => 1,
            'sort'          => $sort,
            'dir'           => $dir,
            'search'        => $search,
            'base_model_id' => $baseModelId,
            'model_type_id' => $modelTypeId,
            'style_id'      => $styleId,
            'favorite'      => $favorite,
            'letter'        => $letter,
        ];

        $pdo = Database::getConnection();
        if (!$pdo) {
            return $emptyResult;
        }

        try {
            $grandTotal = (int) $pdo->query("SELECT COUNT(*) FROM `models`")->fetchColumn();

            $conditions = [];
            $params = [];

            if ($search !== '') {
                $conditions[] = '(m.`name` LIKE :search OR m.`tags` LIKE :search2 OR m.`comments` LIKE :search3)';
                $like = '%' . $search . '%';
                $params[':search']  = ['val' => $like, 'type' => PDO::PARAM_STR];
                $params[':search2'] = ['val' => $like, 'type' => PDO::PARAM_STR];
                $params[':search3'] = ['val' => $like, 'type' => PDO::PARAM_STR];
            }
            if ($baseModelId > 0) {
                $conditions[] = 'm.`base_model_id` = :base_model_id';
                $params[':base_model_id'] = ['val' => $baseModelId, 'type' => PDO::PARAM_INT];
            }
            if ($modelTypeId > 0) {
                $conditions[] = 'm.`model_type_id` = :model_type_id';
                $params[':model_type_id'] = ['val' => $modelTypeId, 'type' => PDO::PARAM_INT];
            }
            if ($styleId > 0) {
                $conditions[] = 'm.`style_id` = :style_id';
                $params[':style_id'] = ['val' => $styleId, 'type' => PDO::PARAM_INT];
            }
            if ($favorite !== '') {
                $conditions[] = 'm.`favorite` = :favorite';
                $params[':favorite'] = ['val' => (int) $favorite, 'type' => PDO::PARAM_INT];
            }
            if ($letter === '#') {
                $conditions[] = "m.`name` REGEXP '^[^A-Za-z]'";
            } elseif ($letter !== 'ALL') {
                $conditions[] = 'm.`name` LIKE :letter_prefix';
                $params[':letter_prefix'] = ['val' => $letter . '%', 'type' => PDO::PARAM_STR];
            }

            $whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';
            $joins = "FROM `models` m
                      INNER JOIN `base_models` bm ON m.`base_model_id` = bm.`id`
                      INNER JOIN `model_types` mt ON m.`model_type_id` = mt.`id`
                      INNER JOIN `styles` st ON m.`style_id` = st.`id`";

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

            $avgExpr = "(
                (
                    COALESCE(m.`score_human_mid_shot`, 0) +
                    COALESCE(m.`score_human_portrait_shot`, 0) +
                    COALESCE(m.`score_human_full_shot`, 0) +
                    COALESCE(m.`score_human_fantasy`, 0) +
                    COALESCE(m.`score_object_small`, 0) +
                    COALESCE(m.`score_object_big`, 0) +
                    COALESCE(m.`score_object_detail`, 0) +
                    COALESCE(m.`score_scene_fantasy`, 0) +
                    COALESCE(m.`score_scene_city`, 0) +
                    COALESCE(m.`score_scene_natural`, 0) +
                    COALESCE(m.`score_backgrounds`, 0) +
                    COALESCE(m.`score_text_interpretation`, 0)
                ) / NULLIF((
                    (m.`score_human_mid_shot` IS NOT NULL) +
                    (m.`score_human_portrait_shot` IS NOT NULL) +
                    (m.`score_human_full_shot` IS NOT NULL) +
                    (m.`score_human_fantasy` IS NOT NULL) +
                    (m.`score_object_small` IS NOT NULL) +
                    (m.`score_object_big` IS NOT NULL) +
                    (m.`score_object_detail` IS NOT NULL) +
                    (m.`score_scene_fantasy` IS NOT NULL) +
                    (m.`score_scene_city` IS NOT NULL) +
                    (m.`score_scene_natural` IS NOT NULL) +
                    (m.`score_backgrounds` IS NOT NULL) +
                    (m.`score_text_interpretation` IS NOT NULL)
                ), 0)
            )";

            $orderDirSql = strtoupper($dir);
            $orderSql = $sort === 'avg_score'
                ? "COALESCE({$avgExpr}, -1) {$orderDirSql}, m.`name` ASC"
                : "m.`name` {$orderDirSql}, m.`id` ASC";

            $dataSql = "SELECT m.`id`,
                               m.`name`,
                               m.`favorite`,
                               m.`image_guid`,
                               bm.`name` AS `base_model_name`,
                               mt.`name` AS `model_type_name`,
                               st.`name` AS `style_name`,
                               ROUND({$avgExpr}, 2) AS `avg_score`
                        {$joins}
                        {$whereSql}
                        ORDER BY {$orderSql}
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
                'grand_total' => $grandTotal,
                'page'        => $page,
                'total_pages' => $totalPages,
            ]);
        } catch (Throwable $e) {
            error_log("Failed to fetch model collection: " . $e->getMessage());
            return $emptyResult;
        }
    }

    /**
     * Find a single model by ID with lookup names for detail view.
     */
    public static function findDetailById(int $id): ?array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return null;
        }

        try {
            $sql = "SELECT m.*,
                           bm.`name` AS `base_model_name`,
                           mt.`name` AS `model_type_name`,
                           st.`name` AS `style_name`
                    FROM `models` m
                    INNER JOIN `base_models` bm ON m.`base_model_id` = bm.`id`
                    INNER JOIN `model_types` mt ON m.`model_type_id` = mt.`id`
                    INNER JOIN `styles` st ON m.`style_id` = st.`id`
                    WHERE m.`id` = :id
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log("Failed to find model detail ID {$id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Find a single model by ID.
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        if (!$pdo) {
            return null;
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM `models` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log("Failed to find model ID {$id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new model record.
     */
    public static function create(array $data): int {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "INSERT INTO `models` (
                    `base_model_id`, `model_type_id`, `style_id`,
                    `name`, `url`, `comments`, `tags`,
                    `score_human_mid_shot`, `score_human_portrait_shot`, `score_human_full_shot`, `score_human_fantasy`,
                    `score_object_small`, `score_object_big`, `score_object_detail`,
                    `score_scene_fantasy`, `score_scene_city`, `score_scene_natural`,
                    `score_backgrounds`, `score_text_interpretation`,
                    `favorite`, `image_guid`
                ) VALUES (
                    :base_model_id, :model_type_id, :style_id,
                    :name, :url, :comments, :tags,
                    :score_human_mid_shot, :score_human_portrait_shot, :score_human_full_shot, :score_human_fantasy,
                    :score_object_small, :score_object_big, :score_object_detail,
                    :score_scene_fantasy, :score_scene_city, :score_scene_natural,
                    :score_backgrounds, :score_text_interpretation,
                    :favorite, :image_guid
                )";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(self::bindModelParams($data));
        return (int) $pdo->lastInsertId();
    }

    /**
     * Update an existing model record (never overwrites image_guid).
     */
    public static function update(int $id, array $data): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $sql = "UPDATE `models` SET
                    `base_model_id` = :base_model_id,
                    `model_type_id` = :model_type_id,
                    `style_id` = :style_id,
                    `name` = :name,
                    `url` = :url,
                    `comments` = :comments,
                    `tags` = :tags,
                    `score_human_mid_shot` = :score_human_mid_shot,
                    `score_human_portrait_shot` = :score_human_portrait_shot,
                    `score_human_full_shot` = :score_human_full_shot,
                    `score_human_fantasy` = :score_human_fantasy,
                    `score_object_small` = :score_object_small,
                    `score_object_big` = :score_object_big,
                    `score_object_detail` = :score_object_detail,
                    `score_scene_fantasy` = :score_scene_fantasy,
                    `score_scene_city` = :score_scene_city,
                    `score_scene_natural` = :score_scene_natural,
                    `score_backgrounds` = :score_backgrounds,
                    `score_text_interpretation` = :score_text_interpretation,
                    `favorite` = :favorite
                WHERE `id` = :id";
        $params = self::bindModelParams($data, false);
        $params['id'] = $id;
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete a model record by ID.
     */
    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        if (!$pdo) {
            throw new Exception("Database connection unavailable.");
        }

        $stmt = $pdo->prepare("DELETE FROM `models` WHERE `id` = :id");
        return $stmt->execute(['id' => $id]);
    }

    private static function bindModelParams(array $data, bool $includeGuid = true): array {
        $params = [
            'base_model_id' => (int) $data['base_model_id'],
            'model_type_id' => (int) $data['model_type_id'],
            'style_id'      => (int) $data['style_id'],
            'name'          => $data['name'],
            'url'           => $data['url'] !== '' ? $data['url'] : null,
            'comments'      => $data['comments'] !== '' ? $data['comments'] : null,
            'tags'          => $data['tags'] !== '' ? $data['tags'] : null,
            'favorite'      => !empty($data['favorite']) ? 1 : 0,
        ];

        foreach (self::SCORE_FIELDS as $field) {
            $val = $data[$field] ?? null;
            $params[$field] = ($val !== null && $val !== '') ? (float) $val : null;
        }

        if ($includeGuid) {
            $params['image_guid'] = $data['image_guid'];
        }

        return $params;
    }
}
