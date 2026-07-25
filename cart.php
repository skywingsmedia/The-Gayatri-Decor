<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Handle cart updates
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
        case 'add':
            // Verify stock limit
            $check_stock = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $check_stock->execute([$product_id]);
            $stock = $check_stock->fetchColumn();
            if ($stock > 0) {
                add_to_cart($product_id, $qty);
                $_SESSION['success_msg'] = "Product added to cart successfully!";
            } else {
                $_SESSION['error_msg'] = "Sorry, this product is currently out of stock.";
            }
            break;
        case 'update':
            // Verify stock limit
            $check_stock = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $check_stock->execute([$product_id]);
            $stock = $check_stock->fetchColumn();
            if ($qty > $stock) {
                $qty = $stock;
                $_SESSION['error_msg'] = "Maximum available stock reached for this product.";
            }
            update_cart($product_id, $qty);
            $_SESSION['success_msg'] = "Cart updated successfully!";
            break;
        case 'remove':
            remove_from_cart($product_id);
            $_SESSION['success_msg'] = "Product removed from cart.";
            break;
        case 'clear':
            clear_cart();
            $_SESSION['success_msg'] = "Cart cleared.";
            break;
    }
    
    // Redirect to prevent form resubmission (safe to do here as no output has started)
    header("Location: cart.php");
    exit;
}

// Load navigation header after POST redirect logic
require_once __DIR__ . '/includes/header.php';

$cart_items = get_cart_details($pdo);
$cart_total = get_cart_total($pdo);

// Shipping calculation (free shipping over ₹1999, otherwise ₹150)
$shipping = 0;
if ($cart_total > 0 && $cart_total < 1999) {
    $shipping = 150.00;
}
$grand_total = $cart_total + $shipping;
?>

<!-- Breadcrumbs -->
<div class="breadcrumb-section">
    <div class="container">
        <h1 class="font-serif fs-3">Shopping Cart</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
                <li class="breadcrumb-item active" aria-current="page">Cart</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-5">
    <!-- Success/Error alerts -->
    <?php if (isset($_SESSION['success_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius:0;">
            <?= $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_msg'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius:0;">
            <?= $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="text-center py-5 shadow-sm" style="background-color: var(--white); border: 1px solid rgba(15, 23, 42, 0.08);">
            <i class="bi bi-cart-x fs-1 text-muted mb-3 d-block"></i>
            <h3 class="font-serif">Your Cart is Empty</h3>
            <p class="text-muted">You haven't added any products to your shopping cart yet.</p>
            <a href="shop.php" class="btn btn-gold mt-3">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Items Table -->
            <div class="col-lg-8">
                <div class="table-responsive bg-white shadow-sm p-3 border" data-lenis-prevent>
                    <table class="table cart-table align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 100px;">Product</th>
                                <th scope="col">Details</th>
                                <th scope="col">Price</th>
                                <th scope="col" style="width: 120px;">Qty</th>
                                <th scope="col">Total</th>
                                <th scope="col">Remove</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <img src="<?= BASE_URL ?>/<?= sanitize($item['image_url']) ?>" alt="<?= sanitize($item['name']) ?>" class="img-fluid" loading="lazy" decoding="async" width="80" height="80" style="max-height: 80px; object-fit: contain;">
                                    </td>
                                    <td>
                                        <h6 class="mb-1 fw-bold">
                                            <a href="product.php?slug=<?= sanitize($item['slug']) ?>" class="text-decoration-none text-dark hover-gold">
                                                <?= sanitize($item['name']) ?>
                                            </a>
                                        </h6>
                                        <span class="small text-muted d-block">Category: <?= sanitize($item['category_name']) ?></span>
                                    </td>
                                    <td><?= format_price($item['cart_price']) ?></td>
                                    <td>
                                        <form action="cart.php" method="POST" class="d-flex align-items-center">
                                            <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="number" name="qty" class="form-control text-center border-secondary form-control-sm" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>" style="width: 60px; border-radius:0;" onchange="this.form.submit()">
                                        </form>
                                    </td>
                                    <td><?= format_price($item['subtotal']) ?></td>
                                    <td>
                                        <form action="cart.php" method="POST" onsubmit="return confirm('Are you sure you want to remove this item?');">
                                            <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" style="border-radius:0;"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <a href="shop.php" class="btn btn-outline-gold"><i class="bi bi-arrow-left me-2"></i> Continue Shopping</a>
                        <form action="cart.php" method="POST" onsubmit="return confirm('Are you sure you want to clear your cart?');">
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-outline-danger" style="border-radius: 0;">Clear Cart</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Summary Sidebar -->
            <div class="col-lg-4">
                <div class="card p-4 shadow-sm" style="border-radius: 0; background: var(--white); border: 1px solid rgba(15,23,42,0.1);">
                    <h4 class="font-serif mb-4 pb-2 border-bottom">Order Summary</h4>
                    
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-bold"><?= format_price($cart_total) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Shipping</span>
                        <span class="fw-bold"><?= ($shipping == 0) ? 'FREE' : format_price($shipping) ?></span>
                    </div>
                    <?php if ($shipping > 0): ?>
                        <div class="alert alert-warning p-2 small mb-3" style="border-radius: 0;">
                            <i class="bi bi-info-circle me-1"></i> Add items worth <?= format_price(1999 - $cart_total) ?> more for FREE shipping!
                        </div>
                    <?php endif; ?>
                    <hr class="my-3">
                    <div class="d-flex justify-content-between mb-4">
                        <span class="fs-5 fw-bold">Total</span>
                        <span class="fs-5 fw-bold text-gold"><?= format_price($grand_total) ?></span>
                    </div>
                    
                    <a href="checkout.php" class="btn btn-gold w-100 py-3"><i class="bi bi-shield-lock me-2"></i> Proceed to Checkout</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
