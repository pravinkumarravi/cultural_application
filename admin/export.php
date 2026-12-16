<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/AdminAuth.php';
require_once __DIR__ . '/../src/ApplicationRepository.php';

AdminAuth::requireLogin();
$appRepo = new ApplicationRepository(Database::getConnection());

$filters = [
    'q' => clean_input($_GET['q'] ?? ''),
    'discipline' => clean_input($_GET['discipline'] ?? ''),
    'payment_status' => clean_input($_GET['payment_status'] ?? ''),
    'application_status' => clean_input($_GET['application_status'] ?? ''),
];

$rows = $appRepo->listAll($filters);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="cultural_applications_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, [
    'Registration No', 'Discipline', 'Full Name', 'Father Name', 'DOB', 'Gender',
    'Community', 'PwBD', 'Ex-Serviceman', 'EBC', 'Mobile', 'Email', 'City',
    'District', 'State', 'PIN Code', 'Cultural Norms', 'Fee Amount', 'Payment Status', 'Application Status', 'Status Remark', 'Submitted Date'
]);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['cultrno'], $r['post_applied_for'], $r['ename'], $r['fname'], $r['dob'], $r['gender'],
        $r['community'], $r['ph'], $r['exservice'], $r['ebc'], $r['mobile_no'], $r['email'], $r['city'],
        $r['district'], $r['state1'], $r['pin_code'], $r['cr_norms'], $r['fee_amount'], $r['payment_status'],
        $r['application_status'] ?? 'PENDING', $r['status_remark'] ?? '', $r['entrydt']
    ]);
}
fclose($out);
