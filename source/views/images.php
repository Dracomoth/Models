<?php
$pgTotal       = (int) ($pagination['total'] ?? 0);
$pgPage        = (int) ($pagination['page'] ?? 1);
$pgPerPage     = (int) ($pagination['per_page'] ?? 25);
$pgTotalPages  = (int) ($pagination['total_pages'] ?? 1);
$pgSort        = (string) ($pagination['sort'] ?? 'id');
$pgDir         = (string) ($pagination['dir'] ?? 'asc');
$pgBaseModelId = (int) ($pagination['base_model_id'] ?? 0);
$pgModelTypeId = (int) ($pagination['model_type_id'] ?? 0);
$pgStyleId     = (int) ($pagination['style_id'] ?? 0);
$pgModelId     = (int) ($pagination['model_id'] ?? 0);
$pgImageNumber = (string) ($pagination['image_number'] ?? '');

$showFrom = $pgTotal === 0 ? 0 : (($pgPage - 1) * $pgPerPage) + 1;
$showTo   = $pgTotal === 0 ? 0 : min($pgPage * $pgPerPage, $pgTotal);

$buildGridUrl = function (array $overrides = []) use ($pgBaseModelId, $pgModelTypeId, $pgStyleId, $pgModelId, $pgImageNumber, $pgPerPage, $pgPage, $pgSort, $pgDir): string {
    $params = array_merge([
        'base_model_id' => $pgBaseModelId,
        'model_type_id' => $pgModelTypeId,
        'style_id'      => $pgStyleId,
        'model_id'      => $pgModelId,
        'image_number'  => $pgImageNumber,
        'per_page'      => $pgPerPage,
        'page'          => $pgPage,
        'sort'          => $pgSort,
        'dir'           => $pgDir,
    ], $overrides);

    if ((int) $params['base_model_id'] <= 0) unset($params['base_model_id']);
    if ((int) $params['model_type_id'] <= 0) unset($params['model_type_id']);
    if ((int) $params['style_id'] <= 0) unset($params['style_id']);
    if ((int) $params['model_id'] <= 0) unset($params['model_id']);
    if ($params['image_number'] === '') unset($params['image_number']);

    return '/images?' . http_build_query($params);
};

$renderSortIndicator = function (string $col) use ($pgSort, $pgDir): string {
    if ($pgSort === $col) {
        return $pgDir === 'asc' ? '▲' : '▼';
    }
    return '↕';
};

$currentGuid    = $editImage['image_guid'] ?? '';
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
    <title>Images - AI Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= htmlspecialchars($cssVer, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container container-wide page-content">
        <div class="page-header">
            <div>
                <h1>Images</h1>
                <p class="text-muted">Manage generated sample images, prompts, seeds, and Backblaze B2 WebP storage.</p>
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
                <!-- Left Column: Image Form                                     -->
                <!-- =========================================================== -->
                <div class="card form-card crud-form-card" id="image-form-card">
                    <div class="crud-form-header">
                        <h2 class="crud-form-title">
                            <?= $editImage ? 'EDIT IMAGE' : 'NEW IMAGE' ?>
                        </h2>
                        <span class="crud-id-pill">
                            <?= $editImage ? '#' . (int) $editImage['id'] : '(Auto ID)' ?>
                        </span>
                    </div>

                    <form method="POST" action="/images" id="image-form" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?= $editImage ? 'update' : 'create' ?>">
                        <?php if ($editImage): ?>
                            <input type="hidden" name="id" value="<?= (int) $editImage['id'] ?>">
                        <?php endif; ?>
                        <input type="hidden" name="remove_image" id="remove_image_flag" value="0">
                        <input type="file" name="image_file" id="image_file_input"
                               accept="image/png,image/jpeg,image/jpg,image/webp,image/gif"
                               style="display: none;">

                        <div class="form-group">
                            <label for="image_number">Image Number *</label>
                            <input type="number" id="image_number" name="image_number" required step="1"
                                   value="<?= htmlspecialchars((string) ($editImage['image_number'] ?? ($_POST['image_number'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="e.g. 1">
                        </div>

                        <!-- Prominent Generated Image Box -->
                        <div class="model-image-box">
                            <div class="model-image-box-title">GENERATED IMAGE</div>
                            <div class="model-image-dropzone model-image-dropzone-prominent" id="model-image-dropzone">
                                <?php if ($primaryImgUrl !== ''): ?>
                                    <img src="<?= htmlspecialchars($primaryImgUrl, ENT_QUOTES, 'UTF-8') ?>"
                                         data-fallback="<?= htmlspecialchars($fallbackImgUrl ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                         alt="Generated Image"
                                         id="model-image-preview"
                                         class="model-image-preview"
                                         onerror="if(this.dataset.fallback && !this.dataset.fellback){this.dataset.fellback='1';this.src=this.dataset.fallback;return;} this.style.display='none'; document.getElementById('model-image-placeholder').style.display='flex'; document.getElementById('btn-remove-image').disabled=true;">
                                    <div class="model-image-placeholder" id="model-image-placeholder" style="display: none;">
                                <?php else: ?>
                                    <img src="" alt="Generated Image" id="model-image-preview" class="model-image-preview" style="display: none;">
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

                        <div class="form-group">
                            <label for="base_model_id">Base Model *</label>
                            <select id="base_model_id" name="base_model_id" required class="form-control">
                                <option value="">-- Choose Base Model --</option>
                                <?php
                                $selBase = (int) ($editImage['base_model_id'] ?? ($_POST['base_model_id'] ?? 0));
                                foreach ($baseModels as $bm):
                                ?>
                                    <option value="<?= (int) $bm['id'] ?>" <?= $selBase === (int) $bm['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($bm['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="model_type_id">Model Type *</label>
                                <select id="model_type_id" name="model_type_id" required class="form-control">
                                    <option value="">-- Choose Type --</option>
                                    <?php
                                    $selType = (int) ($editImage['model_type_id'] ?? ($_POST['model_type_id'] ?? 0));
                                    foreach ($modelTypes as $mt):
                                    ?>
                                        <option value="<?= (int) $mt['id'] ?>" <?= $selType === (int) $mt['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($mt['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="style_id">Style *</label>
                                <?php $selStyle = (int) ($editImage['style_id'] ?? ($_POST['style_id'] ?? 0)); ?>
                                <select id="style_id" name="style_id" required class="form-control" <?= $selType <= 0 ? 'disabled' : '' ?>>
                                    <option value=""><?= $selType <= 0 ? '-- Select Type first --' : '-- Choose Style --' ?></option>
                                    <?php foreach ($styles as $st): ?>
                                        <option value="<?= (int) $st['id'] ?>"
                                                data-model-type-id="<?= (int) $st['model_type_id'] ?>"
                                                <?= $selStyle === (int) $st['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($st['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="model_id">Model *</label>
                                <?php
                                $selModel = (int) ($editImage['model_id'] ?? ($_POST['model_id'] ?? 0));
                                $canPickModel = ($selBase > 0 && $selType > 0 && $selStyle > 0);
                                ?>
                                <select id="model_id" name="model_id" required class="form-control" <?= !$canPickModel ? 'disabled' : '' ?>>
                                    <option value=""><?= !$canPickModel ? '-- Select Base, Type & Style first --' : '-- Choose Model --' ?></option>
                                    <?php foreach ($allModels as $mdl): ?>
                                        <option value="<?= (int) $mdl['id'] ?>"
                                                data-base-model-id="<?= (int) $mdl['base_model_id'] ?>"
                                                data-model-type-id="<?= (int) $mdl['model_type_id'] ?>"
                                                data-style-id="<?= (int) $mdl['style_id'] ?>"
                                                <?= $selModel === (int) $mdl['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($mdl['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="seed">Seed</label>
                                <input type="number" id="seed" name="seed" min="0" step="1"
                                       value="<?= htmlspecialchars((string) ($editImage['seed'] ?? ($_POST['seed'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                                       placeholder="e.g. 1234567890">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="positive">Positive Prompt</label>
                            <textarea id="positive" name="positive" class="form-control prompt-textarea" rows="4"
                                      placeholder="Prompt used to generate the image..."><?= htmlspecialchars($editImage['positive'] ?? ($_POST['positive'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="negative">Negative Prompt</label>
                            <textarea id="negative" name="negative" class="form-control prompt-textarea" rows="4"
                                      placeholder="Negative prompt..."><?= htmlspecialchars($editImage['negative'] ?? ($_POST['negative'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Save Image</span>
                        </button>
                    </form>

                    <div class="crud-btn-row">
                        <a href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>"
                           data-href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>"
                           class="btn crud-btn-new">+ New</a>

                        <?php if ($editImage): ?>
                            <form method="POST" action="/images" class="inline-form" style="width: 100%;"
                                  onsubmit="return confirm('Delete image #<?= (int) $editImage['id'] ?> and its file from Backblaze B2?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $editImage['id'] ?>">
                                <button type="submit" class="btn crud-btn-delete">Delete</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn crud-btn-delete" disabled title="Select a record from the grid to delete">Delete</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- =============================================================== -->
            <!-- Right Column: Server-Side Paginated Images Grid                 -->
            <!-- =============================================================== -->
            <div class="grid-card" id="images-grid-card">
                <!-- Toolbar: Filters & Display Rows -->
                <form method="GET" action="/images" class="crud-toolbar" id="grid-filter-form">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($pgSort, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="dir" value="<?= htmlspecialchars($pgDir, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="page" value="1">

                    <div style="display: flex; align-items: center; gap: 0.55rem; flex: 1 1 560px; flex-wrap: wrap;">
                        <select id="filter-base-model" name="base_model_id" class="crud-display-select" data-auto-submit="true" aria-label="Filter by base model">
                            <option value="0">All Base Models</option>
                            <?php foreach ($baseModels as $bm): ?>
                                <option value="<?= (int) $bm['id'] ?>" <?= $pgBaseModelId === (int) $bm['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($bm['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select id="filter-model-type" name="model_type_id" class="crud-display-select" data-auto-submit="true" aria-label="Filter by model type">
                            <option value="0">All Types</option>
                            <?php foreach ($modelTypes as $mt): ?>
                                <option value="<?= (int) $mt['id'] ?>" <?= $pgModelTypeId === (int) $mt['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($mt['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select id="filter-style" name="style_id" class="crud-display-select" data-auto-submit="true" aria-label="Filter by style">
                            <option value="0">All Styles</option>
                            <?php foreach ($styles as $st): ?>
                                <option value="<?= (int) $st['id'] ?>"
                                        data-model-type-id="<?= (int) $st['model_type_id'] ?>"
                                        <?= $pgStyleId === (int) $st['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($st['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select id="filter-model" name="model_id" class="crud-display-select" data-auto-submit="true" aria-label="Filter by model">
                            <option value="0">All Models</option>
                            <?php foreach ($allModels as $mdl): ?>
                                <option value="<?= (int) $mdl['id'] ?>"
                                        data-base-model-id="<?= (int) $mdl['base_model_id'] ?>"
                                        data-model-type-id="<?= (int) $mdl['model_type_id'] ?>"
                                        data-style-id="<?= (int) $mdl['style_id'] ?>"
                                        <?= $pgModelId === (int) $mdl['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($mdl['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <div class="crud-search-box" style="flex: 0 1 145px; max-width: 155px;">
                            <span class="crud-search-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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
                                   placeholder="Image #..."
                                   aria-label="Filter by image number">
                        </div>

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
                    <table class="table" id="images-table">
                        <thead>
                            <tr>
                                <?php
                                $columns = [
                                    'id'              => 'ID',
                                    'base_model_name' => 'BASE MODEL',
                                    'model_type_name' => 'MODEL TYPE',
                                    'style_name'      => 'STYLE',
                                    'model_name'      => 'MODEL',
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
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody id="images-tbody">
                            <?php if (empty($images)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted" style="padding: 2rem;">
                                        <?= ($pgBaseModelId > 0 || $pgModelTypeId > 0 || $pgStyleId > 0 || $pgModelId > 0 || $pgImageNumber !== '') ? 'No images match your filters.' : 'No images registered yet.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($images as $imgRow): ?>
                                    <?php
                                    $rowId = (int) $imgRow['id'];
                                    $isSelected = $editImage && ((int) $editImage['id'] === $rowId);
                                    $editUrl = $buildGridUrl(['action' => 'edit', 'id' => $rowId]);
                                    $hasFile = !empty($imgRow['has_image']);
                                    $hasSeed = ($imgRow['seed'] !== null && $imgRow['seed'] !== '');

                                    if (!$hasFile && !$hasSeed) {
                                        $statusClass = 'badge-incomplete-red';
                                        $statusLabel = 'Incomplete';
                                    } elseif (!$hasFile || !$hasSeed) {
                                        $statusClass = 'badge-incomplete-amber';
                                        $statusLabel = 'Incomplete';
                                    } else {
                                        $statusClass = 'badge-complete';
                                        $statusLabel = 'Complete';
                                    }
                                    ?>
                                    <tr class="<?= !empty($canWrite) ? 'crud-row-clickable' : '' ?> <?= $isSelected ? 'is-selected' : '' ?>"
                                        <?php if (!empty($canWrite)): ?>
                                            data-href="<?= htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            title="Click to edit image #<?= $rowId ?>"
                                        <?php endif; ?>>
                                        <td><span class="badge badge-primary">#<?= $rowId ?></span></td>
                                        <td><span class="badge"><?= htmlspecialchars($imgRow['base_model_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><span class="badge"><?= htmlspecialchars($imgRow['model_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><span class="badge"><?= htmlspecialchars($imgRow['style_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="font-semibold"><?= htmlspecialchars($imgRow['model_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="font-semibold"><?= (int) $imgRow['image_number'] ?></td>
                                        <td><span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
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

                        <form method="GET" action="/images" class="crud-jump-box">
                            <?php if ($pgBaseModelId > 0): ?>
                                <input type="hidden" name="base_model_id" value="<?= $pgBaseModelId ?>">
                            <?php endif; ?>
                            <?php if ($pgModelTypeId > 0): ?>
                                <input type="hidden" name="model_type_id" value="<?= $pgModelTypeId ?>">
                            <?php endif; ?>
                            <?php if ($pgStyleId > 0): ?>
                                <input type="hidden" name="style_id" value="<?= $pgStyleId ?>">
                            <?php endif; ?>
                            <?php if ($pgModelId > 0): ?>
                                <input type="hidden" name="model_id" value="<?= $pgModelId ?>">
                            <?php endif; ?>
                            <?php if ($pgImageNumber !== ''): ?>
                                <input type="hidden" name="image_number" value="<?= htmlspecialchars($pgImageNumber, ENT_QUOTES, 'UTF-8') ?>">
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
        const baseModelSelect = document.getElementById('base_model_id');
        const modelTypeSelect = document.getElementById('model_type_id');
        const styleSelect     = document.getElementById('style_id');
        const modelSelect     = document.getElementById('model_id');

        const styleOptions = styleSelect ? Array.from(styleSelect.querySelectorAll('option[data-model-type-id]')) : [];
        const stylePlaceholder = styleSelect ? styleSelect.querySelector('option[value=""]') : null;

        const modelOptions = modelSelect ? Array.from(modelSelect.querySelectorAll('option[data-base-model-id]')) : [];
        const modelPlaceholder = modelSelect ? modelSelect.querySelector('option[value=""]') : null;

        function syncStyles() {
            if (!modelTypeSelect || !styleSelect) return;
            const selectedType = modelTypeSelect.value;

            if (!selectedType) {
                styleSelect.disabled = true;
                styleSelect.value = '';
                if (stylePlaceholder) stylePlaceholder.textContent = '-- Select Type first --';
                styleOptions.forEach(opt => { opt.hidden = true; opt.disabled = true; });
                return;
            }

            styleSelect.disabled = false;
            if (stylePlaceholder) stylePlaceholder.textContent = '-- Choose Style --';

            let valid = false;
            styleOptions.forEach(opt => {
                const match = (opt.dataset.modelTypeId === selectedType);
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && opt.value === styleSelect.value) valid = true;
            });

            if (!valid) {
                styleSelect.value = '';
            }
        }

        function syncModels() {
            if (!baseModelSelect || !modelTypeSelect || !styleSelect || !modelSelect) return;
            const bId = baseModelSelect.value;
            const tId = modelTypeSelect.value;
            const sId = styleSelect.value;

            if (!bId || !tId || !sId) {
                modelSelect.disabled = true;
                modelSelect.value = '';
                if (modelPlaceholder) modelPlaceholder.textContent = '-- Select Base, Type & Style first --';
                modelOptions.forEach(opt => { opt.hidden = true; opt.disabled = true; });
                return;
            }

            modelSelect.disabled = false;
            if (modelPlaceholder) modelPlaceholder.textContent = '-- Choose Model --';

            let valid = false;
            modelOptions.forEach(opt => {
                const match = (
                    opt.dataset.baseModelId === bId &&
                    opt.dataset.modelTypeId === tId &&
                    opt.dataset.styleId === sId
                );
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && opt.value === modelSelect.value) valid = true;
            });

            if (!valid) {
                modelSelect.value = '';
            }
        }

        if (modelTypeSelect) {
            modelTypeSelect.addEventListener('change', function () {
                syncStyles();
                syncModels();
            });
        }
        if (baseModelSelect) {
            baseModelSelect.addEventListener('change', syncModels);
        }
        if (styleSelect) {
            styleSelect.addEventListener('change', syncModels);
        }

        syncStyles();
        syncModels();

        // Image browse / dropzone click / remove / preview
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

    // Cascading grid toolbar filters + Clear Filters (bound once outside form swaps)
    (function () {
        const filterForm    = document.getElementById('grid-filter-form');
        const fBase         = document.getElementById('filter-base-model');
        const fType         = document.getElementById('filter-model-type');
        const fStyle        = document.getElementById('filter-style');
        const fModel        = document.getElementById('filter-model');
        const fImageNum     = document.getElementById('grid-filter-image-number');
        const btnClear      = document.getElementById('btn-clear-grid-filters');

        const fStyleOpts = fStyle ? Array.from(fStyle.querySelectorAll('option[data-model-type-id]')) : [];
        const fModelOpts = fModel ? Array.from(fModel.querySelectorAll('option[data-base-model-id]')) : [];

        function syncGridFilterDropdowns() {
            const bVal = fBase ? fBase.value : '0';
            const tVal = fType ? fType.value : '0';

            if (fStyle) {
                let styleValid = (fStyle.value === '0');
                fStyleOpts.forEach(opt => {
                    const match = (tVal === '0' || opt.dataset.modelTypeId === tVal);
                    opt.hidden = !match;
                    opt.disabled = !match;
                    if (match && opt.value === fStyle.value) styleValid = true;
                });
                if (!styleValid) fStyle.value = '0';
            }

            const sVal = fStyle ? fStyle.value : '0';

            if (fModel) {
                let modelValid = (fModel.value === '0');
                fModelOpts.forEach(opt => {
                    const matchB = (bVal === '0' || opt.dataset.baseModelId === bVal);
                    const matchT = (tVal === '0' || opt.dataset.modelTypeId === tVal);
                    const matchS = (sVal === '0' || opt.dataset.styleId === sVal);
                    const match = matchB && matchT && matchS;
                    opt.hidden = !match;
                    opt.disabled = !match;
                    if (match && opt.value === fModel.value) modelValid = true;
                });
                if (!modelValid) fModel.value = '0';
            }
        }

        if (fBase)  fBase.addEventListener('change', syncGridFilterDropdowns);
        if (fType)  fType.addEventListener('change', syncGridFilterDropdowns);
        if (fStyle) fStyle.addEventListener('change', syncGridFilterDropdowns);

        if (btnClear && filterForm) {
            btnClear.addEventListener('click', function () {
                if (fBase) fBase.value = '0';
                if (fType) fType.value = '0';
                if (fStyle) fStyle.value = '0';
                if (fModel) fModel.value = '0';
                if (fImageNum) fImageNum.value = '';
                syncGridFilterDropdowns();
                filterForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
            });
        }

        syncGridFilterDropdowns();
    })();
    </script>
</body>
</html>
