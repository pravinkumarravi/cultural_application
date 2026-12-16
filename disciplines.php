<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/ApplicationRepository.php';
require_once __DIR__ . '/src/DisciplineRepository.php';

start_secure_session();

$disciplines = [];
$appWindow = ['is_open' => true, 'status_label' => 'Open', 'closed_message' => ''];
$dbError = '';
try {
    $pdo = Database::getConnection();
    $appWindow = (new ApplicationRepository($pdo))->getApplicationWindow();
    if ($appWindow['is_open']) {
        $repo = new DisciplineRepository($pdo);
        $disciplines = $repo->getActive();
    }
} catch (Throwable $e) {
    $dbError = 'Unable to load disciplines from database.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Discipline &mdash; <?= e(portal_branding()['title']) ?></title>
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
                <a href="payment.php" class="btn btn-sm btn-outline-light fw-semibold">Payment Gateway</a>
                <a href="helpdesk.php" class="btn btn-sm btn-outline-light fw-semibold">Helpdesk</a>
                <a href="faq.php" class="btn btn-sm btn-icf-red fw-semibold">FAQ</a>
            </div>
        </div>
    </header>

    <main class="container my-5 pb-5">
        <div class="text-center mb-4">
            <h2 class="h4 fw-bold text-navy mb-1">Choose Discipline / Post Applied For</h2>
            <p class="text-muted small mb-0">Select your Cultural Quota discipline and level to proceed to the online application form.</p>
        </div>

        <?php if ($dbError !== ''): ?>
            <div class="alert alert-danger text-center"><?= e($dbError) ?></div>
        <?php elseif (!$appWindow['is_open']): ?>
            <div class="alert alert-danger text-center">
                <strong><?= e($appWindow['status_label'] === 'Not Yet Open' ? 'Applications Not Yet Open' : 'Applications Closed') ?></strong>
                <div class="mt-1"><?= e($appWindow['closed_message']) ?></div>
            </div>
        <?php elseif (empty($disciplines)): ?>
            <div class="alert alert-warning text-center">No active disciplines are currently open for application.</div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-3 justify-content-center">
                <?php foreach ($disciplines as $d): ?>
                    <div class="col">
                        <div class="card h-100 shadow-sm discipline-card">
                            <img src="<?= e($d['image_path']) ?>" class="card-img-top discipline-card-img" alt="<?= e($d['title']) ?>">
                            <div class="card-body d-flex flex-column text-center p-3">
                                <div class="d-flex justify-content-center flex-wrap gap-1 mb-2">
                                    <span class="badge bg-navy" style="font-size: 0.7rem;"><?= e($d['level_label']) ?></span>
                                    <?php if ($d['gender_constraint'] === 'M'): ?>
                                        <span class="badge bg-secondary" style="font-size: 0.7rem;">Male Only</span>
                                    <?php elseif ($d['gender_constraint'] === 'F'): ?>
                                        <span class="badge bg-secondary" style="font-size: 0.7rem;">Female Only</span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="h6 fw-bold text-navy mb-1"><?= e($d['title']) ?></h3>
                                <p class="text-muted mb-3" style="font-size: 0.78rem;">
                                    Instrument: <strong><?= e($d['instrument']) ?></strong>
                                </p>
                                <form method="post" action="index.php" class="mt-auto">
                                    <?= Csrf::inputField() ?>
                                    <input type="hidden" name="action" value="select_discipline">
                                    <input type="hidden" name="discipline_id" value="<?= (int) $d['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-icf w-100 fw-semibold">
                                        Apply <i class="bi bi-chevron-right ms-1"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left me-1"></i>Back to Home</a>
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
