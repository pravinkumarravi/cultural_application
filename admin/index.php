<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/AdminAuth.php';
require_once __DIR__ . '/../src/ApplicationRepository.php';
require_once __DIR__ . '/../src/DisciplineRepository.php';

AdminAuth::requireLogin();
$pdo = Database::getConnection();
$appRepo = new ApplicationRepository($pdo);
$discRepo = new DisciplineRepository($pdo);

$filters = [
    'q' => clean_input($_GET['q'] ?? ''),
    'discipline' => clean_input($_GET['discipline'] ?? ''),
    'payment_status' => clean_input($_GET['payment_status'] ?? ''),
    'application_status' => clean_input($_GET['application_status'] ?? ''),
];

$stats = $appRepo->getStats();
$applications = $appRepo->listAll($filters);
$disciplines = $discRepo->getAll();

$adminPageTitle = 'Applications Dashboard';
$adminActiveNav = 'applications';
require __DIR__ . '/_layout_top.php';
?>

<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
    <div class="col">
        <div class="card border-0 shadow-sm border-start border-4 border-dark h-100">
            <div class="card-body">
                <div class="small text-muted">Total Applications</div>
                <div class="h4 fw-bold text-navy mb-1"><?= $stats['total'] ?></div>
                <div class="text-muted" style="font-size: 0.75rem;">
                    <?php if (empty($stats['by_discipline'])): ?>
                        No submissions yet
                    <?php else: ?>
                        <?php
                        $parts = [];
                        foreach ($stats['by_discipline'] as $row) {
                            $parts[] = e($row['post_applied_for']) . ': <strong>' . (int) $row['cnt'] . '</strong>';
                        }
                        echo implode(' | ', $parts);
                        ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
            <div class="card-body">
                <div class="small text-muted">Submitted</div>
                <div class="h4 fw-bold text-primary mb-0"><?= $stats['submitted'] ?></div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
            <div class="card-body">
                <div class="small text-muted">Under Review</div>
                <div class="h4 fw-bold text-warning mb-0"><?= $stats['under_review'] ?></div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
            <div class="card-body">
                <div class="small text-muted">Shortlisted</div>
                <div class="h4 fw-bold text-success mb-0"><?= $stats['shortlisted'] ?></div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border-0 shadow-sm border-start border-4 border-danger h-100">
            <div class="card-body">
                <div class="small text-muted">Rejected</div>
                <div class="h4 fw-bold text-danger mb-0"><?= $stats['rejected'] ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="index.php" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search (Reg No / Name / Mobile)</label>
                <input type="text" class="form-control form-control-sm" name="q" value="<?= e($filters['q']) ?>" placeholder="Search...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Discipline</label>
                <select class="form-select form-select-sm" name="discipline">
                    <option value="">All</option>
                    <?php foreach ($disciplines as $d): ?>
                        <option value="<?= e($d['code']) ?>" <?= $filters['discipline'] === $d['code'] ? 'selected' : '' ?>>
                            <?= e($d['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Payment</label>
                <select class="form-select form-select-sm" name="payment_status">
                    <option value="">All</option>
                    <option value="PAID" <?= $filters['payment_status'] === 'PAID' ? 'selected' : '' ?>>PAID</option>
                    <option value="PENDING" <?= $filters['payment_status'] === 'PENDING' ? 'selected' : '' ?>>PENDING</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">App Status</label>
                <select class="form-select form-select-sm" name="application_status">
                    <option value="">All</option>
                    <option value="SUBMITTED" <?= $filters['application_status'] === 'SUBMITTED' ? 'selected' : '' ?>>Submitted</option>
                    <option value="UNDER_REVIEW" <?= $filters['application_status'] === 'UNDER_REVIEW' ? 'selected' : '' ?>>Under Review</option>
                    <option value="SHORTLISTED" <?= $filters['application_status'] === 'SHORTLISTED' ? 'selected' : '' ?>>Shortlisted</option>
                    <option value="REJECTED" <?= $filters['application_status'] === 'REJECTED' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-icf flex-grow-1">Filter</button>
                <a href="index.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                <a href="export.php?<?= http_build_query($filters) ?>" class="btn btn-sm btn-outline-success">CSV</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold text-navy">Submitted Applications (<?= count($applications) ?>)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Photo</th>
                    <th>Reg No</th>
                    <th>Applicant Name</th>
                    <th>Discipline</th>
                    <th>Community</th>
                    <th>Mobile</th>
                    <th>Fee</th>
                    <th>Payment</th>
                    <th>App Status</th>
                    <th>Submitted</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($applications)): ?>
                    <tr>
                        <td colspan="11" class="text-center text-muted py-4">No applications found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td>
                                <?php if (!empty($app['photo_file'])): ?>
                                    <img src="../view_upload.php?file=<?= urlencode($app['photo_file']) ?>"
                                         alt="<?= e($app['ename']) ?>"
                                         class="rounded border"
                                         style="width: 38px; height: 46px; object-fit: cover;">
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold text-navy"><?= e($app['cultrno']) ?></td>
                            <td><?= e($app['ename']) ?></td>
                            <td><?= e($app['post_applied_for']) ?></td>
                            <td><?= e($app['community']) ?></td>
                            <td><?= e($app['mobile_no']) ?></td>
                            <td>Rs. <?= number_format((float) $app['fee_amount'], 2) ?></td>
                            <td>
                                <span class="badge <?= $app['payment_status'] === 'PAID' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= e($app['payment_status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $as = $app['application_status'] ?? 'SUBMITTED';
                                $asBadge = match ($as) {
                                    'UNDER_REVIEW' => 'bg-warning text-dark',
                                    'SHORTLISTED' => 'bg-success',
                                    'REJECTED' => 'bg-danger',
                                    default => 'bg-primary',
                                };
                                $asLabel = match ($as) {
                                    'UNDER_REVIEW' => 'Under Review',
                                    'SHORTLISTED' => 'Shortlisted',
                                    'REJECTED' => 'Rejected',
                                    default => 'Submitted',
                                };
                                ?>
                                <span class="badge <?= $asBadge ?>"><?= e($asLabel) ?></span>
                                <?php if (!empty($app['status_remark'])): ?>
                                    <div class="text-muted text-truncate" style="max-width: 150px;" title="<?= e($app['status_remark']) ?>">
                                        <?= e($app['status_remark']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($app['entrydt']) ?></td>
                            <td class="text-end">
                                <a href="view.php?id=<?= (int) $app['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
