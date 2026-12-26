<?php

function validateProductInput(mysqli $conn): array
{
    $categoryId = filter_input(INPUT_POST, 'cat', FILTER_VALIDATE_INT);
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['desc'] ?? ''));
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $errors = [];

    if (!$categoryId) {
        $errors[] = 'Category is required';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id FROM categories WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'i', $categoryId);
        mysqli_stmt_execute($stmt);
        if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $errors[] = 'Selected category does not exist';
        }
        mysqli_stmt_close($stmt);
    }
    if ($title === '' || mb_strlen($title) > 155) $errors[] = 'Title must be 1-155 characters';
    if ($description === '' || mb_strlen($description) > 5000) $errors[] = 'Description is required';
    if ($price === false || $price === null || $price <= 0 || $price > 99999999.99) $errors[] = 'Price must be greater than zero';
    if ($quantity === false || $quantity === null || $quantity < 0) $errors[] = 'Quantity must be zero or more';

    return [$categoryId, $title, $description, $price, $quantity, $isActive, $errors];
}
