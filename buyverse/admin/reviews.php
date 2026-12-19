<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$pdo = getPDO();
$adminUser = requireAdminLogin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $action = (string)($_POST['action'] ?? '');
    $revId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);

    if ($revId && $action === 'toggle') {
        $pdo->prepare('UPDATE reviews SET is_approved = IF(is_approved = 1, 0, 1) WHERE id = ?')->execute([$revId]);
        setFlash('success', 'Review visibility updated.');
    } elseif ($revId && $action === 'delete') {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$revId]);
        setFlash('success', 'Review deleted.');
    }
    redirect(url('admin/reviews.php'));
}

$reviews = $pdo->query(
    'SELECT r.*, p.name AS product_name
     FROM reviews r
     JOIN products p ON p.id = r.product_id
     ORDER BY r.created_at DESC'
)->fetchAll();

$pageTitle = 'Reviews — BuyVerse.lk Admin';
$adminHeading = 'Customer Reviews Moderation';
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Reviewer</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reviews)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No reviews found.</td></tr>
                <?php else: ?>
                    <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['product_name']) ?></td>
                            <td><?= e($r['reviewer_name']) ?></td>
                            <td class="text-warning"><?= (int)$r['rating'] ?> / 5</td>
                            <td style="max-width:340px;" class="small"><?= e($r['comment']) ?></td>
                            <td><?= (int)$r['is_approved'] === 1 ? '<span class="badge bg-success">Approved</span>' : '<span class="badge bg-secondary">Hidden</span>' ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <form method="post">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-bv"><?= (int)$r['is_approved'] === 1 ? 'Hide' : 'Approve' ?></button>
                                    </form>
                                    <form method="post" onsubmit="return confirm('Delete this review?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
