<?php
/**
 * External Generations Controller
 *
 * Handles CRUD management for external AI image generations (using external=1 base_models)
 * and Backblaze B2 WebP storage in the samples folder.
 */

require_once dirname(__DIR__) . '/repositories/ExternalGenerationRepository.php';
require_once dirname(__DIR__) . '/repositories/BaseModelRepository.php';
require_once dirname(__DIR__) . '/repositories/ModelRepository.php';
require_once dirname(__DIR__) . '/services/PermissionService.php';
require_once dirname(__DIR__) . '/services/B2StorageService.php';

class ExternalGenerationsController {
    public static function handle(): void {
        if (empty($_SESSION['user'])) {
            header('Location: /login', true, 302);
            exit;
        }

        $currentUser = $_SESSION['user'];

        if (!PermissionService::canAccess($currentUser, 'external-generations')) {
            http_response_code(403);
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access the External Generations screen.</p><p><a href='/'>Return to Dashboard</a></p></body></html>";
            exit;
        }

        $canWrite = PermissionService::canWrite($currentUser, 'external-generations');
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $action = $_GET['action'] ?? $_POST['action'] ?? null;
        $editGen = null;

        if ($requestMethod === 'POST') {
            try {
                if (!$canWrite) {
                    throw new Exception("You only have read-only access to the External Generations screen.");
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

                        ExternalGenerationRepository::create($payload);

                        $_SESSION['flash_success'] = "External generation created successfully.";
                        header('Location: /external-generations', true, 302);
                        exit;

                    case 'update':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid external generation ID specified for update.");
                        }

                        $existing = ExternalGenerationRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("External generation record not found.");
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
                                throw new Exception($delRes['error'] ?? "Failed to remove image from Backblaze B2.");
                            }
                            $payload['has_image'] = 0;
                        }

                        ExternalGenerationRepository::update($id, $payload);

                        $_SESSION['flash_success'] = "External generation #{$id} updated successfully.";
                        header('Location: /external-generations?action=edit&id=' . $id, true, 302);
                        exit;

                    case 'delete':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid external generation ID specified for deletion.");
                        }

                        $existing = ExternalGenerationRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("External generation record not found.");
                        }

                        if (!empty($existing['image_guid'])) {
                            $objectKey = B2StorageService::getPromptSampleKey($existing['image_guid']);
                            $delRes = B2StorageService::delete($objectKey);
                            if (!$delRes['success']) {
                                throw new Exception($delRes['error'] ?? "Failed to delete image from Backblaze B2.");
                            }
                        }

                        ExternalGenerationRepository::delete($id);
                        $_SESSION['flash_success'] = "External generation #{$id} deleted successfully.";
                        header('Location: /external-generations', true, 302);
                        exit;
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                if ($action === 'update' && !empty($_POST['id'])) {
                    $editGen = ExternalGenerationRepository::findById((int) $_POST['id']);
                }
            }
        } elseif ($action === 'edit' && $canWrite) {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id > 0) {
                $editGen = ExternalGenerationRepository::findById($id);
                if (!$editGen) {
                    $error = "External generation record not found.";
                }
            }
        }

        $editImageUrls = null;
        if ($editGen && !empty($editGen['image_guid']) && !empty($editGen['has_image'])) {
            try {
                $objectKey = B2StorageService::getPromptSampleKey($editGen['image_guid']);
                $editImageUrls = B2StorageService::getDownloadUrls($objectKey);
            } catch (Throwable $e) {
                error_log("Failed to generate B2 download URL: " . $e->getMessage());
            }
        }

        // Only external = true (1) base models
        $externalBaseModels = BaseModelRepository::getExternal();

        $pagination = ExternalGenerationRepository::getPaginated([
            'search'        => $_GET['search'] ?? '',
            'base_model_id' => $_GET['base_model_id'] ?? 0,
            'sort'          => $_GET['sort'] ?? 'id',
            'dir'           => $_GET['dir'] ?? 'asc',
            'page'          => $_GET['page'] ?? 1,
            'per_page'      => $_GET['per_page'] ?? 25,
        ]);
        $externalGenerations = $pagination['items'];

        require dirname(__DIR__) . '/views/external_generations.php';
    }

    private static function validateAndExtractPayload(array $post): array {
        $baseModelId    = (int) ($post['base_model_id'] ?? 0);
        $style          = trim((string) ($post['style'] ?? ''));
        $positivePrompt = trim((string) ($post['positive_prompt'] ?? ''));
        $negativePrompt = trim((string) ($post['negative_prompt'] ?? ''));

        if ($baseModelId <= 0) {
            throw new Exception("Base Model is required.");
        }

        $bm = BaseModelRepository::findById($baseModelId);
        if (!$bm || empty($bm['external'])) {
            throw new Exception("Selected Base Model must be an external base model.");
        }

        return [
            'base_model_id'   => $baseModelId,
            'style'           => $style,
            'positive_prompt' => $positivePrompt,
            'negative_prompt' => $negativePrompt,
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
            throw new Exception($res['error'] ?? "Failed to upload image to Backblaze B2.");
        }
    }
}
