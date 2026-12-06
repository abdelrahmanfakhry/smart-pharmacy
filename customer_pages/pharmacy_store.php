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

$pharmacyId = trim($_GET['pid'] ?? '');
if ($pharmacyId === '') {
    header('Location: find_pharmacies.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$type = trim($_GET['type'] ?? '');

$pharmacySafe = mysqli_real_escape_string($conn, $pharmacyId);
$pharmacyRes = mysqli_query($conn, "SELECT p_id, p_name, p_email, p_address, p_city, p_zipcode, p_phno, latitude, longitude, maps_url FROM pharmacy WHERE p_id='$pharmacySafe' LIMIT 1");

if (!$pharmacyRes || mysqli_num_rows($pharmacyRes) === 0) {
    die('Pharmacy not found.');
}

$pharmacy = mysqli_fetch_assoc($pharmacyRes);

$where = ["pharmacy_id = '$pharmacySafe'"];

if ($type !== '') {
    $safeType = mysqli_real_escape_string($conn, $type);
    $where[] = "category = '$safeType'";
}

if ($search !== '') {
    $safeSearch = mysqli_real_escape_string($conn, $search);
    $where[] = "(med_name LIKE '%$safeSearch%' OR company LIKE '%$safeSearch%' OR category LIKE '%$safeSearch%')";
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$productSql = "SELECT id, med_name, company, med_qty_type, med_type, price, category, image_name, med_qty, description, chemicals
               FROM products
               $whereSql
               ORDER BY id DESC";
$productRes = mysqli_query($conn, $productSql);

$products = [];
if ($productRes) {
    while ($row = mysqli_fetch_assoc($productRes)) {
        $products[] = $row;
    }
}

$latestRes = mysqli_query($conn, "SELECT id, med_name, company, price, category, image_name, med_qty FROM products WHERE pharmacy_id='$pharmacySafe' ORDER BY id DESC LIMIT 6");
$latestProducts = [];
if ($latestRes) {
    while ($row = mysqli_fetch_assoc($latestRes)) {
        $latestProducts[] = $row;
    }
}

$categoryRes = mysqli_query($conn, "SELECT DISTINCT category FROM products WHERE pharmacy_id='$pharmacySafe' AND category <> '' ORDER BY category ASC");
$pharmacyCategories = [];
if ($categoryRes) {
    while ($row = mysqli_fetch_assoc($categoryRes)) {
        $pharmacyCategories[] = $row['category'];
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
<title><?php echo h($pharmacy['p_name']); ?> | Smart Pharmacy</title>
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
.hero{margin-top:28px;background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#60a5fa 100%);color:#fff;border-radius:30px;padding:36px;box-shadow:0 25px 60px rgba(29,78,216,.18)}
.hero p{color:rgba(255,255,255,.9);margin-bottom:0}
.info-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:20px}
.info-box{background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.12);padding:16px;border-radius:18px}
.info-box .label{font-size:12px;text-transform:uppercase;letter-spacing:.6px;color:rgba(255,255,255,.74);font-weight:700}
.info-box .value{font-size:16px;font-weight:800;margin-top:8px;word-break:break-word}
.search-panel,.card-clean,.product-card{background:#fff;border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow)}
.search-panel{padding:22px;margin-top:-24px;position:relative;z-index:2}
.form-control{height:52px;border-radius:14px;border:1px solid #cbd5e1}
.chips-wrap{display:flex;flex-wrap:wrap;gap:10px;margin:28px 0}
.category-chip{display:inline-flex;align-items:center;padding:11px 16px;border-radius:999px;background:#fff;border:1px solid var(--border);color:#334155;font-weight:700;text-decoration:none;transition:.2s ease}
.category-chip.active,.category-chip:hover{background:#eff6ff;color:var(--primary);text-decoration:none}
.section-title{font-size:28px;font-weight:800;margin-bottom:8px}
.section-subtitle{color:var(--muted);margin-bottom:20px}
.card-clean{padding:22px}
.product-card{overflow:hidden;height:100%;transition:.2s ease}
.product-card:hover{transform:translateY(-5px);box-shadow:0 22px 48px rgba(15,23,42,.12)}
.product-card img{width:100%;height:220px;object-fit:contain;background:#f8fafc;padding:14px}
.product-card .body{padding:18px}
.product-card h5{font-size:19px;font-weight:800;min-height:48px}
.product-meta{color:var(--muted);font-size:14px;min-height:40px}
.stock-pill{display:inline-flex;padding:7px 11px;border-radius:999px;background:#eff6ff;color:var(--primary);font-size:12px;font-weight:800}
.price{font-size:24px;font-weight:800}
.category-tag{display:inline-flex;align-items:center;padding:8px 11px;border-radius:999px;background:#eff6ff;color:var(--primary);font-size:12px;font-weight:800}
.btn-main{background:linear-gradient(135deg,var(--primary) 0%,#1e40af 100%);color:#fff;border:none;border-radius:16px;padding:12px 18px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;text-decoration:none}
.btn-main:hover{color:#fff;text-decoration:none;opacity:.96}
.btn-soft{background:#eff6ff;color:var(--primary);border:none;border-radius:16px;padding:12px 16px;font-weight:800;text-decoration:none}
.btn-soft:hover{text-decoration:none;color:var(--primary);background:#dbeafe}
.empty-box{padding:40px;border-radius:22px;background:#fff;border:1px dashed #cbd5e1;text-align:center}
.hero-action-btn{min-width:180px}
.distance-chip{display:inline-flex;align-items:center;padding:9px 14px;border-radius:999px;font-size:13px;font-weight:800;margin-top:16px;margin-right:10px}
.distance-chip-warning{background:#fef3c7;color:#a16207}
.distance-chip-success{background:#dcfce7;color:#15803d}
@media(max-width:1199px){.info-grid{grid-template-columns:1fr 1fr}}
@media(max-width:991px){.navbar-collapse{padding:16px 0 8px}.nav-core,.main-nav,.nav-actions{display:flex;flex-direction:column;align-items:stretch;width:100%}.nav-link-custom,.action-link{width:100%;justify-content:flex-start}.hero{padding:28px}.info-grid{grid-template-columns:1fr}}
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
                    <li><a class="nav-link-custom active" href="find_pharmacies.php">Pharmacies</a></li>
                    <li><a class="nav-link-custom" href="products.php">Products</a></li>
                </ul>
                <div class="nav-actions">
                    <a class="action-link" href="cart.php"><i class="fa fa-shopping-cart"></i><span>Cart</span><span class="badge-counter"><?php echo $cartCount; ?></span></a>
                    <a class="action-link" href="profile.php"><i class="fa fa-user-circle-o"></i><span>Profile</span></a>
                </div>
            </div>
        </div>
    </div>
</nav>

<div class="site-shell pb-5">
    <div class="hero">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 style="font-size:42px;font-weight:800;"><?php echo h($pharmacy['p_name']); ?></h1>
                <p>Browse products from this pharmacy only, search inside its stock, and open full product details before ordering.</p>

                <div id="distanceBadgeWrap" style="display:none;">
                    <span id="nearestBadge" class="distance-chip distance-chip-success" style="display:none;">Nearest Pharmacy</span>
                    <span id="distanceBadge" class="distance-chip distance-chip-warning" style="display:none;"></span>
                </div>
            </div>

            <div class="col-lg-4 mt-3 mt-lg-0 text-lg-right">
                <a class="btn btn-light hero-action-btn mb-2" href="find_pharmacies.php">Back to Pharmacies</a>
                <?php if (!empty($pharmacy['maps_url'])): ?>
                    <a class="btn btn-outline-light hero-action-btn mb-2" target="_blank" href="<?php echo h($pharmacy['maps_url']); ?>">Directions</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-box">
                <div class="label">City</div>
                <div class="value"><?php echo h($pharmacy['p_city']); ?></div>
            </div>
            <div class="info-box">
                <div class="label">Phone</div>
                <div class="value"><?php echo h($pharmacy['p_phno']); ?></div>
            </div>
            <div class="info-box">
                <div class="label">Email</div>
                <div class="value"><?php echo h($pharmacy['p_email']); ?></div>
            </div>
            <div class="info-box">
                <div class="label">Address</div>
                <div class="value"><?php echo h($pharmacy['p_address']); ?></div>
            </div>
        </div>
    </div>

    <div class="search-panel">
        <form method="get">
            <input type="hidden" name="pid" value="<?php echo h($pharmacyId); ?>">
            <div class="row align-items-center">
                <div class="col-lg-8 mb-3 mb-lg-0">
                    <input class="form-control" type="text" name="search" placeholder="Search inside this pharmacy..." value="<?php echo h($search); ?>">
                </div>
                <div class="col-lg-2 mb-3 mb-lg-0">
                    <button class="btn-main w-100" type="submit"><i class="fa fa-search mr-2"></i>Search</button>
                </div>
                <div class="col-lg-2">
                    <a class="btn-soft w-100 text-center" href="pharmacy_store.php?pid=<?php echo urlencode($pharmacyId); ?>">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <div class="chips-wrap">
        <a class="category-chip <?php echo $type === '' ? 'active' : ''; ?>" href="pharmacy_store.php?pid=<?php echo urlencode($pharmacyId); ?>">All Products</a>
        <?php foreach ($pharmacyCategories as $cat): ?>
            <a class="category-chip <?php echo $type === $cat ? 'active' : ''; ?>" href="pharmacy_store.php?pid=<?php echo urlencode($pharmacyId); ?>&type=<?php echo urlencode($cat); ?>&search=<?php echo urlencode($search); ?>">
                <?php echo h(sp_category_title($conn, $cat)); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="card-clean mb-4">
        <h3 class="section-title">Pharmacy Products</h3>
        <p class="section-subtitle">Products available in this pharmacy based on your selected category and search.</p>

        <div class="row">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $product): 
                    $productId = (string)$product['id'];
                    $inCartQty = isset($_SESSION['cart'][$productId]) ? (int)($_SESSION['cart'][$productId]['item_quantity'] ?? 0) : 0;
                ?>
                    <div class="col-xl-4 col-md-6 mb-4">
                        <div class="product-card">
                            <img src="<?php echo htmlspecialchars(sp_product_image_url($product['image_name'])); ?>" alt="<?php echo h($product['med_name']); ?>">
                            <div class="body">
                                <span class="stock-pill mb-2"><?php echo (int)$product['med_qty']; ?> in stock</span>
                                <h5><?php echo h($product['med_name']); ?></h5>
                                <div class="product-meta mb-3">
                                    <?php echo h($product['company']); ?>
                                    <?php if (!empty($product['med_qty_type'])) echo ' • ' . h($product['med_qty_type']); ?>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="price">EGP <?php echo number_format((float)$product['price'],2); ?></span>
                                    <span class="category-tag"><?php echo h(sp_category_title($conn, $product['category'])); ?></span>
                                </div>

                                <div class="pt-2">
                                    <div class="d-flex flex-column">
                                        <a href="product_details.php?id=<?php echo urlencode($product['id']); ?>&from=pharmacy_store&return_pid=<?php echo urlencode($pharmacyId); ?>" class="btn-main mb-2">
   						 <i class="fa fa-eye mr-2"></i>View Details
					</a>
                                        <a href="cart.php?action=add&id=<?php echo urlencode($product['id']); ?>" class="btn-soft text-center">
                                            <?php echo $inCartQty > 0 ? 'Add Another to Cart' : 'Add to Cart'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-box">
                        <h4 class="mb-2">No products found</h4>
                        <p class="text-muted mb-0">No products matched this search or category in this pharmacy.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-clean mb-4">
        <h3 class="section-title">Latest Products</h3>
        <p class="section-subtitle">Recently added products from this pharmacy.</p>
        <div class="row">
            <?php if (!empty($latestProducts)): ?>
                <?php foreach ($latestProducts as $product): ?>
                    <div class="col-xl-4 col-md-6 mb-4">
                        <div class="product-card">
                            <img src="<?php echo htmlspecialchars(sp_product_image_url($product['image_name'])); ?>" alt="<?php echo h($product['med_name']); ?>">
                            <div class="body">
                                <span class="stock-pill mb-2"><?php echo (int)$product['med_qty']; ?> in stock</span>
                                <h5><?php echo h($product['med_name']); ?></h5>
                                <div class="product-meta mb-2"><?php echo h($product['company']); ?></div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="price">EGP <?php echo number_format((float)$product['price'], 2); ?></span>
                                    <span class="category-tag"><?php echo h(sp_category_title($conn, $product['category'])); ?></span>
                                </div>
                                <a href="product_details.php?id=<?php echo urlencode($product['id']); ?>" class="btn-main w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12"><div class="empty-box">No latest products found.</div></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function() {
    const pharmacyId = <?php echo json_encode((string)$pharmacy['p_id']); ?>;
    const raw = localStorage.getItem('smart_pharmacy_distances');

    if (!raw) return;

    try {
        const data = JSON.parse(raw);
        if (!data || !data[pharmacyId]) return;

        const item = data[pharmacyId];
        const wrap = document.getElementById('distanceBadgeWrap');
        const distanceBadge = document.getElementById('distanceBadge');
        const nearestBadge = document.getElementById('nearestBadge');

        if (!wrap || !distanceBadge || !nearestBadge) return;

        wrap.style.display = 'block';

        if (typeof item.distance === 'number') {
            distanceBadge.style.display = 'inline-flex';
            distanceBadge.textContent = item.distance.toFixed(2) + ' km away';
        }

        if (item.nearest) {
            nearestBadge.style.display = 'inline-flex';
        }
    } catch (e) {}
})();
</script>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>