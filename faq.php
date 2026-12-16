<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ &amp; Instructions &mdash; <?= e(INSTITUTE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?= @filemtime(__DIR__ . '/assets/css/custom.css') ?: 1 ?>">
</head>
<body>
    <header class="icf-header text-white py-3 shadow-sm">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="assets/img/indian-railways-logo.png" alt="Indian Railways / ICF Chennai Logo" class="icf-logo">
                <div>
                    <h1 class="h5 mb-1 fw-bold"><?= e(INSTITUTE_NAME) ?></h1>
                    <p class="mb-0 small opacity-90"><em><?= e(PORTAL_SUBTITLE) ?></em></p>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="index.php" class="btn btn-sm btn-light text-navy fw-semibold">Home</a>
                <a href="disciplines.php" class="btn btn-sm btn-outline-light fw-semibold">Apply Online</a>
                <a href="payment.php" class="btn btn-sm btn-outline-light fw-semibold">Payment Gateway</a>
                <a href="helpdesk.php" class="btn btn-sm btn-outline-light fw-semibold">Helpdesk</a>
            </div>
        </div>
    </header>

    <main class="container my-5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-navy text-white py-3">
                        <h2 class="h6 mb-0 fw-bold">Frequently Asked Questions &amp; Instructions</h2>
                    </div>
                    <div class="card-body p-4">
                        <div class="accordion" id="faqAccordion">
                            <div class="accordion-item" id="notification">
                                <h2 class="accordion-header">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                        1. What disciplines are notified for Cultural Quota 2026-2027?
                                    </button>
                                </h2>
                                <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        <strong>Guitar[Male]</strong> and <strong>Drums[Male]</strong> in Pay Level-2 (Junior Clerk / Technician Grade - III).
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item" id="instructions">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                        2. What are the file format and size limits for uploads?
                                    </button>
                                </h2>
                                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Photograph, Signature, and Thumb Impression must be <strong>JPG/JPEG</strong> (2 KB to 400 KB). Community, Educational, and Supporting Cultural Documents (1–8) must be <strong>PDF</strong> (20 KB to 4 MB).
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                        3. How do I pay the examination fee or print my application?
                                    </button>
                                </h2>
                                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body">
                                        Use your generated Registration Number (e.g. <code>ICF-CUL-2027-0001</code>) and Date of Birth on the <a href="payment.php">Payment Gateway</a> or the <strong>Print Application</strong> modal on the Home page.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-white border-top py-3 text-center small text-muted">
        <div class="container">
            &copy; <?= date('Y') ?> <?= e(INSTITUTE_NAME) ?> &mdash; Designed and Developed by Personnel Branch, ICF
        </div>
    </footer>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
