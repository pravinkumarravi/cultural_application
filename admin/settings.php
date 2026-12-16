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
        $action = $_POST['action'] ?? 'window';
        $updatedBy = AdminAuth::user()['username'] ?? 'superadmin';

        if ($action === 'branding') {
            $siteTitle = clean_input($_POST['site_title'] ?? '');
            $siteSubtitle = clean_input($_POST['site_subtitle'] ?? '');
            try {
                $appRepo->updatePortalBranding($siteTitle, $siteSubtitle, $updatedBy);
                $message = 'Portal Title & Subtitle updated successfully.';
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        } elseif ($action === 'series') {
            $prefix = clean_input($_POST['app_no_prefix'] ?? '');
            $padding = (int) ($_POST['app_no_padding'] ?? 4);
            $nextSeq = (int) ($_POST['app_no_next_seq'] ?? 1);
            try {
                $appRepo->updateApplicationSeries($prefix, $padding, $nextSeq, $updatedBy);
                $message = 'Application Number Series updated successfully.';
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        } else {
            $openDate = clean_input($_POST['open_date'] ?? '');
            $openTime = clean_input($_POST['open_time'] ?? '');
            $closeDate = clean_input($_POST['close_date'] ?? '');
            $closeTime = clean_input($_POST['close_time'] ?? '');
            $closedMessage = clean_input($_POST['closed_message'] ?? '');

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $openDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $closeDate)) {
                $error = 'Please enter valid Opening and Closing dates (YYYY-MM-DD).';
            } elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $openTime) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $closeTime)) {
                $error = 'Time must be in 24-hour format HH:MM (00:00 to 23:59).';
            } else {
                $openAt = $openDate . ' ' . (strlen($openTime) === 5 ? $openTime . ':00' : $openTime);
                $closeAt = $closeDate . ' ' . (strlen($closeTime) === 5 ? $closeTime . ':59' : $closeTime);
                try {
                    $appRepo->updateApplicationWindow($openAt, $closeAt, $closedMessage, $updatedBy);
                    $message = 'Application window timings updated successfully.';
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            }
        }
    }
}

$window = $appRepo->getApplicationWindow();
$openTs = strtotime($window['open_at'] ?: 'now');
$closeTs = strtotime($window['close_at'] ?: 'now');

$openDateVal = date('Y-m-d', $openTs);
$openTimeVal = date('H:i', $openTs);
$closeDateVal = date('Y-m-d', $closeTs);
$closeTimeVal = date('H:i', $closeTs);

$adminPageTitle = 'Application Window Settings';
$adminActiveNav = 'settings';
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

<div class="row g-4">
    <!-- Portal Title & Subtitle -->
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-navy text-white py-3 fw-bold">
                Portal Title &amp; Subtitle
            </div>
            <div class="card-body p-4">
                <form method="post" action="settings.php" class="row g-3">
                    <?= Csrf::inputField() ?>
                    <input type="hidden" name="action" value="branding">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold required-star">Portal Title (Header)</label>
                        <input type="text" class="form-control" name="site_title"
                               value="<?= e($window['site_title'] ?? INSTITUTE_NAME) ?>" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold required-star">Portal Subtitle</label>
                        <input type="text" class="form-control" name="site_subtitle"
                               value="<?= e($window['site_subtitle'] ?? PORTAL_SUBTITLE) ?>" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-icf px-4 fw-semibold">Save Title &amp; Subtitle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Application Number Series -->
    <div class="col-12">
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
                <form method="post" action="settings.php" class="row g-3 align-items-end">
                    <?= Csrf::inputField() ?>
                    <input type="hidden" name="action" value="series">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold required-star">Prefix</label>
                        <input type="text" class="form-control" name="app_no_prefix" x-model="prefix" required placeholder="ICF-CUL-2027-">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold required-star">Number Padding (2-8)</label>
                        <input type="number" class="form-control" name="app_no_padding" min="2" max="8" x-model="padding" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold required-star">Next Sequence No</label>
                        <input type="number" class="form-control" name="app_no_next_seq" min="1" x-model="seq" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-icf w-100 fw-semibold">Save Series</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-navy text-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold">Application Window Timings (24-Hour Format)</span>
                <span class="badge <?= $window['is_open'] ? 'bg-success' : 'bg-danger' ?>">
                    <?= e($window['status_label']) ?>
                </span>
            </div>
            <div class="card-body p-4">
                <form method="post" action="settings.php" class="row g-3">
                    <?= Csrf::inputField() ?>
                    <input type="hidden" name="action" value="window">

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold required-star">Opening Date</label>
                        <input type="date" class="form-control" name="open_date" value="<?= e($openDateVal) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold required-star">Opening Time (24h HH:MM)</label>
                        <input type="text" class="form-control" name="open_time" value="<?= e($openTimeVal) ?>"
                               pattern="([01]\d|2[0-3]):[0-5]\d" maxlength="5" placeholder="09:00" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold required-star">Closing Date</label>
                        <input type="date" class="form-control" name="close_date" value="<?= e($closeDateVal) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold required-star">Closing Time (24h HH:MM)</label>
                        <input type="text" class="form-control" name="close_time" value="<?= e($closeTimeVal) ?>"
                               pattern="([01]\d|2[0-3]):[0-5]\d" maxlength="5" placeholder="17:30" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Closed Notice Message</label>
                        <textarea class="form-control" name="closed_message" rows="3"
                                  placeholder="Message shown when portal is closed..."><?= e($window['closed_message']) ?></textarea>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-icf px-4 fw-semibold">Save Application Window</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold text-navy">Current Server &amp; Window Status</div>
            <div class="card-body small">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <th class="text-muted">Server Time (24h)</th>
                        <td class="fw-bold"><?= date('d-m-Y H:i:s') ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Window Status</th>
                        <td>
                            <span class="badge <?= $window['is_open'] ? 'bg-success' : 'bg-danger' ?>">
                                <?= e($window['status_label']) ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-muted">Opens At</th>
                        <td><?= e(date('d-m-Y H:i:s', $openTs)) ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Closes At</th>
                        <td><?= e(date('d-m-Y H:i:s', $closeTs)) ?></td>
                    </tr>
                    <?php if (!empty($window['updated_by'])): ?>
                    <tr>
                        <th class="text-muted">Updated By</th>
                        <td><?= e($window['updated_by']) ?> (<?= e($window['updated_at']) ?>)</td>
                    </tr>
                    <?php endif; ?>
                </table>
                <div class="alert alert-info small mt-3 mb-0">
                    When the window is <strong>Closed</strong> or <strong>Not Yet Open</strong>, new applications, draft uploads, OTP requests, and submissions are blocked, while <strong>Print Application</strong> remains enabled.
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
