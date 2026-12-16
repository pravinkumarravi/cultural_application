<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/AdminAuth.php';
require_once __DIR__ . '/../src/ApplicationRepository.php';
require_once __DIR__ . '/../src/PaymentRepository.php';

AdminAuth::requireLogin();
$pdo = Database::getConnection();
$appRepo = new ApplicationRepository($pdo);
$payRepo = new PaymentRepository($pdo);

$appId = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));
$application = $appRepo->findById($appId);
if (!$application) {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify(Csrf::extractFromRequest())) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update_status') {
            try {
                $status = clean_input($_POST['application_status'] ?? 'SUBMITTED');
                $remark = clean_input($_POST['status_remark'] ?? '');
                $reviewer = AdminAuth::user()['username'] ?? 'admin';
                $appRepo->updateStatus($appId, $status, $remark, $reviewer);
                $application = $appRepo->findById($appId);
                $message = 'Application status updated to ' . str_replace('_', ' ', $status) . '.';
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
    }
}

$latestPayment = $payRepo->latestForApplication($application['cultrno']);
$currentStatus = $application['application_status'] ?? 'SUBMITTED';

$adminPageTitle = 'Application: ' . $application['cultrno'];
$adminActiveNav = 'applications';
require __DIR__ . '/_layout_top.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left me-1"></i>Back to Applications</a>
    <button type="button" onclick="window.print()" class="btn btn-sm btn-icf">
        <i class="bi bi-printer"></i> Print Application
    </button>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show no-print">
        <?= e($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger no-print"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4 no-print">
    <!-- Application Status & Remark (Admin + Super Admin) -->
    <div class="col-12">
        <div class="card border-0 shadow-sm h-100" x-data="{ status: '<?= e($currentStatus) ?>' }">
            <div class="card-header bg-navy text-white py-2 fw-bold">
                Application Status &amp; Remark
            </div>
            <div class="card-body">
                <form method="post" action="view.php?id=<?= (int) $application['id'] ?>" class="row g-3">
                    <?= Csrf::inputField() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="id" value="<?= (int) $application['id'] ?>">

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold required-star">Status</label>
                        <select class="form-select form-select-sm" name="application_status" x-model="status" required>
                            <option value="SUBMITTED">Submitted</option>
                            <option value="UNDER_REVIEW">Under Review</option>
                            <option value="SHORTLISTED">Shortlisted</option>
                            <option value="REJECTED">Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-6 small text-muted d-flex flex-column justify-content-end">
                        <?php if (!empty($application['reviewed_by'])): ?>
                            <div>Last reviewed by: <strong><?= e($application['reviewed_by']) ?></strong></div>
                            <div>At: <?= e($application['reviewed_at']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" :class="{ 'required-star': status === 'REJECTED' }">
                            Remark <span class="text-muted" x-show="status === 'REJECTED'">(Required for Rejection)</span>
                        </label>
                        <textarea class="form-control form-control-sm" name="status_remark" rows="3"
                                  :required="status === 'REJECTED'"
                                  placeholder="Enter verification or rejection remark..."><?= e($application['status_remark'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-icf px-4 fw-semibold">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="rrb-sheet shadow-sm">
    <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
        <img src="../assets/img/indian-railways-logo.png" alt="ICF Logo" class="print-logo">
        <div class="text-center">
            <div class="fw-bold fs-6"><?= e(portal_branding()['title']) ?></div>
            <div class="small fw-semibold text-navy"><?= e(portal_branding()['subtitle']) ?></div>
            <div class="small">Registration No: <strong><?= e($application['cultrno']) ?></strong> | Discipline: <strong><?= e($application['post_applied_for']) ?></strong></div>
        </div>
        <img src="../assets/img/emb.png" alt="Emblem" class="print-logo">
    </div>

    <div class="rrb-section">
        <div class="rrb-section-title">1). PERSONAL INFORMATION</div>
        <div class="row g-2">
            <div class="col-md-9">
                <table class="rrb-table">
                    <tr><th>Full Name</th><td><?= e($application['ename']) ?></td><th>Father Name</th><td><?= e($application['fname']) ?></td></tr>
                    <tr><th>Date of Birth</th><td><?= e($application['dob']) ?></td><th>Gender</th><td><?= e($application['gender']) ?></td></tr>
                    <tr><th>Nationality</th><td><?= e($application['nationality']) ?></td><th>Religion</th><td><?= e($application['religion']) ?></td></tr>
                    <tr><th>Community</th><td><?= e($application['community']) ?></td><th>Railway Employee</th><td><?= e($application['railway1']) ?></td></tr>
                    <tr><th>PwBD</th><td><?= e($application['ph']) ?></td><th>Ex-Serviceman</th><td><?= e($application['exservice']) ?></td></tr>
                    <tr><th>Quasi-Admin Staff</th><td><?= e($application['quasi']) ?></td><th>EBC</th><td><?= e($application['ebc']) ?></td></tr>
                    <tr><th>Aadhaar Number</th><td><?= e($application['aadhaar_no']) ?></td><th>PAN Number</th><td><?= e($application['pan'] ?: '-') ?></td></tr>
                    <tr><th>Identification Mark 1</th><td><?= e($application['idmark1']) ?></td><th>Identification Mark 2</th><td><?= e($application['idmark2']) ?></td></tr>
                    <tr>
                        <th>Community Certificate</th>
                        <td colspan="3">
                            <?php if (!empty($application['cmnt_file'])): ?>
                                <a href="../view_upload.php?file=<?= urlencode($application['cmnt_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-file-earmark-pdf"></i> View Community Certificate
                                </a>
                            <?php else: ?>
                                Not Uploaded / Not Applicable
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="col-md-3 rrb-photo-col">
                <div class="text-center">
                    <div class="rrb-photo-box"><img src="../view_upload.php?file=<?= urlencode($application['photo_file']) ?>" alt="Photo"></div>
                    <div class="small text-muted mt-1">Photograph</div>
                </div>
                <div class="text-center">
                    <div class="rrb-sign-box"><img src="../view_upload.php?file=<?= urlencode($application['sign_file']) ?>" alt="Signature"></div>
                    <div class="small text-muted mt-1">Signature</div>
                </div>
                <div class="text-center">
                    <div class="rrb-sign-box"><img src="../view_upload.php?file=<?= urlencode($application['fp_file']) ?>" alt="Thumb Impression"></div>
                    <div class="small text-muted mt-1">Thumb Impression</div>
                </div>
            </div>
        </div>
    </div>

    <div class="rrb-section">
        <div class="rrb-section-title">2). CONTACT INFORMATION</div>
        <table class="rrb-table">
            <tr>
                <th style="width: 22%;">Address Line 1</th><td style="width: 28%;"><?= e($application['add1']) ?></td>
                <th style="width: 22%;">Address Line 2</th><td style="width: 28%;"><?= e($application['add2'] ?: '-') ?></td>
            </tr>
            <tr>
                <th>City / Town</th><td><?= e($application['city']) ?></td>
                <th>District</th><td><?= e($application['district']) ?></td>
            </tr>
            <tr>
                <th>State</th><td><?= e($application['state1']) ?></td>
                <th>PIN Code</th><td><?= e($application['pin_code']) ?></td>
            </tr>
            <tr>
                <th>Mobile Number</th><td><?= e($application['mobile_no']) ?></td>
                <th>Email Address</th><td><?= e($application['email']) ?></td>
            </tr>
        </table>
    </div>

    <div class="rrb-section">
        <div class="rrb-section-title">3). QUALIFICATION DETAILS</div>
        <table class="rrb-table">
            <thead>
                <tr>
                    <th>Level</th>
                    <th>Board / Type</th>
                    <th>Certificate No</th>
                    <th>Year</th>
                    <th>Marks / Max</th>
                    <th>CGPA / %</th>
                    <th>Uploaded PDF</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">10th Std</td>
                    <td><?= e($application['std10']) ?></td>
                    <td><?= e($application['cert10']) ?></td>
                    <td><?= e($application['year10']) ?></td>
                    <td><?= $application['marks10'] !== '' ? e($application['marks10'] . ' / ' . ($application['marks10_max'] ?: '-')) : '-' ?></td>
                    <td><?= e(($application['cgpa10'] ?: '-') . ' / ' . ($application['percent10'] ?: '-') . '%') ?></td>
                    <td>
                        <?php if (!empty($application['sslc_file'])): ?>
                            <a href="../view_upload.php?file=<?= urlencode($application['sslc_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                <i class="bi bi-file-earmark-pdf"></i> View
                            </a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
                <?php if (($application['std12'] ?? '') !== '' && $application['std12'] !== '0' && $application['std12'] !== 'NA'): ?>
                <tr>
                    <td class="fw-semibold">12th Std</td>
                    <td><?= e($application['std12']) ?></td>
                    <td><?= e($application['cert12'] ?: '-') ?></td>
                    <td><?= ($application['year12'] ?? '0') !== '0' ? e($application['year12']) : '-' ?></td>
                    <td><?= $application['marks12'] !== '' ? e($application['marks12'] . ' / ' . ($application['marks12_max'] ?: '-')) : '-' ?></td>
                    <td><?= e(($application['cgpa12'] ?: '-') . ' / ' . ($application['percent12'] ?: '-') . '%') ?></td>
                    <td>
                        <?php if (!empty($application['hsc_file'])): ?>
                            <a href="../view_upload.php?file=<?= urlencode($application['hsc_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                <i class="bi bi-file-earmark-pdf"></i> View
                            </a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if (($application['iti'] ?? '') !== '' && $application['iti'] !== '0'): ?>
                <tr>
                    <td class="fw-semibold">ITI / NAC</td>
                    <td><?= e($application['iti']) ?></td>
                    <td><?= e($application['certiti'] ?: '-') ?></td>
                    <td><?= ($application['yeariti'] ?? '0') !== '0' ? e($application['yeariti']) : '-' ?></td>
                    <td>-</td>
                    <td>-</td>
                    <td>
                        <?php if (!empty($application['iti_file'])): ?>
                            <a href="../view_upload.php?file=<?= urlencode($application['iti_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                <i class="bi bi-file-earmark-pdf"></i> View
                            </a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php if (($application['degree'] ?? '') !== '' && $application['degree'] !== '0' && $application['degree'] !== 'NA'): ?>
                <tr>
                    <td class="fw-semibold">Degree</td>
                    <td><?= e($application['degree']) ?></td>
                    <td><?= e($application['certdeg'] ?: '-') ?></td>
                    <td><?= ($application['yeardeg'] ?? '0') !== '0' ? e($application['yeardeg']) : '-' ?></td>
                    <td>-</td>
                    <td>-</td>
                    <td>
                        <?php if (!empty($application['deg_file'])): ?>
                            <a href="../view_upload.php?file=<?= urlencode($application['deg_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">
                                <i class="bi bi-file-earmark-pdf"></i> View
                            </a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="rrb-section">
        <div class="rrb-section-title">4). PERSONS WITH BENCHMARK DISABILITIES (PwBD)</div>
        <table class="rrb-table">
            <tr>
                <th style="width: 22%;">PwBD Category</th>
                <td style="width: 28%;"><?= $application['ph'] === 'YES' ? e($application['phy_type']) : 'Not Applicable' ?></td>
                <th style="width: 22%;">Disability %</th>
                <td style="width: 28%;"><?= ($application['ph'] === 'YES' && !empty($application['phy_percent'])) ? e($application['phy_percent']) . '%' : '-' ?></td>
            </tr>
            <?php if ($application['ph'] === 'YES'): ?>
            <tr>
                <th>Certificate No</th><td><?= e($application['phy_cert_no'] ?: '-') ?></td>
                <th>Issued By</th><td><?= e($application['phy_issued_by'] ?: '-') ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="rrb-section">
        <div class="rrb-section-title">5). CULTURAL DETAILS &amp; SUPPORTING DOCUMENTS</div>
        <table class="rrb-table">
            <tr>
                <th style="width: 28%;">Cultural Qualification Norms</th>
                <td colspan="3"><?= e($application['cr_norms']) ?></td>
            </tr>
            <tr>
                <th>AIR / Doordarshan Experience</th>
                <td><?= !empty($application['apref']) ? 'Yes' : 'No' ?></td>
                <th style="width: 25%;">National-Level Prizes</th>
                <td><?= !empty($application['bpref']) ? 'Yes' : 'No' ?></td>
            </tr>
            <tr>
                <th>Cultural Norms Acknowledgement</th>
                <td colspan="3"><?= !empty($application['sdeclare']) ? 'Accepted' : 'Not Accepted' ?></td>
            </tr>
            <tr>
                <th>Supporting Cultural Documents</th>
                <td colspan="3">
                    <?php
                    $culturalCount = 0;
                    for ($i = 1; $i <= 8; $i++):
                        $docFile = $application['doc_file' . $i] ?? '';
                        if ($docFile === '') continue;
                        $culturalCount++;
                    ?>
                        <a href="../view_upload.php?file=<?= urlencode($docFile) ?>" target="_blank" class="btn btn-sm btn-outline-primary me-1 mb-1">
                            <i class="bi bi-file-earmark-pdf"></i> Document <?= $culturalCount ?>
                        </a>
                    <?php endfor; ?>
                    <?php if ($culturalCount === 0): ?>
                        <span class="text-muted">None uploaded</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>

    <div class="rrb-section mb-0">
        <div class="rrb-section-title">6). VERIFICATION, PAYMENT &amp; REVIEW STATUS</div>
        <table class="rrb-table">
            <tr>
                <th style="width: 22%;">OTP Verified</th>
                <td style="width: 28%;"><?= !empty($application['otp_verified']) ? 'YES' : 'NO' ?></td>
                <th style="width: 22%;">Payment Status</th>
                <td style="width: 28%;">
                    <strong><?= e($application['payment_status']) ?></strong> (Rs. <?= number_format((float) $application['fee_amount'], 2) ?>)
                    <?php if ($latestPayment): ?> | Ref: <strong><?= e($latestPayment['transaction_ref']) ?></strong><?php endif; ?>
                </td>
            </tr>
            <tr>
                <th>Application Status</th>
                <td colspan="3">
                    <strong><?= e(str_replace('_', ' ', $currentStatus)) ?></strong>
                    <?php if (!empty($application['status_remark'])): ?>
                        &mdash; <?= e($application['status_remark']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
