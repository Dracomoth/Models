<?php
$counts       = $dashboardMetrics['counts'] ?? [];
$byBaseModel  = $dashboardMetrics['by_base_model'] ?? [];
$topModels    = $dashboardMetrics['top_models'] ?? [];
$recentModels = $dashboardMetrics['recent_models'] ?? [];

$totalImages     = (int) ($counts['images'] ?? 0);
$completeImages  = (int) ($counts['images_complete'] ?? 0);
$partialImages   = (int) ($counts['images_partial'] ?? 0);
$emptyImages     = (int) ($counts['images_empty'] ?? 0);
$incompleteTotal = $partialImages + $emptyImages;

$pctComplete = $totalImages > 0 ? round(($completeImages / $totalImages) * 100, 1) : 0;
$pctPartial  = $totalImages > 0 ? round(($partialImages / $totalImages) * 100, 1) : 0;
$pctEmpty    = $totalImages > 0 ? max(0, round(100 - $pctComplete - $pctPartial, 1)) : 0;

$maxBmCount = 1;
foreach ($byBaseModel as $bmRow) {
    $maxBmCount = max($maxBmCount, (int) $bmRow['model_count']);
}

$cssPath = dirname(__DIR__, 2) . '/assets/css/style.css';
$cssVer  = file_exists($cssPath) ? (string) filemtime($cssPath) : '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AI Studio</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= htmlspecialchars($cssVer, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container container-wide page-content">
        <!-- Studio Hero -->
        <div class="studio-hero">
            <div class="studio-hero-content">
                <span class="studio-pill">
                    <span class="studio-pill-dot"></span>
                    Neural Studio Active
                </span>
                <h1>AI Image Generation Workspace</h1>
                <p>Live overview of your model library, image completeness, quality scores, and Backblaze B2 assets.</p>
                <?php if (!empty($canAccessModelCollection)): ?>
                    <div style="margin-top: 1rem;">
                        <a href="/model-collection" class="btn btn-primary" style="width: auto;">
                            Explore Model Collection &rarr;
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="studio-hero-visual" aria-hidden="true">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3l1.9 4.7L18.6 9.6l-4.7 1.9L12 16.2l-1.9-4.7-4.7-1.9 4.7-1.9L12 3z"></path>
                    <path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"></path>
                    <path d="M5 17l.6 1.4L7 19l-1.4.6L5 21l-.6-1.4L3 19l1.4-.6L5 17z"></path>
                </svg>
            </div>
        </div>

        <!-- KPI Metric Cards -->
        <div class="dash-kpi-grid">
            <a href="<?= !empty($canAccessModels) ? '/models' : (!empty($canAccessModelCollection) ? '/model-collection' : '#') ?>" class="dash-kpi-card">
                <span class="dash-kpi-label">Catalog Models</span>
                <span class="dash-kpi-value"><?= number_format((int) ($counts['models'] ?? 0)) ?></span>
                <span class="dash-kpi-sub">
                    &#9733; <?= number_format((int) ($counts['models_favorites'] ?? 0)) ?> Favorites
                </span>
            </a>

            <a href="<?= !empty($canAccessImages) ? '/images' : '#' ?>" class="dash-kpi-card">
                <span class="dash-kpi-label">Sample Images</span>
                <span class="dash-kpi-value"><?= number_format($totalImages) ?></span>
                <span class="dash-kpi-sub">
                    <?= number_format($completeImages) ?> Complete &bull; <?= number_format($incompleteTotal) ?> Incomplete
                </span>
            </a>

            <a href="<?= !empty($canAccessSamples) ? '/samples' : '#' ?>" class="dash-kpi-card">
                <span class="dash-kpi-label">Prompt Samples</span>
                <span class="dash-kpi-value"><?= number_format((int) ($counts['samples'] ?? 0)) ?></span>
                <span class="dash-kpi-sub">
                    <?= number_format((int) ($counts['samples_with_image'] ?? 0)) ?> with uploaded image
                </span>
            </a>

            <a href="<?= !empty($canAccessExternalGenerations) ? '/external-generations' : '#' ?>" class="dash-kpi-card">
                <span class="dash-kpi-label">External Generations</span>
                <span class="dash-kpi-value"><?= number_format((int) ($counts['external_gens'] ?? 0)) ?></span>
                <span class="dash-kpi-sub">
                    <?= number_format((int) ($counts['external_with_image'] ?? 0)) ?> with uploaded image
                </span>
            </a>

            <div class="dash-kpi-card">
                <span class="dash-kpi-label">Metadata</span>
                <span class="dash-kpi-value"><?= number_format((int) ($counts['base_models'] ?? 0)) ?></span>
                <span class="dash-kpi-sub">
                    Base Models &bull; <?= (int) ($counts['styles'] ?? 0) ?> Styles &bull; <?= (int) ($counts['base_prompts'] ?? 0) ?> Prompts
                </span>
            </div>
        </div>

        <!-- 2-Column Analytics: Completeness & Top/Recent Models -->
        <div class="dash-2col">
            <!-- Left: Image Completeness & Base Model Breakdown -->
            <div class="card dash-card">
                <div class="dash-card-header">
                    <h2 class="dash-card-title">Image Catalog Completeness</h2>
                    <span class="badge badge-primary"><?= $pctComplete ?>% Complete</span>
                </div>

                <div class="dash-progress-track" title="Complete: <?= $completeImages ?> | Partial: <?= $partialImages ?> | Missing Both: <?= $emptyImages ?>">
                    <?php if ($totalImages > 0): ?>
                        <div class="dash-progress-seg-complete" style="width: <?= $pctComplete ?>%;"></div>
                        <div class="dash-progress-seg-partial" style="width: <?= $pctPartial ?>%;"></div>
                        <div class="dash-progress-seg-empty" style="width: <?= $pctEmpty ?>%;"></div>
                    <?php endif; ?>
                </div>

                <div class="dash-legend-row">
                    <span class="dash-legend-item">
                        <span class="dash-dot" style="background: #10b981;"></span>
                        Complete (<?= number_format($completeImages) ?>)
                    </span>
                    <span class="dash-legend-item">
                        <span class="dash-dot" style="background: #f59e0b;"></span>
                        Missing Image or Seed (<?= number_format($partialImages) ?>)
                    </span>
                    <span class="dash-legend-item">
                        <span class="dash-dot" style="background: #f43f5e;"></span>
                        Missing Both (<?= number_format($emptyImages) ?>)
                    </span>
                </div>

                <div class="dash-card-header" style="margin-top: 1.5rem;">
                    <h2 class="dash-card-title">Models by Base Model</h2>
                </div>

                <?php if (empty($byBaseModel)): ?>
                    <p class="text-muted text-sm">No internal base models configured yet.</p>
                <?php else: ?>
                    <div class="dash-bar-list">
                        <?php foreach ($byBaseModel as $bmRow): ?>
                            <?php $barPct = round(((int) $bmRow['model_count'] / $maxBmCount) * 100, 1); ?>
                            <div class="dash-bar-row">
                                <div class="dash-bar-head">
                                    <span><?= htmlspecialchars($bmRow['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <strong><?= number_format((int) $bmRow['model_count']) ?></strong>
                                </div>
                                <div class="dash-bar-bg">
                                    <div class="dash-bar-fill" style="width: <?= $barPct ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Top Rated & Recently Added Models -->
            <div class="card dash-card">
                <div class="dash-card-header">
                    <h2 class="dash-card-title">Top Rated Models</h2>
                    <?php if (!empty($canAccessModelCollection)): ?>
                        <a href="/model-collection?sort=avg_score&dir=desc" class="btn btn-outline btn-xs">View All &rarr;</a>
                    <?php endif; ?>
                </div>

                <?php if (empty($topModels)): ?>
                    <p class="text-muted text-sm" style="margin-bottom: 1.5rem;">No scored models yet.</p>
                <?php else: ?>
                    <div class="dash-rank-list" style="margin-bottom: 1.5rem;">
                        <?php foreach ($topModels as $tm): ?>
                            <a href="/model-collection?id=<?= (int) $tm['id'] ?>" class="dash-rank-item">
                                <div>
                                    <div class="dash-rank-name">
                                        <?= htmlspecialchars($tm['name'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($tm['favorite'])): ?>
                                            <span style="color: #fbbf24;">&#9733;</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="dash-rank-meta"><?= htmlspecialchars($tm['base_model_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                                <span class="badge badge-complete"><?= number_format((float) $tm['avg_score'], 2) ?> / 10</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="dash-card-header">
                    <h2 class="dash-card-title">Recently Added Models</h2>
                </div>

                <?php if (empty($recentModels)): ?>
                    <p class="text-muted text-sm">No models catalogued yet.</p>
                <?php else: ?>
                    <div class="dash-rank-list">
                        <?php foreach ($recentModels as $rm): ?>
                            <a href="/model-collection?id=<?= (int) $rm['id'] ?>" class="dash-rank-item">
                                <div>
                                    <div class="dash-rank-name">
                                        <?= htmlspecialchars($rm['name'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($rm['favorite'])): ?>
                                            <span style="color: #fbbf24;">&#9733;</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="dash-rank-meta">
                                        <?= htmlspecialchars($rm['base_model_name'] . ' • ' . $rm['model_type_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                                <span class="text-sm text-muted"><?= htmlspecialchars(substr((string) $rm['created'], 0, 10), ENT_QUOTES, 'UTF-8') ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Session & Quick Navigation -->
        <div class="card">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <h2 style="margin-bottom: 0.25rem;">Active Session</h2>
                    <p class="text-muted text-sm">
                        Signed in as <strong><?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                        (<?= htmlspecialchars($user['role_name'] ?? 'User', ENT_QUOTES, 'UTF-8') ?>)
                        &bull; Login: <?= htmlspecialchars($user['logged_in_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
                <a href="/profile" class="btn btn-outline btn-sm">Edit Profile &amp; Avatar &rarr;</a>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/layout/footer.php'; ?>
</body>
</html>
