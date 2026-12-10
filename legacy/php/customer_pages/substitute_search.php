<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['cust_id'])) {
    header('Location: customer_login.php');
    exit;
}

$query = trim($_GET['q'] ?? '');
$results = [];
if ($query !== '') {
    $q = mysqli_real_escape_string($conn, $query);
    $sql = "SELECT id, med_name, company, chemicals, category, price, image_name
            FROM products
            WHERE med_name LIKE '%$q%' OR chemicals LIKE '%$q%' OR company LIKE '%$q%'
            ORDER BY med_name ASC LIMIT 18";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $results[] = $row;
        }
    }
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function productImage($name) { return $name ? '../medicine_images/' . rawurlencode($name) : '../images/logo.png'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Substitute Search | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        :root{--primary:#2563eb;--dark:#0f172a;--muted:#64748b;--bg:#f5f8ff;--card:#fff;--border:#e2e8f0;--radius:22px;--shadow:0 18px 45px rgba(15,23,42,.08)}
        body{margin:0;font-family:Arial,Helvetica,sans-serif;background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);color:var(--dark)}
        .topbar{position:sticky;top:0;z-index:1000;background:rgba(255,255,255,.9);backdrop-filter:blur(14px);border-bottom:1px solid rgba(148,163,184,.2);box-shadow:0 8px 22px rgba(15,23,42,.05)}
        .brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:var(--dark);font-weight:800;font-size:20px}.brand img{width:44px;height:44px;border-radius:14px;background:#eff6ff;padding:7px}.brand small{display:block;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.6px}
        .nav-link-custom,.mini-link{color:#334155;font-weight:700;text-decoration:none}.nav-link-custom{margin-right:14px;padding:8px 2px}.nav-link-custom:hover,.nav-link-custom.active,.mini-link:hover{color:var(--primary);text-decoration:none}.mini-link{display:inline-flex;align-items:center;gap:7px;padding:10px 12px;border-radius:12px}.mini-link:hover{background:#eff6ff}
        .page-shell{padding:36px 0 60px}.hero{background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%);color:#fff;border-radius:30px;padding:36px;box-shadow:0 24px 55px rgba(29,78,216,.22)}
        .panel{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow)}.search-panel{padding:22px;margin-top:-28px;position:relative;z-index:2}
        .form-control{height:52px;border-radius:14px;border:1px solid #cbd5e1}.btn-main{background:var(--primary);color:#fff;border:none;border-radius:14px;padding:12px 20px;font-weight:700}
        .product-card{overflow:hidden;height:100%}.product-card img{width:100%;height:220px;object-fit:cover;background:#eef2ff}.product-card .body{padding:18px}.product-meta{color:var(--muted);font-size:14px;min-height:42px}
        .footer-clean{background:#0f172a;color:#e2e8f0;border-radius:28px 28px 0 0;padding:36px 0 22px;margin-top:40px}
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="container py-2">
        <a class="brand" href="dashboard.php"><img src="../images/logo.png" alt="Smart Pharmacy"><span><small>Customer Area</small>Smart Pharmacy</span></a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbar"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link-custom" href="dashboard.php">Home</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="products.php?type=general_purpose">Products</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="find_pharmacies.php">Find Pharmacy</a></li>
                <li class="nav-item"><a class="nav-link-custom active" href="substitute_search.php">Substitute Search</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="disease_predictor.php">Disease Predictor</a></li>
            </ul>
            <div class="d-flex align-items-center flex-wrap">
                <a class="mini-link" href="cart.php"><i class="fa fa-shopping-cart"></i> Cart</a>
                <a class="mini-link" href="profile.php"><i class="fa fa-user-o"></i> Profile</a>
                <a class="btn btn-sm btn-outline-primary" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>
<div class="container page-shell">
    <section class="hero mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 style="font-size:40px;font-weight:800;">Find close medicine alternatives.</h1>
                <p class="mb-0">Search using a medicine name, active chemicals, or brand to discover similar options already available in the store.</p>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0"><div class="panel p-4"><h4 style="font-weight:800;">Tip</h4><p class="mb-0" style="color:var(--muted);">Try a chemical name like paracetamol or cetirizine to find broader matches.</p></div></div>
        </div>
    </section>
    <section class="panel search-panel mb-4">
        <form method="get">
            <div class="row align-items-center">
                <div class="col-lg-9 mb-3 mb-lg-0"><input class="form-control" name="q" value="<?php echo h($query); ?>" placeholder="Search by medicine name, chemical, or company" required></div>
                <div class="col-lg-3"><button class="btn-main w-100" type="submit"><i class="fa fa-search"></i> Find Alternatives</button></div>
            </div>
        </form>
    </section>
    <?php if ($query !== ''): ?>
        <div class="row">
            <?php if (count($results) > 0): ?>
                <?php foreach ($results as $item): ?>
                    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
                        <div class="panel product-card">
                            <img src="<?php echo h(productImage($item['image_name'])); ?>" alt="<?php echo h($item['med_name']); ?>">
                            <div class="body">
                                <h5 style="font-weight:800;"><?php echo h($item['med_name']); ?></h5>
                                <div class="product-meta mb-2"><?php echo h($item['company']); ?><?php if (!empty($item['chemicals'])) echo ' • ' . h($item['chemicals']); ?></div>
                                <p class="mb-3" style="color:var(--muted);">Category: <?php echo h($item['category']); ?></p>
                                <a class="btn btn-outline-primary btn-block mb-2" href="products.php?type=<?php echo urlencode($item['category']); ?>">View Similar Category</a>
                                <a class="btn-main btn-block text-center" href="cart.php?pid=<?php echo urlencode($item['id']); ?>">Add to Cart</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12"><div class="panel p-4 text-center"><h3 style="font-weight:800;">No alternatives found</h3><p style="color:var(--muted);">Try a simpler medicine or chemical keyword.</p></div></div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="panel p-4 text-center"><h3 style="font-weight:800;">Start with a search</h3><p style="color:var(--muted);">The best matches will appear here once you search.</p></div>
    <?php endif; ?>
</div>
<footer class="footer-clean"><div class="container d-flex justify-content-between flex-wrap"><span>Smart Pharmacy</span><span>Substitute Search</span></div></footer>
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
