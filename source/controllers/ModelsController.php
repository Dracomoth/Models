<?php
/**
 * Models Controller
 *
 * Handles CRUD management for AI models, scores, and Backblaze B2 WebP reference images.
 */

require_once dirname(__DIR__) . '/repositories/ModelRepository.php';
require_once dirname(__DIR__) . '/repositories/BaseModelRepository.php';
require_once dirname(__DIR__) . '/repositories/ModelTypeRepository.php';
require_once dirname(__DIR__) . '/repositories/StyleRepository.php';
require_once dirname(__DIR__) . '/repositories/ImageRepository.php';
require_once dirname(__DIR__) . '/repositories/BasePromptRepository.php';
require_once dirname(__DIR__) . '/services/PermissionService.php';
require_once dirname(__DIR__) . '/services/B2StorageService.php';

class ModelsController {
    public static function handle(): void {
        if (empty($_SESSION['user'])) {
            header('Location: /login', true, 302);
            exit;
        }

        $currentUser = $_SESSION['user'];

        if (!PermissionService::canAccess($currentUser, 'models')) {
            http_response_code(403);
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access the Models screen.</p><p><a href='/'>Return to Dashboard</a></p></body></html>";
            exit;
        }

        $canWrite = PermissionService::canWrite($currentUser, 'models');
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $action = $_GET['action'] ?? $_POST['action'] ?? null;
        $editModel = null;

        if ($requestMethod === 'POST') {
            try {
                if (!$canWrite) {
                    throw new Exception("You only have read-only access to the Models screen.");
                }

                switch ($action) {
                    case 'create':
                        $payload = self::validateAndExtractPayload($_POST);
                        $imageGuid = ModelRepository::generateGuid();
                        $payload['image_guid'] = $imageGuid;

                        // Upload image first if provided (using the newly generated GUID)
                        self::handleImageUploadIfPresent($imageGuid);

                        ModelRepository::create($payload);

                        $_SESSION['flash_success'] = "Model '{$payload['name']}' created successfully.";
                        header('Location: /models', true, 302);
                        exit;

                    case 'update':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid model ID specified for update.");
                        }

                        $existing = ModelRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Model not found.");
                        }

                        $payload = self::validateAndExtractPayload($_POST);
                        $imageGuid = !empty($existing['image_guid']) ? $existing['image_guid'] : ModelRepository::generateGuid();

                        // Handle image replacement or removal while keeping image_guid unchanged
                        if (self::hasUploadedImage()) {
                            self::handleImageUploadIfPresent($imageGuid);
                        } elseif (($_POST['remove_image'] ?? '') === '1' && !empty($existing['image_guid'])) {
                            $objectKey = B2StorageService::getModelImageKey($existing['image_guid']);
                            $delRes = B2StorageService::delete($objectKey);
                            if (!$delRes['success']) {
                                throw new Exception($delRes['error'] ?? "Failed to remove image from Backblaze B2.");
                            }
                        }

                        ModelRepository::update($id, $payload);

                        $_SESSION['flash_success'] = "Model '{$payload['name']}' updated successfully.";
                        header('Location: /models?action=edit&id=' . $id, true, 302);
                        exit;

                    case 'delete':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid model ID specified for deletion.");
                        }

                        $existing = ModelRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Model not found.");
                        }

                        // Delete associated image from Backblaze B2 if GUID exists
                        if (!empty($existing['image_guid'])) {
                            $objectKey = B2StorageService::getModelImageKey($existing['image_guid']);
                            $delRes = B2StorageService::delete($objectKey);
                            if (!$delRes['success']) {
                                throw new Exception($delRes['error'] ?? "Failed to delete model image from Backblaze B2.");
                            }
                        }

                        ModelRepository::delete($id);
                        $_SESSION['flash_success'] = "Model '{$existing['name']}' deleted successfully.";
                        header('Location: /models', true, 302);
                        exit;

                    case 'generate_images':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid model ID.");
                        }

                        $existing = ModelRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Model not found.");
                        }

                        if (ImageRepository::countByModelId($id) > 0) {
                            throw new Exception("There are already images for this model.");
                        }

                        $basePrompts = BasePromptRepository::getByBaseModelId((int) $existing['base_model_id']);
                        if (empty($basePrompts)) {
                            throw new Exception("No base prompts found for this model's base model.");
                        }

                        $createdCount = ImageRepository::bulkCreateForModel(
                            $existing,
                            $basePrompts,
                            [ModelRepository::class, 'generateGuid']
                        );

                        $_SESSION['flash_success'] = "Images have been created ({$createdCount} record(s) generated).";
                        header('Location: /models?action=edit&id=' . $id, true, 302);
                        exit;
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                if (in_array($action, ['update', 'generate_images'], true) && !empty($_POST['id'])) {
                    $editModel = ModelRepository::findById((int) $_POST['id']);
                }
            }
        } elseif ($action === 'edit' && $canWrite) {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id > 0) {
                $editModel = ModelRepository::findById($id);
                if (!$editModel) {
                    $error = "Model not found.";
                }
            }
        }

        // Prepare presigned image URLs and sample gallery for the edit form
        $editImageUrls = null;
        $modelImages = [];
        if ($editModel) {
            if (!empty($editModel['image_guid'])) {
                try {
                    $objectKey = B2StorageService::getModelImageKey($editModel['image_guid']);
                    $editImageUrls = B2StorageService::getDownloadUrls($objectKey);
                } catch (Throwable $e) {
                    error_log("Failed to generate B2 download URL: " . $e->getMessage());
                }
            }

            $rawModelImages = ImageRepository::getByModelId((int) $editModel['id']);
            foreach ($rawModelImages as $imgRow) {
                $urls = null;
                if (!empty($imgRow['has_image']) && !empty($imgRow['image_guid'])) {
                    try {
                        $sampleKey = B2StorageService::getSampleImageKey($imgRow['image_guid']);
                        $urls = B2StorageService::getDownloadUrls($sampleKey);
                    } catch (Throwable $e) {
                        error_log("Failed to generate sample image URL: " . $e->getMessage());
                    }
                }
                $modelImages[] = [
                    'id'           => (int) $imgRow['id'],
                    'image_number' => (int) $imgRow['image_number'],
                    'has_image'    => !empty($imgRow['has_image']),
                    'primary_url'  => $urls['primary'] ?? '',
                    'fallback_url' => $urls['fallback'] ?? '',
                ];
            }
        }

        $baseModels = BaseModelRepository::getAll();
        $modelTypes = ModelTypeRepository::getAll();
        $styles     = StyleRepository::getAll();

        $pagination = ModelRepository::getPaginated([
            'search'        => $_GET['search'] ?? '',
            'base_model_id' => $_GET['base_model_id'] ?? 0,
            'model_type_id' => $_GET['model_type_id'] ?? 0,
            'style_id'      => $_GET['style_id'] ?? 0,
            'favorite'      => $_GET['favorite'] ?? '',
            'sort'          => $_GET['sort'] ?? 'id',
            'dir'           => $_GET['dir'] ?? 'asc',
            'page'          => $_GET['page'] ?? 1,
            'per_page'      => $_GET['per_page'] ?? 25,
        ]);
        $models = $pagination['items'];

        require dirname(__DIR__) . '/views/models.php';
    }

    private static function validateAndExtractPayload(array $post): array {
        $baseModelId = (int) ($post['base_model_id'] ?? 0);
        $modelTypeId = (int) ($post['model_type_id'] ?? 0);
        $styleId     = (int) ($post['style_id'] ?? 0);
        $name        = trim((string) ($post['name'] ?? ''));
        $url         = trim((string) ($post['url'] ?? ''));
        $comments    = trim((string) ($post['comments'] ?? ''));
        $tags        = trim((string) ($post['tags'] ?? ''));
        $favorite    = isset($post['favorite']) ? 1 : 0;

        if ($baseModelId <= 0 || $modelTypeId <= 0 || $styleId <= 0 || $name === '') {
            throw new Exception("Base Model, Model Type, Style, and Model Name are required.");
        }

        if (!BaseModelRepository::findById($baseModelId)) {
            throw new Exception("Selected Base Model is invalid.");
        }
        if (!ModelTypeRepository::findById($modelTypeId)) {
            throw new Exception("Selected Model Type is invalid.");
        }
        if (!StyleRepository::findById($styleId)) {
            throw new Exception("Selected Style is invalid.");
        }

        if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
            throw new Exception("Please provide a valid URL (including http:// or https://).");
        }

        $data = [
            'base_model_id' => $baseModelId,
            'model_type_id' => $modelTypeId,
            'style_id'      => $styleId,
            'name'          => $name,
            'url'           => $url,
            'comments'      => $comments,
            'tags'          => $tags,
            'favorite'      => $favorite,
        ];

        foreach (ModelRepository::SCORE_FIELDS as $field) {
            $raw = trim((string) ($post[$field] ?? ''));
            if ($raw !== '') {
                if (!preg_match('/^\d+$/', $raw)) {
                    throw new Exception("Score fields must be whole integers between 0 and 10.");
                }
                $intVal = (int) $raw;
                if ($intVal < 0 || $intVal > 10) {
                    throw new Exception("Score fields must be between 0 and 10.");
                }
                $data[$field] = $intVal;
            } else {
                $data[$field] = null;
            }
        }

        return $data;
    }

    private static function hasUploadedImage(): bool {
        return isset($_FILES['image_file'])
            && isset($_FILES['image_file']['error'])
            && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE;
    }

    private static function handleImageUploadIfPresent(string $imageGuid): void {
        if (!self::hasUploadedImage()) {
            return;
        }

        $file = $_FILES['image_file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Image upload failed (error code {$file['error']}).");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        $allowedMimes = ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/gif'];
        if (!in_array(strtolower($mime), $allowedMimes, true)) {
            throw new Exception("Unsupported image format. Please upload PNG, JPG, WebP, or GIF.");
        }

        $prepared = B2StorageService::prepareImageForUpload($file['tmp_name'], $mime, 1600, 82);
        $objectKey = B2StorageService::getModelImageKey($imageGuid);

        $res = B2StorageService::upload($objectKey, $prepared['data'], $prepared['mime']);
        if (!$res['success']) {
            throw new Exception($res['error'] ?? "Failed to upload image to Backblaze B2.");
        }
    }
}
