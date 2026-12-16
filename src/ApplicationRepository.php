<?php
declare(strict_types=1);

final class ApplicationRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function generateRegistrationNo(): string
    {
        $row = $this->pdo
            ->query("SELECT app_no_prefix, app_no_padding, app_no_next_seq FROM application_settings WHERE setting_key = 'application_window' LIMIT 1")
            ->fetch();

        $prefix = (string) ($row['app_no_prefix'] ?? 'ICF-CUL-2027-');
        $padding = max(2, min(8, (int) ($row['app_no_padding'] ?? 4)));
        $seq = max(1, (int) ($row['app_no_next_seq'] ?? 1));

        $checkStmt = $this->pdo->prepare('SELECT COUNT(*) FROM applications WHERE cultrno = :cultrno');
        do {
            $cultrno = $prefix . str_pad((string) $seq, $padding, '0', STR_PAD_LEFT);
            $checkStmt->execute([':cultrno' => $cultrno]);
            $exists = (int) $checkStmt->fetchColumn() > 0;
            $seq++;
        } while ($exists);

        $this->pdo->prepare("UPDATE application_settings SET app_no_next_seq = :next_seq WHERE setting_key = 'application_window'")
            ->execute([':next_seq' => $seq]);

        return $cultrno;
    }

    public static function calculateFee(array $data): float
    {
        $community = strtoupper(clean_input($data['community'] ?? ''));
        $ph = strtoupper(clean_input($data['ph'] ?? 'NO'));
        $ex = strtoupper(clean_input($data['exservice'] ?? 'NO'));
        $ebc = strtoupper(clean_input($data['ebc'] ?? 'NO'));

        if (in_array($community, ['SC', 'ST'], true) || $ph === 'YES' || $ex === 'YES' || $ebc === 'YES') {
            return 250.00;
        }
        return 500.00;
    }

    public function getApplicationWindow(): array
    {
        $row = $this->pdo
            ->query("SELECT * FROM application_settings WHERE setting_key = 'application_window' LIMIT 1")
            ->fetch();

        if (!$row) {
            return [
                'is_open' => true,
                'status_label' => 'Open',
                'open_at' => '',
                'close_at' => '',
                'closed_message' => 'Online applications are currently closed.',
            ];
        }

        $now = time();
        $openTs = strtotime((string) $row['open_at']);
        $closeTs = strtotime((string) $row['close_at']);

        $isOpen = ($openTs !== false && $closeTs !== false && $now >= $openTs && $now <= $closeTs);
        if ($openTs !== false && $now < $openTs) {
            $label = 'Not Yet Open';
        } elseif ($closeTs !== false && $now > $closeTs) {
            $label = 'Closed';
        } else {
            $label = 'Open';
        }

        return [
            'is_open' => $isOpen,
            'status_label' => $label,
            'open_at' => (string) $row['open_at'],
            'close_at' => (string) $row['close_at'],
            'closed_message' => (string) ($row['closed_message'] ?: 'Online applications are currently closed.'),
            'site_title' => (string) ($row['site_title'] ?? INSTITUTE_NAME),
            'site_subtitle' => (string) ($row['site_subtitle'] ?? PORTAL_SUBTITLE),
            'site_font' => (string) ($row['site_font'] ?? 'system-ui'),
            'app_no_prefix' => (string) ($row['app_no_prefix'] ?? 'ICF-CUL-2027-'),
            'app_no_padding' => (int) ($row['app_no_padding'] ?? 4),
            'app_no_next_seq' => (int) ($row['app_no_next_seq'] ?? 1),
            'updated_by' => (string) ($row['updated_by'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        ];
    }

    public function updateApplicationSeries(string $prefix, int $padding, int $nextSeq, string $updatedBy): void
    {
        $prefix = clean_input($prefix);
        if ($prefix === '') {
            throw new InvalidArgumentException('Application Number Prefix cannot be empty.');
        }
        $padding = max(2, min(8, $padding));
        $nextSeq = max(1, $nextSeq);

        $stmt = $this->pdo->prepare(
            "UPDATE application_settings
             SET app_no_prefix = :prefix,
                 app_no_padding = :padding,
                 app_no_next_seq = :next_seq,
                 updated_by = :updated_by
             WHERE setting_key = 'application_window'"
        );
        $stmt->execute([
            ':prefix' => $prefix,
            ':padding' => $padding,
            ':next_seq' => $nextSeq,
            ':updated_by' => clean_input($updatedBy),
        ]);
    }

    public function updatePortalBranding(string $siteTitle, string $siteSubtitle, string $siteFont, string $updatedBy): void
    {
        $title = clean_input($siteTitle);
        $subtitle = clean_input($siteSubtitle);
        $font = clean_input($siteFont);
        if (!isset(PORTAL_FONT_PRESETS[$font])) {
            $font = 'system-ui';
        }
        if ($title === '' || $subtitle === '') {
            throw new InvalidArgumentException('Portal Title and Subtitle cannot be empty.');
        }

        $stmt = $this->pdo->prepare(
            "UPDATE application_settings
             SET site_title = :title,
                 site_subtitle = :subtitle,
                 site_font = :font,
                 updated_by = :updated_by
             WHERE setting_key = 'application_window'"
        );
        $stmt->execute([
            ':title' => $title,
            ':subtitle' => $subtitle,
            ':font' => $font,
            ':updated_by' => clean_input($updatedBy),
        ]);
    }

    public function updateApplicationWindow(string $openAt, string $closeAt, string $closedMessage, string $updatedBy): void
    {
        $openTs = strtotime($openAt);
        $closeTs = strtotime($closeAt);
        if ($openTs === false || $closeTs === false) {
            throw new InvalidArgumentException('Invalid opening or closing date/time format.');
        }
        if ($closeTs <= $openTs) {
            throw new InvalidArgumentException('Closing date & time must be after Opening date & time.');
        }

        $openFormatted = date('Y-m-d H:i:s', $openTs);
        $closeFormatted = date('Y-m-d H:i:s', $closeTs);

        $stmt = $this->pdo->prepare(
            "UPDATE application_settings
             SET open_at = :open_at,
                 close_at = :close_at,
                 closed_message = :closed_message,
                 updated_by = :updated_by
             WHERE setting_key = 'application_window'"
        );
        $stmt->execute([
            ':open_at' => $openFormatted,
            ':close_at' => $closeFormatted,
            ':closed_message' => clean_input($closedMessage),
            ':updated_by' => clean_input($updatedBy),
        ]);
    }

    public function create(array $data): string
    {
        $window = $this->getApplicationWindow();
        if (!$window['is_open']) {
            throw new RuntimeException($window['closed_message']);
        }

        $cultrno = $this->generateRegistrationNo();
        $fee = self::calculateFee($data);

        $columns = [
            'cultrno', 'post_applied_for', 'entrydt', 'ename', 'einitial', 'fname',
            'nationality', 'railway1', 'gender', 'community', 'ph', 'exservice',
            'dob', 'religion', 'quasi', 'ebc', 'aadhaar_no', 'pan', 'idmark1', 'idmark2',
            'photo_file', 'sign_file', 'fp_file', 'cmnt_file',
            'pin_code', 'add1', 'add2', 'city', 'district', 'state1', 'mobile_no', 'email',
            'std10', 'cert10', 'year10', 'marks10', 'marks10_max', 'cgpa10', 'percent10', 'sslc_file',
            'std12', 'cert12', 'year12', 'marks12', 'marks12_max', 'cgpa12', 'percent12', 'hsc_file',
            'iti', 'certiti', 'yeariti', 'iti_file',
            'degree', 'certdeg', 'yeardeg', 'deg_file',
            'phy_type', 'phy_percent', 'phy_cert_no', 'phy_issued_by',
            'cr_norms', 'apref', 'bpref', 'sdeclare',
            'doc_file1', 'doc_file2', 'doc_file3', 'doc_file4',
            'doc_file5', 'doc_file6', 'doc_file7', 'doc_file8',
            'declare1', 'agree_correct', 'otp_verified', 'payment_status', 'application_status', 'fee_amount',
        ];

        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);
        $sql = sprintf(
            'INSERT INTO applications (%s) VALUES (%s)',
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $params = [
            ':cultrno' => $cultrno,
            ':post_applied_for' => clean_input($data['post_applied_for'] ?? ''),
            ':entrydt' => clean_input($data['entrydt'] ?? date('Y-m-d')),
            ':ename' => strtoupper(clean_input($data['ename'] ?? '')),
            ':einitial' => clean_input($data['einitial'] ?? '.'),
            ':fname' => strtoupper(clean_input($data['fname'] ?? '')),
            ':nationality' => clean_input($data['nationality'] ?? ''),
            ':railway1' => clean_input($data['railway1'] ?? ''),
            ':gender' => clean_input($data['gender'] ?? ''),
            ':community' => clean_input($data['community'] ?? ''),
            ':ph' => clean_input($data['ph'] ?? ''),
            ':exservice' => clean_input($data['exservice'] ?? ''),
            ':dob' => clean_input($data['dob'] ?? ''),
            ':religion' => clean_input($data['religion'] ?? ''),
            ':quasi' => clean_input($data['quasi'] ?? ''),
            ':ebc' => clean_input($data['ebc'] ?? ''),
            ':aadhaar_no' => preg_replace('/\s+/', '', clean_input($data['aadhaar_no'] ?? '')),
            ':pan' => strtoupper(clean_input($data['pan'] ?? '')),
            ':idmark1' => clean_input($data['idmark1'] ?? ''),
            ':idmark2' => clean_input($data['idmark2'] ?? ''),
            ':photo_file' => clean_input($data['photo_file'] ?? ''),
            ':sign_file' => clean_input($data['sign_file'] ?? ''),
            ':fp_file' => clean_input($data['fp_file'] ?? ''),
            ':cmnt_file' => clean_input($data['cmnt_file'] ?? ''),
            ':pin_code' => clean_input($data['pin_code'] ?? ''),
            ':add1' => clean_input($data['add1'] ?? ''),
            ':add2' => clean_input($data['add2'] ?? ''),
            ':city' => clean_input($data['city'] ?? ''),
            ':district' => clean_input($data['district'] ?? ''),
            ':state1' => clean_input($data['state1'] ?? ''),
            ':mobile_no' => clean_input($data['mobile_no'] ?? ''),
            ':email' => strtolower(clean_input($data['email'] ?? '')),
            ':std10' => clean_input($data['std10'] ?? ''),
            ':cert10' => clean_input($data['cert10'] ?? ''),
            ':year10' => clean_input($data['year10'] ?? ''),
            ':marks10' => clean_input($data['marks10'] ?? ''),
            ':marks10_max' => clean_input($data['marks10_max'] ?? ''),
            ':cgpa10' => clean_input($data['cgpa10'] ?? ''),
            ':percent10' => clean_input($data['percent10'] ?? ''),
            ':sslc_file' => clean_input($data['sslc_file'] ?? ''),
            ':std12' => clean_input($data['std12'] ?? '') === '0' ? '' : clean_input($data['std12'] ?? ''),
            ':cert12' => clean_input($data['cert12'] ?? ''),
            ':year12' => clean_input($data['year12'] ?? ''),
            ':marks12' => clean_input($data['marks12'] ?? ''),
            ':marks12_max' => clean_input($data['marks12_max'] ?? ''),
            ':cgpa12' => clean_input($data['cgpa12'] ?? ''),
            ':percent12' => clean_input($data['percent12'] ?? ''),
            ':hsc_file' => clean_input($data['hsc_file'] ?? ''),
            ':iti' => clean_input($data['iti'] ?? ''),
            ':certiti' => clean_input($data['certiti'] ?? ''),
            ':yeariti' => clean_input($data['yeariti'] ?? ''),
            ':iti_file' => clean_input($data['iti_file'] ?? ''),
            ':degree' => clean_input($data['degree'] ?? '') === '0' ? '' : clean_input($data['degree'] ?? ''),
            ':certdeg' => clean_input($data['certdeg'] ?? ''),
            ':yeardeg' => clean_input($data['yeardeg'] ?? ''),
            ':deg_file' => clean_input($data['deg_file'] ?? ''),
            ':phy_type' => clean_input($data['phy_type'] ?? 'NA'),
            ':phy_percent' => clean_input($data['phy_percent'] ?? ''),
            ':phy_cert_no' => clean_input($data['phy_cert_no'] ?? ''),
            ':phy_issued_by' => clean_input($data['phy_issued_by'] ?? ''),
            ':cr_norms' => clean_input($data['cr_norms'] ?? ''),
            ':apref' => !empty($data['apref']) ? 1 : 0,
            ':bpref' => !empty($data['bpref']) ? 1 : 0,
            ':sdeclare' => !empty($data['sdeclare']) ? 1 : 0,
            ':doc_file1' => clean_input($data['doc_file1'] ?? ''),
            ':doc_file2' => clean_input($data['doc_file2'] ?? ''),
            ':doc_file3' => clean_input($data['doc_file3'] ?? ''),
            ':doc_file4' => clean_input($data['doc_file4'] ?? ''),
            ':doc_file5' => clean_input($data['doc_file5'] ?? ''),
            ':doc_file6' => clean_input($data['doc_file6'] ?? ''),
            ':doc_file7' => clean_input($data['doc_file7'] ?? ''),
            ':doc_file8' => clean_input($data['doc_file8'] ?? ''),
            ':declare1' => 'Y',
            ':agree_correct' => 'Y',
            ':otp_verified' => 1,
            ':payment_status' => 'PENDING',
            ':application_status' => 'SUBMITTED',
            ':fee_amount' => $fee,
        ];

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $cultrno;
    }

    public function findByCultrno(string $cultrno): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM applications WHERE cultrno = :cultrno LIMIT 1');
        $stmt->execute([':cultrno' => strtoupper(clean_input($cultrno))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByCultrnoAndDob(string $cultrno, string $dobInput): ?array
    {
        $app = $this->findByCultrno($cultrno);
        if (!$app) {
            return null;
        }

        $inputDigits = preg_replace('/\D/', '', $dobInput) ?? '';
        $storedDigits = preg_replace('/\D/', '', (string) $app['dob']) ?? '';

        if (strlen($storedDigits) === 8) {
            $yyyyMmDd = $storedDigits;
            $ddMmYyyy = substr($storedDigits, 6, 2) . substr($storedDigits, 4, 2) . substr($storedDigits, 0, 4);
            if ($inputDigits === $yyyyMmDd || $inputDigits === $ddMmYyyy) {
                return $app;
            }
        }

        return strcasecmp(trim($dobInput), trim((string) $app['dob'])) === 0 ? $app : null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM applications WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAll(array $filters = []): array
    {
        $where = [];
        $params = [];

        $q = clean_input($filters['q'] ?? '');
        if ($q !== '') {
            $where[] = '(cultrno LIKE :q1 OR ename LIKE :q2 OR mobile_no LIKE :q3 OR email LIKE :q4)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $discipline = clean_input($filters['discipline'] ?? '');
        if ($discipline !== '') {
            $where[] = 'post_applied_for = :disc';
            $params[':disc'] = $discipline;
        }

        $payStatus = clean_input($filters['payment_status'] ?? '');
        if ($payStatus !== '') {
            $where[] = 'payment_status = :pay';
            $params[':pay'] = $payStatus;
        }

        $appStatus = clean_input($filters['application_status'] ?? '');
        if ($appStatus !== '') {
            $where[] = 'application_status = :app_status';
            $params[':app_status'] = $appStatus;
        }

        $sql = 'SELECT * FROM applications';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $id, string $status, string $remark, string $reviewedBy): void
    {
        $allowed = ['SUBMITTED', 'UNDER_REVIEW', 'SHORTLISTED', 'REJECTED'];
        $status = strtoupper(clean_input($status));
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Invalid application status.');
        }

        $remark = clean_input($remark);
        if ($status === 'REJECTED' && $remark === '') {
            throw new InvalidArgumentException('A rejection remark is required when rejecting an application.');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE applications
             SET application_status = :status,
                 status_remark = :remark,
                 reviewed_by = :reviewed_by,
                 reviewed_at = :reviewed_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':status' => $status,
            ':remark' => $remark,
            ':reviewed_by' => clean_input($reviewedBy),
            ':reviewed_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function updateContent(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE applications
             SET ename = :ename,
                 fname = :fname,
                 dob = :dob,
                 community = :community,
                 mobile_no = :mobile_no,
                 email = :email,
                 add1 = :add1,
                 city = :city,
                 district = :district,
                 state1 = :state1,
                 pin_code = :pin_code,
                 cr_norms = :cr_norms
             WHERE id = :id'
        );
        $stmt->execute([
            ':ename' => strtoupper(clean_input($data['ename'] ?? '')),
            ':fname' => strtoupper(clean_input($data['fname'] ?? '')),
            ':dob' => clean_input($data['dob'] ?? ''),
            ':community' => clean_input($data['community'] ?? ''),
            ':mobile_no' => clean_input($data['mobile_no'] ?? ''),
            ':email' => strtolower(clean_input($data['email'] ?? '')),
            ':add1' => clean_input($data['add1'] ?? ''),
            ':city' => clean_input($data['city'] ?? ''),
            ':district' => clean_input($data['district'] ?? ''),
            ':state1' => clean_input($data['state1'] ?? ''),
            ':pin_code' => clean_input($data['pin_code'] ?? ''),
            ':cr_norms' => clean_input($data['cr_norms'] ?? ''),
            ':id' => $id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        $byDiscipline = $this->pdo
            ->query('SELECT post_applied_for, COUNT(*) AS cnt FROM applications GROUP BY post_applied_for ORDER BY post_applied_for ASC')
            ->fetchAll();

        return [
            'total' => (int) $this->pdo->query('SELECT COUNT(*) FROM applications')->fetchColumn(),
            'submitted' => (int) $this->pdo->query("SELECT COUNT(*) FROM applications WHERE application_status = 'SUBMITTED'")->fetchColumn(),
            'under_review' => (int) $this->pdo->query("SELECT COUNT(*) FROM applications WHERE application_status = 'UNDER_REVIEW'")->fetchColumn(),
            'shortlisted' => (int) $this->pdo->query("SELECT COUNT(*) FROM applications WHERE application_status = 'SHORTLISTED'")->fetchColumn(),
            'rejected' => (int) $this->pdo->query("SELECT COUNT(*) FROM applications WHERE application_status = 'REJECTED'")->fetchColumn(),
            'by_discipline' => $byDiscipline ?: [],
        ];
    }
}
