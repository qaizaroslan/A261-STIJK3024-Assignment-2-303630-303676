<?php

/**
 * ============================================
 * ThreadLine Studio
 * Add New Inventory Item (Create)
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
// 2. INITIALISE VARIABLES
// ============================================

$categories = getInventoryCategories();
$csrfToken = generateCsrfToken();

$errors = [];
$values = [
    'item_name' => '',
    'category' => '',
    'description' => '',
    'quantity' => '',
    'unit_price' => '',
];


// ============================================
// 3. PROCESS CREATE FORM (POST)
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Handle oversized payload exceeding PHP post_max_size.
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
            $uploadResult = handleImageUpload($_FILES['image'] ?? [], __DIR__, true);

            if ($uploadResult['error'] !== null) {
                $errors[] = $uploadResult['error'];
            } else {
                $uploadedPath = $uploadResult['path'];

                try {
                    $pdo = getPDO();
                    $data = $validation['data'];

                    $stmt = $pdo->prepare(
                        "INSERT INTO inventory
                            (item_name, category, description, quantity, unit_price, image_path)
                         VALUES
                            (:item_name, :category, :description, :quantity, :unit_price, :image_path)"
                    );

                    $stmt->execute([
                        ':item_name' => $data['item_name'],
                        ':category' => $data['category'],
                        ':description' => $data['description'],
                        ':quantity' => $data['quantity'],
                        ':unit_price' => number_format($data['unit_price'], 2, '.', ''),
                        ':image_path' => $uploadedPath,
                    ]);

                    $_SESSION['flash_message'] = [
                        'type' => 'success',
                        'message' => 'Item "' . $data['item_name'] . '" has been added successfully.',
                    ];

                    header('Location: inventory.php');
                    exit;

                } catch (Throwable $e) {
                    // Remove uploaded file so no orphan file remains after a failed insert.
                    deleteUploadedImage($uploadedPath, __DIR__);

                    error_log('Inventory Create Error: ' . $e->getMessage());
                    $errors[] = 'Unable to save the item to the database. Please try again later.';
                }
            }
        }
    }
}


// ============================================
// 4. INCLUDE SHARED HEADER
// ============================================

require_once __DIR__ . '/includes/header.php';

?>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="page-title mb-1">Add New Item</h1>
                <p class="page-subtitle mb-0">Add a new clothing product and upload its photo.</p>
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

                <form method="POST" action="add_item.php" enctype="multipart/form-data">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <!-- ITEM NAME -->
                    <div class="mb-3">
                        <label for="item_name" class="form-label">Item Name <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control"
                            id="item_name"
                            name="item_name"
                            placeholder="e.g. Cream Linen Shirt"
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
                            placeholder="Enter fabric, fit, or styling notes..."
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
                                placeholder="0"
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
                                placeholder="0.00"
                                value="<?= htmlspecialchars($values['unit_price'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                    </div>

                    <!-- PRODUCT IMAGE -->
                    <div class="mb-4">
                        <label for="image" class="form-label">Product Image <span class="text-danger">*</span></label>
                        <input
                            type="file"
                            class="form-control"
                            id="image"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            required
                        >
                        <small class="text-muted">Allowed formats: JPG, JPEG, PNG, WEBP. Max file size: 2 MB.</small>
                    </div>

                    <!-- BUTTONS -->
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">Save Item</button>
                        <a href="inventory.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>