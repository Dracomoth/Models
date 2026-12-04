<?php
$pgTotal       = (int) ($pagination['total'] ?? 0);
$pgPage        = (int) ($pagination['page'] ?? 1);
$pgPerPage     = (int) ($pagination['per_page'] ?? 25);
$pgTotalPages  = (int) ($pagination['total_pages'] ?? 1);
$pgSort        = (string) ($pagination['sort'] ?? 'id');
$pgDir         = (string) ($pagination['dir'] ?? 'asc');
$pgImageNumber = (string) ($pagination['image_number'] ?? '');
$pgBaseModelId = (int) ($pagination['base_model_id'] ?? 0);

$showFrom = $pgTotal === 0 ? 0 : (($pgPage - 1) * $pgPerPage) + 1;
$showTo   = $pgTotal === 0 ? 0 : min($pgPage * $pgPerPage, $pgTotal);

$buildGridUrl = function (array $overrides = []) use ($pgImageNumber, $pgBaseModelId, $pgPerPage, $pgPage, $pgSort, $pgDir): string {
    $params = array_merge([
        'image_number'  => $pgImageNumber,
        'base_model_id' => $pgBaseModelId,
        'per_page'      => $pgPerPage,
        'page'          => $pgPage,
        'sort'          => $pgSort,
        'dir'           => $pgDir,
    ], $overrides);

    if ($params['image_number'] === '') {
        unset($params['image_number']);
    }
    if ((int) $params['base_model_id'] <= 0) {
        unset($params['base_model_id']);
    }

    return '/base-prompts?' . http_build_query($params);
};

$renderSortIndicator = function (string $col) use ($pgSort, $pgDir): string {
    if ($pgSort === $col) {
        return $pgDir === 'asc' ? '▲' : '▼';
    }
    return '↕';
};

$cssPath = dirname(__DIR__, 2) . '/assets/css/style.css';
$cssVer  = file_exists($cssPath) ? (string) filemtime($cssPath) : '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Base Prompts - AI Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= htmlspecialchars($cssVer, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container page-content">
        <div class="page-header">
            <div>
                <h1>Base Prompts</h1>
                <p class="text-muted">Manage standard positive and negative test prompts per base model.</p>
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
                <!-- Left Column: Base Prompt Form                               -->
                <!-- =========================================================== -->
                <div class="card form-card crud-form-card" id="base-prompt-form-card">
                    <div class="crud-form-header">
                        <h2 class="crud-form-title">
                            <?= $editBasePrompt ? 'EDIT BASE PROMPT' : 'NEW BASE PROMPT' ?>
                        </h2>
                        <span class="crud-id-pill">
                            <?= $editBasePrompt ? '#' . (int) $editBasePrompt['id'] : '(Auto ID)' ?>
                        </span>
                    </div>

                    <form method="POST" action="/base-prompts" id="base-prompt-form">
                        <input type="hidden" name="action" value="<?= $editBasePrompt ? 'update' : 'create' ?>">
                        <?php if ($editBasePrompt): ?>
                            <input type="hidden" name="id" value="<?= (int) $editBasePrompt['id'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="base_model_id">Base Model *</label>
                            <select id="base_model_id" name="base_model_id" required class="form-control">
                                <option value="">-- Choose Base Model --</option>
                                <?php
                                $selBase = (int) ($editBasePrompt['base_model_id'] ?? ($_POST['base_model_id'] ?? 0));
                                foreach ($baseModels as $bm):
                                ?>
                                    <option value="<?= (int) $bm['id'] ?>" <?= $selBase === (int) $bm['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($bm['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="image_number">Image Number *</label>
                            <input type="number" id="image_number" name="image_number" required step="1"
                                   value="<?= htmlspecialchars((string) ($editBasePrompt['image_number'] ?? ($_POST['image_number'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="e.g. 1">
                        </div>

                        <div class="form-group">
                            <label for="positive">Positive Prompt *</label>
                            <textarea id="positive" name="positive" required class="form-control" rows="4"
                                      placeholder="masterpiece, best quality, 1girl..."><?= htmlspecialchars($editBasePrompt['positive'] ?? ($_POST['positive'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="negative">Negative Prompt</label>
                            <textarea id="negative" name="negative" class="form-control" rows="3"
                                      placeholder="lowres, bad anatomy, watermark..."><?= htmlspecialchars($editBasePrompt['negative'] ?? ($_POST['negative'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Save Base Prompt</span>
                        </button>
                    </form>

                    <div class="crud-btn-row">
                        <a href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>" data-href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>" class="btn crud-btn-new">+ New</a>

                        <?php if ($editBasePrompt): ?>
                            <form method="POST" action="/base-prompts" class="inline-form" style="width: 100%;"
                                  onsubmit="return confirm('Delete base prompt #<?= (int) $editBasePrompt['id'] ?>?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $editBasePrompt['id'] ?>">
                                <button type="submit" class="btn crud-btn-delete">Delete</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn crud-btn-delete" disabled title="Select a record from the grid to delete">Delete</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- =============================================================== -->
            <!-- Right Column: Server-Side Paginated Base Prompts Grid           -->
            <!-- =============================================================== -->
            <div class="grid-card" id="base-prompts-grid-card">
                <!-- Toolbar: Filter by Prompt/Model, Base Model & Display Rows -->
                <form method="GET" action="/base-prompts" class="crud-toolbar" id="grid-filter-form">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($pgSort, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="dir" value="<?= htmlspecialchars($pgDir, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="page" value="1">

                    <div style="display: flex; align-items: center; gap: 0.65rem; flex: 1 1 320px; flex-wrap: wrap;">
                        <div class="crud-search-box" style="max-width: 220px;">
                            <span class="crud-search-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                            </span>
                            <input type="number"
                                   id="grid-filter-image-number"
                                   name="image_number"
                                   data-ajax-filter="true"
                                   class="crud-search-input"
                                   value="<?= htmlspecialchars($pgImageNumber, ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="Filter by image #..."
                                   aria-label="Filter base prompts by image number">
                        </div>

                        <select id="grid-filter-base-model" name="base_model_id" class="crud-display-select" data-auto-submit="true" aria-label="Filter by base model">
                            <option value="0">All Base Models</option>
                            <?php foreach ($baseModels as $bm): ?>
                                <option value="<?= (int) $bm['id'] ?>" <?= $pgBaseModelId === (int) $bm['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($bm['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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

                <!-- Data Table -->
                <div class="table-responsive">
                    <table class="table" id="base-prompts-table">
                        <thead>
                            <tr>
                                <?php
                                $columns = [
                                    'id'              => 'ID',
                                    'base_model_name' => 'BASE MODEL',
                                    'image_number'    => 'IMAGE #',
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
                        <tbody id="base-prompts-tbody">
                            <?php if (empty($basePrompts)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted" style="padding: 2rem;">
                                        <?= ($pgImageNumber !== '' || $pgBaseModelId > 0) ? 'No base prompts match your filter.' : 'No base prompts registered yet.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($basePrompts as $bp): ?>
                                    <?php
                                    $rowId = (int) $bp['id'];
                                    $isSelected = $editBasePrompt && ((int) $editBasePrompt['id'] === $rowId);
                                    $editUrl = $buildGridUrl(['action' => 'edit', 'id' => $rowId]);
                                    ?>
                                    <tr class="<?= !empty($canWrite) ? 'crud-row-clickable' : '' ?> <?= $isSelected ? 'is-selected' : '' ?>"
                                        <?php if (!empty($canWrite)): ?>
                                            data-href="<?= htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            title="Click to edit prompt #<?= $rowId ?>"
                                        <?php endif; ?>>
                                        <td><span class="badge badge-primary">#<?= $rowId ?></span></td>
                                        <td><span class="badge"><?= htmlspecialchars($bp['base_model_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="font-semibold"><?= (int) $bp['image_number'] ?></td>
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

                        <form method="GET" action="/base-prompts" class="crud-jump-box">
                            <?php if ($pgImageNumber !== ''): ?>
                                <input type="hidden" name="image_number" value="<?= htmlspecialchars($pgImageNumber, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                            <?php if ($pgBaseModelId > 0): ?>
                                <input type="hidden" name="base_model_id" value="<?= $pgBaseModelId ?>">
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
