<?php
/**
 * Model Collection Controller
 *
 * Handles the Model Collection portal (list view with filters/alphabet picker/pagination
 * and detail view with score bars, sample images, and user-generated images).
 */

require_once dirname(__DIR__) . '/repositories/ModelRepository.php';
require_once dirname(__DIR__) . '/repositories/BaseModelRepository.php';
require_once dirname(__DIR__) . '/repositories/ModelTypeRepository.php';
require_once dirname(__DIR__) . '/repositories/StyleRepository.php';
require_once dirname(__DIR__) . '/repositories/ImageRepository.php';
require_once dirname(__DIR__) . '/repositories/SampleRepository.php';
require_once dirname(__DIR__) . '/services/PermissionService.php';
require_once dirname(__DIR__) . '/services/B2StorageService.php';

class ModelCollectionController {
    public static function handle(): void {
        if (empty($_SESSION['user'])) {
            header('Location: /login', true, 302);
            exit;
        }

        $currentUser = $_SESSION['user'];

        if (!PermissionService::canAccess($currentUser, 'model-collection')) {
            http_response_code(403);
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access the Model Collection screen.</p><p><a href='/'>Return to Dashboard</a></p></body></html>";
            exit;
        }

        $baseModels = BaseModelRepository::getAll();
        $modelTypes = ModelTypeRepository::getAll();
        $styles     = StyleRepository::getAll();

        $filterState = [
            'search'        => trim((string) ($_GET['search'] ?? '')),
            'base_model_id' => max(0, (int) ($_GET['base_model_id'] ?? 0)),
            'model_type_id' => max(0, (int) ($_GET['model_type_id'] ?? 0)),
            'style_id'      => max(0, (int) ($_GET['style_id'] ?? 0)),
            'favorite'      => (string) ($_GET['favorite'] ?? ''),
            'letter'        => strtoupper(trim((string) ($_GET['letter'] ?? 'ALL'))),
            'sort'          => (string) ($_GET['sort'] ?? 'name'),
            'dir'           => strtolower((string) ($_GET['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc',
            'page'          => max(1, (int) ($_GET['page'] ?? 1)),
            'per_page'      => (int) ($_GET['per_page'] ?? 24),
        ];

        $detailId = max(0, (int) ($_GET['id'] ?? 0));
        $detailModel = null;
        $detailImageUrls = null;
        $detailScores = [];
        $detailAvgScore = null;
        $sampleImages = [];
        $userGeneratedImages = [];
        $pagination = null;
        $collectionItems = [];

        if ($detailId > 0) {
            $detailModel = ModelRepository::findDetailById($detailId);
            if ($detailModel) {
                if (!empty($detailModel['image_guid'])) {
                    try {
                        $detailImageUrls = B2StorageService::getDownloadUrls(
                            B2StorageService::getModelImageKey($detailModel['image_guid'])
                        );
                    } catch (Throwable $e) {
                        error_log("Collection detail image URL error: " . $e->getMessage());
                    }
                }

                $scoreLabels = [
                    'score_human_mid_shot'      => 'Human Mid Shot',
                    'score_human_portrait_shot' => 'Human Portrait Shot',
                    'score_human_full_shot'     => 'Human Full Shot',
                    'score_human_fantasy'       => 'Human Fantasy',
                    'score_object_small'        => 'Object Small',
                    'score_object_big'          => 'Object Big',
                    'score_object_detail'       => 'Object Detail',
                    'score_scene_fantasy'       => 'Scene Fantasy',
                    'score_scene_city'          => 'Scene City',
                    'score_scene_natural'       => 'Scene Natural',
                    'score_backgrounds'         => 'Backgrounds',
                    'score_text_interpretation' => 'Text Interpretation',
                ];

                $sum = 0.0;
                $cnt = 0;
                foreach ($scoreLabels as $key => $label) {
                    $val = $detailModel[$key] ?? null;
                    $num = ($val !== null && $val !== '') ? (float) $val : null;
                    if ($num !== null) {
                        $sum += $num;
                        $cnt++;
                    }
                    $detailScores[] = [
                        'key'   => $key,
                        'label' => $label,
                        'value' => $num,
                    ];
                }
                $detailAvgScore = $cnt > 0 ? round($sum / $cnt, 2) : null;

                // Sample images from 'images' table
                $rawSampleImages = ImageRepository::getByModelId($detailId);
                foreach ($rawSampleImages as $img) {
                    $urls = null;
                    if (!empty($img['has_image']) && !empty($img['image_guid'])) {
                        try {
                            $urls = B2StorageService::getDownloadUrls(
                                B2StorageService::getSampleImageKey($img['image_guid'])
                            );
                        } catch (Throwable $e) {
                            error_log("Collection sample image URL error: " . $e->getMessage());
                        }
                    }
                    $sampleImages[] = [
                        'id'           => (int) $img['id'],
                        'image_number' => (int) $img['image_number'],
                        'seed'         => $img['seed'],
                        'has_image'    => !empty($img['has_image']),
                        'primary_url'  => $urls['primary'] ?? '',
                        'fallback_url' => $urls['fallback'] ?? '',
                    ];
                }

                // User generated images from 'samples' table
                $rawUserSamples = SampleRepository::getByModelId($detailId);
                foreach ($rawUserSamples as $smp) {
                    $urls = null;
                    if (!empty($smp['has_image']) && !empty($smp['image_guid'])) {
                        try {
                            $urls = B2StorageService::getDownloadUrls(
                                B2StorageService::getPromptSampleKey($smp['image_guid'])
                            );
                        } catch (Throwable $e) {
                            error_log("Collection user sample URL error: " . $e->getMessage());
                        }
                    }
                    $userGeneratedImages[] = [
                        'id'           => (int) $smp['id'],
                        'seed'         => $smp['seed'],
                        'steps'        => $smp['steps'],
                        'cfg'          => $smp['cfg'],
                        'denoise'      => $smp['denoise'],
                        'has_image'    => !empty($smp['has_image']),
                        'primary_url'  => $urls['primary'] ?? '',
                        'fallback_url' => $urls['fallback'] ?? '',
                    ];
                }
            }
        }

        // Always fetch pagination summary if not in detail mode (or for header counts)
        $pagination = ModelRepository::getCollectionPaginated($filterState);
        if (!$detailModel) {
            foreach ($pagination['items'] as $item) {
                $urls = null;
                if (!empty($item['image_guid'])) {
                    try {
                        $urls = B2StorageService::getDownloadUrls(
                            B2StorageService::getModelImageKey($item['image_guid'])
                        );
                    } catch (Throwable $e) {
                        error_log("Collection card image URL error: " . $e->getMessage());
                    }
                }
                $item['primary_url']  = $urls['primary'] ?? '';
                $item['fallback_url'] = $urls['fallback'] ?? '';
                $collectionItems[] = $item;
            }
        }

        require dirname(__DIR__) . '/views/model_collection.php';
    }
}
