<?php
session_start();
$dbPath = dirname(__DIR__) . '/db_connect.php';
if (file_exists($dbPath)) {
    require_once $dbPath;
} else {
    $conn = mysqli_connect('localhost', 'root', '', 'software_engg');
}
require_once dirname(__DIR__) . '/includes/category_helper.php';

if (!isset($_SESSION['cust_id'])) {
    header('Location: customer_login.php');
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$categories = sp_get_categories($conn);
$selected = $type !== '' ? sp_find_category_by_slug($conn, $type) : null;
$selectedTitle = $selected['title'] ?? $selected['name'] ?? 'All Products';

$where = '';
if ($type !== '') {
    $safe = mysqli_real_escape_string($conn, $type);
    $where = "WHERE p.category = '$safe'";
}
$sql = "
    SELECT p.id, p.med_name, p.company, p.med_qty_type, p.med_type, p.price, p.category, p.image_name, p.med_qty, p.pharmacy_id,
           ph.p_name AS pharmacy_name, ph.p_city AS pharmacy_city
    FROM products p
    LEFT JOIN pharmacy ph ON ph.p_id = p.pharmacy_id
    $where
    ORDER BY p.med_name ASC
";
$result = mysqli_query($conn, $sql);
$products = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
}

$cartCount = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartCount += (int)($item['item_quantity'] ?? 0);
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products | Smart Pharmacy</title>
<link rel="stylesheet" href="../css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
:root{--primary:#2563eb;--dark:#0f172a;--muted:#64748b;--bg:#f5f8ff;--card:#fff;--border:#e2e8f0;--shadow:0 18px 45px rgba(15,23,42,.08);--radius:24px}
*{box-sizing:border-box}
body{margin:0;background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);font-family:Arial,Helvetica,sans-serif;color:var(--dark)}
.site-shell{max-width:1440px;margin:0 auto;padding:0 20px}
.topbar{position:sticky;top:0;z-index:1100;background:rgba(255,255,255,.96);backdrop-filter:blur(14px);border-bottom:1px solid rgba(148,163,184,.16);box-shadow:0 12px 30px rgba(15,23,42,.05)}
.nav-wrap{display:flex;align-items:center;justify-content:space-between;gap:18px;min-height:80px}
.brand{display:flex;align-items:center;gap:12px;font-weight:800;color:var(--dark);text-decoration:none;min-width:210px}
.brand:hover{text-decoration:none;color:var(--dark)}
.brand img{width:44px;height:44px;border-radius:14px;padding:6px;background:#eff6ff}
.brand small{display:block;font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:700}
.navbar-toggler{border:none;box-shadow:none!important;padding:8px 10px;border-radius:12px;background:#eef4ff}
.nav-core{display:flex;align-items:center;justify-content:space-between;gap:16px;width:100%}
.main-nav{display:flex;align-items:center;justify-content:center;gap:4px;list-style:none;padding:0;margin:0;flex:1 1 auto}
.nav-link-custom,.action-link{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:14px;color:#334155;font-weight:700;text-decoration:none;white-space:nowrap;transition:.2s ease}
.nav-link-custom:hover,.nav-link-custom.active,.action-link:hover{background:#eff6ff;color:var(--primary);text-decoration:none}
.nav-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
.badge-counter{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;border-radius:999px;background:var(--primary);color:#fff;font-size:11px;font-weight:800}
.hero-lite{margin-top:28px;background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#60a5fa 100%);color:#fff;border-radius:30px;padding:36px;box-shadow:0 25px 60px rgba(29,78,216,.18)}
.hero-lite h1{font-size:clamp(30px,4vw,44px);font-weight:800;margin-bottom:12px}
.hero-lite p{color:rgba(255,255,255,.88);margin-bottom:0}
.search-inline .form-control{height:54px;border:none;border-radius:15px 0 0 15px;box-shadow:none}
.search-inline .btn{height:54px;border:none;border-radius:0 15px 15px 0;padding:0 22px;font-weight:700}
.chips-wrap{display:flex;flex-wrap:wrap;gap:10px;margin-top:28px;margin-bottom:28px}
.category-chip{display:inline-flex;align-items:center;padding:11px 16px;border-radius:999px;background:#fff;border:1px solid var(--border);color:#334155;font-weight:700;text-decoration:none;transition:.2s ease}
.category-chip.active,.category-chip:hover{background:#eff6ff;color:var(--primary);text-decoration:none;transform:translateY(-1px)}
.filter-card,.product-card,.stat-card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow)}
.stat-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:-24px;position:relative;z-index:2;margin-bottom:28px}
.stat-card{padding:20px}
.stat-label{font-size:13px;color:var(--muted);font-weight:700;text-transform:uppercase;letter-spacing:.6px}
.stat-value{font-size:30px;font-weight:800;margin-top:8px}
.filter-card{padding:22px;position:sticky;top:96px;overflow:hidden}
.filter-card img{width:100%;height:180px;object-fit:cover;border-radius:18px;margin:14px 0 16px}
.products-grid .col-xl-4,.products-grid .col-md-6{display:flex}
.product-card{position:relative;overflow:hidden;height:100%;transition:transform .2s ease, box-shadow .2s ease}
.product-card:hover{transform:translateY(-6px);box-shadow:0 22px 48px rgba(15,23,42,.12)}
.product-image-wrap{position:relative}
.product-card img{width:100%;height:235px;object-fit:contain;background:#f8fafc;padding:14px}
.stock-pill,.cart-pill{position:absolute;top:14px;padding:8px 12px;border-radius:999px;font-size:12px;font-weight:800;box-shadow:0 8px 20px rgba(15,23,42,.1)}
.stock-pill{right:14px;background:rgba(255,255,255,.94);color:#0f172a}
.cart-pill{left:14px;background:#dcfce7;color:#166534}
.product-card .body{padding:20px;display:flex;flex-direction:column;height:calc(100% - 235px)}
.product-card h5{font-size:20px;font-weight:800;line-height:1.3;min-height:52px;margin-bottom:10px}
.product-meta{color:var(--muted);font-size:14px;min-height:42px}
.store-meta{font-size:13px;color:var(--muted);margin-bottom:12px;line-height:1.6}
.product-bottom{margin-top:auto}
.price{font-size:26px;font-weight:800;color:var(--dark)}
.category-tag{display:inline-flex;align-items:center;padding:8px 11px;border-radius:999px;background:#eff6ff;color:var(--primary);font-size:12px;font-weight:800}
.btn-main{background:linear-gradient(135deg,var(--primary) 0%,#1e40af 100%);color:#fff;border:none;border-radius:16px;padding:13px 18px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;text-decoration:none}
.btn-main:hover{color:#fff;text-decoration:none;opacity:.96}
.btn-soft{background:#eff6ff;color:var(--primary);border:none;border-radius:16px;padding:13px 16px;font-weight:800;text-decoration:none}
.btn-soft:hover{text-decoration:none;color:var(--primary);background:#dbeafe}
.empty-box{padding:40px;border-radius:22px;background:#fff;border:1px dashed #cbd5e1;text-align:center}
@media(max-width:1399px){.site-shell{max-width:100%;padding:0 16px}.nav-link-custom,.action-link{font-size:14px;padding:10px 10px}}
@media(max-width:1199px){.action-link .label-text{display:none}.nav-link-custom{font-size:13px;padding:10px 8px}.stat-grid{grid-template-columns:1fr 1fr}}
@media(max-width:991px){.navbar-collapse{padding:16px 0 8px}.nav-core,.main-nav,.nav-actions{display:flex;flex-direction:column;align-items:stretch;width:100%}.nav-link-custom,.action-link{width:100%;justify-content:flex-start}.action-link .label-text{display:inline}.stat-grid{grid-template-columns:1fr}.filter-card{position:static;margin-bottom:20px}.hero-lite{padding:28px}}
</style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="site-shell nav-wrap">
        <a class="brand" href="dashboard.php">
            <img src="../images/logo.png" alt="logo">
            <div>
                <div>Smart Pharmacy</div>
                <small>Customer Area</small>
            </div>
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navMain"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navMain">
            <div class="nav-core">
                <ul class="main-nav">
                    <li><a class="nav-link-custom" href="dashboard.php">Home</a></li>
                    <li><a class="nav-link-custom active" href="products.php">Products</a></li>
                    <li><a class="nav-link-custom" href="find_pharmacies.php">Find Pharmacy</a></li>
                    <li><a class="nav-link-custom" href="substitute_search.php">Substitutes</a></li>
                    <li><a class="nav-link-custom" href="disease_predictor.php">Predictor</a></li>
                </ul>
                <div class="nav-actions">
                    <a class="action-link" href="cart.php"><i class="fa fa-shopping-cart"></i><span class="label-text">Cart</span><span class="badge-counter"><?php echo $cartCount; ?></span></a>
                    <a class="action-link" href="profile.php"><i class="fa fa-user-circle-o"></i><span class="label-text">Profile</span></a>
                </div>
            </div>
        </div>
    </div>
</nav>

<div class="site-shell pb-5">
    <div class="hero-lite">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1><?php echo h($selectedTitle); ?></h1>
                <p>Browse available medicines, compare categories, open product details, and view the pharmacy that provides each item.</p>
            </div>
            <div class="col-lg-4 mt-3 mt-lg-0">
                <form class="search-inline" action="search_products.php" method="get">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search medicines...">
                        <div class="input-group-append">
                            <button class="btn btn-light" type="submit">Search</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-label">Products</div>
            <div class="stat-value"><?php echo count($products); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Categories</div>
            <div class="stat-value"><?php echo count($categories); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Items In Cart</div>
            <div class="stat-value"><?php echo $cartCount; ?></div>
        </div>
    </div>

    <div class="chips-wrap">
        <a class="category-chip <?php echo $type === '' ? 'active' : ''; ?>" href="products.php">All Products</a>
        <?php foreach($categories as $category): $title = $category['title'] ?? $category['name']; ?>
            <a class="category-chip <?php echo $type === ($category['slug'] ?? '') ? 'active' : ''; ?>" href="products.php?type=<?php echo urlencode($category['slug']); ?>"><?php echo h($title); ?></a>
        <?php endforeach; ?>
    </div>

    <div class="row">
        <div class="col-lg-3">
            <div class="filter-card">
                <h5 style="font-weight:800;">Category Preview</h5>
                <?php if($selected): ?>
                    <img src="<?php echo h(sp_image_url($selected['image_path'] ?? 'logo.png')); ?>" alt="category preview">
                    <p class="text-muted mb-3"><?php echo h($selected['description'] ?? 'Browse products and featured items in this category.'); ?></p>
                    <a href="products.php" class="btn-soft d-block text-center">Clear Filter</a>
                <?php else: ?>
                    <p class="text-muted mb-3">Choose a category above to narrow the product list, then open any item to view its full details and pharmacy source.</p>
                    <a href="dashboard.php#categories" class="btn-soft d-block text-center">Browse Home Categories</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="row products-grid">
                <?php if(!empty($products)): foreach($products as $product):
                    $productId = (string)$product['id'];
                    $inCartQty = isset($_SESSION['cart'][$productId]) ? (int)($_SESSION['cart'][$productId]['item_quantity'] ?? 0) : 0;
                ?>
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="product-card w-100">
                        <div class="product-image-wrap">
                            <img src="<?php echo h(sp_product_image_url($product['image_name'])); ?>" alt="<?php echo h($product['med_name']); ?>">
                            <span class="stock-pill"><?php echo (int)$product['med_qty']; ?> in stock</span>
                            <?php if($inCartQty > 0): ?>
                                <span class="cart-pill">In cart: <?php echo $inCartQty; ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="body">
                            <h5><?php echo h($product['med_name']); ?></h5>
                            <div class="product-meta mb-2"><?php echo h($product['company']); ?><?php if(!empty($product['med_qty_type'])) echo ' • ' . h($product['med_qty_type']); ?></div>
                            <div class="store-meta">
                                <i class="fa fa-plus-square-o"></i>
                                <?php echo h($product['pharmacy_name'] ?: 'Unknown Pharmacy'); ?>
                                <?php if (!empty($product['pharmacy_city'])) echo ' • ' . h($product['pharmacy_city']); ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="price">EGP <?php echo number_format((float)$product['price'],2); ?></span>
                                <span class="category-tag"><?php echo h(sp_category_title($conn, $product['category'])); ?></span>
                            </div>
                            <div class="product-bottom pt-2">
                                <div class="d-flex flex-column">
                                    <a href="product_details.php?id=<?php echo urlencode($product['id']); ?>&from=products" class="btn-main mb-2">
                                        <i class="fa fa-eye mr-2"></i>View Details
                                    </a>
                                    <?php if (!empty($product['pharmacy_id'])): ?>
                                        <a href="pharmacy_store.php?pid=<?php echo urlencode($product['pharmacy_id']); ?>" class="btn-soft text-center mb-2">Open Pharmacy Store</a>
                                    <?php endif; ?>
                                    <a href="cart.php?action=add&id=<?php echo urlencode($product['id']); ?>" class="btn-soft text-center">
                                        <?php echo $inCartQty > 0 ? 'Add Another to Cart' : 'Add to Cart'; ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; else: ?>
                <div class="col-12">
                    <div class="empty-box">
                        <h4 class="mb-2">No products found</h4>
                        <p class="text-muted mb-0">There are no products in this category yet.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>