<?php

/**
 * ============================================
 * ThreadLine Studio
 * Inventory Helper Functions
 * ============================================
 */

declare(strict_types=1);


/**
 * Allowed clothing categories matching ThreadLine Studio schema.
 *
 * @return string[]
 */
function getInventoryCategories(): array
{
    return [
        'T-Shirts',
        'Hoodies',
        'Jeans',
        'Dresses',
        'Jackets',
        'Pants',
        'Blouses',
        'Cardigans',
        'Skirts',
        'Accessories',
        'Other',
    ];
}


/**
 * Selection statement: determine stock status badge from quantity.
 *
 * @return array{label: string, class: string}
 */
function getStockStatus(int $quantity): array
{
    if ($quantity === 0) {
        return [
            'label' => 'Out of stock',
            'class' => 'stock-out',
        ];
    } elseif ($quantity >= 1 && $quantity <= 4) {
        return [
            'label' => 'Low stock',
            'class' => 'stock-low',
        ];
    } else {
        return [
            'label' => 'In stock',
            'class' => 'stock-in',
        ];
    }
}


/**
 * Calculation: multiply quantity by unit price to get total stock value.
 */
function calculateItemStockValue(int $quantity, float $unitPrice): float
{
    return $quantity * $unitPrice;
}


/**
 * Format a numeric value in Malaysian Ringgit (RM).
 */
function formatRM(float $amount): string
{
    return 'RM ' . number_format($amount, 2);
}


/**
 * Validate and return a safe relative URL for an image file inside uploads/.
 * Returns null if the path is invalid or the file does not exist on disk.
 */
function resolveImageUrl(?string $imagePath, string $projectRoot): ?string
{
    if ($imagePath === null) {
        return null;
    }

    $normalized = str_replace('\\', '/', trim($imagePath));

    if ($normalized === '' || strpos($normalized, 'uploads/') !== 0) {
        return null;
    }

    if (strpos($normalized, '..') !== false) {
        return null;
    }

    $fileName = basename($normalized);

    if ($fileName === '' || $fileName === '.' || $fileName === '..') {
        return null;
    }

    $fullPath = $projectRoot . '/uploads/' . $fileName;

    if (!is_file($fullPath)) {
        return null;
    }

    return 'uploads/' . $fileName;
}


/**
 * Validate text and numeric fields for creating or updating an inventory item.
 *
 * @param string[] $allowedCategories
 * @return array{
 *     data: array{item_name: string, category: string, description: string, quantity: int, unit_price: float},
 *     values: array{item_name: string, category: string, description: string, quantity: string, unit_price: string},
 *     errors: string[]
 * }
 */
function validateInventoryInput(array $post, array $allowedCategories): array
{
    $itemName = isset($post['item_name']) && is_string($post['item_name'])
        ? trim($post['item_name'])
        : '';

    $category = isset($post['category']) && is_string($post['category'])
        ? trim($post['category'])
        : '';

    $description = isset($post['description']) && is_string($post['description'])
        ? trim($post['description'])
        : '';

    $rawQuantity = isset($post['quantity']) && is_string($post['quantity'])
        ? trim($post['quantity'])
        : '';

    $rawUnitPrice = isset($post['unit_price']) && is_string($post['unit_price'])
        ? trim($post['unit_price'])
        : '';

    $errors = [];

    $strLength = static function (string $value): int {
        return function_exists('mb_strlen')
            ? mb_strlen($value, 'UTF-8')
            : strlen($value);
    };

    // Item name
    if ($itemName === '') {
        $errors[] = 'Item name is required.';
    } elseif ($strLength($itemName) > 150) {
        $errors[] = 'Item name must not exceed 150 characters.';
    }

    // Category
    if ($category === '') {
        $errors[] = 'Please select a category.';
    } elseif (!in_array($category, $allowedCategories, true)) {
        $errors[] = 'Please select a valid category.';
    }

    // Description (optional)
    if ($strLength($description) > 2000) {
        $errors[] = 'Description must not exceed 2000 characters.';
    }

    // Quantity (non-negative whole number)
    $quantity = 0;
    if ($rawQuantity === '') {
        $errors[] = 'Stock quantity is required.';
    } elseif (preg_match('/^\d+$/', $rawQuantity) !== 1) {
        $errors[] = 'Stock quantity must be a whole number of 0 or more.';
    } elseif ((float) $rawQuantity > 2147483647) {
        $errors[] = 'Stock quantity is too large.';
    } else {
        $quantity = (int) $rawQuantity;
    }

    // Unit price (non-negative decimal with up to 2 decimal places)
    $unitPrice = 0.0;
    if ($rawUnitPrice === '') {
        $errors[] = 'Unit price is required.';
    } elseif (preg_match('/^\d+(\.\d{1,2})?$/', $rawUnitPrice) !== 1) {
        $errors[] = 'Unit price must be a valid non-negative amount (up to 2 decimal places).';
    } elseif ((float) $rawUnitPrice > 99999999.99) {
        $errors[] = 'Unit price must not exceed 99,999,999.99.';
    } else {
        $unitPrice = (float) $rawUnitPrice;
    }

    return [
        'data' => [
            'item_name' => $itemName,
            'category' => $category,
            'description' => $description,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
        ],
        'values' => [
            'item_name' => $itemName,
            'category' => $category,
            'description' => $description,
            'quantity' => $rawQuantity,
            'unit_price' => $rawUnitPrice,
        ],
        'errors' => $errors,
    ];
}


/**
 * Validate and move an uploaded product image into uploads/.
 *
 * @return array{path: ?string, error: ?string}
 */
function handleImageUpload(array $file, string $projectRoot, bool $required = true): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return [
            'path' => null,
            'error' => $required ? 'Please upload a product image (JPG, PNG, or WEBP).' : null,
        ];
    }

    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        return [
            'path' => null,
            'error' => 'Image file is too large. Maximum allowed size is 2 MB.',
        ];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        return [
            'path' => null,
            'error' => 'Image upload failed. Please try again.',
        ];
    }

    $tmpName = $file['tmp_name'] ?? '';
    $originalName = $file['name'] ?? '';
    $fileSize = (int) ($file['size'] ?? 0);

    if (!is_string($tmpName) || !is_uploaded_file($tmpName)) {
        return [
            'path' => null,
            'error' => 'Invalid file upload detected.',
        ];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if ($fileSize <= 0 || $fileSize > $maxBytes) {
        return [
            'path' => null,
            'error' => 'Image file must be larger than 0 bytes and no larger than 2 MB.',
        ];
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $extension = strtolower(pathinfo((string) $originalName, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        return [
            'path' => null,
            'error' => 'Only JPG, JPEG, PNG, and WEBP images are allowed.',
        ];
    }

    // Verify real image content (works on both XAMPP and InfinityFree).
    $imageInfo = @getimagesize($tmpName);

    $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if ($imageInfo === false || !isset($mimeToExt[$imageInfo['mime'] ?? ''])) {
        return [
            'path' => null,
            'error' => 'The uploaded file is not a valid JPG, PNG, or WEBP image.',
        ];
    }

    $uploadDir = $projectRoot . '/uploads';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return [
            'path' => null,
            'error' => 'Could not create the uploads folder on the server.',
        ];
    }

    $safeExtension = $mimeToExt[$imageInfo['mime']];
    $newFileName = 'item_' . bin2hex(random_bytes(8)) . '.' . $safeExtension;
    $destination = $uploadDir . '/' . $newFileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        return [
            'path' => null,
            'error' => 'Failed to save the uploaded image. Please check folder permissions.',
        ];
    }

    return [
        'path' => 'uploads/' . $newFileName,
        'error' => null,
    ];
}


/**
 * Safely delete an uploaded image strictly inside uploads/.
 */
function deleteUploadedImage(?string $imagePath, string $projectRoot): void
{
    if ($imagePath === null) {
        return;
    }

    $normalized = str_replace('\\', '/', trim($imagePath));

    if ($normalized === '' || strpos($normalized, 'uploads/') !== 0 || strpos($normalized, '..') !== false) {
        return;
    }

    $fileName = basename($normalized);

    if ($fileName === '' || $fileName === '.' || $fileName === '..') {
        return;
    }

    $realUploadDir = realpath($projectRoot . '/uploads');
    $realFilePath = realpath($projectRoot . '/uploads/' . $fileName);

    if ($realUploadDir === false || $realFilePath === false || !is_file($realFilePath)) {
        return;
    }

    $normDir = strtolower(str_replace('\\', '/', $realUploadDir));
    $normFileDir = strtolower(str_replace('\\', '/', dirname($realFilePath)));

    if ($normFileDir === $normDir) {
        @unlink($realFilePath);
    }
}