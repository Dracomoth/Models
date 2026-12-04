<?php
/**
 * Model Types Controller
 *
 * Handles CRUD management for AI model types (listing, creation, updating, deletion).
 */

require_once dirname(__DIR__) . '/repositories/ModelTypeRepository.php';
require_once dirname(__DIR__) . '/services/PermissionService.php';

class ModelTypesController {
    public static function handle(): void {
        if (empty($_SESSION['user'])) {
            header('Location: /login', true, 302);
            exit;
        }

        $currentUser = $_SESSION['user'];

        if (!PermissionService::canAccess($currentUser, 'model-types')) {
            http_response_code(403);
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access the Model Types screen.</p><p><a href='/'>Return to Dashboard</a></p></body></html>";
            exit;
        }

        $canWrite = PermissionService::canWrite($currentUser, 'model-types');
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $action = $_GET['action'] ?? $_POST['action'] ?? null;
        $editModelType = null;

        if ($requestMethod === 'POST') {
            try {
                if (!$canWrite) {
                    throw new Exception("You only have read-only access to the Model Types screen.");
                }

                switch ($action) {
                    case 'create':
                        $name = trim($_POST['name'] ?? '');

                        if ($name === '') {
                            throw new Exception("Model Type Name is required.");
                        }

                        if (ModelTypeRepository::nameExists($name)) {
                            throw new Exception("A model type named '{$name}' already exists.");
                        }

                        ModelTypeRepository::create($name);

                        $_SESSION['flash_success'] = "Model type '{$name}' created successfully.";
                        header('Location: /model-types', true, 302);
                        exit;

                    case 'update':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid model type ID specified for update.");
                        }

                        $existing = ModelTypeRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Model type not found.");
                        }

                        $name = trim($_POST['name'] ?? '');
                        if ($name === '') {
                            throw new Exception("Model Type Name is required.");
                        }

                        if (ModelTypeRepository::nameExists($name, $id)) {
                            throw new Exception("Another model type named '{$name}' already exists.");
                        }

                        ModelTypeRepository::update($id, $name);

                        $_SESSION['flash_success'] = "Model type '{$name}' updated successfully.";
                        header('Location: /model-types', true, 302);
                        exit;

                    case 'delete':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid model type ID specified for deletion.");
                        }

                        $existing = ModelTypeRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Model type not found.");
                        }

                        ModelTypeRepository::delete($id);
                        $_SESSION['flash_success'] = "Model type '{$existing['name']}' deleted successfully.";
                        header('Location: /model-types', true, 302);
                        exit;
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                if ($action === 'update' && !empty($_POST['id'])) {
                    $editModelType = ModelTypeRepository::findById((int) $_POST['id']);
                }
            }
        } elseif ($action === 'edit' && $canWrite) {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id > 0) {
                $editModelType = ModelTypeRepository::findById($id);
                if (!$editModelType) {
                    $error = "Model type not found.";
                }
            }
        }

        $pagination = ModelTypeRepository::getPaginated([
            'search'   => $_GET['search'] ?? '',
            'sort'     => $_GET['sort'] ?? 'id',
            'dir'      => $_GET['dir'] ?? 'asc',
            'page'     => $_GET['page'] ?? 1,
            'per_page' => $_GET['per_page'] ?? 25,
        ]);
        $modelTypes = $pagination['items'];
        require dirname(__DIR__) . '/views/model_types.php';
    }
}
