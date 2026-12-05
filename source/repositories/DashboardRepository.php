<?php
/**
 * Dashboard Repository
 *
 * Aggregates live catalog, image completeness, score rankings, and activity metrics.
 */

require_once dirname(__DIR__) . '/services/Database.php';

class DashboardRepository {
    /**
     * Gather all dashboard metrics safely.
     */
    public static function getMetrics(): array {
        $defaults = [
            'counts' => [
                'models'               => 0,
                'models_favorites'     => 0,
                'models_with_image'    => 0,
                'images'               => 0,
                'images_complete'      => 0,
                'images_partial'       => 0,
                'images_empty'         => 0,
                'samples'              => 0,
                'samples_with_image'   => 0,
                'external_gens'        => 0,
                'external_with_image'  => 0,
                'base_models'          => 0,
                'model_types'          => 0,
                'styles'               => 0,
                'base_prompts'         => 0,
            ],
            'by_base_model' => [],
            'top_models'    => [],
            'recent_models' => [],
        ];

        $pdo = Database::getConnection();
        if (!$pdo) {
            return $defaults;
        }

        try {
            // 1. Models counts
            $mRow = $pdo->query("
                SELECT COUNT(*) AS total,
                       COALESCE(SUM(favorite = 1), 0) AS favorites,
                       COALESCE(SUM(image_guid IS NOT NULL AND image_guid <> ''), 0) AS with_guid
                FROM `models`
            ")->fetch(PDO::FETCH_ASSOC);

            if ($mRow) {
                $defaults['counts']['models'] = (int) $mRow['total'];
                $defaults['counts']['models_favorites'] = (int) $mRow['favorites'];
                $defaults['counts']['models_with_image'] = (int) $mRow['with_guid'];
            }

            // 2. Images completeness breakdown
            $iRow = $pdo->query("
                SELECT COUNT(*) AS total,
                       COALESCE(SUM(has_image = 1 AND seed IS NOT NULL), 0) AS complete_cnt,
                       COALESCE(SUM((has_image = 1 AND seed IS NULL) OR (has_image = 0 AND seed IS NOT NULL)), 0) AS partial_cnt,
                       COALESCE(SUM(has_image = 0 AND seed IS NULL), 0) AS empty_cnt
                FROM `images`
            ")->fetch(PDO::FETCH_ASSOC);

            if ($iRow) {
                $defaults['counts']['images'] = (int) $iRow['total'];
                $defaults['counts']['images_complete'] = (int) $iRow['complete_cnt'];
                $defaults['counts']['images_partial'] = (int) $iRow['partial_cnt'];
                $defaults['counts']['images_empty'] = (int) $iRow['empty_cnt'];
            }

            // 3. Samples & External Generations counts
            $sRow = $pdo->query("
                SELECT COUNT(*) AS total,
                       COALESCE(SUM(has_image = 1), 0) AS with_image
                FROM `samples`
            ")->fetch(PDO::FETCH_ASSOC);
            if ($sRow) {
                $defaults['counts']['samples'] = (int) $sRow['total'];
                $defaults['counts']['samples_with_image'] = (int) $sRow['with_image'];
            }

            $eRow = $pdo->query("
                SELECT COUNT(*) AS total,
                       COALESCE(SUM(has_image = 1), 0) AS with_image
                FROM `external_generations`
            ")->fetch(PDO::FETCH_ASSOC);
            if ($eRow) {
                $defaults['counts']['external_gens'] = (int) $eRow['total'];
                $defaults['counts']['external_with_image'] = (int) $eRow['with_image'];
            }

            // 4. Metadata counts
            $defaults['counts']['base_models']  = (int) $pdo->query("SELECT COUNT(*) FROM `base_models`")->fetchColumn();
            $defaults['counts']['model_types']  = (int) $pdo->query("SELECT COUNT(*) FROM `model_types`")->fetchColumn();
            $defaults['counts']['styles']       = (int) $pdo->query("SELECT COUNT(*) FROM `styles`")->fetchColumn();
            $defaults['counts']['base_prompts'] = (int) $pdo->query("SELECT COUNT(*) FROM `base_prompts`")->fetchColumn();

            // 5. Models per Base Model
            $defaults['by_base_model'] = $pdo->query("
                SELECT bm.`id`, bm.`name`, COUNT(m.`id`) AS `model_count`
                FROM `base_models` bm
                LEFT JOIN `models` m ON m.`base_model_id` = bm.`id`
                WHERE bm.`external` = 0
                GROUP BY bm.`id`, bm.`name`
                ORDER BY `model_count` DESC, bm.`name` ASC
                LIMIT 6
            ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 6. Top 5 Rated Models by Avg Score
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

            $defaults['top_models'] = $pdo->query("
                SELECT m.`id`, m.`name`, m.`favorite`, bm.`name` AS `base_model_name`,
                       ROUND({$avgExpr}, 2) AS `avg_score`
                FROM `models` m
                INNER JOIN `base_models` bm ON m.`base_model_id` = bm.`id`
                WHERE {$avgExpr} IS NOT NULL
                ORDER BY `avg_score` DESC, m.`favorite` DESC, m.`name` ASC
                LIMIT 5
            ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 7. Recent 5 Models
            $defaults['recent_models'] = $pdo->query("
                SELECT m.`id`, m.`name`, m.`favorite`, m.`created`, bm.`name` AS `base_model_name`, mt.`name` AS `model_type_name`
                FROM `models` m
                INNER JOIN `base_models` bm ON m.`base_model_id` = bm.`id`
                INNER JOIN `model_types` mt ON m.`model_type_id` = mt.`id`
                ORDER BY m.`created` DESC, m.`id` DESC
                LIMIT 5
            ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return $defaults;
        } catch (Throwable $e) {
            error_log("DashboardRepository::getMetrics error: " . $e->getMessage());
            return $defaults;
        }
    }
}
