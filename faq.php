<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/FaqRepository.php';

$faqs = [];
try {
    $faqs = (new FaqRepository(Database::getConnection()))->getActive();
} catch (Throwable) {
    $faqs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ &amp; Instructions &mdash; <?= e(portal_branding()['title']) ?></title>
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
                        <?php if (empty($faqs)): ?>
                            <div class="text-muted text-center py-3">No FAQs available at this time.</div>
                        <?php else: ?>
                            <div class="accordion" id="faqAccordion">
                                <?php foreach ($faqs as $idx => $faq): ?>
                                    <?php $collapseId = 'faqItem' . (int) $faq['id']; ?>
                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button <?= $idx === 0 ? '' : 'collapsed' ?>" type="button"
                                                    data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>">
                                                <?= e($faq['question']) ?>
                                            </button>
                                        </h2>
                                        <div id="<?= $collapseId ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>"
                                             data-bs-parent="#faqAccordion">
                                            <div class="accordion-body">
                                                <?= nl2br(e($faq['answer'])) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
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
</body>
</html>
