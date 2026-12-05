<?php
$pgTotal       = (int) ($pagination['total'] ?? 0);
$pgPage        = (int) ($pagination['page'] ?? 1);
$pgPerPage     = (int) ($pagination['per_page'] ?? 25);
$pgTotalPages  = (int) ($pagination['total_pages'] ?? 1);
$pgSort        = (string) ($pagination['sort'] ?? 'id');
$pgDir         = (string) ($pagination['dir'] ?? 'asc');
$pgSearch      = (string) ($pagination['search'] ?? '');
$pgBaseModelId = (int) ($pagination['base_model_id'] ?? 0);

$showFrom = $pgTotal === 0 ? 0 : (($pgPage - 1) * $pgPerPage) + 1;
$showTo   = $pgTotal === 0 ? 0 : min($pgPage * $pgPerPage, $pgTotal);

$buildGridUrl = function (array $overrides = []) use ($pgSearch, $pgBaseModelId, $pgPerPage, $pgPage, $pgSort, $pgDir): string {
    $params = array_merge([
        'search'        => $pgSearch,
        'base_model_id' => $pgBaseModelId,
        'per_page'      => $pgPerPage,
        'page'          => $pgPage,
        'sort'          => $pgSort,
        'dir'           => $pgDir,
    ], $overrides);

    if ($params['search'] === '') unset($params['search']);
    if ((int) $params['base_model_id'] <= 0) unset($params['base_model_id']);

    return '/external-generations?' . http_build_query($params);
};

$renderSortIndicator = function (string $col) use ($pgSort, $pgDir): string {
    if ($pgSort === $col) {
        return $pgDir === 'asc' ? '▲' : '▼';
    }
    return '↕';
};

$currentGuid    = $editGen['image_guid'] ?? '';
$primaryImgUrl  = $editImageUrls['primary'] ?? '';
$fallbackImgUrl = $editImageUrls['fallback'] ?? '';
$cssPath        = dirname(__DIR__, 2) . '/assets/css/style.css';
$cssVer         = file_exists($cssPath) ? (string) filemtime($cssPath) : '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>External Generations - AI Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= htmlspecialchars($cssVer, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container container-wide page-content">
        <div class="page-header">
            <div>
                <h1>External Generations</h1>
                <p class="text-muted">Manage generations from external AI platforms and models stored in Backblaze B2.</p>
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

        <div class="crud-split-layout crud-split-layout-wide" style="<?= empty($canWrite) ? 'grid-template-columns: 1fr;' : '' ?>">
            <?php if (!empty($canWrite)): ?>
                <!-- =========================================================== -->
                <!-- Left Column: External Generation Form                       -->
                <!-- =========================================================== -->
                <div class="card form-card crud-form-card" id="external-gen-form-card">
                    <div class="crud-form-header">
                        <h2 class="crud-form-title">
                            <?= $editGen ? 'EDIT EXTERNAL GENERATION' : 'NEW EXTERNAL GENERATION' ?>
                        </h2>
                        <span class="crud-id-pill">
                            <?= $editGen ? '#' . (int) $editGen['id'] : '(Auto ID)' ?>
                        </span>
                    </div>

                    <form method="POST" action="/external-generations" id="external-gen-form" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?= $editGen ? 'update' : 'create' ?>">
                        <?php if ($editGen): ?>
                            <input type="hidden" name="id" value="<?= (int) $editGen['id'] ?>">
                        <?php endif; ?>
                        <input type="hidden" name="remove_image" id="remove_image_flag" value="0">
                        <input type="file" name="image_file" id="image_file_input"
                               accept="image/png,image/jpeg,image/jpg,image/webp,image/gif"
                               style="display: none;">

                        <!-- Prominent Generated Image Box -->
                        <div class="model-image-box">
                            <div class="model-image-box-title">GENERATED IMAGE</div>
                            <div class="model-image-dropzone model-image-dropzone-prominent" id="model-image-dropzone">
                                <?php if ($primaryImgUrl !== ''): ?>
                                    <img src="<?= htmlspecialchars($primaryImgUrl, ENT_QUOTES, 'UTF-8') ?>"
                                         data-fallback="<?= htmlspecialchars($fallbackImgUrl ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                         alt="External Generation Image"
                                         id="model-image-preview"
                                         class="model-image-preview"
                                         onerror="if(this.dataset.fallback && !this.dataset.fellback){this.dataset.fellback='1';this.src=this.dataset.fallback;return;} this.style.display='none'; document.getElementById('model-image-placeholder').style.display='flex'; document.getElementById('btn-remove-image').disabled=true;">
                                    <div class="model-image-placeholder" id="model-image-placeholder" style="display: none;">
                                <?php else: ?>
                                    <img src="" alt="External Generation Image" id="model-image-preview" class="model-image-preview" style="display: none;">
                                    <div class="model-image-placeholder" id="model-image-placeholder">
                                <?php endif; ?>
                                        <span class="model-image-placeholder-icon" aria-hidden="true">🖼️</span>
                                        <span class="model-image-placeholder-title">Upload Image</span>
                                        <span class="model-image-placeholder-sub">
                                            <?= $currentGuid !== '' ? htmlspecialchars($currentGuid . '.webp', ENT_QUOTES, 'UTF-8') : '&lt;GUID&gt;.webp' ?>
                                        </span>
                                    </div>
                            </div>

                            <div class="crud-btn-row">
                                <button type="button" class="btn crud-btn-new" id="btn-browse-image">Browse</button>
                                <button type="button" class="btn crud-btn-delete" id="btn-remove-image" <?= $primaryImgUrl === '' ? 'disabled' : '' ?>>Remove</button>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="base_model_id">Base Model (External) *</label>
                                <select id="base_model_id" name="base_model_id" required class="form-control">
                                    <option value="">-- Choose External Base Model --</option>
                                    <?php
                                    $selBase = (int) ($editGen['base_model_id'] ?? ($_POST['base_model_id'] ?? 0));
                                    foreach ($externalBaseModels as $bm):
                                    ?>
                                        <option value="<?= (int) $bm['id'] ?>" <?= $selBase === (int) $bm['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($bm['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="style">Style</label>
                                <input type="text" id="style" name="style" maxlength="150"
                                       value="<?= htmlspecialchars((string) ($editGen['style'] ?? ($_POST['style'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                                       placeholder="e.g. Anime, Realistic, Cyberpunk...">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="positive_prompt">Positive Prompt</label>
                            <textarea id="positive_prompt" name="positive_prompt" class="form-control prompt-textarea" rows="4"
                                      placeholder="Prompt used to generate the image..."><?= htmlspecialchars($editGen['positive_prompt'] ?? ($_POST['positive_prompt'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="negative_prompt">Negative Prompt</label>
                            <textarea id="negative_prompt" name="negative_prompt" class="form-control prompt-textarea" rows="4"
                                      placeholder="Negative prompt..."><?= htmlspecialchars($editGen['negative_prompt'] ?? ($_POST['negative_prompt'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Save Generation</span>
                        </button>
                    </form>

                    <div class="crud-btn-row">
                        <a href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>"
                           data-href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>"
                           class="btn crud-btn-new">+ New</a>

                        <?php if ($editGen): ?>
                            <form method="POST" action="/external-generations" class="inline-form" style="width: 100%;"
                                  onsubmit="return confirm('Delete external generation #<?= (int) $editGen['id'] ?> and its file from Backblaze B2?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $editGen['id'] ?>">
                                <button type="submit" class="btn crud-btn-delete">Delete</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn crud-btn-delete" disabled title="Select a record from the grid to delete">Delete</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- =============================================================== -->
            <!-- Right Column: Server-Side Paginated External Generations Grid   -->
            <!-- =============================================================== -->
            <div class="grid-card" id="external-gen-grid-card">
                <!-- Toolbar: Filters & Display Rows -->
                <form method="GET" action="/external-generations" class="crud-toolbar" id="grid-filter-form">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($pgSort, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="dir" value="<?= htmlspecialchars($pgDir, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="page" value="1">

                    <div style="display: flex; align-items: center; gap: 0.55rem; flex: 1 1 420px; flex-wrap: wrap;">
                        <div class="crud-search-box" style="flex: 1 1 200px; max-width: 260px;">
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
                                   placeholder="Filter by style or prompt..."
                                   aria-label="Filter by style or prompt">
                        </div>

                        <select id="filter-base-model" name="base_model_id" class="crud-display-select" data-auto-submit="true" aria-label="Filter by external base model">
                            <option value="0">All External Models</option>
                            <?php foreach ($externalBaseModels as $bm): ?>
                                <option value="<?= (int) $bm['id'] ?>" <?= $pgBaseModelId === (int) $bm['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($bm['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="button" class="btn btn-outline btn-sm" id="btn-clear-grid-filters" title="Clear all filters">
                            Clear Filters
                        </button>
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
                    <table class="table" id="external-gen-table">
                        <thead>
                            <tr>
                                <?php
                                $columns = [
                                    'id'              => 'ID',
                                    'base_model_name' => 'BASE MODEL',
                                    'style'           => 'STYLE',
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
                                <th>IMAGE</th>
                            </tr>
                        </thead>
                        <tbody id="external-gen-tbody">
                            <?php if (empty($externalGenerations)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted" style="padding: 2rem;">
                                        <?= ($pgSearch !== '' || $pgBaseModelId > 0) ? 'No external generations match your filters.' : 'No external generations registered yet.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($externalGenerations as $eg): ?>
                                    <?php
                                    $rowId = (int) $eg['id'];
                                    $isSelected = $editGen && ((int) $editGen['id'] === $rowId);
                                    $editUrl = $buildGridUrl(['action' => 'edit', 'id' => $rowId]);
                                    $hasFile = !empty($eg['has_image']);
                                    ?>
                                    <tr class="<?= !empty($canWrite) ? 'crud-row-clickable' : '' ?> <?= $isSelected ? 'is-selected' : '' ?>"
                                        <?php if (!empty($canWrite)): ?>
                                            data-href="<?= htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            title="Click to edit generation #<?= $rowId ?>"
                                        <?php endif; ?>>
                                        <td><span class="badge badge-primary">#<?= $rowId ?></span></td>
                                        <td><span class="badge"><?= htmlspecialchars($eg['base_model_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="font-semibold"><?= ($eg['style'] !== null && $eg['style'] !== '') ? htmlspecialchars($eg['style'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">-</span>' ?></td>
                                        <td>
                                            <?php if ($hasFile): ?>
                                                <span class="badge badge-complete">Uploaded</span>
                                            <?php else: ?>
                                                <span class="badge badge-incomplete-red">No Image</span>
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

                        <form method="GET" action="/external-generations" class="crud-jump-box">
                            <?php if ($pgSearch !== ''): ?>
                                <input type="hidden" name="search" value="<?= htmlspecialchars($pgSearch, ENT_QUOTES, 'UTF-8') ?>">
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

    <script>
    window.initCrudPageBindings = function () {
        const fileInput   = document.getElementById('image_file_input');
        const dropzone    = document.getElementById('model-image-dropzone');
        const btnBrowse   = document.getElementById('btn-browse-image');
        const btnRemove   = document.getElementById('btn-remove-image');
        const previewImg  = document.getElementById('model-image-preview');
        const placeholder = document.getElementById('model-image-placeholder');
        const removeFlag  = document.getElementById('remove_image_flag');

        if (dropzone && fileInput) {
            dropzone.addEventListener('click', function () {
                fileInput.click();
            });
        }

        if (btnBrowse && fileInput) {
            btnBrowse.addEventListener('click', function () {
                fileInput.click();
            });

            fileInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        previewImg.src = e.target.result;
                        previewImg.style.display = 'block';
                        if (placeholder) placeholder.style.display = 'none';
                        if (removeFlag) removeFlag.value = '0';
                        if (btnRemove) btnRemove.disabled = false;
                    };
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }

        if (btnRemove) {
            btnRemove.addEventListener('click', function () {
                if (fileInput) fileInput.value = '';
                if (previewImg) {
                    previewImg.removeAttribute('src');
                    previewImg.style.display = 'none';
                }
                if (placeholder) placeholder.style.display = 'flex';
                if (removeFlag) removeFlag.value = '1';
                btnRemove.disabled = true;
            });
        }
    };
    window.initCrudPageBindings();

    // Clear Filters button
    (function () {
        const filterForm = document.getElementById('grid-filter-form');
        const fSearch    = document.getElementById('grid-filter-name');
        const fBase      = document.getElementById('filter-base-model');
        const btnClear   = document.getElementById('btn-clear-grid-filters');

        if (btnClear && filterForm) {
            btnClear.addEventListener('click', function () {
                if (fSearch) fSearch.value = '';
                if (fBase) fBase.value = '0';
                filterForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
            });
        }
    })();
    </script>
</body>
</html>
