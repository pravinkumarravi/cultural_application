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
        $prefix = clean_input($_POST['app_no_prefix'] ?? '');
        $padding = (int) ($_POST['app_no_padding'] ?? 4);
        $nextSeq = (int) ($_POST['app_no_next_seq'] ?? 1);
        try {
            $appRepo->updateApplicationSeries($prefix, $padding, $nextSeq, $updatedBy);
            $message = 'Application Number Series updated successfully.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$window = $appRepo->getApplicationWindow();
$adminPageTitle = 'Application Number Series';
$adminActiveNav = 'series';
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
        <div class="card border-0 shadow-sm"
             x-data="{
                 prefix: '<?= e($window['app_no_prefix'] ?? 'ICF-CUL-2027-') ?>',
                 padding: <?= (int) ($window['app_no_padding'] ?? 4) ?>,
                 seq: <?= (int) ($window['app_no_next_seq'] ?? 1) ?>,
                 get preview() {
                     const p = Math.max(2, Math.min(8, parseInt(this.padding || 4, 10)));
                     const s = Math.max(1, parseInt(this.seq || 1, 10));
                     return (this.prefix || '') + String(s).padStart(p, '0');
                 }
             }">
            <div class="card-header bg-navy text-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold">Application Number Series</span>
                <span class="badge bg-light text-navy fs-6">Next: <span x-text="preview"></span></span>
            </div>
            <div class="card-body p-4">
                <form method="post" action="series.php" class="row g-3">
                    <?= Csrf::inputField() ?>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold required-star">Prefix</label>
                        <input type="text" class="form-control" name="app_no_prefix" x-model="prefix" required placeholder="ICF-CUL-2027-">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold required-star">Zero Padding (2-8)</label>
                        <input type="number" class="form-control" name="app_no_padding" min="2" max="8" x-model="padding" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold required-star">Next Sequence Number</label>
                        <input type="number" class="form-control" name="app_no_next_seq" min="1" x-model="seq" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-icf px-4 fw-semibold">Save Number Series</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
