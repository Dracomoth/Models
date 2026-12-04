<?php
$pgTotal       = (int) ($pagination['total'] ?? 0);
$pgPage        = (int) ($pagination['page'] ?? 1);
$pgPerPage     = (int) ($pagination['per_page'] ?? 25);
$pgTotalPages  = (int) ($pagination['total_pages'] ?? 1);
$pgSort        = (string) ($pagination['sort'] ?? 'id');
$pgDir         = (string) ($pagination['dir'] ?? 'asc');
$pgSearch      = (string) ($pagination['search'] ?? '');
$pgModelTypeId = (int) ($pagination['model_type_id'] ?? 0);

$showFrom = $pgTotal === 0 ? 0 : (($pgPage - 1) * $pgPerPage) + 1;
$showTo   = $pgTotal === 0 ? 0 : min($pgPage * $pgPerPage, $pgTotal);

$buildGridUrl = function (array $overrides = []) use ($pgSearch, $pgModelTypeId, $pgPerPage, $pgPage, $pgSort, $pgDir): string {
    $params = array_merge([
        'search'        => $pgSearch,
        'model_type_id' => $pgModelTypeId,
        'per_page'      => $pgPerPage,
        'page'          => $pgPage,
        'sort'          => $pgSort,
        'dir'           => $pgDir,
    ], $overrides);

    if ($params['search'] === '') {
        unset($params['search']);
    }
    if ((int) $params['model_type_id'] <= 0) {
        unset($params['model_type_id']);
    }

    return '/styles?' . http_build_query($params);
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
    <title>Styles - AI Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container page-content">
        <div class="page-header">
            <div>
                <h1>Styles</h1>
                <p class="text-muted">Manage visual styles linked to AI model types.</p>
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
                <!-- Left Column: Style Form                                     -->
                <!-- =========================================================== -->
                <div class="card form-card crud-form-card" id="style-form-card">
                    <div class="crud-form-header">
                        <h2 class="crud-form-title">
                            <?= $editStyle ? 'EDIT STYLE' : 'NEW STYLE' ?>
                        </h2>
                        <span class="crud-id-pill">
                            <?= $editStyle ? '#' . (int) $editStyle['id'] : '(Auto ID)' ?>
                        </span>
                    </div>

                    <form method="POST" action="/styles" id="style-form">
                        <input type="hidden" name="action" value="<?= $editStyle ? 'update' : 'create' ?>">
                        <?php if ($editStyle): ?>
                            <input type="hidden" name="id" value="<?= (int) $editStyle['id'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="model_type_id">Model Type *</label>
                            <select id="model_type_id" name="model_type_id" required class="form-control">
                                <option value="">-- Choose Model Type --</option>
                                <?php
                                $selectedModelTypeId = (int) ($editStyle['model_type_id'] ?? ($_POST['model_type_id'] ?? 0));
                                foreach ($modelTypes as $mt):
                                ?>
                                    <option value="<?= (int) $mt['id'] ?>" <?= $selectedModelTypeId === (int) $mt['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($mt['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="name">Style Name *</label>
                            <input type="text" id="name" name="name" required maxlength="100"
                                   value="<?= htmlspecialchars($editStyle['name'] ?? ($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="e.g. Photorealistic, Anime, Cyberpunk...">
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Save Style</span>
                        </button>
                    </form>

                    <div class="crud-btn-row">
                        <a href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>" class="btn crud-btn-new">+ New</a>

                        <?php if ($editStyle): ?>
                            <form method="POST" action="/styles" class="inline-form" style="width: 100%;"
                                  onsubmit="return confirm('Delete style <?= htmlspecialchars(addslashes($editStyle['name']), ENT_QUOTES, 'UTF-8') ?>?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $editStyle['id'] ?>">
                                <button type="submit" class="btn crud-btn-delete">Delete</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn crud-btn-delete" disabled title="Select a record from the grid to delete">Delete</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- =============================================================== -->
            <!-- Right Column: Server-Side Paginated Styles Grid                 -->
            <!-- =============================================================== -->
            <div class="grid-card" id="styles-grid-card">
                <!-- Toolbar: Filter by Name, Model Type & Display Rows -->
                <form method="GET" action="/styles" class="crud-toolbar" id="grid-filter-form">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($pgSort, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="dir" value="<?= htmlspecialchars($pgDir, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="page" value="1">

                    <div style="display: flex; align-items: center; gap: 0.65rem; flex: 1 1 320px; flex-wrap: wrap;">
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
                                   aria-label="Filter styles by name">
                        </div>

                        <select id="grid-filter-model-type" name="model_type_id" class="crud-display-select" onchange="this.form.submit()" aria-label="Filter by model type">
                            <option value="0">All Model Types</option>
                            <?php foreach ($modelTypes as $mt): ?>
                                <option value="<?= (int) $mt['id'] ?>" <?= $pgModelTypeId === (int) $mt['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($mt['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="crud-display-control">
                        <label for="grid-page-size">Display:</label>
                        <select id="grid-page-size" name="per_page" class="crud-display-select" onchange="this.form.submit()">
                            <?php foreach ([10, 25, 50, 100] as $optSize): ?>
                                <option value="<?= $optSize ?>" <?= $pgPerPage === $optSize ? 'selected' : '' ?>><?= $optSize ?> rows</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>

                <!-- Data Table -->
                <div class="table-responsive">
                    <table class="table" id="styles-table">
                        <thead>
                            <tr>
                                <?php
                                $columns = [
                                    'id'              => 'ID',
                                    'name'            => 'STYLE',
                                    'model_type_name' => 'MODEL TYPE',
                                ];
                                foreach ($columns as $colKey => $colLabel):
                                    $nextDir = ($pgSort === $colKey && $pgDir === 'asc') ? 'desc' : 'asc';
                                    $sortUrl = $buildGridUrl(['sort' => $colKey, 'dir' => $nextDir, 'page' => 1]);
                                    $isSorted = ($pgSort === $colKey);
                                ?>
                                    <th class="crud-th-sortable <?= $isSorted ? 'is-sorted' : '' ?>"
                                        onclick="window.location.href='<?= htmlspecialchars($sortUrl, ENT_QUOTES, 'UTF-8') ?>'">
                                        <?= $colLabel ?>
                                        <span class="crud-sort-indicator"><?= $renderSortIndicator($colKey) ?></span>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody id="styles-tbody">
                            <?php if (empty($styles)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted" style="padding: 2rem;">
                                        <?= ($pgSearch !== '' || $pgModelTypeId > 0) ? 'No styles match your filter.' : 'No styles registered yet.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($styles as $style): ?>
                                    <?php
                                    $rowId = (int) $style['id'];
                                    $isSelected = $editStyle && ((int) $editStyle['id'] === $rowId);
                                    $editUrl = $buildGridUrl(['action' => 'edit', 'id' => $rowId]);
                                    ?>
                                    <tr class="<?= !empty($canWrite) ? 'crud-row-clickable' : '' ?> <?= $isSelected ? 'is-selected' : '' ?>"
                                        <?php if (!empty($canWrite)): ?>
                                            onclick="window.location.href='<?= htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') ?>'"
                                            title="Click to edit <?= htmlspecialchars($style['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?php endif; ?>>
                                        <td><span class="badge badge-primary">#<?= $rowId ?></span></td>
                                        <td class="font-semibold"><?= htmlspecialchars($style['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><span class="badge"><?= htmlspecialchars($style['model_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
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
                                onclick="window.location.href='<?= htmlspecialchars($buildGridUrl(['page' => 1]), ENT_QUOTES, 'UTF-8') ?>'">&laquo; First</button>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage <= 1 ? 'disabled' : '' ?>
                                onclick="window.location.href='<?= htmlspecialchars($buildGridUrl(['page' => max(1, $pgPage - 1)]), ENT_QUOTES, 'UTF-8') ?>'">&lsaquo; Prev</button>

                        <span class="crud-page-status">Page <strong><?= $pgPage ?></strong> of <strong><?= $pgTotalPages ?></strong></span>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage >= $pgTotalPages ? 'disabled' : '' ?>
                                onclick="window.location.href='<?= htmlspecialchars($buildGridUrl(['page' => min($pgTotalPages, $pgPage + 1)]), ENT_QUOTES, 'UTF-8') ?>'">Next &rsaquo;</button>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage >= $pgTotalPages ? 'disabled' : '' ?>
                                onclick="window.location.href='<?= htmlspecialchars($buildGridUrl(['page' => $pgTotalPages]), ENT_QUOTES, 'UTF-8') ?>'">Last &raquo;</button>

                        <span class="crud-nav-divider"></span>

                        <form method="GET" action="/styles" class="crud-jump-box">
                            <?php if ($pgSearch !== ''): ?>
                                <input type="hidden" name="search" value="<?= htmlspecialchars($pgSearch, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                            <?php if ($pgModelTypeId > 0): ?>
                                <input type="hidden" name="model_type_id" value="<?= $pgModelTypeId ?>">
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

    <script>
    (function () {
        const filterInput = document.getElementById('grid-filter-name');
        const filterForm = document.getElementById('grid-filter-form');
        let debounceTimer = null;

        if (filterInput && filterForm) {
            filterInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    filterForm.submit();
                }, 400);
            });
        }
    })();
    </script>
</body>
</html>
