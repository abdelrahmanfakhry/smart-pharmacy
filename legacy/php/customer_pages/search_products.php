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

$query = trim($_GET['search'] ?? $_POST['prod'] ?? '');
$products = [];
$cartCount = 0;

if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += (int)($item['item_quantity'] ?? 0);
    }
}

if ($query !== '') {
    $safe = mysqli_real_escape_string($conn, $query);
    $sql = "
        SELECT p.id, p.med_name, p.company, p.med_qty_type, p.price, p.category, p.image_name, p.med_qty, p.pharmacy_id,
               ph.p_name AS pharmacy_name, ph.p_city AS pharmacy_city
        FROM products p
        LEFT JOIN pharmacy ph ON ph.p_id = p.pharmacy_id
        WHERE p.med_name LIKE '%$safe%' 
           OR p.company LIKE '%$safe%' 
           OR p.category LIKE '%$safe%' 
           OR p.med_type LIKE '%$safe%'
           OR ph.p_name LIKE '%$safe%'
        ORDER BY p.med_name ASC
    ";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $products[] = $row;
        }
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
<title>Search Products | Smart Pharmacy</title>
<link rel="stylesheet" href="../css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
:root{--primary:#2563eb;--dark:#0f172a;--muted:#64748b;--card:#fff;--border:#e2e8f0;--shadow:0 18px 45px rgba(15,23,42,.08);--radius:24px}
body{margin:0;background:#f5f8ff;font-family:Arial,Helvetica,sans-serif;color:#0f172a}
.wrap{max-width:1320px;margin:0 auto;padding:32px 16px}
.cardx{background:#fff;border:1px solid #e2e8f0;border-radius:22px;box-shadow:var(--shadow)}
.hero{padding:28px;background:linear-gradient(135deg,#0f172a 0%,#2563eb 100%);color:#fff;border-radius:24px}
.product{padding:16px;height:100%;display:flex;flex-direction:column}
.product img{width:100%;height:220px;object-fit:contain;border-radius:16px;background:#f8fafc;padding:12px}
.btn-main{background:#2563eb;color:#fff;border:none;border-radius:14px;padding:12px 18px;font-weight:700;text-decoration:none}
.btn-main:hover{color:#fff;text-decoration:none}
.btn-soft{background:#eff6ff;color:#2563eb;border:none;border-radius:14px;padding:12px 18px;font-weight:700;text-decoration:none}
.btn-soft:hover{text-decoration:none;color:#2563eb;background:#dbeafe}
.price{font-size:22px;font-weight:800;color:#0f172a}
.muted{color:#64748b}
.store-meta{font-size:13px;color:#64748b;line-height:1.6}
</style>
</head>
<body>
<div class="wrap">
    <div class="hero mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1 style="font-weight:800;">Search Results</h1>
                <p class="mb-0" style="color:rgba(255,255,255,.9);">Showing results for <strong><?php echo h($query !== '' ? $query : ''); ?></strong></p>
            </div>
            <a href="dashboard.php" class="btn btn-light">Back Home</a>
        </div>

        <form action="search_products.php" method="get" class="mt-3">
            <div class="input-group">
                <input type="text" name="search" class="form-control" value="<?php echo h($query); ?>" placeholder="Search medicines, company, category...">
                <div class="input-group-append">
                    <button class="btn btn-light" type="submit">Search</button>
                </div>
            </div>
        </form>
    </div>

    <div class="row">
        <?php if($query===''): ?>
            <div class="col-12">
                <div class="cardx p-4">
                    <h4 class="mb-2">Start with a search</h4>
                    <p class="muted mb-0">Type a medicine name or company to see matching products.</p>
                </div>
            </div>
        <?php elseif(empty($products)): ?>
            <div class="col-12">
                <div class="cardx p-4">
                    <h4 class="mb-2">No results found</h4>
                    <p class="muted mb-0">Try another medicine name, category, company, or pharmacy name.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach($products as $product): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="cardx product">
                        <img src="<?php echo h(sp_product_image_url($product['image_name'])); ?>" alt="<?php echo h($product['med_name']); ?>">

                        <h5 class="mt-3" style="font-weight:800;"><?php echo h($product['med_name']); ?></h5>
                        <div class="muted mb-2"><?php echo h($product['company']); ?> • <?php echo h(sp_category_title($conn,$product['category'])); ?></div>
                        <div class="store-meta mb-3">
                            <i class="fa fa-plus-square-o"></i>
                            <?php echo h($product['pharmacy_name'] ?: 'Unknown Pharmacy'); ?>
                            <?php if (!empty($product['pharmacy_city'])) echo ' • ' . h($product['pharmacy_city']); ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="price">EGP <?php echo number_format((float)$product['price'],2); ?></span>
                            <span class="badge badge-light"><?php echo (int)$product['med_qty']; ?> in stock</span>
                        </div>

                        <div class="mt-auto d-flex flex-column">
                            <a href="product_details.php?id=<?php echo urlencode($product['id']); ?>&from=search&return_search=<?php echo urlencode($query); ?>" class="btn-main text-center mb-2">View Details</a>
                            <?php if (!empty($product['pharmacy_id'])): ?>
                                <a href="pharmacy_store.php?pid=<?php echo urlencode($product['pharmacy_id']); ?>" class="btn-soft text-center mb-2">Open Pharmacy Store</a>
                            <?php endif; ?>
                            <a href="cart.php?action=add&id=<?php echo urlencode($product['id']); ?>" class="btn-soft text-center">Add to Cart</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>