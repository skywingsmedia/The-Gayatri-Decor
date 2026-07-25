<?php
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    header("Location: shop.php");
    exit;
}

require_once __DIR__ . '/includes/header.php';


// Fetch main product details
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug, m.name as material_name 
                       FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       LEFT JOIN materials m ON p.material_id = m.id 
                       WHERE p.slug = ?");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    echo "<div class='container py-5 text-center'><h2>Product not found.</h2><a href='shop.php' class='btn btn-gold mt-3'>Back to Shop</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$product_id = $product['id'];

// Process review submission
$review_success = '';
$review_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!is_logged_in()) {
        $review_error = "You must be logged in to submit a review.";
    } else {
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 5;
        $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
        $user_id = get_user_id();
        
        if ($rating < 1 || $rating > 5) {
            $review_error = "Please select a valid rating between 1 and 5 stars.";
        } else {
            $insert_review = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
            try {
                $insert_review->execute([$product_id, $user_id, $rating, $comment]);
                $review_success = "Thank you! Your review has been published.";
            } catch (Exception $e) {
                $review_error = "You have already reviewed this product.";
            }
        }
    }
}

// Fetch reviews
$reviews_stmt = $pdo->prepare("SELECT r.*, u.name as user_name 
                               FROM reviews r 
                               LEFT JOIN users u ON r.user_id = u.id 
                               WHERE r.product_id = ? 
                               ORDER BY r.created_at DESC");
$reviews_stmt->execute([$product_id]);
$reviews = $reviews_stmt->fetchAll();

// Calculate average rating
$avg_rating = 0;
if (count($reviews) > 0) {
    $total_stars = 0;
    foreach ($reviews as $rev) {
        $total_stars += $rev['rating'];
    }
    $avg_rating = round($total_stars / count($reviews), 1);
}

// Fetch related products
$related_stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                               FROM products p 
                               LEFT JOIN categories c ON p.category_id = c.id 
                               WHERE p.category_id = ? AND p.id != ? 
                               LIMIT 4");
$related_stmt->execute([$product['category_id'], $product_id]);
$related_products = $related_stmt->fetchAll();
?>

<!-- Breadcrumbs -->
<div class="breadcrumb-section">
    <div class="container">
        <h1 class="font-serif fs-3"><?= sanitize($product['name']) ?></h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
                <li class="breadcrumb-item"><a href="shop.php?category=<?= $product['category_slug'] ?>"><?= sanitize($product['category_name']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= sanitize($product['name']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <!-- Gallery Column -->
        <div class="col-lg-6">
            <div class="product-detail-img p-2 bg-white mb-3 text-center">
                <img id="mainProductImage" src="<?= BASE_URL ?>/<?= sanitize($product['image_url']) ?>" alt="<?= sanitize($product['name']) ?>" class="img-fluid" width="540" height="500" style="max-height: 500px; object-fit: contain;">
            </div>
            
            <!-- Gallery Thumbnails -->
            <div class="row g-2">
                <div class="col-3">
                    <img class="img-thumbnail img-gallery-thumb" src="<?= BASE_URL ?>/<?= sanitize($product['image_url']) ?>" alt="thumbnail" width="120" height="120" loading="lazy" decoding="async" style="cursor: pointer;" onclick="document.getElementById('mainProductImage').src = this.src;">
                </div>
                <?php if (!empty($product['hover_image_url'])): ?>
                    <div class="col-3">
                        <img class="img-thumbnail img-gallery-thumb" src="<?= BASE_URL ?>/<?= sanitize($product['hover_image_url']) ?>" alt="thumbnail" width="120" height="120" loading="lazy" decoding="async" style="cursor: pointer;" onclick="document.getElementById('mainProductImage').src = this.src;">
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Info Column -->
        <div class="col-lg-6">
            <div class="ps-lg-3">
                <span class="text-uppercase text-muted small tracking-widest d-block mb-1">
                    <?= sanitize($product['category_name']) ?> <?= !empty($product['material_name']) ? ' - ' . sanitize($product['material_name']) : '' ?>
                </span>
                <h2 class="display-6 font-serif mb-2 text-dark"><?= sanitize($product['name']) ?></h2>
                
                <!-- Ratings summary -->
                <div class="d-flex align-items-center mb-3">
                    <div class="text-warning me-2">
                        <?php
                        $stars_count = round($avg_rating);
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $stars_count) {
                                echo '<i class="bi bi-star-fill"></i>';
                            } else {
                                echo '<i class="bi bi-star"></i>';
                            }
                        }
                        ?>
                    </div>
                    <span class="small text-muted">(<?= count($reviews) ?> reviews)</span>
                </div>
                
                <div class="detail-price mb-3">
                    <?php if (!empty($product['sale_price'])): ?>
                        <del><?= format_price($product['price']) ?></del>
                        <span><?= format_price($product['sale_price']) ?></span>
                    <?php else: ?>
                        <span><?= format_price($product['price']) ?></span>
                    <?php endif; ?>
                </div>
                
                <p class="text-muted mb-4"><?= nl2br(sanitize($product['description'])) ?></p>
                
                <!-- Stock Status -->
                <div class="mb-4">
                    <span class="fw-bold">Availability: </span>
                    <?php if ($product['stock'] > 0): ?>
                        <span class="text-success"><i class="bi bi-check-circle-fill"></i> In Stock (<?= $product['stock'] ?> units left)</span>
                    <?php else: ?>
                        <span class="text-danger"><i class="bi bi-x-circle-fill"></i> Out of Stock</span>
                    <?php endif; ?>
                </div>
                
                <!-- Cart Form -->
                <?php if ($product['stock'] > 0): ?>
                    <form action="cart.php" method="POST" class="row g-2 align-items-center mb-3">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <input type="hidden" name="action" value="add">
                        <div class="col-auto">
                            <label for="quantity" class="visually-hidden">Quantity</label>
                            <input type="number" name="qty" id="quantity" class="form-control text-center border-secondary" value="1" min="1" max="<?= $product['stock'] ?>" style="width: 80px; border-radius:0;">
                        </div>
                        <div class="col">
                            <button type="submit" class="btn btn-gold w-100"><i class="bi bi-cart-plus me-2"></i> Add to Cart</button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- WhatsApp Customization / Inquiry Button -->
                <div class="mb-4">
                    <a href="https://wa.me/919227147646?text=Hello%20The%20Gayatri%20Decors%2C%20I%20am%20interested%20in%20'<?= urlencode($product['name']) ?>'%20and%20want%20more%20details." 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       class="btn btn-outline-success w-100 py-2 d-flex align-items-center justify-content-center gap-2" 
                       style="border-radius: 0; font-weight: 600;">
                        <i class="bi bi-whatsapp fs-5 text-success"></i>
                        <span>Inquire / Customize on WhatsApp (+91 9227147646)</span>
                    </a>
                </div>
                
                <!-- Extra Product Info Accordion -->
                <div class="accordion accordion-flush border-top border-bottom" id="productSpecs">
                    <div class="accordion-item bg-transparent">
                        <h2 class="accordion-header" id="specsHeading">
                            <button class="accordion-button collapsed bg-transparent text-dark fw-bold px-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#specsCollapse" aria-expanded="false" aria-controls="specsCollapse">
                                Features & Specifications
                            </button>
                        </h2>
                        <div id="specsCollapse" class="accordion-collapse collapse" aria-labelledby="specsHeading" data-bs-parent="#productSpecs">
                            <div class="accordion-body px-0 small text-muted" data-lenis-prevent>
                                <ul>
                                    <li>Material: Premium MDF Wood / Grade A Metal / Glossy Acrylic (Based on selection)</li>
                                    <li>Precision laser-cut detailing for crisp, modern edges</li>
                                    <li>Easy mounting system (hooks provided)</li>
                                    <li>For Clocks: Silent high-torque sweep movement mechanism (No ticking sound)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Reviews Section -->
    <div class="row mt-5 pt-4 border-top">
        <div class="col-lg-6">
            <h3 class="font-serif mb-4">Customer Reviews (<?= count($reviews) ?>)</h3>
            
            <?php if (empty($reviews)): ?>
                <p class="text-muted">No reviews yet for this product. Be the first to share your thoughts!</p>
            <?php else: ?>
                <div class="review-list">
                    <?php foreach ($reviews as $rev): ?>
                        <div class="card p-3 mb-3" style="border-radius: 0; background: var(--white); border: 1px solid rgba(15, 23, 42, 0.08);">
                            <div class="d-flex justify-content-between mb-2">
                                <h6 class="mb-0 fw-bold"><?= sanitize($rev['user_name']) ?></h6>
                                <span class="small text-muted"><?= date('F d, Y', strtotime($rev['created_at'])) ?></span>
                            </div>
                            <div class="text-warning mb-2 small">
                                <?php
                                for ($i = 1; $i <= 5; $i++) {
                                    echo ($i <= $rev['rating']) ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                }
                                ?>
                            </div>
                            <p class="mb-0 text-muted small"><?= nl2br(sanitize($rev['comment'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="col-lg-6">
            <div class="card p-4" style="border-radius: 0; border: 1px solid rgba(15,23,42,0.1); background-color: var(--white);">
                <h4 class="font-serif mb-3">Write a Review</h4>
                
                <?php if ($review_success): ?>
                    <div class="alert alert-success"><?= $review_success ?></div>
                <?php endif; ?>
                <?php if ($review_error): ?>
                    <div class="alert alert-danger"><?= $review_error ?></div>
                <?php endif; ?>
                
                <?php if (is_logged_in()): ?>
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label d-block fw-semibold">Your Rating</label>
                            <div class="rating-select fs-4 d-flex gap-2">
                                <i class="bi bi-star-fill text-warning" data-rating="1" style="cursor:pointer;"></i>
                                <i class="bi bi-star-fill text-warning" data-rating="2" style="cursor:pointer;"></i>
                                <i class="bi bi-star-fill text-warning" data-rating="3" style="cursor:pointer;"></i>
                                <i class="bi bi-star-fill text-warning" data-rating="4" style="cursor:pointer;"></i>
                                <i class="bi bi-star-fill text-warning" data-rating="5" style="cursor:pointer;"></i>
                            </div>
                            <input type="hidden" name="rating" id="rating-input" value="5">
                        </div>
                        <div class="mb-3">
                            <label for="reviewComment" class="form-label fw-semibold">Your Comment</label>
                            <textarea class="form-control border-secondary" id="reviewComment" name="comment" rows="4" style="border-radius:0;" required></textarea>
                        </div>
                        <button type="submit" name="submit_review" class="btn btn-gold w-100">Submit Review</button>
                    </form>
                <?php else: ?>
                    <p class="text-muted">You must be logged in to submit a review.</p>
                    <a href="login.php" class="btn btn-outline-gold w-100">Login to Review</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
        <div class="mt-5 pt-5 border-top">
            <div class="text-center mb-5">
                <h3 class="font-serif">You May Also Like</h3>
                <div style="width: 40px; height: 3px; background-color: var(--primary-gold); margin: 10px auto;"></div>
            </div>
            <div class="row">
                <?php foreach ($related_products as $rel): ?>
                    <div class="col-lg-3 col-md-6">
                        <div class="card product-card">
                            <div class="img-container">
                                <img src="<?= BASE_URL ?>/<?= sanitize($rel['image_url']) ?>" alt="<?= sanitize($rel['name']) ?>" class="img-main" loading="lazy" decoding="async" width="280" height="280">
                                <?php if (!empty($rel['hover_image_url'])): ?>
                                    <img src="<?= BASE_URL ?>/<?= sanitize($rel['hover_image_url']) ?>" alt="<?= sanitize($rel['name']) ?>" class="img-hover" loading="lazy" decoding="async" width="280" height="280">
                                <?php endif; ?>
                                <div class="product-actions">
                                    <a href="<?= BASE_URL ?>/product.php?slug=<?= sanitize($rel['slug']) ?>" class="btn btn-gold btn-sm"><i class="bi bi-eye"></i> View</a>
                                </div>
                            </div>
                            <div class="product-info">
                                <span class="product-cat"><?= sanitize($rel['category_name']) ?></span>
                                <h4 class="product-title">
                                    <a href="<?= BASE_URL ?>/product.php?slug=<?= sanitize($rel['slug']) ?>"><?= sanitize($rel['name']) ?></a>
                                </h4>
                                <div class="product-price">
                                    <?php if (!empty($rel['sale_price'])): ?>
                                        <del><?= format_price($rel['price']) ?></del>
                                        <span><?= format_price($rel['sale_price']) ?></span>
                                    <?php else: ?>
                                        <span><?= format_price($rel['price']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
