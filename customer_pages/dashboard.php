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

$customerEmail = $_SESSION['cust_id'];
$customerName = 'Customer';
$customerQuery = mysqli_query($conn, "SELECT c_fname FROM customer WHERE c_email='" . mysqli_real_escape_string($conn, $customerEmail) . "' LIMIT 1");
if ($customerQuery && mysqli_num_rows($customerQuery) > 0) {
    $customerRow = mysqli_fetch_assoc($customerQuery);
    if (!empty($customerRow['c_fname'])) {
        $customerName = $customerRow['c_fname'];
    }
}

$categories = sp_get_categories($conn);
$featuredProducts = [];
$productSql = "
    SELECT p.id, p.med_name, p.price, p.category, p.image_name, p.company, p.pharmacy_id,
           ph.p_name AS pharmacy_name
    FROM products p
    LEFT JOIN pharmacy ph ON ph.p_id = p.pharmacy_id
    ORDER BY p.price DESC, p.med_name ASC
    LIMIT 8
";
$productResult = mysqli_query($conn, $productSql);
if ($productResult) {
    while ($row = mysqli_fetch_assoc($productResult)) {
        $featuredProducts[] = $row;
    }
}

$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cartItem) {
        $cartCount += (int)($cartItem['item_quantity'] ?? 0);
    }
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
    <title>Home | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        :root{
            --primary:#2563eb;
            --primary-dark:#0f172a;
            --accent:#38bdf8;
            --bg:#f4f7fc;
            --card:#ffffff;
            --text:#0f172a;
            --muted:#64748b;
            --border:#e2e8f0;
            --shadow:0 18px 45px rgba(15,23,42,.08);
            --radius:24px;
        }
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);color:var(--text);font-family:Arial,Helvetica,sans-serif}
        .site-shell{max-width:1440px;margin:0 auto;padding:0 20px}
        .topbar{position:sticky;top:0;z-index:1100;background:rgba(255,255,255,.96);backdrop-filter:blur(16px);border-bottom:1px solid rgba(148,163,184,.16);box-shadow:0 12px 30px rgba(15,23,42,.05)}
        .nav-wrap{display:flex;align-items:center;justify-content:space-between;gap:20px;min-height:82px}
        .brand{display:flex;align-items:center;gap:12px;color:var(--primary-dark);text-decoration:none;min-width:220px;flex-shrink:0}
        .brand:hover{text-decoration:none;color:var(--primary-dark)}
        .brand img{width:46px;height:46px;border-radius:16px;background:#eef4ff;padding:6px;box-shadow:0 8px 18px rgba(37,99,235,.12)}
        .brand-title{line-height:1.04}
        .brand-title strong{display:block;font-size:18px;font-weight:800;letter-spacing:-.3px}
        .brand-title span{display:block;text-transform:uppercase;font-size:11px;letter-spacing:1px;color:var(--muted);font-weight:700;margin-top:4px}
        .navbar-toggler{border:none;box-shadow:none!important;padding:8px 10px;border-radius:12px;background:#eef4ff}
        .navbar-collapse{flex-grow:1}
        .nav-core{display:flex;align-items:center;justify-content:space-between;gap:16px;min-width:0;width:100%}
        .main-nav{display:flex;align-items:center;justify-content:center;gap:4px;flex:1 1 auto;min-width:0;list-style:none;padding:0;margin:0}
        .main-nav .nav-item{flex:0 1 auto}
        .nav-link-custom{display:inline-flex;align-items:center;justify-content:center;padding:11px 13px;border-radius:14px;color:#334155;font-weight:700;font-size:15px;white-space:nowrap;text-decoration:none;transition:.2s ease}
        .nav-link-custom:hover,.nav-link-custom.active{background:#eff6ff;color:var(--primary);text-decoration:none}
        .nav-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
        .action-link{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:14px;color:#334155;font-weight:700;text-decoration:none;white-space:nowrap;transition:.2s ease;position:relative}
        .action-link:hover{background:#eff6ff;color:var(--primary);text-decoration:none}
        .badge-counter{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;border-radius:999px;background:var(--primary);color:#fff;font-size:11px;font-weight:800}
        .logout-btn{padding:10px 18px;border-radius:14px;font-weight:800;white-space:nowrap}
        .hero{margin-top:28px;background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 58%,#38bdf8 100%);border-radius:32px;padding:42px;overflow:hidden;position:relative;box-shadow:0 26px 60px rgba(29,78,216,.18);color:#fff}
        .hero:before,.hero:after{content:"";position:absolute;border-radius:999px;background:rgba(255,255,255,.09)}
        .hero:before{width:280px;height:280px;right:-80px;top:-90px}
        .hero:after{width:190px;height:190px;right:230px;bottom:-85px}
        .hero h1{font-size:clamp(32px,4vw,48px);font-weight:800;line-height:1.05;margin-bottom:14px}
        .hero p{font-size:17px;line-height:1.8;color:rgba(255,255,255,.9);max-width:620px}
        .welcome-pill{display:inline-flex;align-items:center;gap:8px;padding:10px 15px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.18);font-size:13px;font-weight:700;margin-bottom:18px}
        .hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:24px}
        .btn-main{display:inline-flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#2563eb 0%,#1e40af 100%);color:#fff;border:none;border-radius:16px;padding:13px 22px;font-weight:800;box-shadow:0 12px 24px rgba(37,99,235,.2);text-decoration:none}
        .btn-main:hover{color:#fff;opacity:.96;text-decoration:none}
        .btn-glass{display:inline-flex;align-items:center;justify-content:center;padding:13px 22px;border-radius:16px;font-weight:800;background:rgba(255,255,255,.12);color:#fff;border:1px solid rgba(255,255,255,.18);text-decoration:none}
        .btn-glass:hover{color:#fff;text-decoration:none;background:rgba(255,255,255,.18)}
        .hero-panel{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.16);backdrop-filter:blur(10px);padding:24px;border-radius:26px}
        .hero-panel .panel-icon{width:68px;height:68px;border-radius:20px;background:rgba(255,255,255,.16);display:inline-flex;align-items:center;justify-content:center;font-size:28px;margin-bottom:16px}
        .search-card{margin-top:-28px;position:relative;z-index:2;background:#fff;border:1px solid rgba(226,232,240,.9);border-radius:24px;box-shadow:var(--shadow);padding:18px}
        .search-card .form-control{height:58px;border-radius:16px;border:1px solid #cbd5e1;padding-left:18px;box-shadow:none}
        .search-card .btn-main{width:100%;height:58px}
        .section-head{display:flex;align-items:end;justify-content:space-between;gap:18px;flex-wrap:wrap;margin-bottom:22px}
        .section-title{font-size:30px;font-weight:800;margin:0}
        .section-subtitle{margin:8px 0 0;color:var(--muted)}
        .category-card,.product-card{background:var(--card);border:1px solid rgba(226,232,240,.94);border-radius:24px;box-shadow:var(--shadow);overflow:hidden;height:100%;transition:transform .2s ease, box-shadow .2s ease}
        .category-card:hover,.product-card:hover{transform:translateY(-6px);box-shadow:0 22px 48px rgba(15,23,42,.12)}
        .category-card img{width:100%;height:190px;object-fit:cover;background:#eff4ff}
        .product-card img{width:100%;height:220px;object-fit:contain;background:#f8fafc;padding:14px}
        .category-card .inner,.product-card .body{padding:20px}
        .category-card h5,.product-card h5{font-size:19px;font-weight:800;margin-bottom:10px}
        .category-card p,.product-meta{color:var(--muted)}
        .product-meta{font-size:14px;min-height:40px}
        .price{font-size:24px;font-weight:800;color:var(--primary-dark)}
        .mini-store{font-size:13px;color:var(--muted);margin-bottom:12px}
        .footer-clean{background:#0f172a;color:#e2e8f0;border-radius:28px 28px 0 0;padding:42px 0 24px;margin-top:64px}
        .footer-clean a{color:#cbd5e1;text-decoration:none}
        .footer-clean a:hover{color:#fff;text-decoration:none}
        @media (max-width:1399px){
            .site-shell{max-width:100%;padding:0 16px}
            .nav-link-custom{padding:10px 10px;font-size:14px}
            .action-link{padding:10px 10px}
        }
        @media (max-width:1199px){
            .brand{min-width:auto}
            .brand-title strong{font-size:17px}
            .nav-link-custom{font-size:13px;padding:10px 8px}
            .action-link{font-size:14px;padding:10px 8px}
            .action-link .label-text{display:none}
        }
        @media (max-width:991px){
            .nav-wrap{min-height:74px}
            .navbar-collapse{padding:16px 0 6px}
            .nav-core,.main-nav,.nav-actions{display:flex;flex-direction:column;align-items:stretch;width:100%}
            .main-nav,.nav-actions{gap:8px}
            .nav-link-custom,.action-link,.logout-btn{width:100%;justify-content:flex-start}
            .action-link .label-text{display:inline}
            .hero{padding:28px}
            .search-card{margin-top:18px}
            .hero-panel{margin-top:18px}
        }
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="site-shell nav-wrap">
        <a class="brand" href="dashboard.php">
            <img src="../images/logo.png" alt="Smart Pharmacy Logo">
            <div class="brand-title">
                <strong>Smart Pharmacy</strong>
                <span>Customer Home</span>
            </div>
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <div class="nav-core">
                <ul class="main-nav">
                    <li class="nav-item"><a class="nav-link-custom active" href="dashboard.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link-custom" href="products.php">Products</a></li>
                    <li class="nav-item"><a class="nav-link-custom" href="#categories">Categories</a></li>
                    <li class="nav-item"><a class="nav-link-custom" href="find_pharmacies.php">Find Pharmacy</a></li>
                    <li class="nav-item"><a class="nav-link-custom" href="substitute_search.php">Alternatives</a></li>
                    <li class="nav-item"><a class="nav-link-custom" href="disease_predictor.php">Predictor</a></li>
                </ul>
                <div class="nav-actions">
                    <a class="action-link" href="cart.php"><i class="fa fa-shopping-cart"></i><span class="label-text">Cart</span><span class="badge-counter"><?php echo $cartCount; ?></span></a>
                    <a class="action-link" href="order_history.php"><i class="fa fa-list-alt"></i><span class="label-text">Orders</span></a>
                    <a class="action-link" href="profile.php"><i class="fa fa-user-circle-o"></i><span class="label-text">Profile</span></a>
                    <a class="btn btn-outline-primary logout-btn" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>
</nav>

<div class="site-shell pb-4 pb-lg-5">
    <section class="hero">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="welcome-pill"><i class="fa fa-user-circle-o"></i> Welcome back, <?php echo h($customerName); ?></span>
                <h1>Your smarter online pharmacy home.</h1>
                <p>Shop medicines faster, explore categories, find nearby pharmacies, and access essential health tools from one place with a cleaner premium layout that still feels fast and simple.</p>
                <div class="hero-actions">
                    <a href="products.php" class="btn-main">Shop Now</a>
                    <a href="find_pharmacies.php" class="btn-glass">Find Nearby Pharmacy</a>
                </div>
            </div>
            <div class="col-lg-5 mt-4 mt-lg-0">
                <div class="hero-panel">
                    <div class="panel-icon"><i class="fa fa-heartbeat"></i></div>
                    <h4 style="font-weight:800;">Quick health access</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">Reach products, pharmacy search, and medical tools faster from one organized home page without visual clutter or broken spacing.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="search-card mb-5">
        <form action="search_products.php" method="get">
            <div class="row align-items-center">
                <div class="col-lg-9 mb-3 mb-lg-0">
                    <input type="text" name="search" class="form-control" placeholder="Search medicines, categories or companies..." required>
                </div>
                <div class="col-lg-3 text-lg-right">
                    <button type="submit" class="btn-main"><i class="fa fa-search"></i> Search Products</button>
                </div>
            </div>
        </form>
    </section>

    <section class="mb-5" id="categories">
        <div class="section-head">
            <div>
                <h2 class="section-title">Shop by Categories</h2>
                <p class="section-subtitle">Browse the main categories directly from the home page.</p>
            </div>
        </div>
        <div class="row">
            <?php foreach ($categories as $category): ?>
                <?php $categoryTitle = $category['title'] ?? $category['name']; ?>
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="category-card">
                        <img src="<?php echo h(sp_image_url($category['image_path'] ?? 'logo.png')); ?>" alt="<?php echo h($categoryTitle); ?>">
                        <div class="inner">
                            <h5><?php echo h($categoryTitle); ?></h5>
                            <p><?php echo h($category['description'] ?? 'Browse products and featured items in this category.'); ?></p>
                            <a class="btn btn-outline-primary" href="products.php?type=<?php echo urlencode($category['slug']); ?>">Browse Category</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="mb-4">
        <div class="section-head">
            <div>
                <h2 class="section-title">Featured Products</h2>
                <p class="section-subtitle">A quick look at highlighted medicines and top-value items from the store.</p>
            </div>
            <a href="products.php" class="btn btn-outline-primary">View All Products</a>
        </div>
        <div class="row">
            <?php if (!empty($featuredProducts)): ?>
                <?php foreach ($featuredProducts as $product): ?>
                    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                        <div class="product-card">
                            <img src="<?php echo h(sp_product_image_url($product['image_name'])); ?>" alt="<?php echo h($product['med_name']); ?>">
                            <div class="body">
                                <h5><?php echo h($product['med_name']); ?></h5>
                                <div class="product-meta mb-2">
                                    <?php echo h($product['company']); ?>
                                    <?php if (!empty($product['category'])) echo ' • ' . h(sp_category_title($conn, $product['category'])); ?>
                                </div>
                                <div class="mini-store">
                                    <i class="fa fa-plus-square-o"></i>
                                    <?php echo h($product['pharmacy_name'] ?: 'Unknown Pharmacy'); ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="price">EGP <?php echo number_format((float)$product['price'], 2); ?></span>
                                </div>
                                <div class="d-flex flex-column">
                                    <a href="product_details.php?id=<?php echo urlencode($product['id']); ?>&from=dashboard" class="btn btn-outline-primary mb-2">View Details</a>
                                    <a href="cart.php?action=add&id=<?php echo urlencode($product['id']); ?>" class="btn-main text-center">Add to Cart</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="category-card p-4">
                        <h5 class="mb-2">No products loaded yet</h5>
                        <p class="mb-0 text-muted">Once products are available in the database, they will appear here automatically.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<footer class="footer-clean">
    <div class="site-shell">
        <div class="row">
            <div class="col-lg-5 mb-4 mb-lg-0">
                <h4 style="font-weight:800;">Smart Pharmacy</h4>
                <p style="color:#cbd5e1;">A cleaner customer home that puts products, nearby pharmacies, and health tools in one modern flow.</p>
            </div>
            <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                <h6 style="font-weight:700;">Explore</h6>
                <p><a href="products.php">Products</a></p>
                <p><a href="find_pharmacies.php">Find Pharmacy</a></p>
                <p><a href="substitute_search.php">Substitute Search</a></p>
            </div>
            <div class="col-lg-4 col-md-6">
                <h6 style="font-weight:700;">My Account</h6>
                <p><a href="profile.php">Profile</a></p>
                <p><a href="order_history.php">Order History</a></p>
                <p><a href="cart.php">Cart</a></p>
            </div>
        </div>
    </div>
</footer>
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>