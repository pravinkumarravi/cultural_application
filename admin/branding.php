<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/AdminAuth.php';
require_once __DIR__ . '/../src/ApplicationRepository.php';

AdminAuth::requireSuperAdmin();
$pdo = Database::getConnection();
$appRepo = new ApplicationRepository($pdo);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify(Csrf::extractFromRequest())) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $updatedBy = AdminAuth::user()['username'] ?? 'superadmin';
        $siteTitle = clean_input($_POST['site_title'] ?? '');
        $siteSubtitle = clean_input($_POST['site_subtitle'] ?? '');
        $siteFont = clean_input($_POST['site_font'] ?? 'system-ui');
        try {
            $appRepo->updatePortalBranding($siteTitle, $siteSubtitle, $siteFont, $updatedBy);
            $message = 'Portal Title, Subtitle & Font updated successfully.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$window = $appRepo->getApplicationWindow();
$adminPageTitle = 'Branding & Font Settings';
$adminActiveNav = 'branding';
require __DIR__ . '/_layout_top.php';
?>

<?php if ($message !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= e($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-navy text-white py-3 fw-bold">
                Portal Title, Subtitle &amp; Font
            </div>
            <div class="card-body p-4">
                <form method="post" action="branding.php" class="row g-3">
                    <?= Csrf::inputField() ?>
                    <div class="col-12">
                        <label class="form-label small fw-semibold required-star">Portal Title (Header)</label>
                        <input type="text" class="form-control" name="site_title"
                               value="<?= e($window['site_title'] ?? INSTITUTE_NAME) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold required-star">Portal Subtitle</label>
                        <input type="text" class="form-control" name="site_subtitle"
                               value="<?= e($window['site_subtitle'] ?? PORTAL_SUBTITLE) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold required-star">Portal Font</label>
                        <select class="form-select" name="site_font">
                            <?php $curFont = $window['site_font'] ?? 'system-ui'; ?>
                            <?php foreach (PORTAL_FONT_PRESETS as $fkey => $finfo): ?>
                                <option value="<?= e($fkey) ?>" <?= $curFont === $fkey ? 'selected' : '' ?>>
                                    <?= e($finfo['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-icf px-4 fw-semibold">Save Branding &amp; Font</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
