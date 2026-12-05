<?php
$pgTotal       = (int) ($pagination['total'] ?? 0);
$pgPage        = (int) ($pagination['page'] ?? 1);
$pgPerPage     = (int) ($pagination['per_page'] ?? 25);
$pgTotalPages  = (int) ($pagination['total_pages'] ?? 1);
$pgSort        = (string) ($pagination['sort'] ?? 'id');
$pgDir         = (string) ($pagination['dir'] ?? 'asc');
$pgSearch      = (string) ($pagination['search'] ?? '');
$pgBaseModelId = (int) ($pagination['base_model_id'] ?? 0);
$pgModelTypeId = (int) ($pagination['model_type_id'] ?? 0);
$pgStyleId     = (int) ($pagination['style_id'] ?? 0);
$pgFavorite    = (string) ($pagination['favorite'] ?? '');

$showFrom = $pgTotal === 0 ? 0 : (($pgPage - 1) * $pgPerPage) + 1;
$showTo   = $pgTotal === 0 ? 0 : min($pgPage * $pgPerPage, $pgTotal);

$buildGridUrl = function (array $overrides = []) use ($pgSearch, $pgBaseModelId, $pgModelTypeId, $pgStyleId, $pgFavorite, $pgPerPage, $pgPage, $pgSort, $pgDir): string {
    $params = array_merge([
        'search'        => $pgSearch,
        'base_model_id' => $pgBaseModelId,
        'model_type_id' => $pgModelTypeId,
        'style_id'      => $pgStyleId,
        'favorite'      => $pgFavorite,
        'per_page'      => $pgPerPage,
        'page'          => $pgPage,
        'sort'          => $pgSort,
        'dir'           => $pgDir,
    ], $overrides);

    if ($params['search'] === '') {
        unset($params['search']);
    }
    if ((int) $params['base_model_id'] <= 0) {
        unset($params['base_model_id']);
    }
    if ((int) $params['model_type_id'] <= 0) {
        unset($params['model_type_id']);
    }
    if ((int) $params['style_id'] <= 0) {
        unset($params['style_id']);
    }
    if ($params['favorite'] === '') {
        unset($params['favorite']);
    }

    return '/models?' . http_build_query($params);
};

$renderSortIndicator = function (string $col) use ($pgSort, $pgDir): string {
    if ($pgSort === $col) {
        return $pgDir === 'asc' ? '▲' : '▼';
    }
    return '↕';
};

$scoreFieldLabels = [
    'score_human_mid_shot'      => 'Human Mid',
    'score_human_portrait_shot' => 'Human Portrait',
    'score_human_full_shot'     => 'Human Full',
    'score_human_fantasy'       => 'Human Fantasy',
    'score_object_small'        => 'Object Small',
    'score_object_big'          => 'Object Big',
    'score_object_detail'       => 'Object Detail',
    'score_scene_fantasy'       => 'Scene Fantasy',
    'score_scene_city'          => 'Scene City',
    'score_scene_natural'       => 'Scene Natural',
    'score_backgrounds'         => 'Backgrounds',
    'score_text_interpretation' => 'Text Interp.',
];

$currentGuid    = $editModel['image_guid'] ?? '';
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
    <title>Models - AI Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= htmlspecialchars($cssVer, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container container-wide page-content">
        <div class="page-header">
            <div>
                <h1>Models</h1>
                <p class="text-muted">Catalog AI models, quality scores, and WebP reference images stored in Backblaze B2.</p>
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
                <!-- Left Column: Model Form                                     -->
                <!-- =========================================================== -->
                <div class="card form-card crud-form-card" id="model-form-card">
                    <div class="crud-form-header" style="margin-bottom: 0.75rem;">
                        <h2 class="crud-form-title">
                            <?= $editModel ? 'EDIT MODEL' : 'NEW MODEL' ?>
                        </h2>
                        <span class="crud-id-pill">
                            <?= $editModel ? '#' . (int) $editModel['id'] : '(Auto ID)' ?>
                        </span>
                    </div>

                    <!-- Minimal Icon Toolbar (Create Images & Show Images) -->
                    <div class="crud-icon-toolbar">
                        <form method="POST" action="/models" class="inline-form"
                              onsubmit="return <?= $editModel ? 'true' : 'false' ?>;">
                            <input type="hidden" name="action" value="generate_images">
                            <input type="hidden" name="id" value="<?= $editModel ? (int) $editModel['id'] : 0 ?>">
                            <button type="submit"
                                    class="crud-icon-btn"
                                    id="btn-generate-images"
                                    <?= !$editModel ? 'disabled' : '' ?>
                                    title="<?= $editModel ? 'Create Images from Base Prompts' : 'Save model first to generate images' ?>"
                                    aria-label="Create Images">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3l1.9 4.7L18.6 9.6l-4.7 1.9L12 16.2l-1.9-4.7-4.7-1.9 4.7-1.9L12 3z"></path>
                                    <line x1="19" y1="15" x2="19" y2="21"></line>
                                    <line x1="16" y1="18" x2="22" y2="18"></line>
                                </svg>
                            </button>
                        </form>

                        <button type="button"
                                class="crud-icon-btn"
                                id="btn-show-images"
                                <?= (!$editModel || empty($modelImages)) ? 'disabled' : '' ?>
                                title="<?= (!$editModel || empty($modelImages)) ? 'No images available for this model' : 'Show Images (' . count($modelImages) . ')' ?>"
                                aria-label="Show Images">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                        </button>
                    </div>

                    <form method="POST" action="/models" id="model-form" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?= $editModel ? 'update' : 'create' ?>">
                        <?php if ($editModel): ?>
                            <input type="hidden" name="id" value="<?= (int) $editModel['id'] ?>">
                        <?php endif; ?>
                        <input type="hidden" name="remove_image" id="remove_image_flag" value="0">
                        <input type="file" name="image_file" id="image_file_input"
                               accept="image/png,image/jpeg,image/jpg,image/webp,image/gif"
                               style="display: none;">

                        <div class="form-group">
                            <label for="base_model_id">Base Model *</label>
                            <select id="base_model_id" name="base_model_id" required class="form-control">
                                <option value="">-- Choose Base Model --</option>
                                <?php
                                $selBase = (int) ($editModel['base_model_id'] ?? ($_POST['base_model_id'] ?? 0));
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
                                    $selType = (int) ($editModel['model_type_id'] ?? ($_POST['model_type_id'] ?? 0));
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
                                <?php $selStyle = (int) ($editModel['style_id'] ?? ($_POST['style_id'] ?? 0)); ?>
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

                        <div class="form-group">
                            <label for="name">Model Name *</label>
                            <input type="text" id="name" name="name" required maxlength="150"
                                   value="<?= htmlspecialchars($editModel['name'] ?? ($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="e.g. DreamShaper v8">
                        </div>

                        <div class="form-group">
                            <label for="url">Model URL</label>
                            <input type="url" id="url" name="url" maxlength="500"
                                   value="<?= htmlspecialchars($editModel['url'] ?? ($_POST['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="https://civitai.com/models/...">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="comments">Comments</label>
                                <textarea id="comments" name="comments" class="form-control" rows="2"
                                          placeholder="Recommended CFG, sampler..."><?= htmlspecialchars($editModel['comments'] ?? ($_POST['comments'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="tags">Tags</label>
                                <textarea id="tags" name="tags" class="form-control" rows="2"
                                          placeholder="anime, photoreal, portrait..."><?= htmlspecialchars($editModel['tags'] ?? ($_POST['tags'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        </div>

                        <!-- 12 Score Fields (0 - 10) -->
                        <div class="model-scores-section">
                            <div class="model-scores-title">Quality Scores (0 &ndash; 10)</div>
                            <div class="model-scores-grid">
                                <?php foreach ($scoreFieldLabels as $fieldKey => $fieldLabel): ?>
                                    <?php
                                    $rawScore = $editModel[$fieldKey] ?? ($_POST[$fieldKey] ?? '');
                                    $displayScore = ($rawScore !== '' && $rawScore !== null) ? (string) (int) round((float) $rawScore) : '';
                                    $isEmptyScore = ($displayScore === '' || (int) $displayScore === 0);
                                    ?>
                                    <div class="model-score-item<?= $isEmptyScore ? ' is-empty-score' : '' ?>">
                                        <label for="<?= $fieldKey ?>"><?= htmlspecialchars($fieldLabel, ENT_QUOTES, 'UTF-8') ?></label>
                                        <input type="number" step="1" min="0" max="10"
                                               inputmode="numeric" pattern="[0-9]*"
                                               class="form-control model-score-input"
                                               id="<?= $fieldKey ?>" name="<?= $fieldKey ?>"
                                               value="<?= htmlspecialchars($displayScore, ENT_QUOTES, 'UTF-8') ?>"
                                               placeholder="-">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <?php
                            $isFav = false;
                            if ($editModel) {
                                $isFav = !empty($editModel['favorite']);
                            } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                                $isFav = isset($_POST['favorite']);
                            }
                            ?>
                            <label class="checkbox-label">
                                <input type="checkbox" name="favorite" value="1" <?= $isFav ? 'checked' : '' ?>>
                                <span>Mark as Favorite</span>
                            </label>
                        </div>

                        <!-- Reference Image Box (Under all fields) -->
                        <div class="model-image-box">
                            <div class="model-image-box-title">REFERENCE IMAGE</div>
                            <div class="model-image-dropzone" id="model-image-dropzone">
                                <?php if ($primaryImgUrl !== ''): ?>
                                    <img src="<?= htmlspecialchars($primaryImgUrl, ENT_QUOTES, 'UTF-8') ?>"
                                         data-fallback="<?= htmlspecialchars($fallbackImgUrl ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                         alt="Reference Image"
                                         id="model-image-preview"
                                         class="model-image-preview"
                                         onerror="if(this.dataset.fallback && !this.dataset.fellback){this.dataset.fellback='1';this.src=this.dataset.fallback;return;} this.style.display='none'; document.getElementById('model-image-placeholder').style.display='flex'; document.getElementById('btn-remove-image').disabled=true;">
                                    <div class="model-image-placeholder" id="model-image-placeholder" style="display: none;">
                                <?php else: ?>
                                    <img src="" alt="Reference Image" id="model-image-preview" class="model-image-preview" style="display: none;">
                                    <div class="model-image-placeholder" id="model-image-placeholder">
                                <?php endif; ?>
                                        <span class="model-image-placeholder-icon" aria-hidden="true">🖼️</span>
                                        <span class="model-image-placeholder-title">Upload Reference Image</span>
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

                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Save Model</span>
                        </button>
                    </form>

                    <div class="crud-btn-row">
                        <a href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>" data-href="<?= htmlspecialchars($buildGridUrl([]), ENT_QUOTES, 'UTF-8') ?>" class="btn crud-btn-new">+ New</a>

                        <?php if ($editModel): ?>
                            <form method="POST" action="/models" class="inline-form" style="width: 100%;"
                                  onsubmit="return confirm('Delete model <?= htmlspecialchars(addslashes($editModel['name']), ENT_QUOTES, 'UTF-8') ?> and its image from Backblaze B2?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $editModel['id'] ?>">
                                <button type="submit" class="btn crud-btn-delete">Delete</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn crud-btn-delete" disabled title="Select a record from the grid to delete">Delete</button>
                        <?php endif; ?>
                    </div>

                    <?php if ($editModel && !empty($modelImages)): ?>
                        <!-- Popup Modal: Model Images Grid -->
                        <div class="studio-modal-backdrop" id="model-images-modal" aria-hidden="true">
                            <div class="studio-modal" role="dialog" aria-modal="true" aria-labelledby="model-images-modal-title">
                                <div class="studio-modal-header">
                                    <h3 class="studio-modal-title" id="model-images-modal-title">
                                        <?= htmlspecialchars($editModel['name'], ENT_QUOTES, 'UTF-8') ?> &mdash; Images (<?= count($modelImages) ?>)
                                    </h3>
                                    <button type="button" class="sidebar-close-btn" id="btn-close-images-modal" aria-label="Close">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="18" y1="6" x2="6" y2="18"></line>
                                            <line x1="6" y1="6" x2="18" y2="18"></line>
                                        </svg>
                                    </button>
                                </div>
                                <div class="studio-modal-body">
                                    <div class="studio-images-grid">
                                        <?php foreach ($modelImages as $mImg): ?>
                                            <a href="/images?action=edit&id=<?= (int) $mImg['id'] ?>" class="studio-image-tile" title="Open Image #<?= (int) $mImg['image_number'] ?>">
                                                <div class="studio-image-thumb-wrap">
                                                    <?php if ($mImg['has_image'] && $mImg['primary_url'] !== ''): ?>
                                                        <img src="<?= htmlspecialchars($mImg['primary_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                             data-fallback="<?= htmlspecialchars($mImg['fallback_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                             alt="Image #<?= (int) $mImg['image_number'] ?>"
                                                             class="studio-image-thumb"
                                                             loading="lazy"
                                                             onerror="if(this.dataset.fallback && !this.dataset.fellback){this.dataset.fellback='1';this.src=this.dataset.fallback;return;} this.style.display='none';">
                                                    <?php else: ?>
                                                        <span class="studio-image-empty">No image uploaded</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="studio-image-caption">
                                                    <span>#<?= (int) $mImg['image_number'] ?></span>
                                                    <span>ID <?= (int) $mImg['id'] ?></span>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- =============================================================== -->
            <!-- Right Column: Server-Side Paginated Models Grid                 -->
            <!-- =============================================================== -->
            <div class="grid-card" id="models-grid-card">
                <!-- Toolbar: Filters & Display Rows -->
                <form method="GET" action="/models" class="crud-toolbar" id="grid-filter-form">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($pgSort, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="dir" value="<?= htmlspecialchars($pgDir, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="page" value="1">

                    <div style="display: flex; align-items: center; gap: 0.55rem; flex: 1 1 520px; flex-wrap: wrap;">
                        <div class="crud-search-box" style="flex: 1 1 190px; max-width: 240px;">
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
                                   placeholder="Filter by name..."
                                   aria-label="Filter models by name">
                        </div>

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

                        <select id="filter-favorite" name="favorite" class="crud-display-select" data-auto-submit="true" aria-label="Filter by favorite">
                            <option value="" <?= $pgFavorite === '' ? 'selected' : '' ?>>All Favorites</option>
                            <option value="1" <?= $pgFavorite === '1' ? 'selected' : '' ?>>Favorites Only</option>
                            <option value="0" <?= $pgFavorite === '0' ? 'selected' : '' ?>>Non-Favorites</option>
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
                    <table class="table" id="models-table">
                        <thead>
                            <tr>
                                <?php
                                $columns = [
                                    'id'              => 'ID',
                                    'name'            => 'NAME',
                                    'base_model_name' => 'BASE MODEL',
                                    'model_type_name' => 'MODEL TYPE',
                                    'style_name'      => 'STYLE',
                                    'favorite'        => 'FAVORITE',
                                    'samples'         => 'SAMPLES',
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
                        <tbody id="models-tbody">
                            <?php if (empty($models)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted" style="padding: 2rem;">
                                        <?= ($pgSearch !== '' || $pgBaseModelId > 0 || $pgModelTypeId > 0 || $pgStyleId > 0 || $pgFavorite !== '') ? 'No models match your filters.' : 'No models registered yet.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($models as $m): ?>
                                    <?php
                                    $rowId = (int) $m['id'];
                                    $isSelected = $editModel && ((int) $editModel['id'] === $rowId);
                                    $editUrl = $buildGridUrl(['action' => 'edit', 'id' => $rowId]);
                                    ?>
                                    <tr class="<?= !empty($canWrite) ? 'crud-row-clickable' : '' ?> <?= $isSelected ? 'is-selected' : '' ?>"
                                        <?php if (!empty($canWrite)): ?>
                                            data-href="<?= htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            title="Click to edit <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?php endif; ?>>
                                        <td><span class="badge badge-primary">#<?= $rowId ?></span></td>
                                        <td class="font-semibold"><?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><span class="badge"><?= htmlspecialchars($m['base_model_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><span class="badge"><?= htmlspecialchars($m['model_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><span class="badge"><?= htmlspecialchars($m['style_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td>
                                            <?php if (!empty($m['favorite'])): ?>
                                                <span class="badge badge-fav">&#9733; Favorite</span>
                                            <?php else: ?>
                                                <span class="badge badge-not-fav">No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $genCount = (int) ($m['generated_images_count'] ?? 0);
                                            $totCount = (int) ($m['total_images_count'] ?? 0);
                                            ?>
                                            <?php if ($genCount > 0): ?>
                                                <span class="badge badge-complete" title="<?= $genCount ?> generated image(s) (<?= $totCount ?> total record(s) in images)">&#10003; <?= $genCount ?></span>
                                            <?php elseif ($totCount > 0): ?>
                                                <span class="badge badge-incomplete-amber" title="<?= $totCount ?> record(s) in images, none generated yet">&#9679; 0 / <?= $totCount ?></span>
                                            <?php else: ?>
                                                <span class="badge badge-not-fav" title="No records in images table">None</span>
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

                        <form method="GET" action="/models" class="crud-jump-box">
                            <?php if ($pgSearch !== ''): ?>
                                <input type="hidden" name="search" value="<?= htmlspecialchars($pgSearch, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                            <?php if ($pgBaseModelId > 0): ?>
                                <input type="hidden" name="base_model_id" value="<?= $pgBaseModelId ?>">
                            <?php endif; ?>
                            <?php if ($pgModelTypeId > 0): ?>
                                <input type="hidden" name="model_type_id" value="<?= $pgModelTypeId ?>">
                            <?php endif; ?>
                            <?php if ($pgStyleId > 0): ?>
                                <input type="hidden" name="style_id" value="<?= $pgStyleId ?>">
                            <?php endif; ?>
                            <?php if ($pgFavorite !== ''): ?>
                                <input type="hidden" name="favorite" value="<?= htmlspecialchars($pgFavorite, ENT_QUOTES, 'UTF-8') ?>">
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
        // Cascading Style dropdown filtered by Model Type
        const modelTypeSelect = document.getElementById('model_type_id');
        const styleSelect = document.getElementById('style_id');

        if (modelTypeSelect && styleSelect) {
            const styleOptions = Array.from(styleSelect.querySelectorAll('option[data-model-type-id]'));
            const placeholderOpt = styleSelect.querySelector('option[value=""]');

            function syncStylesForModelType() {
                const selectedType = modelTypeSelect.value;

                if (!selectedType) {
                    styleSelect.disabled = true;
                    styleSelect.value = '';
                    if (placeholderOpt) placeholderOpt.textContent = '-- Select Type first --';
                    styleOptions.forEach(opt => { opt.hidden = true; });
                    return;
                }

                styleSelect.disabled = false;
                if (placeholderOpt) placeholderOpt.textContent = '-- Choose Style --';

                let currentStillValid = false;
                styleOptions.forEach(opt => {
                    const matches = (opt.dataset.modelTypeId === selectedType);
                    opt.hidden = !matches;
                    opt.disabled = !matches;
                    if (matches && opt.value === styleSelect.value) {
                        currentStillValid = true;
                    }
                });

                if (!currentStillValid) {
                    styleSelect.value = '';
                }
            }

            modelTypeSelect.addEventListener('change', syncStylesForModelType);
            syncStylesForModelType();
        }

        // Reference image browse/remove/preview
        const fileInput = document.getElementById('image_file_input');
        const dropzone = document.getElementById('model-image-dropzone');
        const btnBrowse = document.getElementById('btn-browse-image');
        const btnRemove = document.getElementById('btn-remove-image');
        const previewImg = document.getElementById('model-image-preview');
        const placeholder = document.getElementById('model-image-placeholder');
        const removeFlag = document.getElementById('remove_image_flag');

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

        // Show Images modal (portal to document.body so card backdrop-filter doesn't trap position:fixed)
        document.querySelectorAll('body > #model-images-modal').forEach(el => el.remove());
        const btnShowImages = document.getElementById('btn-show-images');
        const imagesModal = document.getElementById('model-images-modal');
        const btnCloseImages = document.getElementById('btn-close-images-modal');

        if (imagesModal && imagesModal.parentElement !== document.body) {
            document.body.appendChild(imagesModal);
        }

        if (btnShowImages && imagesModal) {
            btnShowImages.addEventListener('click', function () {
                imagesModal.classList.add('is-open');
                imagesModal.setAttribute('aria-hidden', 'false');
            });

            if (btnCloseImages) {
                btnCloseImages.addEventListener('click', function () {
                    imagesModal.classList.remove('is-open');
                    imagesModal.setAttribute('aria-hidden', 'true');
                });
            }

            imagesModal.addEventListener('click', function (e) {
                if (e.target === imagesModal) {
                    imagesModal.classList.remove('is-open');
                    imagesModal.setAttribute('aria-hidden', 'true');
                }
            });
        }

        // Integer-only mask (0-10) & empty/zero red highlight for Quality Scores
        const scoreInputs = document.querySelectorAll('.model-score-input');
        scoreInputs.forEach(function (input) {
            function syncScoreState() {
                const raw = input.value.trim();
                const container = input.closest('.model-score-item');
                if (!container) return;
                const isZeroOrEmpty = (raw === '' || parseInt(raw, 10) === 0);
                container.classList.toggle('is-empty-score', isZeroOrEmpty);
            }

            input.addEventListener('keydown', function (e) {
                if (e.ctrlKey || e.metaKey || e.altKey) return;
                const allowedControlKeys = [
                    'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
                    'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'
                ];
                if (allowedControlKeys.includes(e.key)) return;
                if (!/^[0-9]$/.test(e.key)) {
                    e.preventDefault();
                }
            });

            input.addEventListener('input', function () {
                const digitsOnly = input.value.replace(/[^0-9]/g, '');
                if (digitsOnly === '') {
                    if (input.value !== '') input.value = '';
                } else {
                    let num = parseInt(digitsOnly, 10);
                    if (num > 10) num = 10;
                    if (num < 0) num = 0;
                    const normalized = String(num);
                    if (input.value !== normalized) {
                        input.value = normalized;
                    }
                }
                syncScoreState();
            });

            input.addEventListener('change', syncScoreState);
            syncScoreState();
        });
    };
    window.initCrudPageBindings();

    // Cascading grid toolbar filters (Model Type -> Style) + Clear Filters
    (function () {
        const filterForm = document.getElementById('grid-filter-form');
        const fSearch    = document.getElementById('grid-filter-name');
        const fBase      = document.getElementById('filter-base-model');
        const fType      = document.getElementById('filter-model-type');
        const fStyle     = document.getElementById('filter-style');
        const fFav       = document.getElementById('filter-favorite');
        const btnClear   = document.getElementById('btn-clear-grid-filters');

        const fStyleOpts = fStyle ? Array.from(fStyle.querySelectorAll('option[data-model-type-id]')) : [];

        function syncGridStyleFilter() {
            if (!fType || !fStyle) return;
            const tVal = fType.value;
            let styleValid = (fStyle.value === '0');
            fStyleOpts.forEach(opt => {
                const match = (tVal === '0' || opt.dataset.modelTypeId === tVal);
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && opt.value === fStyle.value) styleValid = true;
            });
            if (!styleValid) fStyle.value = '0';
        }

        if (fType) {
            fType.addEventListener('change', syncGridStyleFilter);
        }

        if (btnClear && filterForm) {
            btnClear.addEventListener('click', function () {
                if (fSearch) fSearch.value = '';
                if (fBase) fBase.value = '0';
                if (fType) fType.value = '0';
                if (fStyle) fStyle.value = '0';
                if (fFav) fFav.value = '';
                syncGridStyleFilter();
                filterForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
            });
        }

        syncGridStyleFilter();
    })();
    </script>
</body>
</html>
