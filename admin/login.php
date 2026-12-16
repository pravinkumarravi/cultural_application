<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/AdminAuth.php';

start_secure_session();
if (AdminAuth::check()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify(Csrf::extractFromRequest())) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $username = clean_input($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } elseif (AdminAuth::login(Database::getConnection(), $username, $password)) {
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login &mdash; <?= e(portal_branding()['title']) ?></title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/google-fonts.css">
    <link rel="stylesheet" href="../assets/css/custom.css?v=<?= @filemtime(__DIR__ . '/../assets/css/custom.css') ?: 1 ?>">
    <style>body { font-family: <?= portal_branding()['font_css'] ?> !important; }</style>
</head>
<body>
<header class="icf-header text-white py-3 shadow-sm">
    <div class="container d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <img src="../assets/img/indian-railways-logo.png" alt="ICF" class="icf-logo">
            <div>
                <h1 class="h5 mb-0 fw-bold"><?= e(portal_branding()['title']) ?></h1>
                <small class="opacity-75">Cultural Quota 2026-2027 &mdash; Admin Console</small>
            </div>
        </div>
        <a href="../index.php" class="btn btn-sm btn-outline-light">Public Portal</a>
    </div>
</header>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-sm border-0 border-top border-4 border-primary">
                <div class="card-header bg-navy text-white py-3 text-center">
                    <h2 class="h6 mb-0 fw-bold">Admin Sign In</h2>
                </div>
                <div class="card-body p-4">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger small py-2"><?= e($error) ?></div>
                    <?php endif; ?>
                    <form method="post" action="login.php" class="row g-3">
                        <?= Csrf::inputField() ?>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="username">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required autofocus>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="password">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-icf w-100 fw-semibold">Sign In</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
