<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/HelpdeskRepository.php';

start_secure_session();
$csrfToken = Csrf::token();
$hdRepo = new HelpdeskRepository(Database::getConnection());

$error = '';
$ticketCreated = '';
$trackedTicket = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify(Csrf::extractFromRequest())) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $isReg = ($_POST['is_registered'] ?? '0') === '1';
        $cultrno = clean_input($_POST['cultrno'] ?? '');
        if ($isReg && $cultrno === '') {
            $error = 'Registration ID is required for registered applicants.';
        } else {
            $ticketCreated = $hdRepo->createTicket($_POST);
        }
    }
}

if (!empty($_GET['ticket_no'])) {
    $trackedTicket = $hdRepo->findTicket((string) $_GET['ticket_no']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Helpdesk &mdash; <?= e(portal_branding()['title']) ?></title>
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
                <a href="payment.php" class="btn btn-sm btn-outline-light fw-semibold">Payment Gateway</a>
                <a href="faq.php" class="btn btn-sm btn-icf-red fw-semibold">FAQ</a>
            </div>
        </div>
    </header>

    <main class="container my-5 pb-5" x-data="{ mode: 'registered' }">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-navy text-white py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 mb-0 fw-bold">Helpdesk Portal</h2>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn" :class="mode === 'registered' ? 'btn-light text-navy fw-semibold' : 'btn-outline-light'" @click="mode = 'registered'">Registered</button>
                            <button type="button" class="btn" :class="mode === 'unregistered' ? 'btn-light text-navy fw-semibold' : 'btn-outline-light'" @click="mode = 'unregistered'">Unregistered</button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger"><?= e($error) ?></div>
                        <?php endif; ?>
                        <?php if ($ticketCreated !== ''): ?>
                            <div class="alert alert-success">
                                <strong>Ticket Created!</strong> Ticket Number: <span class="badge bg-dark fs-6"><?= e($ticketCreated) ?></span>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="helpdesk.php" class="row g-3">
                            <?= Csrf::inputField() ?>
                            <input type="hidden" name="is_registered" :value="mode === 'registered' ? '1' : '0'">

                            <div class="col-md-6" x-show="mode === 'registered'">
                                <label class="form-label fw-semibold required-star">Registration ID (cultrno)</label>
                                <input type="text" class="form-control text-uppercase" name="cultrno" :required="mode === 'registered'" placeholder="e.g. ICF-CUL-2027-0001">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold required-star">Applicant Name</label>
                                <input type="text" class="form-control" name="applicant_name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold required-star">Mobile Number</label>
                                <input type="text" class="form-control" name="mobile_no" maxlength="10" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold required-star">Email Address</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold required-star">Category</label>
                                <select class="form-select" name="category" required>
                                    <option value="Application Form">Application Form</option>
                                    <option value="Document Upload">Document Upload</option>
                                    <option value="OTP / Verification">OTP / Verification</option>
                                    <option value="Payment Issue">Payment Issue</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold required-star">Subject</label>
                                <input type="text" class="form-control" name="subject" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold required-star">Message</label>
                                <textarea class="form-control" name="message" rows="4" required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-icf-red px-4">Submit Ticket</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-navy text-white py-3">
                        <h2 class="h6 mb-0 fw-bold">Track Ticket Status</h2>
                    </div>
                    <div class="card-body p-4">
                        <form method="get" action="helpdesk.php" class="d-flex gap-2 mb-3">
                            <input type="text" class="form-control" name="ticket_no" value="<?= e($_GET['ticket_no'] ?? '') ?>" placeholder="HD20261215XXXX" required>
                            <button type="submit" class="btn btn-icf">Check</button>
                        </form>
                        <?php if ($trackedTicket): ?>
                            <div class="border rounded p-3 bg-light small">
                                <div><strong>Ticket:</strong> <?= e($trackedTicket['ticket_no']) ?></div>
                                <div><strong>Status:</strong> <span class="badge bg-info text-dark"><?= e($trackedTicket['status']) ?></span></div>
                                <div><strong>Category:</strong> <?= e($trackedTicket['category']) ?></div>
                                <div><strong>Subject:</strong> <?= e($trackedTicket['subject']) ?></div>
                            </div>
                        <?php elseif (!empty($_GET['ticket_no'])): ?>
                            <div class="text-danger small">Ticket not found.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-white border-top py-3 text-center small text-muted">
        <div class="container">
            &copy; <?= date('Y') ?> <?= e(portal_branding()['title']) ?> &mdash; Designed and Developed by Personnel Branch, ICF
        </div>
    </footer>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/alpine.min.js" defer></script>
</body>
</html>
