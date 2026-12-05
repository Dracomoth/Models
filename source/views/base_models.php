<?php
$pgTotal      = (int) ($pagination['total'] ?? 0);
$pgPage       = (int) ($pagination['page'] ?? 1);
$pgPerPage    = (int) ($pagination['per_page'] ?? 25);
$pgTotalPages = (int) ($pagination['total_pages'] ?? 1);
$pgSort       = (string) ($pagination['sort'] ?? 'id');
$pgDir        = (string) ($pagination['dir'] ?? 'asc');
$pgSearch     = (string) ($pagination['search'] ?? '');

$showFrom = $pgTotal === 0 ? 0 : (($pgPage - 1) * $pgPerPage) + 1;
$showTo   = $pgTotal === 0 ? 0 : min($pgPage * $pgPerPage, $pgTotal);

$buildGridUrl = function (array $overrides = []) use ($pgSearch, $pgPerPage, $pgPage, $pgSort, $pgDir): string {
    $params = array_merge([
        'search'   => $pgSearch,
        'per_page' => $pgPerPage,
        'page'     => $pgPage,
        'sort'     => $pgSort,
        'dir'      => $pgDir,
    ], $overrides);

    if ($params['search'] === '') {
        unset($params['search']);
    }

    return '/base-models?' . http_build_query($params);
};

$renderSortIndicator = function (string $col) use ($pgSort, $pgDir): string {
    if ($pgSort === $col) {
        return $pgDir === 'asc' ? '▲' : '▼';
    }
    return '↕';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Base Models - AI Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container page-content">
        <div class="page-header">
            <div>
                <h1>Base Models</h1>
                <p class="text-muted">Register and manage foundation AI image generation models.</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="crud-split-layout" style="<?= empty($canWrite) ? 'grid-template-columns: 1fr;' : '' ?>">
            <?php if (!empty($canWrite)): ?>
                <!-- =========================================================== -->
                <!-- Left Column: Base Model Form                                -->
                <!-- =========================================================== -->
                <div class="card form-card crud-form-card" id="base-model-form-card">
                    <div class="crud-form-header">
                        <h2 class="crud-form-title">
                            <?= $editModel ? 'EDIT BASE MODEL' : 'NEW BASE MODEL' ?>
                        </h2>
                        <span class="crud-id-pill">
                            <?= $editModel ? '#' . (int) $editModel['id'] : '(Auto ID)' ?>
                        </span>
                    </div>

                    <form method="POST" action="/base-models" id="base-model-form">
                        <input type="hidden" name="action" value="<?= $editModel ? 'update' : 'create' ?>">
                        <?php if ($editModel): ?>
                            <input type="hidden" name="id" value="<?= (int) $editModel['id'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="name">Model Name *</label>
                            <input type="text" id="name" name="name" required maxlength="100"
                                   value="<?= htmlspecialchars($editModel['name'] ?? ($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="e.g. Stable Diffusion XL 1.0">
                        </div>

                        <div class="form-group">
                            <label for="url">Model URL *</label>
                            <input type="url" id="url" name="url" required maxlength="500"
                                   value="<?= htmlspecialchars($editModel['url'] ?? ($_POST['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="https://huggingface.co/...">
                        </div>

                        <div class="form-group">
                            <?php
                            $isExternal = false;
                            if ($editModel) {
                                $isExternal = !empty($editModel['external']);
                            } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                                $isExternal = isset($_POST['external']);
                            }
                            ?>
                            <label class="checkbox-label">
                                <input type="checkbox" name="external" value="1" <?= $isExternal ? 'checked' : '' ?>>
                                <span>External Base Model (exclude from dropdowns)</span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Save Base Model</span>
                        </button>
                    </form>

                    <div class="crud-btn-row">
                        <a href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>" data-href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>" class="btn crud-btn-new">+ New</a>

                        <?php if ($editModel): ?>
                            <form method="POST" action="/base-models" class="inline-form" style="width: 100%;"
                                  onsubmit="return confirm('Delete base model <?= htmlspecialchars(addslashes($editModel['name']), ENT_QUOTES, 'UTF-8') ?>?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $editModel['id'] ?>">
                                <button type="submit" class="btn crud-btn-delete">Delete</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn crud-btn-delete" disabled title="Select a record from the grid to delete">Delete</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- =============================================================== -->
            <!-- Right Column: Server-Side Paginated Base Models Grid            -->
            <!-- =============================================================== -->
            <div class="grid-card" id="base-models-grid-card">
                <!-- Toolbar: Filter by Name & Display Rows -->
                <form method="GET" action="/base-models" class="crud-toolbar" id="grid-filter-form">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($pgSort, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="dir" value="<?= htmlspecialchars($pgDir, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="page" value="1">

                    <div class="crud-search-box">
                        <span class="crud-search-icon" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                        </span>
                        <input type="text"
                               id="grid-filter-name"
                               name="search"
                               class="crud-search-input"
                               value="<?= htmlspecialchars($pgSearch, ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Type to filter by name..."
                               aria-label="Filter base models by name">
                    </div>

                    <div class="crud-display-control">
                        <label for="grid-page-size">Display:</label>
                        <select id="grid-page-size" name="per_page" class="crud-display-select" data-auto-submit="true">
                            <?php foreach ([10, 25, 50, 100] as $optSize): ?>
                                <option value="<?= $optSize ?>" <?= $pgPerPage === $optSize ? 'selected' : '' ?>><?= $optSize ?> rows</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>

                <!-- Data Table (No URL column) -->
                <div class="table-responsive">
                    <table class="table" id="base-models-table">
                        <thead>
                            <tr>
                                <?php
                                $columns = [
                                    'id'       => 'ID',
                                    'name'     => 'NAME',
                                    'external' => 'EXTERNAL',
                                ];
                                foreach ($columns as $colKey => $colLabel):
                                    $nextDir = ($pgSort === $colKey && $pgDir === 'asc') ? 'desc' : 'asc';
                                    $sortUrl = $buildGridUrl(['sort' => $colKey, 'dir' => $nextDir, 'page' => 1]);
                                    $isSorted = ($pgSort === $colKey);
                                ?>
                                    <th class="crud-th-sortable <?= $isSorted ? 'is-sorted' : '' ?>"
                                        data-href="<?= htmlspecialchars($sortUrl, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= $colLabel ?>
                                        <span class="crud-sort-indicator"><?= $renderSortIndicator($colKey) ?></span>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody id="base-models-tbody">
                            <?php if (empty($baseModels)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted" style="padding: 2rem;">
                                        <?= $pgSearch !== '' ? 'No base models match your filter.' : 'No base models registered yet.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($baseModels as $model): ?>
                                    <?php
                                    $rowId = (int) $model['id'];
                                    $isSelected = $editModel && ((int) $editModel['id'] === $rowId);
                                    $editUrl = $buildGridUrl(['action' => 'edit', 'id' => $rowId]);
                                    ?>
                                    <tr class="<?= !empty($canWrite) ? 'crud-row-clickable' : '' ?> <?= $isSelected ? 'is-selected' : '' ?>"
                                        <?php if (!empty($canWrite)): ?>
                                            data-href="<?= htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            title="Click to edit <?= htmlspecialchars($model['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?php endif; ?>>
                                        <td><span class="badge badge-primary">#<?= $rowId ?></span></td>
                                        <td class="font-semibold"><?= htmlspecialchars($model['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?php if (!empty($model['external'])): ?>
                                                <span class="badge badge-incomplete-amber">External</span>
                                            <?php else: ?>
                                                <span class="badge badge-not-fav">No</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination & Navigation Footer -->
                <div class="crud-pagination-bar">
                    <div class="crud-pagination-info">
                        Showing <strong><?= $showFrom ?></strong> to <strong><?= $showTo ?></strong> of <strong><?= $pgTotal ?></strong> entries
                    </div>

                    <div class="crud-pagination-controls">
                        <button type="button" class="crud-page-btn"
                                <?= $pgPage <= 1 ? 'disabled' : '' ?>
                                data-href="<?= htmlspecialchars($buildGridUrl(['page' => 1]), ENT_QUOTES, 'UTF-8') ?>">&laquo; First</button>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage <= 1 ? 'disabled' : '' ?>
                                data-href="<?= htmlspecialchars($buildGridUrl(['page' => max(1, $pgPage - 1)]), ENT_QUOTES, 'UTF-8') ?>">&lsaquo; Prev</button>

                        <span class="crud-page-status">Page <strong><?= $pgPage ?></strong> of <strong><?= $pgTotalPages ?></strong></span>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage >= $pgTotalPages ? 'disabled' : '' ?>
                                data-href="<?= htmlspecialchars($buildGridUrl(['page' => min($pgTotalPages, $pgPage + 1)]), ENT_QUOTES, 'UTF-8') ?>">Next &rsaquo;</button>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage >= $pgTotalPages ? 'disabled' : '' ?>
                                data-href="<?= htmlspecialchars($buildGridUrl(['page' => $pgTotalPages]), ENT_QUOTES, 'UTF-8') ?>">Last &raquo;</button>

                        <span class="crud-nav-divider"></span>

                        <form method="GET" action="/base-models" class="crud-jump-box">
                            <?php if ($pgSearch !== ''): ?>
                                <input type="hidden" name="search" value="<?= htmlspecialchars($pgSearch, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                            <input type="hidden" name="per_page" value="<?= $pgPerPage ?>">
                            <input type="hidden" name="sort" value="<?= htmlspecialchars($pgSort, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="dir" value="<?= htmlspecialchars($pgDir, ENT_QUOTES, 'UTF-8') ?>">
                            <label for="grid-jump-input">Jump:</label>
                            <input type="number" id="grid-jump-input" name="page" class="crud-jump-input"
                                   min="1" max="<?= $pgTotalPages ?>" value="<?= $pgPage ?>" aria-label="Jump to page">
                            <button type="submit" class="crud-jump-go">Go</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/layout/footer.php'; ?>
</body>
</html>
