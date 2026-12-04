<?php
/**
 * Samples Controller
 *
 * Handles CRUD management for prompt sample generations (seed, steps, cfg, denoise)
 * and Backblaze B2 WebP storage in the samples folder.
 */

require_once dirname(__DIR__) . '/repositories/SampleRepository.php';
require_once dirname(__DIR__) . '/repositories/BaseModelRepository.php';
require_once dirname(__DIR__) . '/repositories/ModelTypeRepository.php';
require_once dirname(__DIR__) . '/repositories/StyleRepository.php';
require_once dirname(__DIR__) . '/repositories/ModelRepository.php';
require_once dirname(__DIR__) . '/services/PermissionService.php';
require_once dirname(__DIR__) . '/services/B2StorageService.php';

class SamplesController {
    public static function handle(): void {
        if (empty($_SESSION['user'])) {
            header('Location: /login', true, 302);
            exit;
        }

        $currentUser = $_SESSION['user'];

        if (!PermissionService::canAccess($currentUser, 'samples')) {
            http_response_code(403);
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access the Samples screen.</p><p><a href='/'>Return to Dashboard</a></p></body></html>";
            exit;
        }

        $canWrite = PermissionService::canWrite($currentUser, 'samples');
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $action = $_GET['action'] ?? $_POST['action'] ?? null;
        $editSample = null;

        if ($requestMethod === 'POST') {
            try {
                if (!$canWrite) {
                    throw new Exception("You only have read-only access to the Samples screen.");
                }

                switch ($action) {
                    case 'create':
                        $payload = self::validateAndExtractPayload($_POST);
                        $imageGuid = ModelRepository::generateGuid();
                        $payload['image_guid'] = $imageGuid;
                        $payload['has_image']  = 0;

                        if (self::hasUploadedImage()) {
                            self::handleImageUpload($imageGuid);
                            $payload['has_image'] = 1;
                        }

                        SampleRepository::create($payload);

                        $_SESSION['flash_success'] = "Sample record created successfully.";
                        header('Location: /samples', true, 302);
                        exit;

                    case 'update':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid sample ID specified for update.");
                        }

                        $existing = SampleRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Sample record not found.");
                        }

                        $payload = self::validateAndExtractPayload($_POST);
                        $imageGuid = !empty($existing['image_guid']) ? $existing['image_guid'] : ModelRepository::generateGuid();
                        $payload['has_image'] = !empty($existing['has_image']) ? 1 : 0;

                        if (self::hasUploadedImage()) {
                            self::handleImageUpload($imageGuid);
                            $payload['has_image'] = 1;
                        } elseif (($_POST['remove_image'] ?? '') === '1' && !empty($existing['image_guid'])) {
                            $objectKey = B2StorageService::getPromptSampleKey($existing['image_guid']);
                            $delRes = B2StorageService::delete($objectKey);
                            if (!$delRes['success']) {
                                throw new Exception($delRes['error'] ?? "Failed to remove sample image from Backblaze B2.");
                            }
                            $payload['has_image'] = 0;
                        }

                        SampleRepository::update($id, $payload);

                        $_SESSION['flash_success'] = "Sample #{$id} updated successfully.";
                        header('Location: /samples?action=edit&id=' . $id, true, 302);
                        exit;

                    case 'delete':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid sample ID specified for deletion.");
                        }

                        $existing = SampleRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Sample record not found.");
                        }

                        if (!empty($existing['image_guid'])) {
                            $objectKey = B2StorageService::getPromptSampleKey($existing['image_guid']);
                            $delRes = B2StorageService::delete($objectKey);
                            if (!$delRes['success']) {
                                throw new Exception($delRes['error'] ?? "Failed to delete sample image from Backblaze B2.");
                            }
                        }

                        SampleRepository::delete($id);
                        $_SESSION['flash_success'] = "Sample #{$id} deleted successfully.";
                        header('Location: /samples', true, 302);
                        exit;
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                if ($action === 'update' && !empty($_POST['id'])) {
                    $editSample = SampleRepository::findById((int) $_POST['id']);
                }
            }
        } elseif ($action === 'edit' && $canWrite) {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id > 0) {
                $editSample = SampleRepository::findById($id);
                if (!$editSample) {
                    $error = "Sample record not found.";
                }
            }
        }

        $editImageUrls = null;
        if ($editSample && !empty($editSample['image_guid']) && !empty($editSample['has_image'])) {
            try {
                $objectKey = B2StorageService::getPromptSampleKey($editSample['image_guid']);
                $editImageUrls = B2StorageService::getDownloadUrls($objectKey);
            } catch (Throwable $e) {
                error_log("Failed to generate B2 download URL: " . $e->getMessage());
            }
        }

        $baseModels = BaseModelRepository::getAll();
        $modelTypes = ModelTypeRepository::getAll();
        $styles     = StyleRepository::getAll();
        $allModels  = ModelRepository::getAll();

        $pagination = SampleRepository::getPaginated([
            'base_model_id' => $_GET['base_model_id'] ?? 0,
            'model_type_id' => $_GET['model_type_id'] ?? 0,
            'style_id'      => $_GET['style_id'] ?? 0,
            'model_id'      => $_GET['model_id'] ?? 0,
            'sort'          => $_GET['sort'] ?? 'id',
            'dir'           => $_GET['dir'] ?? 'asc',
            'page'          => $_GET['page'] ?? 1,
            'per_page'      => $_GET['per_page'] ?? 25,
        ]);
        $samples = $pagination['items'];

        require dirname(__DIR__) . '/views/samples.php';
    }

    private static function validateAndExtractPayload(array $post): array {
        $baseModelId = (int) ($post['base_model_id'] ?? 0);
        $modelTypeId = (int) ($post['model_type_id'] ?? 0);
        $styleId     = (int) ($post['style_id'] ?? 0);
        $modelId     = (int) ($post['model_id'] ?? 0);
        $seed        = trim((string) ($post['seed'] ?? ''));
        $steps       = trim((string) ($post['steps'] ?? ''));
        $cfg         = trim((string) ($post['cfg'] ?? ''));
        $denoise     = trim((string) ($post['denoise'] ?? ''));
        $positive    = trim((string) ($post['positive'] ?? ''));
        $negative    = trim((string) ($post['negative'] ?? ''));

        if ($baseModelId <= 0 || $modelTypeId <= 0 || $styleId <= 0 || $modelId <= 0) {
            throw new Exception("Base Model, Model Type, Style, and Model are required.");
        }

        if ($seed !== '' && !ctype_digit($seed)) {
            throw new Exception("Seed must be a non-negative integer.");
        }
        if ($steps !== '' && !ctype_digit($steps)) {
            throw new Exception("Steps must be a non-negative integer.");
        }
        if ($cfg !== '' && !is_numeric($cfg)) {
            throw new Exception("CFG must be numeric.");
        }
        if ($denoise !== '' && !is_numeric($denoise)) {
            throw new Exception("Denoise must be numeric.");
        }

        if (!BaseModelRepository::findById($baseModelId)) {
            throw new Exception("Selected Base Model is invalid.");
        }
        if (!ModelTypeRepository::findById($modelTypeId)) {
            throw new Exception("Selected Model Type is invalid.");
        }

        $style = StyleRepository::findById($styleId);
        if (!$style || (int) $style['model_type_id'] !== $modelTypeId) {
            throw new Exception("Selected Style does not belong to the selected Model Type.");
        }

        $model = ModelRepository::findById($modelId);
        if (
            !$model
            || (int) $model['base_model_id'] !== $baseModelId
            || (int) $model['model_type_id'] !== $modelTypeId
            || (int) $model['style_id'] !== $styleId
        ) {
            throw new Exception("Selected Model does not match the chosen Base Model, Model Type, and Style.");
        }

        return [
            'base_model_id' => $baseModelId,
            'model_type_id' => $modelTypeId,
            'style_id'      => $styleId,
            'model_id'      => $modelId,
            'seed'          => $seed,
            'steps'         => $steps,
            'cfg'           => $cfg,
            'denoise'       => $denoise,
            'positive'      => $positive,
            'negative'      => $negative,
        ];
    }

    private static function hasUploadedImage(): bool {
        return isset($_FILES['image_file'])
            && isset($_FILES['image_file']['error'])
            && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE;
    }

    private static function handleImageUpload(string $imageGuid): void {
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
        $objectKey = B2StorageService::getPromptSampleKey($imageGuid);

        $res = B2StorageService::upload($objectKey, $prepared['data'], $prepared['mime']);
        if (!$res['success']) {
            throw new Exception($res['error'] ?? "Failed to upload sample image to Backblaze B2.");
        }
    }
}
