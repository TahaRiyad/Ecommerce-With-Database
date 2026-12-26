<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

$messages = mysqli_query($conn, 'SELECT * FROM contact_messages ORDER BY is_read ASC, id DESC LIMIT 100');
$subscribers = mysqli_query($conn, 'SELECT * FROM newsletter_subscribers ORDER BY id DESC LIMIT 100');
include 'header.php';
include 'sidebar.php';
include 'navbar.php';
?>
<div class="container-fluid page-body-wrapper"><div class="row w-100 m-0"><div class="content-wrapper">
<?php include '../../inc/errors.php'; ?>
<?php include '../../inc/success.php'; ?>
<div class="card mb-4"><div class="card-body">
<h3 class="card-title">Contact Messages</h3>
<div class="table-responsive"><table class="table table-bordered table-striped">
<thead><tr><th>Date</th><th>From</th><th>Subject</th><th>Message</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (mysqli_num_rows($messages) > 0): while ($message = mysqli_fetch_assoc($messages)): ?>
<tr>
<td><?= e($message['created_at']) ?></td>
<td><?= e($message['name']) ?><br><small><?= e($message['email']) ?></small></td>
<td><?= e($message['subject']) ?></td>
<td><?= nl2br(e($message['message'])) ?></td>
<td><span class="badge <?= !empty($message['is_read']) ? 'badge-secondary' : 'badge-warning' ?>"><?= !empty($message['is_read']) ? 'Read' : 'New' ?></span></td>
<td>
<?php if (empty($message['is_read'])): ?>
<form action="../handle/handleInbox.php" method="POST" style="display:inline;"><?= csrfField() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int) $message['id'] ?>"><button class="btn btn-primary btn-sm" type="submit">Mark Read</button></form>
<?php endif; ?>
<form action="../handle/handleInbox.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete this message?');"><?= csrfField() ?><input type="hidden" name="action" value="delete_message"><input type="hidden" name="id" value="<?= (int) $message['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
</td></tr>
<?php endwhile; else: ?><tr><td colspan="6" class="text-center">No contact messages</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>

<div class="card"><div class="card-body">
<h3 class="card-title">Newsletter Subscribers</h3>
<div class="table-responsive"><table class="table table-bordered table-striped">
<thead><tr><th>Email</th><th>Active</th><th>Subscribed</th><th>Actions</th></tr></thead><tbody>
<?php if (mysqli_num_rows($subscribers) > 0): while ($subscriber = mysqli_fetch_assoc($subscribers)): ?>
<tr><td><?= e($subscriber['email']) ?></td><td><?= !empty($subscriber['is_active']) ? 'Yes' : 'No' ?></td><td><?= e($subscriber['created_at']) ?></td>
<td><form action="../handle/handleInbox.php" method="POST" onsubmit="return confirm('Delete this subscriber?');"><?= csrfField() ?><input type="hidden" name="action" value="delete_subscriber"><input type="hidden" name="id" value="<?= (int) $subscriber['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form></td></tr>
<?php endwhile; else: ?><tr><td colspan="4" class="text-center">No subscribers</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>
</div></div></div>
<?php include 'footer.php'; ?>
