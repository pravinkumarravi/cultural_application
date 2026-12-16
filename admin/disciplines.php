<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/AdminAuth.php';
require_once __DIR__ . '/../src/DisciplineRepository.php';

AdminAuth::requireSuperAdmin();
$pdo = Database::getConnection();
$discRepo = new DisciplineRepository($pdo);

$message = '';
$error = '';
$editItem = null;

if (isset($_GET['edit'])) {
    $editItem = $discRepo->findById((int) $_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify(Csrf::extractFromRequest())) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'toggle') {
            $discRepo->toggleActive((int) ($_POST['id'] ?? 0));
            $message = 'Discipline status updated.';
        } elseif ($action === 'delete') {
            $discRepo->delete((int) ($_POST['id'] ?? 0));
            $message = 'Discipline deleted.';
        } elseif ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $code = clean_input($_POST['code'] ?? '');
            $title = clean_input($_POST['title'] ?? '');
            $instrument = clean_input($_POST['instrument'] ?? '');
            $levelLabel = clean_input($_POST['level_label'] ?? 'Pay Level-2');
            $genderConstraint = clean_input($_POST['gender_constraint'] ?? 'M');
            $minAge = (int) ($_POST['min_age'] ?? 18);
            $maxAge = (int) ($_POST['max_age'] ?? 30);
            $ageCutoffDate = clean_input($_POST['age_cutoff_date'] ?? '2026-07-01');
            $imagePath = clean_input($_POST['existing_image_path'] ?? '');
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $isActive = !empty($_POST['is_active']);

            if (isset($_POST['norms']) && is_array($_POST['norms'])) {
                $norms = array_values(array_filter(array_map(static fn ($v): string => clean_input((string) $v), $_POST['norms'])));
            } else {
                $normsRaw = (string) ($_POST['norms_text'] ?? '');
                $norms = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $normsRaw) ?: [])));
            }

            // Optional image upload into assets/img/disciplines/
            if (isset($_FILES['image_upload']) && ($_FILES['image_upload']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $tmp = (string) $_FILES['image_upload']['tmp_name'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string) $finfo->file($tmp);
                if (!in_array($mime, ['image/jpeg', 'image/pjpeg', 'image/png', 'image/webp'], true)) {
                    $error = 'Discipline image must be JPG, PNG, or WebP.';
                } else {
                    $ext = match ($mime) {
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        default => 'jpg',
                    };
                    $dir = __DIR__ . '/../assets/img/disciplines';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                    $filename = 'disc_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                    if (move_uploaded_file($tmp, $dir . DIRECTORY_SEPARATOR . $filename)) {
                        $imagePath = 'assets/img/disciplines/' . $filename;
                    }
                }
            }

            if ($error === '') {
                if ($code === '' || $title === '' || $instrument === '') {
                    $error = 'Code, Title, and Instrument are required.';
                } elseif ($imagePath === '') {
                    $error = 'Please upload a Discipline Image (JPG, PNG, or WebP).';
                } else {
                    $payload = [
                        'code' => $code,
                        'title' => $title,
                        'instrument' => $instrument,
                        'level_label' => $levelLabel,
                        'gender_constraint' => $genderConstraint,
                        'min_age' => $minAge,
                        'max_age' => $maxAge,
                        'age_cutoff_date' => $ageCutoffDate,
                        'image_path' => $imagePath,
                        'norms' => $norms,
                        'sort_order' => $sortOrder,
                        'is_active' => $isActive,
                    ];

                    try {
                        if ($id > 0) {
                            $discRepo->update($id, $payload);
                            $message = 'Discipline updated successfully.';
                            $editItem = null;
                        } else {
                            $discRepo->create($payload);
                            $message = 'Discipline added successfully.';
                        }
                    } catch (Throwable $e) {
                        $error = 'Could not save discipline: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

$disciplines = $discRepo->getAll();
$adminPageTitle = 'Manage Disciplines';
$adminActiveNav = 'disciplines';
require __DIR__ . '/_layout_top.php';
?>

<?php if ($message !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= e($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Add / Edit Form -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-navy text-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><?= $editItem ? 'Edit Discipline' : 'Add New Discipline' ?></span>
                <?php if ($editItem): ?>
                    <a href="disciplines.php" class="btn btn-sm btn-outline-light">Cancel</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="post" action="disciplines.php" enctype="multipart/form-data" class="row g-3">
                    <?= Csrf::inputField() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int) ($editItem['id'] ?? 0) ?>">
                    <input type="hidden" name="existing_image_path" value="<?= e($editItem['image_path'] ?? '') ?>">

                    <div class="col-12">
                        <label class="form-label small fw-semibold required-star">Discipline Code</label>
                        <input type="text" class="form-control form-control-sm" name="code" required
                               value="<?= e($editItem['code'] ?? '') ?>" placeholder="e.g. Drums[Male]-L3">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold required-star">Display Title</label>
                        <input type="text" class="form-control form-control-sm" name="title" required
                               value="<?= e($editItem['title'] ?? '') ?>" placeholder="e.g. Drums [Male] - Level 3">
                    </div>

                    <div class="col-6">
                        <label class="form-label small fw-semibold required-star">Instrument</label>
                        <input type="text" class="form-control form-control-sm" name="instrument" required
                               value="<?= e($editItem['instrument'] ?? '') ?>" placeholder="e.g. Drums">
                    </div>

                    <div class="col-6">
                        <label class="form-label small fw-semibold">Level Label</label>
                        <input type="text" class="form-control form-control-sm" name="level_label"
                               value="<?= e($editItem['level_label'] ?? 'Pay Level-2') ?>" placeholder="Pay Level-2">
                    </div>

                    <div class="col-6">
                        <label class="form-label small fw-semibold">Gender Constraint</label>
                        <select class="form-select form-select-sm" name="gender_constraint">
                            <?php $gc = $editItem['gender_constraint'] ?? 'M'; ?>
                            <option value="M" <?= $gc === 'M' ? 'selected' : '' ?>>Male Only (M)</option>
                            <option value="F" <?= $gc === 'F' ? 'selected' : '' ?>>Female Only (F)</option>
                            <option value="ANY" <?= $gc === 'ANY' ? 'selected' : '' ?>>Any (M / F)</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label small fw-semibold">Sort Order</label>
                        <input type="number" class="form-control form-control-sm" name="sort_order"
                               value="<?= (int) ($editItem['sort_order'] ?? 0) ?>">
                    </div>

                    <div class="col-4">
                        <label class="form-label small fw-semibold required-star">Min Age</label>
                        <input type="number" class="form-control form-control-sm" name="min_age" min="14" max="65" required
                               value="<?= (int) ($editItem['min_age'] ?? 18) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Max Age</label>
                        <input type="number" class="form-control form-control-sm" name="max_age" min="0" max="80"
                               value="<?= (int) ($editItem['max_age'] ?? 30) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold required-star">Cutoff Date</label>
                        <input type="date" class="form-control form-control-sm" name="age_cutoff_date" required
                               value="<?= e($editItem['age_cutoff_date'] ?? '2026-07-01') ?>">
                    </div>

                    <div class="col-12"
                         x-data="{
                             drag: false,
                             preview: '<?= !empty($editItem['image_path']) ? ('../' . e($editItem['image_path'])) : '' ?>',
                             fileLabel: '<?= !empty($editItem['image_path']) ? e(basename((string) $editItem['image_path'])) : '' ?>',
                             fileErr: '',
                             handleFiles(files) {
                                 this.fileErr = '';
                                 const f = files && files[0];
                                 if (!f) return;
                                 if (!['image/jpeg', 'image/pjpeg', 'image/png', 'image/webp'].includes(f.type)) {
                                     this.fileErr = 'Only JPG, PNG, or WebP images are allowed.';
                                     return;
                                 }
                                 const dt = new DataTransfer();
                                 dt.items.add(f);
                                 this.$refs.discImgInput.files = dt.files;
                                 this.fileLabel = `${f.name} (${(f.size / 1024).toFixed(1)} KB)`;
                                 const reader = new FileReader();
                                 reader.onload = (e) => { this.preview = e.target.result; };
                                 reader.readAsDataURL(f);
                             },
                             clearImg() {
                                 this.preview = '';
                                 this.fileLabel = '';
                                 this.fileErr = '';
                                 this.$refs.discImgInput.value = '';
                             }
                         }">
                        <label class="form-label small fw-semibold <?= $editItem ? '' : 'required-star' ?>">Discipline Image (JPG / PNG / WebP)</label>
                        <div class="icf-dropzone"
                             :class="{ 'dragover': drag, 'has-file': preview, 'has-error': fileErr }"
                             @dragover.prevent="drag = true"
                             @dragleave.prevent="drag = false"
                             @drop.prevent="drag = false; handleFiles($event.dataTransfer.files)"
                             @click="$refs.discImgInput.click()">
                            <input type="file" class="d-none" name="image_upload" x-ref="discImgInput"
                                   accept="image/jpeg,image/png,image/webp"
                                   @change="handleFiles($event.target.files)">
                            <template x-if="!preview">
                                <div class="py-2">
                                    <i class="bi bi-cloud-arrow-up fs-2 text-navy"></i>
                                    <div class="fw-semibold small mt-1">Drag &amp; drop image here, or <span class="text-primary text-decoration-underline">browse</span></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">JPG, PNG, or WebP</div>
                                </div>
                            </template>
                            <template x-if="preview">
                                <div class="d-flex align-items-center justify-content-between gap-2 text-start">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                        <img :src="preview" alt="Preview" class="rounded border flex-shrink-0" style="width: 56px; height: 42px; object-fit: cover;">
                                        <div class="small text-truncate">
                                            <div class="fw-semibold text-success text-truncate" x-text="fileLabel"></div>
                                            <div class="text-primary" style="font-size: 0.72rem;">Click or drop to replace</div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"
                                            @click.stop="clearImg()" title="Remove Image">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </template>
                        </div>
                        <div class="invalid-feedback d-block" x-show="fileErr" x-text="fileErr"></div>
                    </div>

                    <div class="col-12"
                         x-data="{ norms: <?= e(json_encode(!empty($editItem['norms']) ? array_values($editItem['norms']) : [''])) ?> }">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0">Cultural Qualification Norms</label>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" @click="norms.push('')">
                                <i class="bi bi-plus-lg"></i> Add Norm
                            </button>
                        </div>
                        <template x-for="(norm, idx) in norms" :key="idx">
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text text-muted" x-text="(idx + 1)"></span>
                                <input type="text" class="form-control" name="norms[]" x-model="norms[idx]"
                                       placeholder="Possessing Degree/Diploma Certificate in ...">
                                <button type="button" class="btn btn-outline-danger" title="Remove Norm"
                                        @click="norms.length > 1 ? norms.splice(idx, 1) : (norms[0] = '')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="discActive" name="is_active" value="1"
                                   <?= ($editItem['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="discActive">Active (Visible on Portal)</label>
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-icf btn-sm w-100 fw-semibold">
                            <?= $editItem ? 'Update Discipline' : 'Create Discipline' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Disciplines List -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold text-navy">
                Configured Disciplines (<?= count($disciplines) ?>)
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Title / Code</th>
                            <th>Level</th>
                            <th>Age Limit</th>
                            <th>Gender</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($disciplines as $d): ?>
                            <tr>
                                <td>
                                    <img src="../<?= e($d['image_path']) ?>" alt="" class="rounded border" style="width: 52px; height: 38px; object-fit: cover;">
                                </td>
                                <td>
                                    <div class="fw-bold text-navy"><?= e($d['title']) ?></div>
                                    <div class="text-muted"><?= e($d['code']) ?></div>
                                </td>
                                <td><?= e($d['level_label']) ?></td>
                                <td>
                                    <?= (int) ($d['min_age'] ?? 18) ?>&ndash;<?= (int) ($d['max_age'] ?? 30) ?> yrs
                                    <div class="text-muted" style="font-size: 0.7rem;">as on <?= e($d['age_cutoff_date'] ?? '2026-07-01') ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= e($d['gender_constraint']) ?></span>
                                </td>
                                <td><?= (int) $d['sort_order'] ?></td>
                                <td>
                                    <span class="badge <?= $d['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $d['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="disciplines.php?edit=<?= (int) $d['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" action="disciplines.php" class="d-inline">
                                        <?= Csrf::inputField() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Active">
                                            <i class="bi bi-power"></i>
                                        </button>
                                    </form>
                                    <form method="post" action="disciplines.php" class="d-inline" onsubmit="return confirm('Delete this discipline?');">
                                        <?= Csrf::inputField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
