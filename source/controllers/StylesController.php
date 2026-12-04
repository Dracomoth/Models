<?php
/**
 * Styles Controller
 *
 * Handles CRUD management for AI styles linked to model_types.
 */

require_once dirname(__DIR__) . '/repositories/StyleRepository.php';
require_once dirname(__DIR__) . '/repositories/ModelTypeRepository.php';
require_once dirname(__DIR__) . '/services/PermissionService.php';

class StylesController {
    public static function handle(): void {
        if (empty($_SESSION['user'])) {
            header('Location: /login', true, 302);
            exit;
        }

        $currentUser = $_SESSION['user'];

        if (!PermissionService::canAccess($currentUser, 'styles')) {
            http_response_code(403);
            echo "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>403 Forbidden</h1><p>You do not have permission to access the Styles screen.</p><p><a href='/'>Return to Dashboard</a></p></body></html>";
            exit;
        }

        $canWrite = PermissionService::canWrite($currentUser, 'styles');
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $action = $_GET['action'] ?? $_POST['action'] ?? null;
        $editStyle = null;

        if ($requestMethod === 'POST') {
            try {
                if (!$canWrite) {
                    throw new Exception("You only have read-only access to the Styles screen.");
                }

                switch ($action) {
                    case 'create':
                        $modelTypeId = (int) ($_POST['model_type_id'] ?? 0);
                        $name = trim($_POST['name'] ?? '');

                        if ($modelTypeId <= 0 || $name === '') {
                            throw new Exception("Both Model Type and Style Name are required.");
                        }

                        if (!ModelTypeRepository::findById($modelTypeId)) {
                            throw new Exception("Selected Model Type is invalid.");
                        }

                        if (StyleRepository::nameExistsInModelType($name, $modelTypeId)) {
                            throw new Exception("A style named '{$name}' already exists for this model type.");
                        }

                        StyleRepository::create([
                            'model_type_id' => $modelTypeId,
                            'name'          => $name,
                        ]);

                        $_SESSION['flash_success'] = "Style '{$name}' created successfully.";
                        header('Location: /styles', true, 302);
                        exit;

                    case 'update':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid style ID specified for update.");
                        }

                        $existing = StyleRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Style not found.");
                        }

                        $modelTypeId = (int) ($_POST['model_type_id'] ?? 0);
                        $name = trim($_POST['name'] ?? '');

                        if ($modelTypeId <= 0 || $name === '') {
                            throw new Exception("Both Model Type and Style Name are required.");
                        }

                        if (!ModelTypeRepository::findById($modelTypeId)) {
                            throw new Exception("Selected Model Type is invalid.");
                        }

                        if (StyleRepository::nameExistsInModelType($name, $modelTypeId, $id)) {
                            throw new Exception("Another style named '{$name}' already exists for this model type.");
                        }

                        StyleRepository::update($id, [
                            'model_type_id' => $modelTypeId,
                            'name'          => $name,
                        ]);

                        $_SESSION['flash_success'] = "Style '{$name}' updated successfully.";
                        header('Location: /styles', true, 302);
                        exit;

                    case 'delete':
                        $id = (int) ($_POST['id'] ?? 0);
                        if ($id <= 0) {
                            throw new Exception("Invalid style ID specified for deletion.");
                        }

                        $existing = StyleRepository::findById($id);
                        if (!$existing) {
                            throw new Exception("Style not found.");
                        }

                        StyleRepository::delete($id);
                        $_SESSION['flash_success'] = "Style '{$existing['name']}' deleted successfully.";
                        header('Location: /styles', true, 302);
                        exit;
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                if ($action === 'update' && !empty($_POST['id'])) {
                    $editStyle = StyleRepository::findById((int) $_POST['id']);
                }
            }
        } elseif ($action === 'edit' && $canWrite) {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id > 0) {
                $editStyle = StyleRepository::findById($id);
                if (!$editStyle) {
                    $error = "Style not found.";
                }
            }
        }

        $modelTypes = ModelTypeRepository::getAll();
        $pagination = StyleRepository::getPaginated([
            'search'        => $_GET['search'] ?? '',
            'model_type_id' => $_GET['model_type_id'] ?? 0,
            'sort'          => $_GET['sort'] ?? 'id',
            'dir'           => $_GET['dir'] ?? 'asc',
            'page'          => $_GET['page'] ?? 1,
            'per_page'      => $_GET['per_page'] ?? 25,
        ]);
        $styles = $pagination['items'];
        require dirname(__DIR__) . '/views/styles.php';
    }
}
