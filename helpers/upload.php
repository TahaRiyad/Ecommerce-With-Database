<?php

function validateProductImage(array $image, bool $required): array
{
    $allowedTypes = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];

    if (($image['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $required
            ? ['error' => 'Product image is required', 'extension' => null]
            : ['error' => null, 'extension' => null];
    }

    if (($image['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['error' => 'Image upload failed', 'extension' => null];
    }

    if (($image['size'] ?? 0) <= 0 || $image['size'] > 2 * 1024 * 1024) {
        return ['error' => 'Image must be between 1 byte and 2MB', 'extension' => null];
    }

    $tmpName = $image['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpName) || getimagesize($tmpName) === false) {
        return ['error' => 'Uploaded file is not a valid image', 'extension' => null];
    }

    $imageType = mime_content_type($tmpName);
    if (!isset($allowedTypes[$imageType])) {
        return ['error' => 'Only JPG, PNG and WebP images are allowed', 'extension' => null];
    }

    return ['error' => null, 'extension' => $allowedTypes[$imageType]];
}

function productImageDirectory(): string
{
    return dirname(__DIR__) . '/admin/upload/products/';
}

function deleteProductImage(?string $imageName): void
{
    if (!$imageName) {
        return;
    }
    $path = productImageDirectory() . basename($imageName);
    if (is_file($path)) {
        unlink($path);
    }
}
