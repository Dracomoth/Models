<?php
/**
 * Base Models Controller
 *
 * Handles CRUD management for AI base models (listing, creation, updating, deletion).
 */

require_once dirname(__DIR__) . '/repositories/BaseModelRepository.php';
require_once dirname(__DIR__) . '/services/PermissionService.php';

class BaseModelsController {
    public static function handle(): void {
        if (empty($_SESSION['user'])) {
            header('Location: /login', true, 302);
            exit;
        }

        $currentUser = $_SESSION['user'];

        if (!PermissionService::canAccess($currentUser, 'base-models')) {
            http_response_code(403);
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access the Base Models screen.</p><p><a href='/'>Return to Dashboard</a></p></body></html>";
            exit;
        }

        $canWrite = PermissionService::canWrite($currentUser, 'base-models');
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $action = $_GET['action'] ?? $_POST['action'] ?? null;
        $editModel = null;
        $isFormVisible = $canWrite; // Show form by default for write users so data entry is immediate

        if ($requestMethod === 'POST') {
            try {
                if (!$canWrite) {
                    throw new Exception("You only have read-only access to the Base Models screen.");
                }

                switch ($action) {
                    case 'create':
                        $name = trim($_POST['name'] ?? '');
                        $url = trim($_POST['url'] ?? '');
                        $external = isset($_POST['external']) ? 1 : 0;

                        if ($name === '' || $url === '') {
                            throw new Exception("Both Name and URL are required.");
                        }

                        if (!filter_var($url, FILTER_VALIDATE_URL)) {
                            throw new Exception("Please provide a valid URL (including http:// or https://).");
                        }

                        if (BaseModelRepository::nameExists($name)) {
                            throw new Exception("A base model named '{$name}' already exists.");
                        }

                        BaseModelRepository::create([
                            'name'     => $name,
                            'url'      => $url,
                            'external' => $external,
                        ]);

                        $_SESSION['flash_success'] = "Base model '{$name}' created successfully.";
                        header('Location: /base-models', true, 302);
                        exit;

                    case 'update':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid base model ID specified for update.");
                        }

                        $existing = BaseModelRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Base model not found.");
                        }

                        $name = trim($_POST['name'] ?? '');
                        $url = trim($_POST['url'] ?? '');
                        $external = isset($_POST['external']) ? 1 : 0;

                        if ($name === '' || $url === '') {
                            throw new Exception("Both Name and URL are required.");
                        }

                        if (!filter_var($url, FILTER_VALIDATE_URL)) {
                            throw new Exception("Please provide a valid URL (including http:// or https://).");
                        }

                        if (BaseModelRepository::nameExists($name, $id)) {
                            throw new Exception("Another base model named '{$name}' already exists.");
                        }

                        BaseModelRepository::update($id, [
                            'name'     => $name,
                            'url'      => $url,
                            'external' => $external,
                        ]);

                        $_SESSION['flash_success'] = "Base model '{$name}' updated successfully.";
                        header('Location: /base-models', true, 302);
                        exit;

                    case 'delete':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid base model ID specified for deletion.");
                        }

                        $existing = BaseModelRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Base model not found.");
                        }

                        BaseModelRepository::delete($id);
                        $_SESSION['flash_success'] = "Base model '{$existing['name']}' deleted successfully.";
                        header('Location: /base-models', true, 302);
                        exit;
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                if ($action === 'update' && !empty($_POST['id'])) {
                    $editModel = BaseModelRepository::findById((int) $_POST['id']);
                }
                $isFormVisible = $canWrite;
            }
        } elseif ($action === 'edit' && $canWrite) {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id > 0) {
                $editModel = BaseModelRepository::findById($id);
                if (!$editModel) {
                    $error = "Base model not found.";
                }
            }
        }

        $pagination = BaseModelRepository::getPaginated([
            'search'   => $_GET['search'] ?? '',
            'sort'     => $_GET['sort'] ?? 'id',
            'dir'      => $_GET['dir'] ?? 'asc',
            'page'     => $_GET['page'] ?? 1,
            'per_page' => $_GET['per_page'] ?? 25,
        ]);
        $baseModels = $pagination['items'];
        require dirname(__DIR__) . '/views/base_models.php';
    }
}
