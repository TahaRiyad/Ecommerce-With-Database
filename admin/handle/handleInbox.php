<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid inbox request'];
    header('location:../view/inbox.php');
    exit;
}
$action = (string) ($_POST['action'] ?? '');
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || !in_array($action, ['read', 'delete_message', 'delete_subscriber'], true)) {
    $_SESSION['errors'] = ['Invalid inbox request'];
    header('location:../view/inbox.php');
    exit;
}
$sql = match ($action) {
    'read' => 'UPDATE contact_messages SET is_read = 1 WHERE id = ?',
    'delete_message' => 'DELETE FROM contact_messages WHERE id = ?',
    'delete_subscriber' => 'DELETE FROM newsletter_subscribers WHERE id = ?',
};
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
$_SESSION['success'] = ['Inbox updated'];
header('location:../view/inbox.php');
exit;
