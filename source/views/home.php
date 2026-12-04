<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BasePHP</title>
    <link rel="stylesheet" href="/assets/css/style.css?=v1.1.0">
</head>
<body>
    <?php require __DIR__ . '/layout/header.php'; ?>
    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="container page-content">
        <div class="studio-hero">
            <div class="studio-hero-content">
                <span class="studio-pill">
                    <span class="studio-pill-dot"></span>
                    Neural Studio Active
                </span>
                <h1>AI Image Generation Workspace</h1>
                <p>Manage base diffusion models, studio access controls, and your creative environment from one unified command center.</p>
            </div>
            <div class="studio-hero-visual" aria-hidden="true">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3l1.9 4.7L18.6 9.6l-4.7 1.9L12 16.2l-1.9-4.7-4.7-1.9 4.7-1.9L12 3z"></path>
                    <path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"></path>
                    <path d="M5 17l.6 1.4L7 19l-1.4.6L5 21l-.6-1.4L3 19l1.4-.6L5 17z"></path>
                </svg>
            </div>
        </div>

        <div class="card">
            <h2>Workspace Overview</h2>
            <p class="text-muted">Authenticated session active. Select a module below or open the navigation drawer.</p>

            <!-- Screens Navigation Section -->
            <?php if (!empty($canAccessUsers) || !empty($canAccessRoles) || !empty($canAccessBaseModels) || !empty($canAccessModels) || !empty($canAccessImages) || !empty($canAccessModelTypes) || !empty($canAccessStyles) || !empty($canAccessBasePrompts) || !empty($canAccessSamples)): ?>
                <div class="section">
                    <h2>Accessible Screens</h2>
                    <p class="text-muted" style="margin-bottom: 1rem;">Modules available based on your assigned role permissions:</p>
                    <div class="info-grid">
                        <?php if (!empty($canAccessBaseModels)): ?>
                            <a href="/base-models" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Catalog</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Base Models &rarr;</span>
                                <span class="text-muted text-sm">Register and manage foundation AI image generation models.</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($canAccessModels)): ?>
                            <a href="/models" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Catalog</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Models &rarr;</span>
                                <span class="text-muted text-sm">Catalog AI models, quality scores, and WebP reference images.</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($canAccessImages)): ?>
                            <a href="/images" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Catalog</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Images &rarr;</span>
                                <span class="text-muted text-sm">Manage generated sample images, prompts, seeds, and B2 storage.</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($canAccessModelTypes)): ?>
                            <a href="/model-types" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Metadata</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Model Types &rarr;</span>
                                <span class="text-muted text-sm">Manage AI model classifications such as Checkpoint, LoRA, and VAE.</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($canAccessStyles)): ?>
                            <a href="/styles" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Metadata</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Styles &rarr;</span>
                                <span class="text-muted text-sm">Manage visual styles linked to AI model types.</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($canAccessBasePrompts)): ?>
                            <a href="/base-prompts" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Metadata</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Base Prompts &rarr;</span>
                                <span class="text-muted text-sm">Manage standard positive and negative test prompts per base model.</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($canAccessSamples)): ?>
                            <a href="/samples" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Generations</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Samples &rarr;</span>
                                <span class="text-muted text-sm">Manage prompt generation samples, sampler parameters, and B2 images.</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($canAccessUsers)): ?>
                            <a href="/users" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Security</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Users Management &rarr;</span>
                                <span class="text-muted text-sm">Create, edit, deactivate, or delete system users.</span>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($canAccessRoles)): ?>
                            <a href="/roles" class="info-item" style="text-decoration: none; color: inherit; transition: border-color 0.15s ease;">
                                <span class="info-label" style="color: var(--color-primary);">Screen &bull; Security</span>
                                <span class="info-value" style="font-size: 1.1rem; font-weight: 600;">Roles & Permissions &rarr;</span>
                                <span class="text-muted text-sm">Manage roles and configure PC/other device screen permissions.</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="section">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                    <h2 style="margin-bottom: 0;">User Information</h2>
                    <a href="/profile" class="btn btn-outline btn-sm">Edit Profile &amp; Avatar &rarr;</a>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Username</span>
                        <span class="info-value"><?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Full Name</span>
                        <span class="info-value"><?= htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email</span>
                        <span class="info-value"><?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Role</span>
                        <span class="info-value">
                            <span class="badge"><?= htmlspecialchars($user['role_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (!empty($user['is_super'])): ?>
                                <span class="badge badge-primary">SuperAdmin</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Session Login Time</span>
                        <span class="info-value"><?= htmlspecialchars($user['logged_in_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/layout/footer.php'; ?>
</body>
</html>
