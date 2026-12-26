<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
$_SESSION['errors'] = ['Use the Delete button in the list to confirm deletion.'];
header('location:listCategory.php');
exit;
