<?php

/**
 * ============================================
 * ThreadLine Studio
 * Inventory Dashboard (Read & Search)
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
// 2. READ SEARCH QUERY (GET)
// ============================================

$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';

if (function_exists('mb_substr')) {
    $search = mb_substr($search, 0, 150, 'UTF-8');
} else {
    $search = substr($search, 0, 150);
}


// ============================================
// 3. FETCH INVENTORY RECORDS
// ============================================

$items = [];
$dbError = '';

try {
    $pdo = getPDO();

    if ($search !== '') {
        // Escape literal SQL wildcard characters inside the search term,
        // then wrap with % so partial matches (e.g. "shirt") work safely.
        $escapedSearch = addcslashes($search, '\\%_');
        $likeTerm = '%' . $escapedSearch . '%';

        $stmt = $pdo->prepare(
            "SELECT id, item_name, category, description, quantity, unit_price, image_path, created_at, updated_at
             FROM inventory
             WHERE item_name LIKE :search ESCAPE '\\\\'
             ORDER BY id DESC"
        );
        $stmt->execute([':search' => $likeTerm]);
    } else {
        $stmt = $pdo->query(
            "SELECT id, item_name, category, description, quantity, unit_price, image_path, created_at, updated_at
             FROM inventory
             ORDER BY id DESC"
        );
    }

    $items = $stmt->fetchAll();

} catch (Throwable $e) {
    error_log('Inventory Read Error: ' . $e->getMessage());
    $dbError = 'Unable to load inventory records right now. Please try again later.';
}


// ============================================
// 4. COMPUTE SUMMARY METRICS
// ============================================

$totalProducts = count($items);
$totalUnits = 0;
$totalStockValue = 0.0;
$lowStockCount = 0;
$outOfStockCount = 0;

foreach ($items as $item) {
    $qty = (int) $item['quantity'];
    $price = (float) $item['unit_price'];
    $status = getStockStatus($qty);

    $totalUnits += $qty;
    $totalStockValue += calculateItemStockValue($qty, $price);

    if ($status['label'] === 'Low stock') {
        $lowStockCount++;
    } elseif ($status['label'] === 'Out of stock') {
        $outOfStockCount++;
    }
}


// ============================================
// 5. INCLUDE SHARED HEADER
// ============================================

require_once __DIR__ . '/includes/header.php';

?>

<div class="container-fluid px-0">

    <!-- PAGE HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">Shop Inventory</h1>
            <p class="page-subtitle mb-0">
                Manage ThreadLine Studio clothing stock, monitor availability, and review stock value.
            </p>
        </div>
        <a href="add_item.php" class="btn btn-primary">
            + Add New Item
        </a>
    </div>

    <!-- DATABASE ERROR ALERT -->
    <?php if ($dbError !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <p class="text-muted small mb-1">Products Listed</p>
                    <h4 class="fw-bold mb-0"><?= $totalProducts ?></h4>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <p class="text-muted small mb-1">Total Units</p>
                    <h4 class="fw-bold mb-0"><?= $totalUnits ?></h4>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <p class="text-muted small mb-1">Stock Alerts</p>
                    <div class="d-flex flex-wrap gap-2 mt-1">
                        <span class="stock-badge stock-low"><?= $lowStockCount ?> Low</span>
                        <span class="stock-badge stock-out"><?= $outOfStockCount ?> Out</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <p class="text-muted small mb-1">Total Stock Value</p>
                    <h4 class="fw-bold mb-0"><?= htmlspecialchars(formatRM($totalStockValue), ENT_QUOTES, 'UTF-8') ?></h4>
                </div>
            </div>
        </div>
    </div>

    <!-- SEARCH FORM (GET) -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="inventory.php" class="row g-2 align-items-end">
                <div class="col-md-8 col-lg-7">
                    <label for="search" class="form-label mb-1">Search by Item Name</label>
                    <input
                        type="text"
                        class="form-control"
                        id="search"
                        name="search"
                        placeholder="e.g. T-Shirt, Jacket, Jeans..."
                        maxlength="150"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>
                <div class="col-md-4 col-lg-5 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="inventory.php" class="btn btn-outline-secondary">Clear</a>
                    <?php endif; ?>
                </div>
            </form>

            <p class="text-muted small mb-0 mt-3">
                <?php if ($search !== ''): ?>
                    Showing <strong><?= $totalProducts ?></strong> result(s) matching
                    &ldquo;<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>&rdquo;.
                <?php else: ?>
                    Showing all <strong><?= $totalProducts ?></strong> inventory item(s).
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- INVENTORY TABLE OR EMPTY STATE -->
    <?php if (empty($items) && $dbError === ''): ?>
        <div class="card">
            <div class="empty-state">
                <?php if ($search !== ''): ?>
                    <h5 class="fw-bold">No results found</h5>
                    <p class="mb-3">
                        No inventory items matched &ldquo;<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>&rdquo;.
                        Try a different keyword or clear the search.
                    </p>
                    <a href="inventory.php" class="btn btn-outline-secondary">Clear Search</a>
                <?php else: ?>
                    <h5 class="fw-bold">No inventory items yet</h5>
                    <p class="mb-3">Start by adding your first product to ThreadLine Studio.</p>
                    <a href="add_item.php" class="btn btn-primary">+ Add First Item</a>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif (!empty($items)): ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Unit Price</th>
                        <th>Stock Status</th>
                        <th class="text-end">Stock Value</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $id = (int) $item['id'];
                        $itemName = (string) $item['item_name'];
                        $category = (string) $item['category'];
                        $description = (string) ($item['description'] ?? '');
                        $quantity = (int) $item['quantity'];
                        $unitPrice = (float) $item['unit_price'];

                        $stockStatus = getStockStatus($quantity);
                        $stockValue = calculateItemStockValue($quantity, $unitPrice);
                        $imageUrl = resolveImageUrl($item['image_path'] ?? null, __DIR__);
                        ?>
                        <tr>
                            <td class="text-muted fw-semibold">#<?= $id ?></td>

                            <td>
                                <?php if ($imageUrl !== null): ?>
                                    <img
                                        src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                <?php else: ?>
                                    <div
                                        class="d-inline-flex align-items-center justify-content-center text-muted"
                                        style="width:58px;height:58px;background:#f7f1ef;border:1px solid var(--border);border-radius:10px;font-size:.68rem;text-align:center;line-height:1.15;"
                                    >
                                        No<br>Image
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td style="min-width:200px;">
                                <div class="fw-bold"><?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($description !== ''): ?>
                                    <div class="text-muted small">
                                        <?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td class="text-nowrap"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></td>

                            <td class="text-center fw-semibold"><?= $quantity ?></td>

                            <td class="text-end text-nowrap">
                                <?= htmlspecialchars(formatRM($unitPrice), ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td class="text-nowrap">
                                <span class="stock-badge <?= htmlspecialchars($stockStatus['class'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($stockStatus['label'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td class="text-end fw-semibold text-nowrap">
                                <?= htmlspecialchars(formatRM($stockValue), ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td class="text-end text-nowrap">
                                <a
                                    href="edit_item.php?id=<?= $id ?>"
                                    class="btn btn-sm btn-outline-secondary me-1"
                                >
                                    Edit
                                </a>
                                <a
                                    href="delete_item.php?id=<?= $id ?>"
                                    class="btn btn-sm btn-outline-danger"
                                >
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light fw-bold">
                        <td colspan="4" class="text-end">Displayed Totals:</td>
                        <td class="text-center"><?= $totalUnits ?></td>
                        <td></td>
                        <td></td>
                        <td class="text-end text-nowrap">
                            <?= htmlspecialchars(formatRM($totalStockValue), ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <p class="text-muted small mt-3 mb-0">
            <strong>Stock Status Rules:</strong>
            Out of stock = 0 units &bull; Low stock = 1&ndash;4 units &bull; In stock = 5+ units.
            <strong>Calculation:</strong> Stock Value = Quantity &times; Unit Price (RM).
        </p>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>