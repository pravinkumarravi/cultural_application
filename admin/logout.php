<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/AdminAuth.php';

AdminAuth::logout();
header('Location: login.php');
exit;
