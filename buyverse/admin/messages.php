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
    $msgId = filter_var($_POST['message_id'] ?? null, FILTER_VALIDATE_INT);

    if ($msgId && $action === 'mark_read') {
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$msgId]);
        setFlash('success', 'Message marked as read.');
    } elseif ($msgId && $action === 'delete') {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$msgId]);
        setFlash('success', 'Message deleted.');
    }
    redirect(url('admin/messages.php'));
}

$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC')->fetchAll();

$pageTitle = 'Messages — BuyVerse.lk Admin';
$adminHeading = 'Customer Contact Messages';
require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Sender</th>
                    <th>Subject &amp; Message</th>
                    <th>Status</th>
                    <th>Received</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($messages)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No contact messages yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($messages as $m): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($m['name']) ?></div>
                                <small class="text-muted"><?= e($m['email']) ?></small>
                            </td>
                            <td style="max-width:420px;">
                                <div class="fw-semibold"><?= e($m['subject']) ?></div>
                                <div class="small text-muted"><?= nl2br(e($m['message'])) ?></div>
                            </td>
                            <td><?= (int)$m['is_read'] === 1 ? '<span class="badge bg-secondary">Read</span>' : '<span class="badge bg-primary">Unread</span>' ?></td>
                            <td class="small"><?= e(date('M d, Y H:i', strtotime($m['created_at']))) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if ((int)$m['is_read'] === 0): ?>
                                        <form method="post">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-bv">Mark Read</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" onsubmit="return confirm('Delete this message?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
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
