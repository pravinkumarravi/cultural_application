<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/DisciplineRepository.php';
require_once __DIR__ . '/src/ApplicationRepository.php';

start_secure_session();

$csrfToken = Csrf::token();
$todayDate = date('Y-m-d');
$years = range(2026, 1967);
$maxMarksOptions = [400, 500, 600, 625, 650, 1000, 1100, 1200];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'select_discipline') {
    if (!Csrf::verify(Csrf::extractFromRequest())) {
        http_response_code(403);
        exit('Security token mismatch. Please refresh and try again.');
    }
    $discId = (int) ($_POST['discipline_id'] ?? 0);
    $discRepo = new DisciplineRepository(Database::getConnection());
    $disc = $discId > 0 ? $discRepo->findActiveById($discId) : null;
    if ($disc) {
        $_SESSION['selected_discipline_id'] = (int) $disc['id'];
        header('Location: index.php?mode=apply');
        exit;
    }
    header('Location: disciplines.php');
    exit;
}

$mode = (string) ($_GET['mode'] ?? '');
$selectedDiscipline = null;
$activeDisciplineTitles = [];
$appWindow = ['is_open' => true, 'status_label' => 'Open', 'open_at' => '', 'close_at' => '', 'closed_message' => 'Online applications are currently closed.'];
try {
    $pdo = Database::getConnection();
    $appWindow = (new ApplicationRepository($pdo))->getApplicationWindow();
} catch (Throwable) {
    // Fallback to open if DB unreachable
}

if ($mode === 'apply' && $appWindow['is_open']) {
    try {
        $discRepo = new DisciplineRepository(Database::getConnection());
        $discId = (int) ($_SESSION['selected_discipline_id'] ?? 0);
        if ($discId > 0) {
            $selectedDiscipline = $discRepo->findActiveById($discId);
        }
    } catch (Throwable) {
        $selectedDiscipline = null;
    }
    if (!$selectedDiscipline) {
        header('Location: disciplines.php');
        exit;
    }
} elseif ($mode !== 'apply') {
    try {
        $discRepo = new DisciplineRepository(Database::getConnection());
        $activeDisciplineTitles = array_column($discRepo->getActive(), 'title');
    } catch (Throwable) {
        $activeDisciplineTitles = [];
    }
}
if (isset($_GET['clear_draft'])) {
    unset($_SESSION['draft_uploads']);
    header('Location: index.php?mode=apply');
    exit;
}
$draftUploads = is_array($_SESSION['draft_uploads'] ?? null) ? $_SESSION['draft_uploads'] : [];

$lookupError = '';
$lookupAppNo = '';
$lookupDob = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'print_lookup') {
    $lookupAppNo = trim((string) ($_POST['application_no'] ?? ''));
    $lookupDob = trim((string) ($_POST['dob'] ?? ''));

    if (!Csrf::verify(Csrf::extractFromRequest())) {
        $lookupError = 'Security token mismatch. Please refresh and try again.';
    } elseif ($lookupAppNo === '' || $lookupDob === '') {
        $lookupError = 'Please enter both Registration Number and Date of Birth.';
    } else {
        try {
            $repo = new ApplicationRepository(Database::getConnection());
            $match = $repo->findByCultrnoAndDob($lookupAppNo, $lookupDob);
            if ($match) {
                $_SESSION['last_application_no'] = $match['cultrno'];
                header('Location: success.php');
                exit;
            }
            $lookupError = 'No matching application found for the provided Registration Number and Date of Birth.';
        } catch (Throwable) {
            $lookupError = 'Unable to verify application details right now. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Application &mdash; <?= e(portal_branding()['title']) ?></title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/google-fonts.css">
    <link rel="stylesheet" href="assets/css/custom.css?v=<?= @filemtime(__DIR__ . '/assets/css/custom.css') ?: 1 ?>">
    <style>body { font-family: <?= portal_branding()['font_css'] ?> !important; }</style>
</head>
<body>
    <!-- Official Indian Railways / ICF Chennai Header -->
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
                <a href="faq.php#notification" class="btn btn-sm btn-light text-navy fw-semibold">
                    Notification
                </a>
                <a href="faq.php#instructions" class="btn btn-sm btn-outline-light fw-semibold">
                    Instructions
                </a>
                <a href="payment.php" class="btn btn-sm btn-outline-light fw-semibold">
                    Payment Gateway
                </a>
                <a href="helpdesk.php" class="btn btn-sm btn-outline-light fw-semibold">
                    Helpdesk
                </a>
                <a href="faq.php" class="btn btn-sm btn-icf-red fw-semibold">
                    FAQ
                </a>
            </div>
        </div>
    </header>

    <?php if ($mode !== 'apply'): ?>
    <main class="container my-4 my-md-5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="card shadow-sm border-0 border-top border-4 <?= $appWindow['is_open'] ? 'border-success' : 'border-danger' ?>" x-data="{ declared: false }">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <span class="badge <?= $appWindow['is_open'] ? 'bg-success-subtle text-success border-success-subtle' : 'bg-danger-subtle text-danger border-danger-subtle' ?> border rounded-pill px-3 py-2 mb-3 fw-semibold">
                                <i class="bi <?= $appWindow['is_open'] ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?> me-1"></i>
                                Online Application <?= e($appWindow['status_label']) ?> [2026 - 2027]
                            </span>
                            <h2 class="h4 fw-bold text-navy mb-2"><?= e(portal_branding()['subtitle']) ?></h2>
                            <p class="small text-muted mb-0">
                                Please read the Notification, Age Limit, Annexures, and How to Apply instructions carefully before applying online.
                            </p>
                        </div>

                        <?php if (!empty($appWindow['open_at']) && !empty($appWindow['close_at'])): ?>
                            <div class="border rounded-3 bg-light p-3 mb-4 text-center small">
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <span class="text-muted">Opening (24h):</span>
                                        <strong class="text-navy"><?= e(date('d-m-Y H:i', strtotime($appWindow['open_at']))) ?> hrs</strong>
                                    </div>
                                    <div class="col-sm-6">
                                        <span class="text-muted">Closing (24h):</span>
                                        <strong class="text-danger"><?= e(date('d-m-Y H:i', strtotime($appWindow['close_at']))) ?> hrs</strong>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($appWindow['is_open']): ?>
                        <!-- Declaration Box -->
                        <div class="border border-warning border-start border-4 rounded-3 bg-warning-subtle p-3 p-md-4 mb-4 text-center">
                            <div class="small fw-bold text-danger mb-3" style="line-height: 1.55;">
                                I HEREBY DECLARE THAT I HAVE READ THE NOTIFICATION, AGE LIMIT, ANNEXURES, HOW TO APPLY, ETC. AND FULLY AWARE OF THE ELIGIBILITY CONDITIONS.
                            </div>
                            <div class="d-flex justify-content-center">
                                <div class="form-check">
                                    <input class="form-check-input border-secondary" type="checkbox" id="homeDeclareCheck" x-model="declared">
                                    <label class="form-check-label fw-bold text-dark" for="homeDeclareCheck">
                                        I AGREE &amp; ACCEPT ELIGIBILITY CONDITIONS
                                    </label>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-danger text-center small mb-4">
                            <strong><?= e($appWindow['status_label'] === 'Not Yet Open' ? 'Applications Not Yet Open' : 'Online Application Window Closed') ?></strong>
                            <div class="mt-1"><?= e($appWindow['closed_message']) ?></div>
                        </div>
                        <?php endif; ?>

                        <!-- 3-Step Action Cards -->
                        <div class="row g-3 mb-4">
                            <?php if ($appWindow['is_open']): ?>
                            <div class="col-md-4">
                                <a href="disciplines.php"
                                   class="btn w-100 h-100 py-3 px-3 d-flex flex-column align-items-center justify-content-center gap-1 fw-semibold"
                                   :class="declared ? 'btn-icf shadow-sm' : 'btn-outline-secondary disabled'"
                                   :aria-disabled="!declared">
                                    <i class="bi bi-pencil-square fs-5"></i>
                                    <span>1. Fill Online Application</span>
                                    <small class="fw-normal opacity-75" x-show="!declared">Accept declaration above</small>
                                    <small class="fw-normal opacity-75" x-show="declared">Choose discipline &amp; apply</small>
                                </a>
                            </div>
                            <?php endif; ?>
                            <div class="<?= $appWindow['is_open'] ? 'col-md-4' : 'col-md-6' ?>">
                                <a href="payment.php"
                                   class="btn btn-outline-success w-100 h-100 py-3 px-3 d-flex flex-column align-items-center justify-content-center gap-1 fw-semibold">
                                    <i class="bi bi-credit-card fs-5"></i>
                                    <span><?= $appWindow['is_open'] ? '2. ' : '' ?>Payment Gateway</span>
                                    <small class="fw-normal text-muted">Pay examination fee</small>
                                </a>
                            </div>
                            <div class="<?= $appWindow['is_open'] ? 'col-md-4' : 'col-md-6' ?>">
                                <button type="button"
                                        class="btn btn-outline-primary w-100 h-100 py-3 px-3 d-flex flex-column align-items-center justify-content-center gap-1 fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#printLookupModal">
                                    <i class="bi bi-printer fs-5"></i>
                                    <span><?= $appWindow['is_open'] ? '3. ' : '' ?>Print Application</span>
                                    <small class="fw-normal text-muted">View or print submitted form</small>
                                </button>
                            </div>
                        </div>

                        <!-- Important Notes -->
                        <div class="border rounded-3 bg-light p-3 p-md-4 small">
                            <div class="fw-bold text-navy mb-2 d-flex align-items-center gap-2">
                                <i class="bi bi-info-circle-fill"></i> Important Information
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-sm-4 text-muted fw-semibold">Notified Disciplines</div>
                                <div class="col-sm-8 fw-semibold text-dark">
                                    <?= e(!empty($activeDisciplineTitles) ? implode(', ', $activeDisciplineTitles) : 'Guitar [Male], Drums [Male]') ?>
                                </div>
                                <div class="col-sm-4 text-muted fw-semibold">Pay Level &amp; Post</div>
                                <div class="col-sm-8 fw-semibold text-dark">Pay Level-2 (Junior Clerk / Technician Grade - III)</div>
                                <div class="col-sm-4 text-muted fw-semibold">Examination Fee</div>
                                <div class="col-sm-8 fw-semibold text-dark">Rs. 500/- <span class="fw-normal text-muted">(Rs. 250/- for SC / ST / Ex-Servicemen / PwBD / EBC)</span></div>
                            </div>
                            <div class="border-top pt-2 mt-2 text-muted">
                                <strong>Abbreviations:</strong> PwBD &ndash; Persons with Benchmark Disabilities &bull; EBC &ndash; Economically Backward Class
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php elseif (!$appWindow['is_open']): ?>
    <main class="container my-5 pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 border-top border-4 border-danger">
                    <div class="card-body p-4 p-md-5 text-center">
                        <h2 class="h4 fw-bold text-danger mb-3">
                            <?= e($appWindow['status_label'] === 'Not Yet Open' ? 'Applications Not Yet Open' : 'Online Application Closed') ?>
                        </h2>
                        <p class="text-secondary mb-4"><?= e($appWindow['closed_message']) ?></p>
                        <?php if (!empty($appWindow['open_at']) && !empty($appWindow['close_at'])): ?>
                            <div class="border rounded bg-light p-3 small text-muted mb-4">
                                <div><strong>Opening (24h):</strong> <?= e(date('d-m-Y H:i', strtotime($appWindow['open_at']))) ?> hrs</div>
                                <div><strong>Closing (24h):</strong> <?= e(date('d-m-Y H:i', strtotime($appWindow['close_at']))) ?> hrs</div>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#printLookupModal">
                                Print Previous Application
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to Home</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php else: ?>
    <main class="container my-4 pb-5"
          x-data="icfApplicationForm({
              csrfToken: <?= e(json_encode($csrfToken)) ?>,
              todayDate: <?= e(json_encode($todayDate)) ?>,
              selectedDiscipline: <?= e(json_encode($selectedDiscipline)) ?>,
              draftUploads: <?= e(json_encode($draftUploads)) ?>
          })"
          x-cloak>

        <!-- Selected Discipline Banner -->
        <div class="card shadow-sm border-0 border-start border-4 border-primary mb-3">
            <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= e($selectedDiscipline['image_path']) ?>" alt="<?= e($selectedDiscipline['title']) ?>"
                         class="rounded border" style="width: 56px; height: 42px; object-fit: cover;">
                    <div>
                        <div class="fw-bold text-navy"><?= e($selectedDiscipline['title']) ?></div>
                        <div class="small text-muted">
                            <?= e($selectedDiscipline['level_label']) ?>
                            &bull; Age: <strong><?= (int) ($selectedDiscipline['min_age'] ?? 18) ?><?= !empty($selectedDiscipline['max_age']) ? '&ndash;' . (int) $selectedDiscipline['max_age'] : '+' ?> yrs</strong>
                            (as on <?= e($selectedDiscipline['age_cutoff_date'] ?? '2026-07-01') ?>)
                        </div>
                    </div>
                </div>
                <a href="disciplines.php" class="btn btn-sm btn-outline-secondary">Change Discipline</a>
            </div>
        </div>

        <!-- Wizard Progress & Step Indicators -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body py-3">
                <div class="progress mb-3" style="height: 6px;">
                    <div class="progress-bar bg-navy" role="progressbar"
                         :style="'width: ' + Math.round((displayStepNumber(currentStep) / visibleTotalSteps) * 100) + '%'"></div>
                </div>
                <div class="wizard-steps">
                    <template x-for="(label, index) in stepLabels" :key="index">
                        <div class="wizard-step-pill"
                             x-show="(index + 1) !== 4 || form.ph === 'YES'"
                             :class="{
                                 'active': currentStep === (index + 1),
                                 'completed': (index + 1) < currentStep || ((index + 1) <= maxVisitedStep && currentStep !== (index + 1))
                             }"
                             @click="goToStep(index + 1)">
                            <span x-text="stepPillLabel(index + 1)"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <form @submit.prevent="submitFinalApplication()" novalidate>

            <!-- STEP 1: Personal Information & Photo/Signature/Thumb/Community Uploads -->
            <div class="card shadow-sm border-0" x-show="currentStep === 1" x-transition>
                <div class="card-header bg-navy text-white py-3">
                    <h2 class="h6 mb-0 fw-bold">Step 1: Personal Information &amp; Document Uploads</h2>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Full Name</label>
                            <input type="text" class="form-control text-uppercase" :class="{ 'is-invalid': errors.ename }" x-model="form.ename" placeholder="Enter Full Name">
                            <div class="invalid-feedback" x-text="errors.ename"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Father Name</label>
                            <input type="text" class="form-control text-uppercase" :class="{ 'is-invalid': errors.fname }" x-model="form.fname" placeholder="Enter Father Name">
                            <div class="invalid-feedback" x-text="errors.fname"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Date of Birth</label>
                            <input type="date" class="form-control" :class="{ 'is-invalid': errors.dob }" x-model="form.dob" max="<?= e($todayDate) ?>">
                            <div class="invalid-feedback" x-text="errors.dob"></div>
                            <div class="form-text" style="font-size: 0.72rem;">
                                Min age: <?= (int) ($selectedDiscipline['min_age'] ?? 18) ?> yrs as on <?= e($selectedDiscipline['age_cutoff_date'] ?? '2026-07-01') ?>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Nationality</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.nationality }" x-model="form.nationality">
                                <option value="0">Select Nationality</option>
                                <option value="INDIAN">INDIAN</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.nationality"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Railway Employee?</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.railway1 }" x-model="form.railway1">
                                <option value="0">Select</option>
                                <option value="YES">YES</option>
                                <option value="NO">NO</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.railway1"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Gender</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.gender }" x-model="form.gender" :disabled="isGenderLocked">
                                <option value="0">Select</option>
                                <option value="M">Male</option>
                                <option value="F">Female</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.gender"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Community</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.community }" x-model="form.community">
                                <option value="0">Select</option>
                                <option value="UR">UR</option>
                                <option value="OBC">OBC</option>
                                <option value="SC">SC</option>
                                <option value="ST">ST</option>
                                <option value="EWS">EWS</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.community"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">PwBD?</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.ph }" x-model="form.ph">
                                <option value="0">Select</option>
                                <option value="YES">YES</option>
                                <option value="NO">NO</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.ph"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Ex-Serviceman?</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.exservice }" x-model="form.exservice">
                                <option value="0">Select</option>
                                <option value="YES">YES</option>
                                <option value="NO">NO</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.exservice"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Religion</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.religion }" x-model="form.religion">
                                <option value="0">Select</option>
                                <option value="HINDU">HINDU</option>
                                <option value="MUSLIM">MUSLIM</option>
                                <option value="SIKH">SIKH</option>
                                <option value="CHRISTIAN">CHRISTIAN</option>
                                <option value="BUDDHIST">BUDDHIST</option>
                                <option value="PARSIS">PARSIS</option>
                                <option value="JAIN">JAIN</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.religion"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Quasi-Admin Staff?</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.quasi }" x-model="form.quasi">
                                <option value="0">Select</option>
                                <option value="YES">YES</option>
                                <option value="NO">NO</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.quasi"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">EBC?</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.ebc }" x-model="form.ebc">
                                <option value="0">Select</option>
                                <option value="YES">YES</option>
                                <option value="NO">NO</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.ebc"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Aadhaar Number</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.aadhaar_no }" inputmode="numeric" autocomplete="off" maxlength="14" x-model="form.aadhaar_no" @input="formatAadhaar($event)" placeholder="1234 5678 9012">
                            <div class="invalid-feedback" x-text="errors.aadhaar_no"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">PAN Number</label>
                            <input type="text" class="form-control text-uppercase" :class="{ 'is-invalid': errors.pan }" maxlength="10" x-model="form.pan" placeholder="ABCDE1234F">
                            <div class="invalid-feedback" x-text="errors.pan"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Identification Mark 1</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.idmark1 }" x-model="form.idmark1" placeholder="Enter ID Mark 1">
                            <div class="invalid-feedback" x-text="errors.idmark1"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Identification Mark 2</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.idmark2 }" x-model="form.idmark2" placeholder="Enter ID Mark 2">
                            <div class="invalid-feedback" x-text="errors.idmark2"></div>
                        </div>
                    </div>

                    <hr>

                    <!-- Photo, Signature, Thumb & Community Uploads using ICF Dropzones -->
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Photograph (JPG, 2-400 KB)</label>
                            <div class="icf-dropzone"
                                 :class="{ 'dragover': dragState.photo, 'has-file': fileInfo.photo, 'has-error': errors.file }"
                                 @dragover.prevent="dragState.photo = true"
                                 @dragleave.prevent="dragState.photo = false"
                                 @drop.prevent="onFileDrop($event, 'photo', 'file', 'jpg', 2, 400, 'photo')"
                                 @click="$refs.photoInput.click()">
                                <input type="file" class="d-none" x-ref="photoInput" accept=".jpg,.jpeg,image/jpeg"
                                       @change="onFileChange($event, 'photo', 'file', 'jpg', 2, 400, 'photo')">
                                <template x-if="!previews.photo">
                                    <div class="py-2">
                                        <i class="bi bi-cloud-arrow-up fs-2 text-navy"></i>
                                        <div class="fw-semibold small mt-1">Drag &amp; drop Photograph (.jpg) here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">JPEG (.jpg / .jpeg) &bull; 2 KB &ndash; 400 KB</div>
                                    </div>
                                </template>
                                <template x-if="previews.photo">
                                    <div class="d-flex align-items-center justify-content-between gap-3 text-start">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="photo-preview-box flex-shrink-0" style="width: 78px; height: 96px; border-style: solid;">
                                                <img :src="previews.photo" alt="Photo Preview">
                                            </div>
                                            <div class="small">
                                                <div class="fw-semibold text-success text-break" x-text="fileInfo.photo"></div>
                                                <div class="text-primary mt-1" style="font-size: 0.75rem;">Click or drop to replace</div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                @click.stop="clearFile('photo', 'file', $refs.photoInput, 'photo')" title="Remove Photo">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <div class="invalid-feedback d-block" x-show="errors.file" x-text="errors.file"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Signature (JPG, 2-400 KB)</label>
                            <div class="icf-dropzone"
                                 :class="{ 'dragover': dragState.sign, 'has-file': fileInfo.sign, 'has-error': errors.file1 }"
                                 @dragover.prevent="dragState.sign = true"
                                 @dragleave.prevent="dragState.sign = false"
                                 @drop.prevent="onFileDrop($event, 'sign', 'file1', 'jpg', 2, 400, 'sign')"
                                 @click="$refs.signInput.click()">
                                <input type="file" class="d-none" x-ref="signInput" accept=".jpg,.jpeg,image/jpeg"
                                       @change="onFileChange($event, 'sign', 'file1', 'jpg', 2, 400, 'sign')">
                                <template x-if="!previews.sign">
                                    <div class="py-2">
                                        <i class="bi bi-cloud-arrow-up fs-2 text-navy"></i>
                                        <div class="fw-semibold small mt-1">Drag &amp; drop Signature (.jpg) here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">JPEG (.jpg / .jpeg) &bull; 2 KB &ndash; 400 KB</div>
                                    </div>
                                </template>
                                <template x-if="previews.sign">
                                    <div class="d-flex align-items-center justify-content-between gap-3 text-start">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="signature-preview-box flex-shrink-0" style="width: 140px; height: 56px; border-style: solid;">
                                                <img :src="previews.sign" alt="Signature Preview">
                                            </div>
                                            <div class="small">
                                                <div class="fw-semibold text-success text-break" x-text="fileInfo.sign"></div>
                                                <div class="text-primary mt-1" style="font-size: 0.75rem;">Click or drop to replace</div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                @click.stop="clearFile('sign', 'file1', $refs.signInput, 'sign')" title="Remove Signature">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <div class="invalid-feedback d-block" x-show="errors.file1" x-text="errors.file1"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Thumb Impression (JPG, 2-400 KB)</label>
                            <div class="icf-dropzone"
                                 :class="{ 'dragover': dragState.fp, 'has-file': fileInfo.fp, 'has-error': errors.file2 }"
                                 @dragover.prevent="dragState.fp = true"
                                 @dragleave.prevent="dragState.fp = false"
                                 @drop.prevent="onFileDrop($event, 'fp', 'file2', 'jpg', 2, 400, 'fp')"
                                 @click="$refs.fpInput.click()">
                                <input type="file" class="d-none" x-ref="fpInput" accept=".jpg,.jpeg,image/jpeg"
                                       @change="onFileChange($event, 'fp', 'file2', 'jpg', 2, 400, 'fp')">
                                <template x-if="!previews.fp">
                                    <div class="py-2">
                                        <i class="bi bi-cloud-arrow-up fs-2 text-navy"></i>
                                        <div class="fw-semibold small mt-1">Drag &amp; drop Thumb Impression (.jpg) here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">JPEG (.jpg / .jpeg) &bull; 2 KB &ndash; 400 KB</div>
                                    </div>
                                </template>
                                <template x-if="previews.fp">
                                    <div class="d-flex align-items-center justify-content-between gap-3 text-start">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="signature-preview-box flex-shrink-0" style="width: 140px; height: 56px; border-style: solid;">
                                                <img :src="previews.fp" alt="Thumb Preview">
                                            </div>
                                            <div class="small">
                                                <div class="fw-semibold text-success text-break" x-text="fileInfo.fp"></div>
                                                <div class="text-primary mt-1" style="font-size: 0.75rem;">Click or drop to replace</div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                @click.stop="clearFile('fp', 'file2', $refs.fpInput, 'fp')" title="Remove Thumb Impression">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <div class="invalid-feedback d-block" x-show="errors.file2" x-text="errors.file2"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" :class="{ 'required-star': ['OBC','SC','ST','EWS'].includes(form.community) }">
                                Community Certificate (PDF, 20 KB - 4 MB)
                            </label>
                            <div class="icf-dropzone"
                                 :class="{ 'dragover': dragState.cmnt, 'has-file': fileInfo.cmnt, 'has-error': errors.file13 }"
                                 @dragover.prevent="dragState.cmnt = true"
                                 @dragleave.prevent="dragState.cmnt = false"
                                 @drop.prevent="onFileDrop($event, 'cmnt', 'file13', 'pdf', 20, 4096)"
                                 @click="$refs.cmntInput.click()">
                                <input type="file" class="d-none" x-ref="cmntInput" accept=".pdf,application/pdf"
                                       @change="onFileChange($event, 'cmnt', 'file13', 'pdf', 20, 4096)">
                                <template x-if="!fileInfo.cmnt">
                                    <div class="py-2">
                                        <i class="bi bi-cloud-arrow-up fs-2 text-navy"></i>
                                        <div class="fw-semibold small mt-1">Drag &amp; drop Community PDF here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">.pdf only &bull; 20 KB &ndash; 4 MB</div>
                                    </div>
                                </template>
                                <template x-if="fileInfo.cmnt">
                                    <div class="d-flex align-items-center justify-content-between gap-2 text-start">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-file-earmark-pdf fs-2 text-danger flex-shrink-0"></i>
                                            <div class="small">
                                                <div class="fw-semibold text-success text-break" x-text="fileInfo.cmnt"></div>
                                                <div class="text-primary mt-1" style="font-size: 0.75rem;">Click or drop to replace</div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                @click.stop="clearFile('cmnt', 'file13', $refs.cmntInput)" title="Remove PDF">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <div class="invalid-feedback d-block" x-show="errors.file13" x-text="errors.file13"></div>
                        </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end py-3">
                    <button type="button" class="btn btn-icf px-4" @click="nextStep()">Next <i class="bi bi-chevron-right ms-1"></i></button>
                </div>
            </div>

            <!-- STEP 2: Contact Details -->
            <div class="card shadow-sm border-0" x-show="currentStep === 2" x-transition>
                <div class="card-header bg-navy text-white py-3">
                    <h2 class="h6 mb-0 fw-bold">Step 2: Contact Information</h2>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold required-star">PIN Code</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.pin_code }" maxlength="6" x-model="form.pin_code" placeholder="6-digit PIN Code">
                            <div class="invalid-feedback" x-text="errors.pin_code"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold required-star">Address Line 1</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.add1 }" x-model="form.add1">
                            <div class="invalid-feedback" x-text="errors.add1"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Address Line 2</label>
                            <input type="text" class="form-control" x-model="form.add2">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold required-star">City / Town</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.city }" x-model="form.city">
                            <div class="invalid-feedback" x-text="errors.city"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold required-star">District</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.district }" x-model="form.district">
                            <div class="invalid-feedback" x-text="errors.district"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold required-star">State</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.state1 }" x-model="form.state1">
                            <div class="invalid-feedback" x-text="errors.state1"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Mobile Number (10 digits)</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.mobile_no }" maxlength="10" x-model="form.mobile_no" placeholder="10-digit mobile number">
                            <div class="invalid-feedback" x-text="errors.mobile_no"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold required-star">Email Address</label>
                            <input type="email" class="form-control" :class="{ 'is-invalid': errors.email }" x-model="form.email" placeholder="example@domain.com">
                            <div class="invalid-feedback" x-text="errors.email"></div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between py-3">
                    <button type="button" class="btn btn-outline-secondary px-4" @click="prevStep()"><i class="bi bi-chevron-left me-1"></i>Previous</button>
                    <button type="button" class="btn btn-icf px-4" @click="nextStep()">Next <i class="bi bi-chevron-right ms-1"></i></button>
                </div>
            </div>

            <!-- STEP 3: Qualification Details -->
            <div class="card shadow-sm border-0" x-show="currentStep === 3" x-transition>
                <div class="card-header bg-navy text-white py-3">
                    <h2 class="h6 mb-0 fw-bold">Step 3: Qualification Details</h2>
                </div>
                <div class="card-body p-4">
                    <!-- 10th Standard -->
                    <div class="border rounded p-3 mb-3 bg-light">
                        <h3 class="h6 fw-bold text-navy mb-3">1) 10th Standard (Mandatory)</h3>
                        <div class="row g-3 align-items-stretch">
                            <div class="col-lg-8">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold required-star">Board</label>
                                        <select class="form-select" :class="{ 'is-invalid': errors.std10 }" x-model="form.std10">
                                            <option value="0">Select</option>
                                            <option value="SSLC">SSLC</option>
                                            <option value="CBSE">CBSE</option>
                                            <option value="MATRIC">MATRIC</option>
                                            <option value="OTHERS">OTHERS</option>
                                        </select>
                                        <div class="invalid-feedback" x-text="errors.std10"></div>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label fw-semibold required-star">Certificate No</label>
                                        <input type="text" class="form-control" :class="{ 'is-invalid': errors.cert10 }" x-model="form.cert10">
                                        <div class="invalid-feedback" x-text="errors.cert10"></div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold required-star">Year</label>
                                        <select class="form-select" :class="{ 'is-invalid': errors.year10 }" x-model="form.year10">
                                            <option value="0">Select</option>
                                            <?php foreach ($years as $y): ?>
                                                <option value="<?= $y ?>"><?= $y ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback" x-text="errors.year10"></div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Marks</label>
                                        <input type="text" class="form-control" x-model="form.marks10" @input="calcPercent('10')">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Max Marks</label>
                                        <select class="form-select" x-model="form.marks10_max" @change="calcPercent('10')">
                                            <option value="0">Select</option>
                                            <?php foreach ($maxMarksOptions as $m): ?>
                                                <option value="<?= $m ?>"><?= $m ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">CGPA</label>
                                        <input type="text" class="form-control" x-model="form.cgpa10">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Percentage (%)</label>
                                        <input type="text" class="form-control" x-model="form.percent10">
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 d-flex flex-column">
                                <label class="form-label fw-semibold required-star">10th Certificate (PDF, 20 KB - 4 MB)</label>
                                <div class="icf-dropzone flex-grow-1 d-flex flex-column justify-content-center"
                                     :class="{ 'dragover': dragState.sslc, 'has-file': fileInfo.sslc, 'has-error': errors.file11 }"
                                     @dragover.prevent="dragState.sslc = true"
                                     @dragleave.prevent="dragState.sslc = false"
                                     @drop.prevent="onFileDrop($event, 'sslc', 'file11', 'pdf', 20, 4096)"
                                     @click="$refs.sslcInput.click()">
                                    <input type="file" class="d-none" x-ref="sslcInput" accept=".pdf,application/pdf"
                                           @change="onFileChange($event, 'sslc', 'file11', 'pdf', 20, 4096)">
                                    <template x-if="!fileInfo.sslc">
                                        <div>
                                            <i class="bi bi-cloud-arrow-up fs-3 text-navy"></i>
                                            <div class="fw-semibold small mt-1">Drag &amp; drop PDF here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                            <div class="text-muted" style="font-size: 0.75rem;">.pdf only &bull; 20 KB - 4 MB</div>
                                        </div>
                                    </template>
                                    <template x-if="fileInfo.sslc">
                                        <div class="d-flex align-items-center justify-content-between gap-2 text-start">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="bi bi-file-earmark-pdf fs-2 text-danger flex-shrink-0"></i>
                                                <div class="small">
                                                    <div class="fw-semibold text-success text-break" x-text="fileInfo.sslc"></div>
                                                    <div class="text-primary" style="font-size: 0.75rem;">Click or drop to replace</div>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                    @click.stop="clearFile('sslc', 'file11', $refs.sslcInput)" title="Remove PDF">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <div class="invalid-feedback d-block" x-show="errors.file11" x-text="errors.file11"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 12th Standard -->
                    <div class="border rounded p-3 mb-3">
                        <h3 class="h6 fw-bold text-navy mb-3">2) 12th Standard (Optional)</h3>
                        <div class="row g-3 align-items-stretch">
                            <div class="col-lg-8">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Board</label>
                                        <select class="form-select" x-model="form.std12">
                                            <option value="0">Select</option>
                                            <option value="12th">12th</option>
                                            <option value="CBSE">CBSE</option>
                                            <option value="OTHERS">OTHERS</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label fw-semibold" :class="{ 'required-star': form.std12 !== '0' }">Certificate No</label>
                                        <input type="text" class="form-control" :class="{ 'is-invalid': errors.cert12 }" x-model="form.cert12">
                                        <div class="invalid-feedback" x-text="errors.cert12"></div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold" :class="{ 'required-star': form.std12 !== '0' }">Year</label>
                                        <select class="form-select" :class="{ 'is-invalid': errors.year12 }" x-model="form.year12">
                                            <option value="0">Select</option>
                                            <?php foreach ($years as $y): ?>
                                                <option value="<?= $y ?>"><?= $y ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback" x-text="errors.year12"></div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Marks</label>
                                        <input type="text" class="form-control" x-model="form.marks12" @input="calcPercent('12')">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Max Marks</label>
                                        <select class="form-select" x-model="form.marks12_max" @change="calcPercent('12')">
                                            <option value="0">Select</option>
                                            <?php foreach ($maxMarksOptions as $m): ?>
                                                <option value="<?= $m ?>"><?= $m ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">CGPA</label>
                                        <input type="text" class="form-control" x-model="form.cgpa12">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold">Percentage (%)</label>
                                        <input type="text" class="form-control" x-model="form.percent12">
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 d-flex flex-column">
                                <label class="form-label fw-semibold" :class="{ 'required-star': form.std12 !== '0' }">12th Certificate (PDF)</label>
                                <div class="icf-dropzone flex-grow-1 d-flex flex-column justify-content-center"
                                     :class="{ 'dragover': dragState.hsc, 'has-file': fileInfo.hsc, 'has-error': errors.file12 }"
                                     @dragover.prevent="dragState.hsc = true"
                                     @dragleave.prevent="dragState.hsc = false"
                                     @drop.prevent="onFileDrop($event, 'hsc', 'file12', 'pdf', 20, 4096)"
                                     @click="$refs.hscInput.click()">
                                    <input type="file" class="d-none" x-ref="hscInput" accept=".pdf,application/pdf"
                                           @change="onFileChange($event, 'hsc', 'file12', 'pdf', 20, 4096)">
                                    <template x-if="!fileInfo.hsc">
                                        <div>
                                            <i class="bi bi-cloud-arrow-up fs-3 text-navy"></i>
                                            <div class="fw-semibold small mt-1">Drag &amp; drop PDF here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                            <div class="text-muted" style="font-size: 0.75rem;">.pdf only &bull; 20 KB - 4 MB</div>
                                        </div>
                                    </template>
                                    <template x-if="fileInfo.hsc">
                                        <div class="d-flex align-items-center justify-content-between gap-2 text-start">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="bi bi-file-earmark-pdf fs-2 text-danger flex-shrink-0"></i>
                                                <div class="small">
                                                    <div class="fw-semibold text-success text-break" x-text="fileInfo.hsc"></div>
                                                    <div class="text-primary" style="font-size: 0.75rem;">Click or drop to replace</div>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                    @click.stop="clearFile('hsc', 'file12', $refs.hscInput)" title="Remove PDF">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <div class="invalid-feedback d-block" x-show="errors.file12" x-text="errors.file12"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 3) Technical Qualification (ITI / NAC) -->
                    <div class="border rounded p-3 mb-3">
                        <h3 class="h6 fw-bold text-navy mb-3">3) Technical Qualification (ITI / NAC)</h3>
                        <div class="row g-3 align-items-stretch">
                            <div class="col-lg-8">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Type</label>
                                        <select class="form-select" x-model="form.iti">
                                            <option value="0">Select</option>
                                            <option value="ITI">ITI</option>
                                            <option value="NAC">NAC</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label fw-semibold" :class="{ 'required-star': form.iti !== '0' }">Certificate No</label>
                                        <input type="text" class="form-control" :class="{ 'is-invalid': errors.certiti }" x-model="form.certiti">
                                        <div class="invalid-feedback" x-text="errors.certiti"></div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold" :class="{ 'required-star': form.iti !== '0' }">Year</label>
                                        <select class="form-select" :class="{ 'is-invalid': errors.yeariti }" x-model="form.yeariti">
                                            <option value="0">Select</option>
                                            <?php foreach ($years as $y): ?>
                                                <option value="<?= $y ?>"><?= $y ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback" x-text="errors.yeariti"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 d-flex flex-column">
                                <label class="form-label fw-semibold" :class="{ 'required-star': form.iti !== '0' }">ITI / NAC Certificate (PDF)</label>
                                <div class="icf-dropzone flex-grow-1 d-flex flex-column justify-content-center"
                                     :class="{ 'dragover': dragState.iti, 'has-file': fileInfo.iti, 'has-error': errors.file15 }"
                                     @dragover.prevent="dragState.iti = true"
                                     @dragleave.prevent="dragState.iti = false"
                                     @drop.prevent="onFileDrop($event, 'iti', 'file15', 'pdf', 20, 4096)"
                                     @click="$refs.itiInput.click()">
                                    <input type="file" class="d-none" x-ref="itiInput" accept=".pdf,application/pdf"
                                           @change="onFileChange($event, 'iti', 'file15', 'pdf', 20, 4096)">
                                    <template x-if="!fileInfo.iti">
                                        <div>
                                            <i class="bi bi-cloud-arrow-up fs-3 text-navy"></i>
                                            <div class="fw-semibold small mt-1">Drag &amp; drop PDF here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                            <div class="text-muted" style="font-size: 0.75rem;">.pdf only &bull; 20 KB - 4 MB</div>
                                        </div>
                                    </template>
                                    <template x-if="fileInfo.iti">
                                        <div class="d-flex align-items-center justify-content-between gap-2 text-start">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="bi bi-file-earmark-pdf fs-2 text-danger flex-shrink-0"></i>
                                                <div class="small">
                                                    <div class="fw-semibold text-success text-break" x-text="fileInfo.iti"></div>
                                                    <div class="text-primary" style="font-size: 0.75rem;">Click or drop to replace</div>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                    @click.stop="clearFile('iti', 'file15', $refs.itiInput)" title="Remove PDF">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <div class="invalid-feedback d-block" x-show="errors.file15" x-text="errors.file15"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 4) Degree -->
                    <div class="border rounded p-3">
                        <h3 class="h6 fw-bold text-navy mb-3">4) Degree</h3>
                        <div class="row g-3 align-items-stretch">
                            <div class="col-lg-8">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Degree</label>
                                        <select class="form-select" x-model="form.degree">
                                            <option value="0">Select</option>
                                            <option value="BA">BA</option>
                                            <option value="BSC">BSC</option>
                                            <option value="OTHERS">OTHERS</option>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label fw-semibold" :class="{ 'required-star': form.degree !== '0' }">Certificate No</label>
                                        <input type="text" class="form-control" :class="{ 'is-invalid': errors.certdeg }" x-model="form.certdeg">
                                        <div class="invalid-feedback" x-text="errors.certdeg"></div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold" :class="{ 'required-star': form.degree !== '0' }">Year</label>
                                        <select class="form-select" :class="{ 'is-invalid': errors.yeardeg }" x-model="form.yeardeg">
                                            <option value="0">Select</option>
                                            <?php foreach ($years as $y): ?>
                                                <option value="<?= $y ?>"><?= $y ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback" x-text="errors.yeardeg"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 d-flex flex-column">
                                <label class="form-label fw-semibold" :class="{ 'required-star': form.degree !== '0' }">Degree Certificate (PDF)</label>
                                <div class="icf-dropzone flex-grow-1 d-flex flex-column justify-content-center"
                                     :class="{ 'dragover': dragState.deg, 'has-file': fileInfo.deg, 'has-error': errors.file14 }"
                                     @dragover.prevent="dragState.deg = true"
                                     @dragleave.prevent="dragState.deg = false"
                                     @drop.prevent="onFileDrop($event, 'deg', 'file14', 'pdf', 20, 4096)"
                                     @click="$refs.degInput.click()">
                                    <input type="file" class="d-none" x-ref="degInput" accept=".pdf,application/pdf"
                                           @change="onFileChange($event, 'deg', 'file14', 'pdf', 20, 4096)">
                                    <template x-if="!fileInfo.deg">
                                        <div>
                                            <i class="bi bi-cloud-arrow-up fs-3 text-navy"></i>
                                            <div class="fw-semibold small mt-1">Drag &amp; drop PDF here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                            <div class="text-muted" style="font-size: 0.75rem;">.pdf only &bull; 20 KB - 4 MB</div>
                                        </div>
                                    </template>
                                    <template x-if="fileInfo.deg">
                                        <div class="d-flex align-items-center justify-content-between gap-2 text-start">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="bi bi-file-earmark-pdf fs-2 text-danger flex-shrink-0"></i>
                                                <div class="small">
                                                    <div class="fw-semibold text-success text-break" x-text="fileInfo.deg"></div>
                                                    <div class="text-primary" style="font-size: 0.75rem;">Click or drop to replace</div>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                    @click.stop="clearFile('deg', 'file14', $refs.degInput)" title="Remove PDF">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <div class="invalid-feedback d-block" x-show="errors.file14" x-text="errors.file14"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between py-3">
                    <button type="button" class="btn btn-outline-secondary px-4" @click="prevStep()"><i class="bi bi-chevron-left me-1"></i>Previous</button>
                    <button type="button" class="btn btn-icf px-4" @click="nextStep()">Next <i class="bi bi-chevron-right ms-1"></i></button>
                </div>
            </div>

            <!-- STEP 4: PwBD Details -->
            <div class="card shadow-sm border-0" x-show="currentStep === 4 && form.ph === 'YES'" x-transition>
                <div class="card-header bg-navy text-white py-3">
                    <h2 class="h6 mb-0 fw-bold">Step 4: Persons with Benchmark Disabilities (PwBD)</h2>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-secondary mb-0" x-show="form.ph !== 'YES'">
                        You selected <strong>PwBD = <span x-text="form.ph"></span></strong> in Step 1. No disability details required.
                    </div>
                    <div class="row g-3" x-show="form.ph === 'YES'">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Disability Type</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.phy_type }" x-model="form.phy_type">
                                <option value="0">Select</option>
                                <option value="OH">Orthopedically Handicapped (OH)</option>
                                <option value="LV">Lower Vision (LV)</option>
                                <option value="HH">Hard of Hearing (HH)</option>
                            </select>
                            <div class="invalid-feedback" x-text="errors.phy_type"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold required-star">Disability Percentage (%)</label>
                            <input type="text" class="form-control" :class="{ 'is-invalid': errors.phy_percent }" x-model="form.phy_percent">
                            <div class="invalid-feedback" x-text="errors.phy_percent"></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Certificate Number</label>
                            <input type="text" class="form-control" x-model="form.phy_cert_no">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Issued By</label>
                            <input type="text" class="form-control" x-model="form.phy_issued_by">
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between py-3">
                    <button type="button" class="btn btn-outline-secondary px-4" @click="prevStep()"><i class="bi bi-chevron-left me-1"></i>Previous</button>
                    <button type="button" class="btn btn-icf px-4" @click="nextStep()">Next <i class="bi bi-chevron-right ms-1"></i></button>
                </div>
            </div>

            <!-- STEP 5: Cultural Details & Document Uploads -->
            <div class="card shadow-sm border-0" x-show="currentStep === 5" x-transition>
                <div class="card-header bg-navy text-white py-3">
                    <h2 class="h6 mb-0 fw-bold">Step <span x-text="displayStepNumber(5)"></span>: Cultural Details &amp; Supporting Documents</h2>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold required-star">Cultural Qualification Norms</label>
                            <select class="form-select" :class="{ 'is-invalid': errors.cr_norms }" x-model="form.cr_norms">
                                <option value="0">Select</option>
                                <template x-for="norm in normsOptions" :key="norm">
                                    <option :value="norm" x-text="norm"></option>
                                </template>
                            </select>
                            <div class="invalid-feedback" x-text="errors.cr_norms"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="aprefCheck" x-model="form.apref">
                                <label class="form-check-label" for="aprefCheck">
                                    Desirable Qualification: Experience in the field and performance given on AIR/Doordarshan
                                </label>
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="bprefCheck" x-model="form.bpref">
                                <label class="form-check-label" for="bprefCheck">
                                    Desirable Qualification: Prizes won at National Level
                                </label>
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" :class="{ 'is-invalid': errors.sdeclare }" type="checkbox" id="sdeclareCheck" x-model="form.sdeclare">
                                <label class="form-check-label fw-semibold text-danger" for="sdeclareCheck">
                                    I hereby declare that I am aware of the minimum Cultural norms as per the notification and if found to be false, my candidature could be cancelled. *
                                </label>
                                <div class="invalid-feedback" x-text="errors.sdeclare"></div>
                            </div>
                        </div>

                        <div class="col-12 mt-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold required-star mb-0">
                                    Supporting Cultural Documents (PDF only, 20 KB - 4 MB each)
                                </label>
                                <span class="badge" :class="culturalDocs.length > 0 ? 'bg-success' : 'bg-secondary'"
                                      x-text="culturalDocs.length + ' / 8 uploaded'"></span>
                            </div>
                            <div class="icf-dropzone"
                                 :class="{ 'dragover': dragState.cultural, 'has-file': culturalDocs.length > 0, 'has-error': errors.cultural_docs }"
                                 @dragover.prevent="dragState.cultural = true"
                                 @dragleave.prevent="dragState.cultural = false"
                                 @drop.prevent="onMultiCulturalDrop($event)"
                                 @click="$refs.culturalDocsInput.click()">
                                <input type="file" class="d-none" x-ref="culturalDocsInput" accept=".pdf,application/pdf" multiple
                                       @change="onMultiCulturalChange($event)">
                                <div class="py-2">
                                    <i class="bi bi-cloud-arrow-up fs-2 text-navy"></i>
                                    <div class="fw-semibold small mt-1">
                                        Drag &amp; drop up to 8 PDFs here, or <span class="text-primary text-decoration-underline">browse</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">At least 1 PDF required &bull; 20 KB &ndash; 4 MB per file</div>
                                </div>

                                <template x-if="culturalDocs.length > 0">
                                    <div class="mt-3 pt-2 border-top text-start">
                                        <div class="row g-2">
                                            <template x-for="(doc, idx) in culturalDocs" :key="doc.slot">
                                                <div class="col-md-6">
                                                    <div class="d-flex align-items-center justify-content-between gap-2 bg-white border rounded p-2">
                                                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                            <i class="bi bi-file-earmark-pdf fs-4 text-danger flex-shrink-0"></i>
                                                            <div class="small text-truncate">
                                                                <span class="fw-semibold text-navy me-1" x-text="(idx + 1) + '.'"></span>
                                                                <span class="text-success fw-semibold" x-text="doc.label"></span>
                                                            </div>
                                                        </div>
                                                        <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                                                @click.stop="clearFile(doc.docKey, doc.slot)" title="Remove PDF">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="invalid-feedback d-block" x-show="errors.cultural_docs" x-text="errors.cultural_docs"></div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between py-3">
                    <button type="button" class="btn btn-outline-secondary px-4" @click="prevStep()"><i class="bi bi-chevron-left me-1"></i>Previous</button>
                    <button type="button" class="btn btn-icf px-4" @click="nextStep()">Preview &amp; Confirm <i class="bi bi-chevron-right ms-1"></i></button>
                </div>
            </div>

            <!-- STEP 6: Official RRB Preview & Declaration -->
            <div class="card shadow-sm border-0" x-show="currentStep === 6" x-transition>
                <div class="card-header bg-navy text-white py-3">
                    <h2 class="h6 mb-0 fw-bold">Step <span x-text="displayStepNumber(6)"></span>: Preview Application &amp; Declaration</h2>
                </div>
                <div class="card-body p-4">
                    <div class="rrb-sheet mb-3">
                        <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                            <img src="assets/img/indian-railways-logo.png" alt="ICF Logo" class="print-logo">
                            <div class="text-center">
                                <div class="fw-bold fs-6"><?= e(portal_branding()['title']) ?></div>
                                <div class="small fw-semibold text-navy"><?= e(portal_branding()['subtitle']) ?></div>
                                <div class="small">Discipline: <strong x-text="form.post_applied_for"></strong> | Date: <strong><?= e($todayDate) ?></strong></div>
                            </div>
                            <img src="assets/img/emb.png" alt="Emblem" class="print-logo">
                        </div>

                        <!-- 1. Personal Information -->
                        <div class="rrb-section">
                            <div class="rrb-section-title">1). PERSONAL INFORMATION &amp; UPLOADS</div>
                            <div class="row g-2">
                                <div class="col-md-9">
                                    <table class="rrb-table">
                                        <tr>
                                            <th style="width: 22%;">Full Name</th><td style="width: 28%;" x-text="form.ename"></td>
                                            <th style="width: 22%;">Father Name</th><td style="width: 28%;" x-text="form.fname"></td>
                                        </tr>
                                        <tr>
                                            <th>Date of Birth</th><td x-text="form.dob"></td>
                                            <th>Gender</th><td x-text="form.gender === 'M' ? 'Male' : form.gender"></td>
                                        </tr>
                                        <tr>
                                            <th>Nationality</th><td x-text="form.nationality"></td>
                                            <th>Religion</th><td x-text="form.religion"></td>
                                        </tr>
                                        <tr>
                                            <th>Community</th><td x-text="form.community"></td>
                                            <th>Railway Employee</th><td x-text="form.railway1"></td>
                                        </tr>
                                        <tr>
                                            <th>PwBD</th><td x-text="form.ph"></td>
                                            <th>Ex-Serviceman</th><td x-text="form.exservice"></td>
                                        </tr>
                                        <tr>
                                            <th>Quasi-Admin Staff</th><td x-text="form.quasi"></td>
                                            <th>EBC</th><td x-text="form.ebc"></td>
                                        </tr>
                                        <tr>
                                            <th>Aadhaar Number</th><td x-text="form.aadhaar_no"></td>
                                            <th>PAN Number</th><td x-text="form.pan || '-'"></td>
                                        </tr>
                                        <tr>
                                            <th>Identification Mark 1</th><td x-text="form.idmark1"></td>
                                            <th>Identification Mark 2</th><td x-text="form.idmark2"></td>
                                        </tr>
                                        <tr>
                                            <th>Community Certificate</th>
                                            <td colspan="3" x-text="fileInfo.cmnt || 'Not Uploaded / Not Applicable'"></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-3 rrb-photo-col">
                                    <div class="text-center">
                                        <div class="rrb-photo-box" x-show="previews.photo">
                                            <img :src="previews.photo" alt="Photo">
                                        </div>
                                        <div class="small text-muted mt-1">Photograph</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="rrb-sign-box" x-show="previews.sign">
                                            <img :src="previews.sign" alt="Signature">
                                        </div>
                                        <div class="small text-muted mt-1">Signature</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="rrb-sign-box" x-show="previews.fp">
                                            <img :src="previews.fp" alt="Thumb Impression">
                                        </div>
                                        <div class="small text-muted mt-1">Thumb Impression</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Contact Information -->
                        <div class="rrb-section">
                            <div class="rrb-section-title">2). CONTACT INFORMATION</div>
                            <table class="rrb-table">
                                <tr>
                                    <th style="width: 22%;">Address Line 1</th><td style="width: 28%;" x-text="form.add1"></td>
                                    <th style="width: 22%;">Address Line 2</th><td style="width: 28%;" x-text="form.add2 || '-'"></td>
                                </tr>
                                <tr>
                                    <th>City / Town</th><td x-text="form.city"></td>
                                    <th>District</th><td x-text="form.district"></td>
                                </tr>
                                <tr>
                                    <th>State</th><td x-text="form.state1"></td>
                                    <th>PIN Code</th><td x-text="form.pin_code"></td>
                                </tr>
                                <tr>
                                    <th>Mobile Number</th><td x-text="form.mobile_no"></td>
                                    <th>Email Address</th><td x-text="form.email"></td>
                                </tr>
                            </table>
                        </div>

                        <!-- 3. Qualification Details -->
                        <div class="rrb-section">
                            <div class="rrb-section-title">3). QUALIFICATION DETAILS</div>
                            <table class="rrb-table">
                                <thead>
                                    <tr>
                                        <th>Level</th>
                                        <th>Board / Type</th>
                                        <th>Certificate No</th>
                                        <th>Year</th>
                                        <th>Marks / Max</th>
                                        <th>CGPA / %</th>
                                        <th>Uploaded PDF</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="fw-semibold">10th Std</td>
                                        <td x-text="form.std10"></td>
                                        <td x-text="form.cert10"></td>
                                        <td x-text="form.year10"></td>
                                        <td x-text="form.marks10 ? `${form.marks10} / ${form.marks10_max !== '0' ? form.marks10_max : '-'}` : '-'"></td>
                                        <td x-text="`${form.cgpa10 || '-'} / ${form.percent10 || '-'}%`"></td>
                                        <td class="text-success small" x-text="fileInfo.sslc || '-'"></td>
                                    </tr>
                                    <tr x-show="(form.std12 !== '0' && form.std12 !== 'NA') || form.cert12 || fileInfo.hsc">
                                        <td class="fw-semibold">12th Std</td>
                                        <td x-text="form.std12"></td>
                                        <td x-text="form.cert12 || '-'"></td>
                                        <td x-text="form.year12 !== '0' ? form.year12 : '-'"></td>
                                        <td x-text="form.marks12 ? `${form.marks12} / ${form.marks12_max !== '0' ? form.marks12_max : '-'}` : '-'"></td>
                                        <td x-text="`${form.cgpa12 || '-'} / ${form.percent12 || '-'}%`"></td>
                                        <td class="text-success small" x-text="fileInfo.hsc || '-'"></td>
                                    </tr>
                                    <tr x-show="form.iti !== '0' || form.certiti || fileInfo.iti">
                                        <td class="fw-semibold">ITI / NAC</td>
                                        <td x-text="form.iti !== '0' ? form.iti : '-'"></td>
                                        <td x-text="form.certiti || '-'"></td>
                                        <td x-text="form.yeariti !== '0' ? form.yeariti : '-'"></td>
                                        <td>-</td>
                                        <td>-</td>
                                        <td class="text-success small" x-text="fileInfo.iti || '-'"></td>
                                    </tr>
                                    <tr x-show="(form.degree !== '0' && form.degree !== 'NA') || form.certdeg || fileInfo.deg">
                                        <td class="fw-semibold">Degree</td>
                                        <td x-text="form.degree"></td>
                                        <td x-text="form.certdeg || '-'"></td>
                                        <td x-text="form.yeardeg !== '0' ? form.yeardeg : '-'"></td>
                                        <td>-</td>
                                        <td>-</td>
                                        <td class="text-success small" x-text="fileInfo.deg || '-'"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- 4. PwBD Details -->
                        <div class="rrb-section">
                            <div class="rrb-section-title">4). PERSONS WITH BENCHMARK DISABILITIES (PwBD)</div>
                            <table class="rrb-table">
                                <tr>
                                    <th style="width: 22%;">PwBD Category</th>
                                    <td style="width: 28%;" x-text="form.ph === 'YES' ? form.phy_type : 'Not Applicable'"></td>
                                    <th style="width: 22%;">Disability %</th>
                                    <td style="width: 28%;" x-text="form.ph === 'YES' && form.phy_percent ? form.phy_percent + '%' : '-'"></td>
                                </tr>
                                <tr x-show="form.ph === 'YES'">
                                    <th>Certificate No</th><td x-text="form.phy_cert_no || '-'"></td>
                                    <th>Issued By</th><td x-text="form.phy_issued_by || '-'"></td>
                                </tr>
                            </table>
                        </div>

                        <!-- 5. Cultural Details & Supporting Documents -->
                        <div class="rrb-section mb-0">
                            <div class="rrb-section-title">5). CULTURAL DETAILS &amp; SUPPORTING DOCUMENTS</div>
                            <table class="rrb-table">
                                <tr>
                                    <th style="width: 28%;">Cultural Qualification Norms</th>
                                    <td colspan="3" x-text="form.cr_norms"></td>
                                </tr>
                                <tr>
                                    <th>AIR / Doordarshan Experience</th>
                                    <td x-text="form.apref ? 'Yes' : 'No'"></td>
                                    <th style="width: 25%;">National-Level Prizes</th>
                                    <td x-text="form.bpref ? 'Yes' : 'No'"></td>
                                </tr>
                                <tr>
                                    <th>Cultural Norms Acknowledgement</th>
                                    <td colspan="3" x-text="form.sdeclare ? 'Accepted' : 'Not Accepted'"></td>
                                </tr>
                                <tr>
                                    <th>Supporting Documents (<span x-text="culturalDocs.length"></span>)</th>
                                    <td colspan="3">
                                        <template x-if="culturalDocs.length === 0">
                                            <span class="text-danger">None uploaded</span>
                                        </template>
                                        <ol class="mb-0 ps-3 small" x-show="culturalDocs.length > 0">
                                            <template x-for="doc in culturalDocs" :key="doc.slot">
                                                <li class="text-success fw-semibold" x-text="doc.label"></li>
                                            </template>
                                        </ol>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="alert alert-warning mb-0">
                        <div class="form-check">
                            <input class="form-check-input" :class="{ 'is-invalid': errors.declare1 }" type="checkbox" id="decl1Check" x-model="form.declare1">
                            <label class="form-check-label" for="decl1Check">
                                I hereby declare that the particulars in my application are true and complete to the best of my knowledge. I understand that any incorrect or concealed information may result in cancellation of my candidature.
                            </label>
                            <div class="invalid-feedback" x-text="errors.declare1"></div>
                        </div>
                        <div class="form-check mt-2">
                            <input class="form-check-input" :class="{ 'is-invalid': errors.agree_correct }" type="checkbox" id="agreeCorrectCheck" x-model="form.agree_correct">
                            <label class="form-check-label fw-semibold" for="agreeCorrectCheck">
                                I have reviewed this application and confirm that all information provided is correct.
                            </label>
                            <div class="invalid-feedback" x-text="errors.agree_correct"></div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between py-3">
                    <button type="button" class="btn btn-outline-secondary px-4" @click="prevStep()"><i class="bi bi-chevron-left me-1"></i>Back to Edit</button>
                    <button type="button" class="btn btn-icf px-4" @click="nextStep()">Proceed to OTP <i class="bi bi-chevron-right ms-1"></i></button>
                </div>
            </div>

            <!-- STEP 7: OTP Verification & Final Submission -->
            <div class="card shadow-sm border-0" x-show="currentStep === 7" x-transition>
                <div class="card-header bg-navy text-white py-3">
                    <h2 class="h6 mb-0 fw-bold">Step <span x-text="displayStepNumber(7)"></span>: OTP Verification &amp; Final Submission</h2>
                </div>
                <div class="card-body p-4">
                    <div class="col-lg-8 col-xl-7 mx-auto">
                        <div class="border rounded-3 p-4 bg-light">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-3 border-bottom">
                                <div>
                                    <div class="fw-bold text-navy d-flex align-items-center gap-2">
                                        <img src="assets/icons/shield-check.svg" alt="" width="18" height="18">
                                        Mobile Number Verification
                                    </div>
                                    <div class="small text-muted mt-1">
                                        OTP will be sent via SMS to <strong class="text-dark" x-text="form.mobile_no"></strong>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-icf-red px-3 fw-semibold"
                                        @click="sendOtp()"
                                        :disabled="otpSending || otpCooldown > 0">
                                    <span x-show="!otpSending && otpCooldown === 0" x-text="otpSent ? 'Resend OTP' : 'Send OTP'"></span>
                                    <span x-show="otpSending">Sending...</span>
                                    <span x-show="!otpSending && otpCooldown > 0" x-text="'Resend in ' + otpCooldown + 's'"></span>
                                </button>
                            </div>

                            <div class="alert alert-warning small py-2 mb-3" x-show="devOtp">
                                <strong>Local Dev Mode:</strong> Test OTP is <span class="badge bg-dark fs-6 mx-1" x-text="devOtp"></span>
                                <span class="text-muted">(logged to <code>logs/otp_debug.log</code>)</span>
                            </div>

                            <div class="alert alert-danger small py-2 mb-3" x-show="otpError" x-text="otpError"></div>
                            <div class="alert alert-danger small py-2 mb-3" x-show="submitError" x-text="submitError"></div>

                            <div class="row g-3 align-items-start" x-show="otpSent" x-transition>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold required-star" for="otpCodeInput">Enter 6-Digit OTP</label>
                                    <input type="text" id="otpCodeInput"
                                           class="form-control form-control-lg text-center fw-bold bg-white"
                                           style="letter-spacing: 0.25em;"
                                           :class="{ 'is-invalid': errors.otp }"
                                           x-model="otpCode"
                                           @input="otpCode = otpCode.replace(/\D/g, '').slice(0, 6); delete errors.otp"
                                           maxlength="6" inputmode="numeric" placeholder="------">
                                    <div class="invalid-feedback" x-text="errors.otp"></div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small d-none d-sm-block">&nbsp;</label>
                                    <button type="submit" class="btn btn-success btn-lg w-100 fw-semibold" :disabled="isSubmitting">
                                        <span x-show="!isSubmitting">Verify &amp; Final Submit</span>
                                        <span x-show="isSubmitting">Submitting...</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-start py-3">
                    <button type="button" class="btn btn-outline-secondary px-4" @click="prevStep()"><i class="bi bi-chevron-left me-1"></i>Previous</button>
                </div>
            </div>
        </form>
    </main>
    <?php endif; ?>

    <footer class="bg-white border-top py-3 text-center small text-muted">
        <div class="container">
            &copy; <?= date('Y') ?> <?= e(portal_branding()['title']) ?> &mdash; Designed and Developed by Personnel Branch, ICF
        </div>
    </footer>

    <!-- Print Previous Application Modal -->
    <div class="modal fade" id="printLookupModal" tabindex="-1" aria-labelledby="printLookupModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-navy text-white">
                    <h2 class="modal-title h6 fw-bold" id="printLookupModalLabel">Print Previous Application</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="index.php">
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-3">
                            Enter your <strong>Registration Number</strong> and <strong>Date of Birth</strong> to view and print your submitted application.
                        </p>
                        <?php if ($lookupError !== ''): ?>
                            <div class="alert alert-danger small py-2 mb-3"><?= e($lookupError) ?></div>
                        <?php endif; ?>
                        <?= Csrf::inputField() ?>
                        <input type="hidden" name="action" value="print_lookup">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold required-star" for="lookupAppNo">Registration Number (cultrno)</label>
                            <input type="text" class="form-control text-uppercase" id="lookupAppNo" name="application_no"
                                   value="<?= e($lookupAppNo) ?>" placeholder="e.g. ICF-CUL-2027-0001" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold required-star" for="lookupDob">Date of Birth (YYYY-MM-DD or DDMMYYYY)</label>
                            <input type="text" class="form-control" id="lookupDob" name="dob"
                                   value="<?= e($lookupDob) ?>" placeholder="07101998" required>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-icf px-4">View &amp; Print Application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js?v=<?= @filemtime(__DIR__ . '/assets/js/app.js') ?: 1 ?>"></script>
    <script src="assets/js/alpine.min.js" defer></script>
    <?php if ($lookupError !== ''): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('printLookupModal');
            if (el && window.bootstrap) {
                new bootstrap.Modal(el).show();
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
