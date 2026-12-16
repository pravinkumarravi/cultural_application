<?php
declare(strict_types=1);

final class Validator
{
    /**
     * @return string[]
     */
    public static function validateApplication(array $data, array $files, ?array $discipline = null): array
    {
        $errors = [];

        $post = clean_input($data['post_applied_for'] ?? '');
        if (!$discipline || $post === '') {
            $errors[] = 'Please select a valid discipline.';
        } elseif (in_array($discipline['gender_constraint'] ?? '', ['M', 'F'], true)) {
            if (clean_input($data['gender'] ?? '') !== $discipline['gender_constraint']) {
                $errors[] = 'Selected gender is not eligible for ' . ($discipline['title'] ?? $post) . '.';
            }
        }

        $dobStr = clean_input($data['dob'] ?? '');
        if ($discipline && $dobStr !== '') {
            $minAge = (int) ($discipline['min_age'] ?? 18);
            $maxAge = (int) ($discipline['max_age'] ?? 0);
            $cutoffStr = clean_input((string) ($discipline['age_cutoff_date'] ?? date('Y-m-d')));
            try {
                $dobDt = new DateTimeImmutable($dobStr);
                $cutoffDt = new DateTimeImmutable($cutoffStr);
                $ageYears = $dobDt->diff($cutoffDt)->y;
                if ($dobDt > $cutoffDt || $ageYears < $minAge) {
                    $errors[] = "Minimum age required for {$discipline['title']} is {$minAge} years as on {$cutoffStr}.";
                } elseif ($maxAge > 0 && $ageYears > $maxAge) {
                    $errors[] = "Maximum age allowed for {$discipline['title']} is {$maxAge} years as on {$cutoffStr}.";
                }
            } catch (Throwable) {
                $errors[] = 'Invalid Date of Birth format.';
            }
        }

        $requiredText = [
            'ename' => 'Full Name',
            'fname' => 'Father Name',
            'dob' => 'Date of Birth',
            'aadhaar_no' => 'Aadhaar Number',
            'idmark1' => 'Identification Mark 1',
            'idmark2' => 'Identification Mark 2',
            'pin_code' => 'PIN Code',
            'add1' => 'Address Line 1',
            'city' => 'City',
            'district' => 'District',
            'state1' => 'State',
            'mobile_no' => 'Mobile Number',
            'email' => 'Email Address',
            'cert10' => '10th Certificate Number',
            'cr_norms' => 'Cultural Qualification Norms',
        ];

        foreach ($requiredText as $field => $label) {
            if (clean_input($data[$field] ?? '') === '') {
                $errors[] = "{$label} is required.";
            }
        }

        $requiredSelects = [
            'nationality' => 'Nationality',
            'railway1' => 'Railway Employee status',
            'gender' => 'Gender',
            'community' => 'Community',
            'ph' => 'PwBD status',
            'exservice' => 'Ex-Serviceman status',
            'religion' => 'Religion',
            'quasi' => 'Quasi-Administrative status',
            'ebc' => 'EBC status',
            'std10' => '10th Standard Board',
            'year10' => '10th Passing Year',
        ];

        foreach ($requiredSelects as $field => $label) {
            $val = clean_input($data[$field] ?? '');
            if ($val === '' || $val === '0') {
                $errors[] = "Please select {$label}.";
            }
        }

        $aadhaar = preg_replace('/\s+/', '', clean_input($data['aadhaar_no'] ?? ''));
        if ($aadhaar !== '' && !preg_match('/^\d{12}$/', $aadhaar)) {
            $errors[] = 'Aadhaar Number must be exactly 12 digits.';
        }

        $pan = strtoupper(clean_input($data['pan'] ?? ''));
        if ($pan !== '' && !preg_match('/^[A-Z]{5}\d{4}[A-Z]$/', $pan)) {
            $errors[] = 'PAN Number format is invalid (e.g. ABCDE1234F).';
        }

        $pin = clean_input($data['pin_code'] ?? '');
        if ($pin !== '' && !preg_match('/^\d{6}$/', $pin)) {
            $errors[] = 'PIN Code must be 6 digits.';
        }

        $mobile = clean_input($data['mobile_no'] ?? '');
        if ($mobile !== '' && !preg_match('/^[6-9]\d{9}$/', $mobile)) {
            $errors[] = 'Mobile Number must be a valid 10-digit Indian mobile number.';
        }

        $email = clean_input($data['email'] ?? '');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email Address is invalid.';
        }

        if (($data['ph'] ?? '') === 'YES') {
            $phyType = clean_input($data['phy_type'] ?? '');
            if ($phyType === '' || $phyType === '0' || $phyType === 'NA') {
                $errors[] = 'Please select PwBD Disability Type.';
            }
            if (clean_input($data['phy_percent'] ?? '') === '') {
                $errors[] = 'PwBD Disability Percentage is required.';
            }
        }

        if (empty($data['sdeclare'])) {
            $errors[] = 'Please accept the Cultural Norms declaration.';
        }
        if (($data['declare1'] ?? '') !== 'Y' || ($data['agree_correct'] ?? '') !== 'Y') {
            $errors[] = 'Please accept the final application declarations.';
        }

        $requiredFiles = [
            'file' => ['label' => 'Photograph (JPG)', 'existing' => $data['photo_file'] ?? ''],
            'file1' => ['label' => 'Signature (JPG)', 'existing' => $data['sign_file'] ?? ''],
            'file2' => ['label' => 'Thumb Impression (JPG)', 'existing' => $data['fp_file'] ?? ''],
            'file11' => ['label' => '10th Certificate (PDF)', 'existing' => $data['sslc_file'] ?? ''],
        ];

        foreach ($requiredFiles as $input => $info) {
            $hasUpload = isset($files[$input]) && ($files[$input]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
            if (!$hasUpload && clean_input((string) $info['existing']) === '') {
                $errors[] = "{$info['label']} is required.";
            }
        }

        $conditionalQuals = [
            'std12' => ['cert' => 'cert12', 'year' => 'year12', 'file' => 'file12', 'existing' => 'hsc_file', 'label' => '12th Standard'],
            'iti' => ['cert' => 'certiti', 'year' => 'yeariti', 'file' => 'file15', 'existing' => 'iti_file', 'label' => 'Technical Qualification (ITI/NAC)'],
            'degree' => ['cert' => 'certdeg', 'year' => 'yeardeg', 'file' => 'file14', 'existing' => 'deg_file', 'label' => 'Degree'],
        ];
        foreach ($conditionalQuals as $selectField => $cfg) {
            $selVal = clean_input($data[$selectField] ?? '');
            if ($selVal !== '' && $selVal !== '0' && $selVal !== 'NA') {
                if (clean_input($data[$cfg['cert']] ?? '') === '') {
                    $errors[] = "{$cfg['label']} Certificate Number is required.";
                }
                $yr = clean_input($data[$cfg['year']] ?? '');
                if ($yr === '' || $yr === '0') {
                    $errors[] = "{$cfg['label']} Passing Year is required.";
                }
                $hasFile = isset($files[$cfg['file']]) && ($files[$cfg['file']]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
                if (!$hasFile && clean_input((string) ($data[$cfg['existing']] ?? '')) === '') {
                    $errors[] = "{$cfg['label']} Certificate (PDF) is required.";
                }
            }
        }

        $community = clean_input($data['community'] ?? '');
        if (in_array($community, ['OBC', 'SC', 'ST', 'EWS'], true)) {
            $hasCmnt = isset($files['file13']) && ($files['file13']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
            if (!$hasCmnt && clean_input((string) ($data['cmnt_file'] ?? '')) === '') {
                $errors[] = 'Community Certificate (PDF) is required for ' . $community . ' category.';
            }
        }

        $hasCulturalDoc = false;
        for ($i = 1; $i <= 8; $i++) {
            $input = 'file' . ($i + 2);
            $col = 'doc_file' . $i;
            $hasUpload = isset($files[$input]) && ($files[$input]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
            if ($hasUpload || clean_input((string) ($data[$col] ?? '')) !== '') {
                $hasCulturalDoc = true;
                break;
            }
        }
        if (!$hasCulturalDoc) {
            $errors[] = 'Please upload at least 1 Supporting Cultural Document (PDF).';
        }

        return $errors;
    }
}
