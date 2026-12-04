<?php
/**
 * Base Prompts Controller
 *
 * Handles CRUD management for base prompts linked to base_models.
 */

require_once dirname(__DIR__) . '/repositories/BasePromptRepository.php';
require_once dirname(__DIR__) . '/repositories/BaseModelRepository.php';
require_once dirname(__DIR__) . '/services/PermissionService.php';

class BasePromptsController {
    public static function handle(): void {
        if (empty($_SESSION['user'])) {
            header('Location: /login', true, 302);
            exit;
        }

        $currentUser = $_SESSION['user'];

        if (!PermissionService::canAccess($currentUser, 'base-prompts')) {
            http_response_code(403);
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access the Base Prompts screen.</p><p><a href='/'>Return to Dashboard</a></p></body></html>";
            exit;
        }

        $canWrite = PermissionService::canWrite($currentUser, 'base-prompts');
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $action = $_GET['action'] ?? $_POST['action'] ?? null;
        $editBasePrompt = null;

        if ($requestMethod === 'POST') {
            try {
                if (!$canWrite) {
                    throw new Exception("You only have read-only access to the Base Prompts screen.");
                }

                switch ($action) {
                    case 'create':
                        $baseModelId = (int) ($_POST['base_model_id'] ?? 0);
                        $imageNumberRaw = trim((string) ($_POST['image_number'] ?? ''));
                        $positive = trim((string) ($_POST['positive'] ?? ''));
                        $negative = trim((string) ($_POST['negative'] ?? ''));

                        if ($baseModelId <= 0 || $imageNumberRaw === '' || $positive === '') {
                            throw new Exception("Base Model, Image Number, and Positive Prompt are required.");
                        }
                        if (!is_numeric($imageNumberRaw)) {
                            throw new Exception("Image Number must be a valid integer.");
                        }
                        if (!BaseModelRepository::findById($baseModelId)) {
                            throw new Exception("Selected Base Model is invalid.");
                        }

                        BasePromptRepository::create([
                            'base_model_id' => $baseModelId,
                            'image_number'  => (int) $imageNumberRaw,
                            'positive'      => $positive,
                            'negative'      => $negative,
                        ]);

                        $_SESSION['flash_success'] = "Base prompt created successfully.";
                        header('Location: /base-prompts', true, 302);
                        exit;

                    case 'update':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid base prompt ID specified for update.");
                        }

                        $existing = BasePromptRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Base prompt not found.");
                        }

                        $baseModelId = (int) ($_POST['base_model_id'] ?? 0);
                        $imageNumberRaw = trim((string) ($_POST['image_number'] ?? ''));
                        $positive = trim((string) ($_POST['positive'] ?? ''));
                        $negative = trim((string) ($_POST['negative'] ?? ''));

                        if ($baseModelId <= 0 || $imageNumberRaw === '' || $positive === '') {
                            throw new Exception("Base Model, Image Number, and Positive Prompt are required.");
                        }
                        if (!is_numeric($imageNumberRaw)) {
                            throw new Exception("Image Number must be a valid integer.");
                        }
                        if (!BaseModelRepository::findById($baseModelId)) {
                            throw new Exception("Selected Base Model is invalid.");
                        }

                        BasePromptRepository::update($id, [
                            'base_model_id' => $baseModelId,
                            'image_number'  => (int) $imageNumberRaw,
                            'positive'      => $positive,
                            'negative'      => $negative,
                        ]);

                        $_SESSION['flash_success'] = "Base prompt #{$id} updated successfully.";
                        header('Location: /base-prompts?action=edit&id=' . $id, true, 302);
                        exit;

                    case 'delete':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid base prompt ID specified for deletion.");
                        }

                        $existing = BasePromptRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Base prompt not found.");
                        }

                        BasePromptRepository::delete($id);
                        $_SESSION['flash_success'] = "Base prompt #{$id} deleted successfully.";
                        header('Location: /base-prompts', true, 302);
                        exit;
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                if ($action === 'update' && !empty($_POST['id'])) {
                    $editBasePrompt = BasePromptRepository::findById((int) $_POST['id']);
                }
            }
        } elseif ($action === 'edit' && $canWrite) {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id > 0) {
                $editBasePrompt = BasePromptRepository::findById($id);
                if (!$editBasePrompt) {
                    $error = "Base prompt not found.";
                }
            }
        }

        $baseModels = BaseModelRepository::getAll();
        $pagination = BasePromptRepository::getPaginated([
            'image_number'  => $_GET['image_number'] ?? '',
            'base_model_id' => $_GET['base_model_id'] ?? 0,
            'sort'          => $_GET['sort'] ?? 'id',
            'dir'           => $_GET['dir'] ?? 'asc',
            'page'          => $_GET['page'] ?? 1,
            'per_page'      => $_GET['per_page'] ?? 25,
        ]);
        $basePrompts = $pagination['items'];
        require dirname(__DIR__) . '/views/base_prompts.php';
    }
}
