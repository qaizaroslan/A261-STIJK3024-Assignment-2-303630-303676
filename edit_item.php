<?php

/**
 * ============================================
 * ThreadLine Studio
 * Edit Inventory Item (Update)
 * ============================================
 */

declare(strict_types=1);


// ============================================
// 1. CHECK AUTHENTICATION & DEPENDENCIES
// ============================================

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/inventory_functions.php';


// ============================================
// 2. VALIDATE ITEM ID & LOAD EXISTING RECORD
// ============================================

$rawId = $_POST['id'] ?? $_GET['id'] ?? '';

if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId <= 0) {
    $_SESSION['flash_message'] = [
        'type' => 'danger',
        'message' => 'Invalid inventory item ID.',
    ];
    header('Location: inventory.php');
    exit;
}

$itemId = (int) $rawId;
$item = null;

try {
    $pdo = getPDO();

    $stmt = $pdo->prepare(
        "SELECT id, item_name, category, description, quantity, unit_price, image_path
         FROM inventory
         WHERE id = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => $itemId]);
    $item = $stmt->fetch();

} catch (Throwable $e) {
    error_log('Inventory Fetch Error (Edit): ' . $e->getMessage());
    $_SESSION['flash_message'] = [
        'type' => 'danger',
        'message' => 'Unable to load the selected item. Please try again later.',
    ];
    header('Location: inventory.php');
    exit;
}

if (!$item) {
    $_SESSION['flash_message'] = [
        'type' => 'warning',
        'message' => 'The selected inventory item was not found.',
    ];
    header('Location: inventory.php');
    exit;
}


// ============================================
// 3. INITIALISE FORM VALUES & CATEGORIES
// ============================================

$categories = getInventoryCategories();
$existingCategory = (string) $item['category'];

if ($existingCategory !== '' && !in_array($existingCategory, $categories, true)) {
    $categories[] = $existingCategory;
}

$csrfToken = generateCsrfToken();
$oldImagePath = isset($item['image_path']) ? (string) $item['image_path'] : null;

$errors = [];
$values = [
    'item_name' => (string) $item['item_name'],
    'category' => $existingCategory,
    'description' => (string) ($item['description'] ?? ''),
    'quantity' => (string) ((int) $item['quantity']),
    'unit_price' => number_format((float) $item['unit_price'], 2, '.', ''),
];


// ============================================
// 4. PROCESS UPDATE FORM (POST)
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'The uploaded image is too large for the server limit. Please use an image under 2 MB.';
    } else {
        $submittedCsrf = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
            ? $_POST['csrf_token']
            : null;

        if (!verifyCsrfToken($submittedCsrf)) {
            $errors[] = 'Invalid form submission. Please refresh the page and try again.';
        }

        $validation = validateInventoryInput($_POST, $categories);
        $values = $validation['values'];
        $errors = array_merge($errors, $validation['errors']);

        if (empty($errors)) {
            $newImagePath = null;
            $uploadError = null;

            if (isset($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploadResult = handleImageUpload($_FILES['image'], __DIR__, false);
                $newImagePath = $uploadResult['path'];
                $uploadError = $uploadResult['error'];
            }

            if ($uploadError !== null) {
                $errors[] = $uploadError;
            } else {
                $imagePathToSave = $newImagePath ?? $oldImagePath;

                try {
                    $data = $validation['data'];

                    $updateStmt = $pdo->prepare(
                        "UPDATE inventory
                         SET item_name = :item_name,
                             category = :category,
                             description = :description,
                             quantity = :quantity,
                             unit_price = :unit_price,
                             image_path = :image_path
                         WHERE id = :id"
                    );

                    $updateStmt->execute([
                        ':item_name' => $data['item_name'],
                        ':category' => $data['category'],
                        ':description' => $data['description'],
                        ':quantity' => $data['quantity'],
                        ':unit_price' => number_format($data['unit_price'], 2, '.', ''),
                        ':image_path' => $imagePathToSave,
                        ':id' => $itemId,
                    ]);

                    // Delete the old image only after the database update succeeds.
                    if ($newImagePath !== null && $oldImagePath !== null && $oldImagePath !== $newImagePath) {
                        deleteUploadedImage($oldImagePath, __DIR__);
                    }

                    $_SESSION['flash_message'] = [
                        'type' => 'success',
                        'message' => 'Item "' . $data['item_name'] . '" has been updated successfully.',
                    ];

                    header('Location: inventory.php');
                    exit;

                } catch (Throwable $e) {
                    if ($newImagePath !== null) {
                        deleteUploadedImage($newImagePath, __DIR__);
                    }

                    error_log('Inventory Update Error: ' . $e->getMessage());
                    $errors[] = 'Unable to update the item right now. Please try again later.';
                }
            }
        }
    }
}

$currentImageUrl = resolveImageUrl($oldImagePath, __DIR__);


// ============================================
// 5. INCLUDE SHARED HEADER
// ============================================

require_once __DIR__ . '/includes/header.php';

?>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="page-title mb-1">Edit Item #<?= $itemId ?></h1>
                <p class="page-subtitle mb-0">Update product details or optionally replace its image.</p>
            </div>
            <a href="inventory.php" class="btn btn-outline-secondary">Back to Inventory</a>
        </div>

        <div class="card">
            <div class="card-body p-4">

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong>Please fix the following errors:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="edit_item.php?id=<?= $itemId ?>" enctype="multipart/form-data">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input type="hidden" name="id" value="<?= $itemId ?>">

                    <!-- ITEM NAME -->
                    <div class="mb-3">
                        <label for="item_name" class="form-label">Item Name <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="item_name"
                            name="item_name"
                            maxlength="150"
                            value="<?= htmlspecialchars($values['item_name'], ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>

                    <!-- CATEGORY -->
                    <div class="mb-3">
                        <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="">-- Select a category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option
                                    value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $values['category'] === $cat ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- DESCRIPTION -->
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea
                            class="form-control"
                            id="description"
                            name="description"
                            maxlength="2000"
                        ><?= htmlspecialchars($values['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <!-- QUANTITY & UNIT PRICE -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="quantity" class="form-label">Stock Quantity <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control"
                                id="quantity"
                                name="quantity"
                                min="0"
                                step="1"
                                value="<?= htmlspecialchars($values['quantity'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <small class="text-muted">0 = Out of stock &bull; 1&ndash;4 = Low stock &bull; 5+ = In stock</small>
                        </div>

                        <div class="col-md-6">
                            <label for="unit_price" class="form-label">Unit Price (RM) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control"
                                id="unit_price"
                                name="unit_price"
                                min="0"
                                step="0.01"
                                value="<?= htmlspecialchars($values['unit_price'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                    </div>

                    <!-- CURRENT IMAGE PREVIEW & REPLACEMENT -->
                    <div class="mb-4">
                        <label class="form-label d-block">Current Image</label>
                        <div class="mb-3">
                            <?php if ($currentImageUrl !== null): ?>
                                <img
                                    src="<?= htmlspecialchars($currentImageUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($values['item_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="product-thumbnail border"
                                    style="border-color: var(--border) !important;"
                                >
                            <?php else: ?>
                                <div class="text-muted small">
                                    No image file currently found for <code><?= htmlspecialchars($oldImagePath ?? 'none', ENT_QUOTES, 'UTF-8') ?></code>.
                                </div>
                            <?php endif; ?>
                        </div>

                        <label for="image" class="form-label">Replace Image (Optional)</label>
                        <input
                            type="file"
                            class="form-control"
                            id="image"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >
                        <small class="text-muted">
                            Leave blank to keep the current image. Allowed: JPG, JPEG, PNG, WEBP (max 2 MB).
                        </small>
                    </div>

                    <!-- BUTTONS -->
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">Update Item</button>
                        <a href="inventory.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>