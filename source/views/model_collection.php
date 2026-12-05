<?php
$pgTotal      = (int) ($pagination['total'] ?? 0);
$pgGrandTotal = (int) ($pagination['grand_total'] ?? 0);
$pgPage       = (int) ($pagination['page'] ?? 1);
$pgPerPage    = (int) ($pagination['per_page'] ?? 24);
$pgTotalPages = (int) ($pagination['total_pages'] ?? 1);
$pgSort       = (string) ($pagination['sort'] ?? 'name');
$pgDir        = (string) ($pagination['dir'] ?? 'asc');
$pgSearch     = (string) ($pagination['search'] ?? '');
$pgBaseId     = (int) ($pagination['base_model_id'] ?? 0);
$pgTypeId     = (int) ($pagination['model_type_id'] ?? 0);
$pgStyleId    = (int) ($pagination['style_id'] ?? 0);
$pgFav        = (string) ($pagination['favorite'] ?? '');
$pgLetter     = (string) ($pagination['letter'] ?? 'ALL');

$showFrom = $pgTotal === 0 ? 0 : (($pgPage - 1) * $pgPerPage) + 1;
$showTo   = $pgTotal === 0 ? 0 : min($pgPage * $pgPerPage, $pgTotal);

$buildCollectionUrl = function (array $overrides = []) use ($pgSearch, $pgBaseId, $pgTypeId, $pgStyleId, $pgFav, $pgLetter, $pgSort, $pgDir, $pgPage, $pgPerPage): string {
    $params = array_merge([
        'search'        => $pgSearch,
        'base_model_id' => $pgBaseId,
        'model_type_id' => $pgTypeId,
        'style_id'      => $pgStyleId,
        'favorite'      => $pgFav,
        'letter'        => $pgLetter,
        'sort'          => $pgSort,
        'dir'           => $pgDir,
        'page'          => $pgPage,
        'per_page'      => $pgPerPage,
    ], $overrides);

    if ($params['search'] === '') unset($params['search']);
    if ((int) $params['base_model_id'] <= 0) unset($params['base_model_id']);
    if ((int) $params['model_type_id'] <= 0) unset($params['model_type_id']);
    if ((int) $params['style_id'] <= 0) unset($params['style_id']);
    if ($params['favorite'] === '') unset($params['favorite']);
    if ($params['letter'] === 'ALL') unset($params['letter']);
    if (isset($params['id']) && (int) $params['id'] <= 0) unset($params['id']);

    $qs = http_build_query($params);
    return $qs !== '' ? ('/model-collection?' . $qs) : '/model-collection';
};

$letters = array_merge(['ALL', '#'], range('A', 'Z'));
$letterLabel = $pgLetter === 'ALL'
    ? 'All Models'
    : ($pgLetter === '#' ? '#' : 'Letter ' . $pgLetter);

$cssPath = dirname(__DIR__, 2) . '/assets/css/style.css';
$cssVer  = file_exists($cssPath) ? (string) filemtime($cssPath) : '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Model Collection - AI Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= htmlspecialchars($cssVer, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container container-wide page-content" id="collection-page-root">
        <div class="page-header" style="margin-bottom: 1.15rem;">
            <div>
                <h1>Model Collection</h1>
                <p class="text-muted">Explore your complete AI model library, quality scores, sample images, and generations.</p>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- Top Filter Bar                                                  -->
        <!-- =============================================================== -->
        <form method="GET" action="/model-collection" class="collection-filter-bar" id="collection-filter-form">
            <input type="hidden" name="letter" id="col-input-letter" value="<?= htmlspecialchars($pgLetter, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="sort" id="col-input-sort" value="<?= htmlspecialchars($pgSort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="dir" id="col-input-dir" value="<?= htmlspecialchars($pgDir, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="per_page" id="col-input-per-page" value="<?= $pgPerPage ?>">
            <input type="hidden" name="page" id="col-input-page" value="1">

            <div class="collection-filter-controls">
                <div class="crud-search-box" style="flex: 1 1 220px; max-width: 280px;">
                    <span class="crud-search-icon" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </span>
                    <input type="text"
                           id="col-filter-search"
                           name="search"
                           class="crud-search-input"
                           value="<?= htmlspecialchars($pgSearch, ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Filter models by name or tags..."
                           aria-label="Filter models">
                </div>

                <select id="col-filter-base" name="base_model_id" class="crud-display-select" aria-label="Filter by base model">
                    <option value="0">All Base Models</option>
                    <?php foreach ($baseModels as $bm): ?>
                        <option value="<?= (int) $bm['id'] ?>" <?= $pgBaseId === (int) $bm['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($bm['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="col-filter-type" name="model_type_id" class="crud-display-select" aria-label="Filter by model type">
                    <option value="0">All Types</option>
                    <?php foreach ($modelTypes as $mt): ?>
                        <option value="<?= (int) $mt['id'] ?>" <?= $pgTypeId === (int) $mt['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($mt['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="col-filter-style" name="style_id" class="crud-display-select" aria-label="Filter by style">
                    <option value="0">All Styles</option>
                    <?php foreach ($styles as $st): ?>
                        <option value="<?= (int) $st['id'] ?>"
                                data-model-type-id="<?= (int) $st['model_type_id'] ?>"
                                <?= $pgStyleId === (int) $st['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($st['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="col-filter-fav" name="favorite" class="crud-display-select" aria-label="Filter by favorite">
                    <option value="" <?= $pgFav === '' ? 'selected' : '' ?>>All Models</option>
                    <option value="1" <?= $pgFav === '1' ? 'selected' : '' ?>>Favorites Only</option>
                    <option value="0" <?= $pgFav === '0' ? 'selected' : '' ?>>Non-Favorites</option>
                </select>
            </div>

            <div class="collection-filter-summary" id="col-filter-summary">
                Showing <?= $showFrom ?>&ndash;<?= $showTo ?> of <?= number_format($pgTotal) ?> matching (<?= number_format($pgGrandTotal) ?> total)
            </div>
        </form>

        <!-- =============================================================== -->
        <!-- Alphabet Picker Bar                                             -->
        <!-- =============================================================== -->
        <div class="collection-alpha-bar" id="collection-alpha-bar" aria-label="Alphabetical filter">
            <?php foreach ($letters as $lt): ?>
                <?php
                $isActive = ($pgLetter === $lt);
                $ltUrl = $buildCollectionUrl(['letter' => $lt, 'page' => 1]);
                ?>
                <a href="<?= htmlspecialchars($ltUrl, ENT_QUOTES, 'UTF-8') ?>"
                   data-collection-url="<?= htmlspecialchars($ltUrl, ENT_QUOTES, 'UTF-8') ?>"
                   class="alpha-pill <?= $isActive ? 'is-active' : '' ?>">
                    <?= $lt === 'ALL' ? 'All' : htmlspecialchars($lt, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- =============================================================== -->
        <!-- Dynamic Content Area (Swapped via AJAX between List & Detail)   -->
        <!-- =============================================================== -->
        <div id="collection-dynamic-area">
            <?php if ($detailModel): ?>
                <?php $backUrl = $buildCollectionUrl([]); ?>
                <!-- Detail Status & Breadcrumb Row -->
                <div class="collection-status-row">
                    <div class="collection-showing-text">
                        <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                           data-collection-url="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                           class="collection-breadcrumb-link">
                            <?= htmlspecialchars($pgLetter === 'ALL' ? 'All' : $letterLabel, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <span class="collection-breadcrumb-sep">&rsaquo;</span>
                        <span class="collection-breadcrumb-current"><?= htmlspecialchars($detailModel['name'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                       data-collection-url="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                       class="collection-sort-btn">
                        &larr; Go Back
                    </a>
                </div>

                <!-- Detail Main Card -->
                <div class="card collection-detail-card">
                    <div class="collection-detail-header">
                        <h2><?= htmlspecialchars($detailModel['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <?php if (!empty($detailModel['favorite'])): ?>
                            <span class="badge badge-fav">&#9733; Favorite</span>
                        <?php endif; ?>
                    </div>

                    <div class="collection-detail-body">
                        <!-- Left: Image + Model URL Button -->
                        <div class="collection-detail-left">
                            <div class="collection-detail-image-box">
                                <?php if (!empty($detailImageUrls['primary'])): ?>
                                    <img src="<?= htmlspecialchars($detailImageUrls['primary'], ENT_QUOTES, 'UTF-8') ?>"
                                         data-fallback="<?= htmlspecialchars($detailImageUrls['fallback'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($detailModel['name'], ENT_QUOTES, 'UTF-8') ?>"
                                         class="collection-zoomable-img"
                                         onerror="if(this.dataset.fallback && !this.dataset.fellback){this.dataset.fellback='1';this.src=this.dataset.fallback;return;} this.parentElement.innerHTML='<span class=\'collection-card-empty\'>No image uploaded</span>';">
                                <?php else: ?>
                                    <span class="collection-card-empty">No image uploaded</span>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($detailModel['url'])): ?>
                                <a href="<?= htmlspecialchars($detailModel['url'], ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn btn-primary">
                                    Open Model URL &nearr;
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Right: Base Model, Model Type, Style, Tags, Comments -->
                        <div class="collection-detail-meta">
                            <div class="collection-meta-list">
                                <div class="collection-meta-row">
                                    <span class="collection-meta-label">Base Model</span>
                                    <span class="collection-meta-value collection-meta-value-accent"><?= htmlspecialchars($detailModel['base_model_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="collection-meta-row">
                                    <span class="collection-meta-label">Model Type</span>
                                    <span class="collection-meta-value collection-meta-value-accent"><?= htmlspecialchars($detailModel['model_type_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="collection-meta-row">
                                    <span class="collection-meta-label">Style</span>
                                    <span class="collection-meta-value"><?= htmlspecialchars($detailModel['style_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="collection-meta-row">
                                    <span class="collection-meta-label">Tags</span>
                                    <div class="collection-meta-value">
                                        <?php
                                        $rawTags = trim((string) ($detailModel['tags'] ?? ''));
                                        if ($rawTags !== ''):
                                            $tagParts = array_filter(array_map('trim', preg_split('/[,;\n]+/', $rawTags)));
                                        ?>
                                            <div class="collection-tags-wrap" style="margin-top: 0;">
                                                <?php foreach ($tagParts as $tag): ?>
                                                    <span class="badge badge-primary"><?= htmlspecialchars($tag, ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-weight: 400;">No tags</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="collection-meta-row">
                                    <span class="collection-meta-label">Comments</span>
                                    <span class="collection-meta-value" style="font-weight: 400; white-space: pre-wrap;">
                                        <?= !empty($detailModel['comments']) ? htmlspecialchars($detailModel['comments'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">No comments</span>' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quality Scores Group Box (Expandable) -->
                <div class="card score-panel" id="detail-score-panel">
                    <div class="score-summary-row">
                        <div class="score-summary-left">
                            <div>
                                <div class="info-label" style="margin-bottom: 0.2rem;">Average Score</div>
                                <div class="score-big-number">
                                    <?= $detailAvgScore !== null ? number_format($detailAvgScore, 2) : '-' ?>
                                    <span>/ 10</span>
                                </div>
                            </div>

                            <div class="score-bar-track" title="<?= $detailAvgScore !== null ? 'Average: ' . number_format($detailAvgScore, 2) . ' / 10' : 'Not scored' ?>">
                                <?php if ($detailAvgScore !== null): ?>
                                    <?php $avgPct = max(0, min(100, ($detailAvgScore / 10) * 100)); ?>
                                    <div class="score-bar-marker" style="left: <?= number_format($avgPct, 1, '.', '') ?>%;"></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <button type="button" class="btn btn-outline btn-sm" id="btn-toggle-scores">
                            Show Individual Scores &#9662;
                        </button>
                    </div>

                    <div class="score-breakdown-grid">
                        <?php foreach ($detailScores as $sc): ?>
                            <div class="score-breakdown-item">
                                <div class="score-breakdown-head">
                                    <span><?= htmlspecialchars($sc['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <strong><?= $sc['value'] !== null ? number_format($sc['value'], 1) : '-' ?></strong>
                                </div>
                                <div class="score-bar-track score-bar-track-sm">
                                    <?php if ($sc['value'] !== null): ?>
                                        <?php $pct = max(0, min(100, ($sc['value'] / 10) * 100)); ?>
                                        <div class="score-bar-marker" style="left: <?= number_format($pct, 1, '.', '') ?>%;"></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Sample Images Grid (from images table) -->
                <div class="card collection-gallery-card">
                    <h2>Sample Images (<?= count($sampleImages) ?>)</h2>
                    <?php if (empty($sampleImages)): ?>
                        <p class="text-muted">No sample images available for this model yet.</p>
                    <?php else: ?>
                        <div class="collection-gallery-grid">
                            <?php foreach ($sampleImages as $sImg): ?>
                                <div class="studio-image-tile">
                                    <div class="studio-image-thumb-wrap">
                                        <?php if ($sImg['has_image'] && $sImg['primary_url'] !== ''): ?>
                                            <img src="<?= htmlspecialchars($sImg['primary_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                 data-fallback="<?= htmlspecialchars($sImg['fallback_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="Image #<?= (int) $sImg['image_number'] ?>"
                                                 class="studio-image-thumb collection-zoomable-img"
                                                 loading="lazy"
                                                 onerror="if(this.dataset.fallback && !this.dataset.fellback){this.dataset.fellback='1';this.src=this.dataset.fallback;return;} this.style.display='none';">
                                        <?php else: ?>
                                            <span class="studio-image-empty">No image uploaded</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="studio-image-caption">
                                        <span>#<?= (int) $sImg['image_number'] ?></span>
                                        <span><?= ($sImg['seed'] !== null && $sImg['seed'] !== '') ? 'Seed: ' . htmlspecialchars((string) $sImg['seed'], ENT_QUOTES, 'UTF-8') : 'No seed' ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- User Generated Images Grid (from samples table, only shown if present) -->
                <?php if (!empty($userGeneratedImages)): ?>
                    <div class="card collection-gallery-card">
                        <h2>User Generated Images (<?= count($userGeneratedImages) ?>)</h2>
                        <div class="collection-gallery-grid">
                            <?php foreach ($userGeneratedImages as $uImg): ?>
                                <div class="studio-image-tile">
                                    <div class="studio-image-thumb-wrap">
                                        <?php if ($uImg['has_image'] && $uImg['primary_url'] !== ''): ?>
                                            <img src="<?= htmlspecialchars($uImg['primary_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                 data-fallback="<?= htmlspecialchars($uImg['fallback_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="Sample #<?= (int) $uImg['id'] ?>"
                                                 class="studio-image-thumb collection-zoomable-img"
                                                 loading="lazy"
                                                 onerror="if(this.dataset.fallback && !this.dataset.fellback){this.dataset.fellback='1';this.src=this.dataset.fallback;return;} this.style.display='none';">
                                        <?php else: ?>
                                            <span class="studio-image-empty">No image uploaded</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="studio-image-caption">
                                        <span>Sample #<?= (int) $uImg['id'] ?></span>
                                        <span><?= ($uImg['seed'] !== null && $uImg['seed'] !== '') ? 'Seed: ' . htmlspecialchars((string) $uImg['seed'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- List Status & Sort Row -->
                <?php
                $nextDir = $pgDir === 'asc' ? 'desc' : 'asc';
                $sortToggleUrl = $buildCollectionUrl(['dir' => $nextDir, 'page' => 1]);
                $sortLabel = $pgDir === 'asc' ? 'A &rarr; Z &#9650;' : 'Z &rarr; A &#9660;';
                ?>
                <div class="collection-status-row">
                    <div class="collection-showing-text">
                        Showing: <strong><?= htmlspecialchars($letterLabel, ENT_QUOTES, 'UTF-8') ?></strong>
                        (<?= number_format($pgTotal) ?> <?= $pgTotal === 1 ? 'model' : 'models' ?>)
                    </div>

                    <a href="<?= htmlspecialchars($sortToggleUrl, ENT_QUOTES, 'UTF-8') ?>"
                       data-collection-url="<?= htmlspecialchars($sortToggleUrl, ENT_QUOTES, 'UTF-8') ?>"
                       class="collection-sort-btn">
                        Sort: <?= $sortLabel ?>
                    </a>
                </div>

                <!-- List Mode Cards Grid -->
                <?php if (empty($collectionItems)): ?>
                    <div class="card text-center text-muted" style="padding: 3rem 1.5rem; margin-bottom: 1.35rem;">
                        No models match the selected filters.
                    </div>
                <?php else: ?>
                    <div class="collection-cards-grid">
                        <?php foreach ($collectionItems as $item): ?>
                            <?php
                            $cardUrl = $buildCollectionUrl(['id' => (int) $item['id']]);
                            $avgScore = $item['avg_score'] !== null ? number_format((float) $item['avg_score'], 2) : null;
                            ?>
                            <a href="<?= htmlspecialchars($cardUrl, ENT_QUOTES, 'UTF-8') ?>"
                               data-collection-url="<?= htmlspecialchars($cardUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="collection-card"
                               title="View <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="collection-card-thumb-wrap">
                                    <?php if ($item['primary_url'] !== ''): ?>
                                        <img src="<?= htmlspecialchars($item['primary_url'], ENT_QUOTES, 'UTF-8') ?>"
                                             data-fallback="<?= htmlspecialchars($item['fallback_url'], ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>"
                                             class="collection-card-thumb"
                                             loading="lazy"
                                             onerror="if(this.dataset.fallback && !this.dataset.fellback){this.dataset.fellback='1';this.src=this.dataset.fallback;return;} this.style.display='none';">
                                    <?php else: ?>
                                        <span class="collection-card-empty">No Image</span>
                                    <?php endif; ?>

                                    <?php if (!empty($item['favorite'])): ?>
                                        <span class="collection-fav-star" title="Favorite">&#9733;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="collection-card-body">
                                    <div class="collection-card-title"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="collection-card-score">
                                        <?= $avgScore !== null ? 'Avg Score: ' . $avgScore . ' / 10' : 'No scores' ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- List Mode Pagination Bar -->
                <div class="crud-pagination-bar collection-pagination-bar">
                    <div class="crud-pagination-info">
                        Showing <strong><?= $showFrom ?></strong> to <strong><?= $showTo ?></strong> of <strong><?= number_format($pgTotal) ?></strong> models
                    </div>

                    <div class="crud-pagination-controls">
                        <div class="crud-display-control" style="margin-right: 0.35rem;">
                            <label for="col-per-page-select">Per page:</label>
                            <select id="col-per-page-select" class="crud-display-select">
                                <?php foreach ([12, 24, 48, 96] as $optSize): ?>
                                    <option value="<?= $optSize ?>" <?= $pgPerPage === $optSize ? 'selected' : '' ?>><?= $optSize ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage <= 1 ? 'disabled' : '' ?>
                                data-collection-url="<?= htmlspecialchars($buildCollectionUrl(['page' => 1]), ENT_QUOTES, 'UTF-8') ?>">&laquo;</button>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage <= 1 ? 'disabled' : '' ?>
                                data-collection-url="<?= htmlspecialchars($buildCollectionUrl(['page' => max(1, $pgPage - 1)]), ENT_QUOTES, 'UTF-8') ?>">&lsaquo; Prev</button>

                        <span class="crud-page-status">Page <strong><?= $pgPage ?></strong> of <strong><?= $pgTotalPages ?></strong></span>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage >= $pgTotalPages ? 'disabled' : '' ?>
                                data-collection-url="<?= htmlspecialchars($buildCollectionUrl(['page' => min($pgTotalPages, $pgPage + 1)]), ENT_QUOTES, 'UTF-8') ?>">Next &rsaquo;</button>

                        <button type="button" class="crud-page-btn"
                                <?= $pgPage >= $pgTotalPages ? 'disabled' : '' ?>
                                data-collection-url="<?= htmlspecialchars($buildCollectionUrl(['page' => $pgTotalPages]), ENT_QUOTES, 'UTF-8') ?>">&raquo;</button>

                        <span class="crud-nav-divider"></span>

                        <form method="GET" action="/model-collection" class="crud-jump-box" id="col-jump-form">
                            <label for="col-jump-input">Jump:</label>
                            <input type="number" id="col-jump-input" class="crud-jump-input"
                                   min="1" max="<?= $pgTotalPages ?>" value="<?= $pgPage ?>" aria-label="Jump to page">
                            <button type="submit" class="crud-jump-go">Go</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require __DIR__ . '/layout/footer.php'; ?>

    <!-- Full-Screen Image Lightbox -->
    <div class="lightbox-backdrop" id="collection-lightbox" aria-hidden="true">
        <div class="lightbox-shell" role="dialog" aria-modal="true" aria-label="Full Image Viewer">
            <button type="button" class="lightbox-close-btn" id="btn-close-lightbox" aria-label="Close">&times;</button>
            <div class="lightbox-viewport" id="lightbox-viewport">
                <img src="" alt="" class="lightbox-img" id="lightbox-img">
            </div>
            <div class="lightbox-hint" id="lightbox-hint">Click image for full size (1:1)</div>
        </div>
    </div>

    <script>
    (function () {
        const root         = document.getElementById('collection-page-root');
        const filterForm   = document.getElementById('collection-filter-form');
        const searchInput  = document.getElementById('col-filter-search');
        const fBase        = document.getElementById('col-filter-base');
        const fType        = document.getElementById('col-filter-type');
        const fStyle       = document.getElementById('col-filter-style');
        const fFav         = document.getElementById('col-filter-fav');
        const inputLetter  = document.getElementById('col-input-letter');
        const inputSort    = document.getElementById('col-input-sort');
        const inputDir     = document.getElementById('col-input-dir');
        const inputPerPage = document.getElementById('col-input-per-page');
        const inputPage    = document.getElementById('col-input-page');

        const fStyleOpts = fStyle ? Array.from(fStyle.querySelectorAll('option[data-model-type-id]')) : [];
        let activeController = null;
        let searchDebounce = null;

        function syncStyleOptions() {
            if (!fType || !fStyle) return;
            const tVal = fType.value;
            let valid = (fStyle.value === '0');
            fStyleOpts.forEach(opt => {
                const match = (tVal === '0' || opt.dataset.modelTypeId === tVal);
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && opt.value === fStyle.value) valid = true;
            });
            if (!valid) fStyle.value = '0';
        }

        function buildFilterUrl(pageOverride) {
            const params = new URLSearchParams();
            const q = (searchInput ? searchInput.value : '').trim();
            if (q !== '') params.set('search', q);
            if (fBase && fBase.value !== '0') params.set('base_model_id', fBase.value);
            if (fType && fType.value !== '0') params.set('model_type_id', fType.value);
            if (fStyle && fStyle.value !== '0') params.set('style_id', fStyle.value);
            if (fFav && fFav.value !== '') params.set('favorite', fFav.value);
            if (inputLetter && inputLetter.value !== 'ALL') params.set('letter', inputLetter.value);
            if (inputSort && inputSort.value !== 'name') params.set('sort', inputSort.value);
            if (inputDir && inputDir.value !== 'asc') params.set('dir', inputDir.value);
            const pg = pageOverride || (inputPage ? inputPage.value : '1');
            if (pg && pg !== '1') params.set('page', pg);
            if (inputPerPage && inputPerPage.value !== '24') params.set('per_page', inputPerPage.value);
            const qs = params.toString();
            return qs ? ('/model-collection?' + qs) : '/model-collection';
        }

        async function loadCollectionUrl(url, pushHistory = true) {
            if (activeController) activeController.abort();
            activeController = new AbortController();

            const dyn = document.getElementById('collection-dynamic-area');
            if (dyn) dyn.style.opacity = '0.6';

            try {
                const res = await fetch(url, {
                    credentials: 'same-origin',
                    signal: activeController.signal,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (res.redirected && res.url.includes('/login')) {
                    window.location.href = res.url;
                    return;
                }

                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');

                const newDyn = doc.getElementById('collection-dynamic-area');
                if (dyn && newDyn) {
                    dyn.replaceWith(document.importNode(newDyn, true));
                }

                const curSummary = document.getElementById('col-filter-summary');
                const newSummary = doc.getElementById('col-filter-summary');
                if (curSummary && newSummary) {
                    curSummary.innerHTML = newSummary.innerHTML;
                }

                const curAlpha = document.getElementById('collection-alpha-bar');
                const newAlpha = doc.getElementById('collection-alpha-bar');
                if (curAlpha && newAlpha) {
                    curAlpha.innerHTML = newAlpha.innerHTML;
                }

                // Sync hidden state from response URL
                const parsedUrl = new URL(url, window.location.origin);
                if (inputLetter) inputLetter.value = parsedUrl.searchParams.get('letter') || 'ALL';
                if (inputSort) inputSort.value = parsedUrl.searchParams.get('sort') || 'name';
                if (inputDir) inputDir.value = parsedUrl.searchParams.get('dir') || 'asc';
                if (inputPerPage) inputPerPage.value = parsedUrl.searchParams.get('per_page') || '24';
                if (inputPage) inputPage.value = parsedUrl.searchParams.get('page') || '1';

                if (pushHistory && window.history && window.history.pushState) {
                    window.history.pushState(null, '', url);
                }

                bindDynamicEvents();
            } catch (err) {
                if (err.name !== 'AbortError') {
                    console.error('Collection AJAX error:', err);
                }
            } finally {
                const d = document.getElementById('collection-dynamic-area');
                if (d) d.style.opacity = '';
            }
        }

        function bindDynamicEvents() {
            const btnToggleScores = document.getElementById('btn-toggle-scores');
            const scorePanel = document.getElementById('detail-score-panel');
            if (btnToggleScores && scorePanel) {
                btnToggleScores.addEventListener('click', function () {
                    const expanded = scorePanel.classList.toggle('is-expanded');
                    this.innerHTML = expanded ? 'Hide Individual Scores &#9652;' : 'Show Individual Scores &#9662;';
                });
            }

            const perPageSel = document.getElementById('col-per-page-select');
            if (perPageSel) {
                perPageSel.addEventListener('change', function () {
                    if (inputPerPage) inputPerPage.value = this.value;
                    loadCollectionUrl(buildFilterUrl('1'));
                });
            }

            const jumpForm = document.getElementById('col-jump-form');
            const jumpInput = document.getElementById('col-jump-input');
            if (jumpForm && jumpInput) {
                jumpForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const p = parseInt(jumpInput.value, 10);
                    if (!isNaN(p) && p >= 1) {
                        loadCollectionUrl(buildFilterUrl(String(p)));
                    }
                });
            }
        }

        if (root) {
            root.addEventListener('click', function (e) {
                const target = e.target.closest('[data-collection-url]');
                if (!target || target.disabled) return;
                e.preventDefault();
                loadCollectionUrl(target.getAttribute('data-collection-url'));
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(() => {
                    loadCollectionUrl(buildFilterUrl('1'));
                }, 320);
            });
        }

        if (fType) {
            fType.addEventListener('change', function () {
                syncStyleOptions();
                loadCollectionUrl(buildFilterUrl('1'));
            });
        }

        [fBase, fStyle, fFav].forEach(sel => {
            if (sel) {
                sel.addEventListener('change', () => loadCollectionUrl(buildFilterUrl('1')));
            }
        });

        if (filterForm) {
            filterForm.addEventListener('submit', function (e) {
                e.preventDefault();
                loadCollectionUrl(buildFilterUrl('1'));
            });
        }

        window.addEventListener('popstate', function () {
            loadCollectionUrl(window.location.pathname + window.location.search, false);
        });

        // Image Lightbox (Best Fit <-> Full Size + Drag Pan)
        const lightbox   = document.getElementById('collection-lightbox');
        const lbViewport = document.getElementById('lightbox-viewport');
        const lbImg      = document.getElementById('lightbox-img');
        const lbClose    = document.getElementById('btn-close-lightbox');
        const lbHint     = document.getElementById('lightbox-hint');

        let isDragging = false;
        let dragMoved = false;
        let startX = 0;
        let startY = 0;
        let startScrollLeft = 0;
        let startScrollTop = 0;

        function setLightboxZoom(zoomed) {
            if (!lbViewport || !lbHint) return;
            lbViewport.classList.toggle('is-zoomed', zoomed);
            lbHint.textContent = zoomed
                ? 'Drag to pan • Click image to return to best fit'
                : 'Click image for full size (1:1)';
            if (!zoomed) {
                lbViewport.scrollLeft = 0;
                lbViewport.scrollTop = 0;
            }
        }

        function openLightbox(src, fallback, alt) {
            if (!lightbox || !lbImg) return;
            delete lbImg.dataset.fellback;
            lbImg.dataset.fallback = fallback || '';
            lbImg.alt = alt || 'Full Image';
            lbImg.src = src;
            setLightboxZoom(false);
            lightbox.classList.add('is-open');
            lightbox.setAttribute('aria-hidden', 'false');
        }

        function closeLightbox() {
            if (!lightbox || !lbImg) return;
            lightbox.classList.remove('is-open');
            lightbox.setAttribute('aria-hidden', 'true');
            lbImg.removeAttribute('src');
            setLightboxZoom(false);
        }

        if (root) {
            root.addEventListener('click', function (e) {
                const img = e.target.closest('.collection-zoomable-img');
                if (!img) return;
                const src = img.currentSrc || img.getAttribute('src');
                if (!src) return;
                openLightbox(src, img.dataset.fallback || '', img.alt || '');
            });
        }

        if (lbImg) {
            lbImg.onerror = function () {
                if (this.dataset.fallback && !this.dataset.fellback) {
                    this.dataset.fellback = '1';
                    this.src = this.dataset.fallback;
                }
            };

            lbImg.addEventListener('mousedown', function (e) {
                if (!lbViewport.classList.contains('is-zoomed')) return;
                e.preventDefault();
                isDragging = true;
                dragMoved = false;
                startX = e.clientX;
                startY = e.clientY;
                startScrollLeft = lbViewport.scrollLeft;
                startScrollTop = lbViewport.scrollTop;
                lbViewport.classList.add('is-dragging');
            });

            lbImg.addEventListener('click', function (e) {
                if (dragMoved) {
                    dragMoved = false;
                    return;
                }
                e.stopPropagation();
                setLightboxZoom(!lbViewport.classList.contains('is-zoomed'));
            });
        }

        window.addEventListener('mousemove', function (e) {
            if (!isDragging || !lbViewport) return;
            const dx = e.clientX - startX;
            const dy = e.clientY - startY;
            if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
                dragMoved = true;
            }
            lbViewport.scrollLeft = startScrollLeft - dx;
            lbViewport.scrollTop = startScrollTop - dy;
        });

        window.addEventListener('mouseup', function () {
            if (!isDragging) return;
            isDragging = false;
            if (lbViewport) lbViewport.classList.remove('is-dragging');
        });

        if (lbClose) lbClose.addEventListener('click', closeLightbox);
        if (lightbox) {
            lightbox.addEventListener('click', function (e) {
                if (e.target === lightbox) closeLightbox();
            });
        }
        document.addEventListener('keydown', function (e) {
            if ((e.key === 'Escape' || e.key === 'Esc') && lightbox && lightbox.classList.contains('is-open')) {
                closeLightbox();
            }
        });

        syncStyleOptions();
        bindDynamicEvents();
    })();
    </script>
</body>
</html>
