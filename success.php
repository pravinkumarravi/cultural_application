<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/ApplicationRepository.php';
require_once __DIR__ . '/src/PaymentRepository.php';

start_secure_session();

$cultrno = (string) ($_SESSION['last_application_no'] ?? '');
if ($cultrno === '') {
    header('Location: index.php');
    exit;
}

$pdo = Database::getConnection();
$appRepo = new ApplicationRepository($pdo);
$payRepo = new PaymentRepository($pdo);

$application = $appRepo->findByCultrno($cultrno);
if (!$application) {
    header('Location: index.php');
    exit;
}
$latestPayment = $payRepo->latestForApplication($cultrno);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Summary &mdash; <?= e($application['cultrno']) ?></title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/google-fonts.css">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?= @filemtime(__DIR__ . '/assets/css/custom.css') ?: 1 ?>">
    <style>body { font-family: <?= portal_branding()['font_css'] ?> !important; }</style>
</head>
<body>
    <header class="icf-header text-white py-3 shadow-sm no-print">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="assets/img/indian-railways-logo.png" alt="Indian Railways / ICF Chennai Logo" class="icf-logo">
                <div>
                    <h1 class="h5 mb-1 fw-bold"><?= e(portal_branding()['title']) ?></h1>
                    <p class="mb-0 small opacity-90"><em><?= e(portal_branding()['subtitle']) ?></em></p>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="index.php" class="btn btn-sm btn-outline-light fw-semibold">Home</a>
                <a href="payment.php?cultrno=<?= urlencode($application['cultrno']) ?>" class="btn btn-sm btn-light text-navy fw-semibold">Payment Gateway</a>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-icf-red fw-semibold">Print Application</button>
            </div>
        </div>
    </header>

    <main class="container my-4 pb-5">
        <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
            <div>
                <strong>Application Submitted Successfully!</strong>
                Registration No: <span class="badge bg-dark fs-6"><?= e($application['cultrno']) ?></span>
            </div>
            <div class="d-flex gap-2">
                <?php if ($application['payment_status'] !== 'PAID'): ?>
                    <a href="payment.php?cultrno=<?= urlencode($application['cultrno']) ?>" class="btn btn-sm btn-warning fw-semibold">Proceed to Payment (Rs. <?= number_format((float) $application['fee_amount'], 2) ?>)</a>
                <?php endif; ?>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-success fw-semibold">Print / Save PDF</button>
            </div>
        </div>

        <div class="rrb-sheet shadow-sm">
            <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                <img src="assets/img/indian-railways-logo.png" alt="ICF Logo" class="print-logo">
                <div class="text-center">
                    <div class="fw-bold fs-6"><?= e(portal_branding()['title']) ?></div>
                    <div class="small fw-semibold text-navy"><?= e(portal_branding()['subtitle']) ?></div>
                    <div class="small">Registration No: <strong><?= e($application['cultrno']) ?></strong> | Discipline: <strong><?= e($application['post_applied_for']) ?></strong></div>
                </div>
                <img src="assets/img/emb.png" alt="Emblem" class="print-logo">
            </div>

            <div class="rrb-section">
                <div class="rrb-section-title">1). PERSONAL INFORMATION</div>
                <div class="row g-2">
                    <div class="col-md-9">
                        <table class="rrb-table">
                            <tr>
                                <th>Full Name</th><td><?= e($application['ename']) ?></td>
                                <th>Father Name</th><td><?= e($application['fname']) ?></td>
                            </tr>
                            <tr>
                                <th>Date of Birth</th><td><?= e($application['dob']) ?></td>
                                <th>Gender</th><td><?= e($application['gender'] === 'M' ? 'Male' : $application['gender']) ?></td>
                            </tr>
                            <tr>
                                <th>Nationality</th><td><?= e($application['nationality']) ?></td>
                                <th>Religion</th><td><?= e($application['religion']) ?></td>
                            </tr>
                            <tr>
                                <th>Community</th><td><?= e($application['community']) ?></td>
                                <th>Railway Employee</th><td><?= e($application['railway1']) ?></td>
                            </tr>
                            <tr>
                                <th>PwBD / Ex-Serviceman</th><td><?= e($application['ph']) ?> / <?= e($application['exservice']) ?></td>
                                <th>Quasi-Admin / EBC</th><td><?= e($application['quasi']) ?> / <?= e($application['ebc']) ?></td>
                            </tr>
                            <tr>
                                <th>Aadhaar No</th><td><?= e($application['aadhaar_no']) ?></td>
                                <th>PAN</th><td><?= e($application['pan'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <th>ID Mark 1</th><td><?= e($application['idmark1']) ?></td>
                                <th>ID Mark 2</th><td><?= e($application['idmark2']) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-3 rrb-photo-col">
                        <div class="rrb-photo-box">
                            <img src="view_upload.php?file=<?= urlencode($application['photo_file']) ?>" alt="Photo">
                        </div>
                        <div class="rrb-sign-box">
                            <img src="view_upload.php?file=<?= urlencode($application['sign_file']) ?>" alt="Signature">
                        </div>
                        <div class="rrb-sign-box">
                            <img src="view_upload.php?file=<?= urlencode($application['fp_file']) ?>" alt="Thumb Impression">
                        </div>
                    </div>
                </div>
            </div>

            <div class="rrb-section">
                <div class="rrb-section-title">2). CONTACT INFORMATION</div>
                <table class="rrb-table">
                    <tr>
                        <th style="width: 22%;">Address</th>
                        <td colspan="3">
                            <?= e($application['add1']) ?>
                            <?= $application['add2'] ? ', ' . e($application['add2']) : '' ?>,
                            <?= e($application['city']) ?>, <?= e($application['district']) ?>,
                            <?= e($application['state1']) ?> - <?= e($application['pin_code']) ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Mobile Number</th><td><?= e($application['mobile_no']) ?></td>
                        <th style="width: 20%;">Email Address</th><td><?= e($application['email']) ?></td>
                    </tr>
                </table>
            </div>

            <div class="rrb-section">
                <div class="rrb-section-title">3). QUALIFICATION DETAILS</div>
                <table class="rrb-table">
                    <tr>
                        <th>10th Standard</th>
                        <td><?= e($application['std10']) ?> | Cert: <?= e($application['cert10']) ?> | Year: <?= e($application['year10']) ?> | <?= e($application['percent10']) ?>%</td>
                    </tr>
                    <?php if ($application['std12'] !== '0' && $application['std12'] !== 'NA' && $application['std12'] !== ''): ?>
                    <tr>
                        <th>12th Standard</th>
                        <td><?= e($application['std12']) ?> | Cert: <?= e($application['cert12']) ?> | Year: <?= e($application['year12']) ?> | <?= e($application['percent12']) ?>%</td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($application['iti'] !== '' && $application['iti'] !== '0'): ?>
                    <tr>
                        <th>Technical (ITI/NAC)</th>
                        <td><?= e($application['iti']) ?> | Cert: <?= e($application['certiti']) ?> | Year: <?= e($application['yeariti']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($application['degree'] !== '0' && $application['degree'] !== 'NA' && $application['degree'] !== ''): ?>
                    <tr>
                        <th>Degree</th>
                        <td><?= e($application['degree']) ?> | Cert: <?= e($application['certdeg']) ?> | Year: <?= e($application['yeardeg']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div class="rrb-section">
                <div class="rrb-section-title">4). PwBD &amp; 5). CULTURAL DETAILS</div>
                <table class="rrb-table">
                    <tr>
                        <th style="width: 28%;">PwBD Type / %</th>
                        <td><?= e($application['phy_type']) ?> <?= $application['phy_percent'] ? '(' . e($application['phy_percent']) . '%)' : '' ?></td>
                    </tr>
                    <tr>
                        <th>Cultural Qualification Norms</th>
                        <td><?= e($application['cr_norms']) ?></td>
                    </tr>
                    <tr>
                        <th>Desirable Qualifications</th>
                        <td>
                            AIR/Doordarshan Experience: <strong><?= !empty($application['apref']) ? 'Yes' : 'No' ?></strong> |
                            National Level Prizes: <strong><?= !empty($application['bpref']) ? 'Yes' : 'No' ?></strong>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="rrb-section mb-0">
                <div class="rrb-section-title">6). FEE &amp; DECLARATION STATUS</div>
                <table class="rrb-table">
                    <tr>
                        <th>OTP Verified</th><td><?= !empty($application['otp_verified']) ? 'YES' : 'NO' ?></td>
                        <th>Payment Status</th>
                        <td>
                            <strong><?= e($application['payment_status']) ?></strong> (Rs. <?= number_format((float) $application['fee_amount'], 2) ?>)
                            <?php if ($latestPayment): ?>
                                | Ref: <strong><?= e($latestPayment['transaction_ref']) ?></strong>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Application Status</th>
                        <td colspan="3">
                            <strong><?= e($application['application_status'] ?? 'PENDING') ?></strong>
                            <?php if (!empty($application['status_remark'])): ?>
                                &mdash; <?= e($application['status_remark']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </main>

    <footer class="bg-white border-top py-3 text-center small text-muted no-print">
        <div class="container">
            &copy; <?= date('Y') ?> <?= e(portal_branding()['title']) ?> &mdash; Designed and Developed by Personnel Branch, ICF
        </div>
    </footer>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
