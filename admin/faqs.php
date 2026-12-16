<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Csrf.php';
require_once __DIR__ . '/../src/AdminAuth.php';
require_once __DIR__ . '/../src/FaqRepository.php';

AdminAuth::requireSuperAdmin();
$pdo = Database::getConnection();
$faqRepo = new FaqRepository($pdo);

$message = '';
$error = '';
$editItem = null;

if (isset($_GET['edit'])) {
    $editItem = $faqRepo->findById((int) $_GET['edit']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify(Csrf::extractFromRequest())) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'toggle') {
            $faqRepo->toggleActive((int) ($_POST['id'] ?? 0));
            $message = 'FAQ status updated.';
        } elseif ($action === 'delete') {
            $faqRepo->delete((int) ($_POST['id'] ?? 0));
            $message = 'FAQ deleted.';
        } elseif ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $question = clean_input($_POST['question'] ?? '');
            $answer = clean_input($_POST['answer'] ?? '');
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $isActive = !empty($_POST['is_active']);

            if ($question === '' || $answer === '') {
                $error = 'Both Question and Answer are required.';
            } else {
                $payload = [
                    'question' => $question,
                    'answer' => $answer,
                    'sort_order' => $sortOrder,
                    'is_active' => $isActive,
                ];
                if ($id > 0) {
                    $faqRepo->update($id, $payload);
                    $message = 'FAQ updated successfully.';
                    $editItem = null;
                } else {
                    $faqRepo->create($payload);
                    $message = 'FAQ added successfully.';
                }
            }
        }
    }
}

$faqs = $faqRepo->getAll();
$adminPageTitle = 'Manage FAQs';
$adminActiveNav = 'faqs';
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
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-navy text-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold"><?= $editItem ? 'Edit FAQ' : 'Add New FAQ' ?></span>
                <?php if ($editItem): ?>
                    <a href="faqs.php" class="btn btn-sm btn-outline-light">Cancel</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="post" action="faqs.php" class="row g-3">
                    <?= Csrf::inputField() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int) ($editItem['id'] ?? 0) ?>">

                    <div class="col-12">
                        <label class="form-label small fw-semibold required-star">Question</label>
                        <input type="text" class="form-control form-control-sm" name="question" required
                               value="<?= e($editItem['question'] ?? '') ?>" placeholder="Enter FAQ question...">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold required-star">Answer</label>
                        <textarea class="form-control form-control-sm" name="answer" rows="4" required
                                  placeholder="Enter detailed answer..."><?= e($editItem['answer'] ?? '') ?></textarea>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Sort Order</label>
                        <input type="number" class="form-control form-control-sm" name="sort_order"
                               value="<?= (int) ($editItem['sort_order'] ?? 0) ?>">
                    </div>
                    <div class="col-6 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="faqActive" name="is_active" value="1"
                                   <?= ($editItem['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="faqActive">Active</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-icf btn-sm w-100 fw-semibold">
                            <?= $editItem ? 'Update FAQ' : 'Add FAQ' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold text-navy">
                Configured FAQs (<?= count($faqs) ?>)
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Order</th>
                            <th>Question &amp; Answer</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($faqs)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No FAQs configured.</td></tr>
                        <?php else: ?>
                            <?php foreach ($faqs as $f): ?>
                                <tr>
                                    <td><?= (int) $f['sort_order'] ?></td>
                                    <td>
                                        <div class="fw-bold text-navy"><?= e($f['question']) ?></div>
                                        <div class="text-muted"><?= e($f['answer']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?= $f['is_active'] ? 'bg-success' : 'bg-danger' ?>">
                                            <?= $f['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="faqs.php?edit=<?= (int) $f['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" action="faqs.php" class="d-inline">
                                            <?= Csrf::inputField() ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Active">
                                                <i class="bi bi-power"></i>
                                            </button>
                                        </form>
                                        <form method="post" action="faqs.php" class="d-inline" onsubmit="return confirm('Delete this FAQ?');">
                                            <?= Csrf::inputField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
