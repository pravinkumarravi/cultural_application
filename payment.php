<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/ApplicationRepository.php';
require_once __DIR__ . '/src/PaymentRepository.php';

start_secure_session();
$csrfToken = Csrf::token();

$pdo = Database::getConnection();
$appRepo = new ApplicationRepository($pdo);
$payRepo = new PaymentRepository($pdo);

$application = null;
$latestPayment = null;
$error = '';
$successRef = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify(Csrf::extractFromRequest())) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $action = $_POST['payment_action'] ?? '';
        if ($action === 'verify') {
            $cultrno = clean_input($_POST['cultrno'] ?? '');
            $dob = clean_input($_POST['dob'] ?? '');
            $application = $appRepo->findByCultrnoAndDob($cultrno, $dob);
            if (!$application) {
                $error = 'No matching application found for Registration Number and Date of Birth.';
            } else {
                $latestPayment = $payRepo->latestForApplication($application['cultrno']);
            }
        } elseif ($action === 'pay') {
            $cultrno = clean_input($_POST['cultrno'] ?? '');
            $mode = clean_input($_POST['payment_mode'] ?? 'UPI');
            $application = $appRepo->findByCultrno($cultrno);
            if (!$application) {
                $error = 'Application not found.';
            } elseif ($application['payment_status'] === 'PAID') {
                $latestPayment = $payRepo->latestForApplication($cultrno);
            } else {
                $successRef = $payRepo->recordPayment($cultrno, $mode, (float) $application['fee_amount']);
                $application = $appRepo->findByCultrno($cultrno);
                $latestPayment = $payRepo->latestForApplication($cultrno);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway &mdash; <?= e(portal_branding()['title']) ?></title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/google-fonts.css">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?= @filemtime(__DIR__ . '/assets/css/custom.css') ?: 1 ?>">
    <style>body { font-family: <?= portal_branding()['font_css'] ?> !important; }</style>
</head>
<body>
    <header class="icf-header text-white py-3 shadow-sm">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="assets/img/indian-railways-logo.png" alt="Indian Railways / ICF Chennai Logo" class="icf-logo">
                <div>
                    <h1 class="h5 mb-1 fw-bold"><?= e(portal_branding()['title']) ?></h1>
                    <p class="mb-0 small opacity-90"><em><?= e(portal_branding()['subtitle']) ?></em></p>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="index.php" class="btn btn-sm btn-light text-navy fw-semibold">Home</a>
                <a href="disciplines.php" class="btn btn-sm btn-outline-light fw-semibold">Apply Online</a>
                <a href="helpdesk.php" class="btn btn-sm btn-outline-light fw-semibold">Helpdesk</a>
                <a href="faq.php" class="btn btn-sm btn-icf-red fw-semibold">FAQ</a>
            </div>
        </div>
    </header>

    <main class="container my-5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <?php if ($successRef !== '' && $application): ?>
                    <div class="alert alert-success">
                        <h5 class="alert-heading fw-bold">Payment Successful!</h5>
                        <p class="mb-1">Registration ID: <strong><?= e($application['cultrno']) ?></strong></p>
                        <p class="mb-2">Transaction Reference: <strong><?= e($successRef) ?></strong></p>
                        <a href="index.php" class="btn btn-sm btn-icf">Back to Home</a>
                    </div>
                <?php endif; ?>

                <?php if (!$application): ?>
                    <div class="card shadow-sm border-0 border-top border-4 border-primary">
                        <div class="card-header bg-navy text-white py-3">
                            <h2 class="h6 mb-0 fw-bold">Proceed to Payment Gateway</h2>
                        </div>
                        <div class="card-body p-4">
                            <form method="post" action="payment.php" class="row g-3">
                                <?= Csrf::inputField() ?>
                                <input type="hidden" name="payment_action" value="verify">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold required-star" for="cultrno">Registration ID (cultrno)</label>
                                    <input type="text" class="form-control text-uppercase" id="cultrno" name="cultrno" required
                                           value="<?= e($_POST['cultrno'] ?? ($_GET['cultrno'] ?? '')) ?>"
                                           placeholder="e.g. ICF-CUL-2027-0001">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold required-star" for="dob">Date of Birth (DDMMYYYY or YYYY-MM-DD)</label>
                                    <input type="text" class="form-control" id="dob" name="dob" required
                                           value="<?= e($_POST['dob'] ?? '') ?>" placeholder="07101998">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-icf px-4">Verify &amp; Proceed to Payment</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-navy text-white py-3">
                            <h2 class="h6 mb-0 fw-bold">Application Fee Summary</h2>
                        </div>
                        <div class="card-body p-4">
                            <table class="table table-bordered mb-3">
                                <tr><th class="bg-light w-35">Registration ID</th><td><?= e($application['cultrno']) ?></td></tr>
                                <tr><th class="bg-light">Applicant Name</th><td><?= e($application['ename']) ?></td></tr>
                                <tr><th class="bg-light">Discipline</th><td><?= e($application['post_applied_for']) ?></td></tr>
                                <tr><th class="bg-light">Fee Amount</th><td class="fw-bold text-success fs-5">Rs. <?= number_format((float) $application['fee_amount'], 2) ?></td></tr>
                                <tr>
                                    <th class="bg-light">Payment Status</th>
                                    <td>
                                        <span class="badge <?= $application['payment_status'] === 'PAID' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                            <?= e($application['payment_status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <?php if ($application['payment_status'] !== 'PAID'): ?>
                                <form method="post" action="payment.php" class="row g-3">
                                    <?= Csrf::inputField() ?>
                                    <input type="hidden" name="payment_action" value="pay">
                                    <input type="hidden" name="cultrno" value="<?= e($application['cultrno']) ?>">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Select Payment Mode</label>
                                        <select class="form-select" name="payment_mode" required>
                                            <option value="UPI">UPI / QR</option>
                                            <option value="NET_BANKING">Net Banking</option>
                                            <option value="DEBIT_CARD">Debit Card</option>
                                            <option value="CREDIT_CARD">Credit Card</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-success px-4">Pay Rs. <?= number_format((float) $application['fee_amount'], 2) ?> Now</button>
                                    </div>
                                </form>
                            <?php elseif ($latestPayment): ?>
                                <div class="small text-muted">
                                    Transaction Ref: <strong><?= e($latestPayment['transaction_ref']) ?></strong> |
                                    Mode: <?= e($latestPayment['payment_mode']) ?> |
                                    Paid At: <?= e($latestPayment['paid_at']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="bg-white border-top py-3 text-center small text-muted">
        <div class="container">
            &copy; <?= date('Y') ?> <?= e(portal_branding()['title']) ?> &mdash; Designed and Developed by Personnel Branch, ICF
        </div>
    </footer>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
