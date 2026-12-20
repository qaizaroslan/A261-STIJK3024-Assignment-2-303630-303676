<?php

/**
 * ============================================
 * ThreadLine Studio
 * Delete Inventory Item (Confirmation + POST)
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
// 2. VALIDATE ITEM ID & FETCH ITEM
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
    error_log('Inventory Fetch Error (Delete): ' . $e->getMessage());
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
        'message' => 'The selected inventory item was not found or has already been deleted.',
    ];
    header('Location: inventory.php');
    exit;
}

$csrfToken = generateCsrfToken();
$error = '';


// ============================================
// 3. PROCESS CONFIRMED DELETE (POST)
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : null;

    if (!verifyCsrfToken($submittedCsrf)) {
        $error = 'Invalid form submission. Please refresh the page and try again.';
    } else {
        try {
            $deleteStmt = $pdo->prepare("DELETE FROM inventory WHERE id = :id LIMIT 1");
            $deleteStmt->execute([':id' => $itemId]);

            if ($deleteStmt->rowCount() === 1) {
                deleteUploadedImage($item['image_path'] ?? null, __DIR__);

                $_SESSION['flash_message'] = [
                    'type' => 'success',
                    'message' => 'Item "' . $item['item_name'] . '" has been deleted from inventory.',
                ];
            } else {
                $_SESSION['flash_message'] = [
                    'type' => 'warning',
                    'message' => 'The item could not be deleted because it no longer exists.',
                ];
            }

            header('Location: inventory.php');
            exit;

        } catch (Throwable $e) {
            error_log('Inventory Delete Error: ' . $e->getMessage());
            $error = 'Unable to delete the item right now. Please try again later.';
        }
    }
}

$itemName = (string) $item['item_name'];
$category = (string) $item['category'];
$quantity = (int) $item['quantity'];
$unitPrice = (float) $item['unit_price'];
$stockStatus = getStockStatus($quantity);
$stockValue = calculateItemStockValue($quantity, $unitPrice);
$imageUrl = resolveImageUrl($item['image_path'] ?? null, __DIR__);


// ============================================
// 4. INCLUDE SHARED HEADER
// ============================================

require_once __DIR__ . '/includes/header.php';

?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">

        <div class="card">
            <div class="card-body p-4">

                <h2 class="h4 fw-bold text-danger mb-2">Confirm Item Deletion</h2>
                <p class="text-muted mb-4">
                    Are you sure you want to delete this item from ThreadLine Studio?
                    This action cannot be undone.
                </p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-4" style="background:#faf7f5;border:1px solid var(--border);">
                    <?php if ($imageUrl !== null): ?>
                        <img
                            src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?>"
                            class="product-thumbnail"
                        >
                    <?php else: ?>
                        <div
                            class="d-inline-flex align-items-center justify-content-center text-muted flex-shrink-0"
                            style="width:70px;height:70px;background:#f7f1ef;border:1px solid var(--border);border-radius:10px;font-size:.75rem;text-align:center;"
                        >
                            No<br>Image
                        </div>
                    <?php endif; ?>

                    <div>
                        <div class="fw-bold"><?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-muted small mb-1">
                            ID #<?= $itemId ?> &bull; <?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="small mb-1">
                            Quantity: <strong><?= $quantity ?></strong> &bull;
                            Unit Price: <strong><?= htmlspecialchars(formatRM($unitPrice), ENT_QUOTES, 'UTF-8') ?></strong> &bull;
                            Value: <strong><?= htmlspecialchars(formatRM($stockValue), ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <span class="stock-badge <?= htmlspecialchars($stockStatus['class'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($stockStatus['label'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>

                <form method="POST" action="delete_item.php?id=<?= $itemId ?>" class="d-flex flex-wrap gap-2">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input type="hidden" name="id" value="<?= $itemId ?>">

                    <button type="submit" class="btn btn-danger">Yes, Delete Item</button>
                    <a href="inventory.php" class="btn btn-outline-secondary">Cancel</a>
                </form>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>