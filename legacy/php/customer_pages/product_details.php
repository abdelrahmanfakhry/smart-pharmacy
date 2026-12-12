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

$productId = trim($_GET['id'] ?? '');
$from = trim($_GET['from'] ?? '');
$returnSearch = trim($_GET['return_search'] ?? '');
$returnPid = trim($_GET['return_pid'] ?? '');

if ($productId === '') {
    header('Location: products.php');
    exit;
}

$safeId = mysqli_real_escape_string($conn, $productId);

$sql = "
    SELECT p.*, ph.p_name, ph.p_email, ph.p_address, ph.p_city, ph.p_zipcode, ph.p_phno, ph.maps_url
    FROM products p
    LEFT JOIN pharmacy ph ON ph.p_id = p.pharmacy_id
    WHERE p.id = '$safeId'
    LIMIT 1
";
$res = mysqli_query($conn, $sql);

if (!$res || mysqli_num_rows($res) === 0) {
    die('Product not found.');
}

$product = mysqli_fetch_assoc($res);

$backUrl = 'products.php';
$backText = 'Back to Products';

if ($from === 'dashboard') {
    $backUrl = 'dashboard.php';
    $backText = 'Back to Home';
} elseif ($from === 'products') {
    $backUrl = 'products.php';
    $backText = 'Back to Products';
} elseif ($from === 'search') {
    $backUrl = 'search_products.php';
    if ($returnSearch !== '') {
        $backUrl .= '?search=' . urlencode($returnSearch);
    }
    $backText = 'Back to Search Results';
} elseif ($from === 'pharmacy_store') {
    $pidToUse = $returnPid !== '' ? $returnPid : (string)($product['pharmacy_id'] ?? '');
    if ($pidToUse !== '') {
        $backUrl = 'pharmacy_store.php?pid=' . urlencode($pidToUse);
        $backText = 'Back to Pharmacy Store';
    }
} elseif (!empty($product['pharmacy_id'])) {
    $backUrl = 'pharmacy_store.php?pid=' . urlencode($product['pharmacy_id']);
    $backText = 'Back to Pharmacy Store';
}

$message = '';
$error = '';

$queryBase = 'id=' . urlencode($productId);
if ($from !== '') {
    $queryBase .= '&from=' . urlencode($from);
}
if ($returnSearch !== '') {
    $queryBase .= '&return_search=' . urlencode($returnSearch);
}
if ($returnPid !== '') {
    $queryBase .= '&return_pid=' . urlencode($returnPid);
}

if (isset($_GET['action']) && $_GET['action'] === 'add') {
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['item_quantity'] += 1;
    } else {
        $_SESSION['cart'][$productId] = [
            'product_id' => $product['id'],
            'item_name' => $product['med_name'],
            'product_price' => (float)$product['price'],
            'item_quantity' => 1,
            'image_name' => $product['image_name'],
            'company' => $product['company'],
            'pid' => $product['pharmacy_id'],
            'category' => $product['category'],
        ];
    }
    header('Location: product_details.php?' . $queryBase . '&added=1');
    exit;
}

if (isset($_GET['added'])) {
    $message = 'Product added to cart successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_now'])) {
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    $customerEmail = $_SESSION['cust_id'];
    $customerRes = mysqli_query($conn, "SELECT c_fname, c_lname, c_address FROM customer WHERE c_email='" . mysqli_real_escape_string($conn, $customerEmail) . "' LIMIT 1");
    $customer = $customerRes && mysqli_num_rows($customerRes) > 0 ? mysqli_fetch_assoc($customerRes) : ['c_fname' => 'Customer', 'c_lname' => '', 'c_address' => ''];
    $customerName = trim(($customer['c_fname'] ?? 'Customer') . ' ' . ($customer['c_lname'] ?? ''));
    $address = trim((string)($customer['c_address'] ?? 'Not provided'));
    $orderNo = (int)date('Ymd') * 100 + random_int(10, 99);

    $price = (float)$product['price'];
    $total = $qty * $price;
    $pid = $product['pharmacy_id'] ?: 'p101';
    $status = 'pending';

    $stmt = mysqli_prepare($conn, "INSERT INTO orders (cust_id, customer_name, address, order_no, total, item_name, price, qty, total_price, pid, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sssddsdidss', $customerEmail, $customerName, $address, $orderNo, $total, $product['med_name'], $price, $qty, $total, $pid, $status);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header('Location: order_history.php?placed=' . urlencode((string)$orderNo));
            exit;
        }
        mysqli_stmt_close($stmt);
    }

    $error = 'Order could not be placed right now.';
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
<title><?php echo h($product['med_name']); ?> | Smart Pharmacy</title>
<link rel="stylesheet" href="../css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
:root{--primary:#2563eb;--dark:#0f172a;--muted:#64748b;--bg:#f5f8ff;--card:#fff;--border:#e2e8f0;--shadow:0 18px 45px rgba(15,23,42,.08);--radius:24px}
body{margin:0;background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);font-family:Arial,Helvetica,sans-serif;color:var(--dark)}
.site-shell{max-width:1380px;margin:0 auto;padding:32px 16px}
.panel{background:#fff;border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow)}
.product-wrap{padding:28px}
.product-image{width:100%;height:420px;object-fit:contain;background:#f8fafc;border-radius:22px;padding:18px}
.badge-chip{display:inline-flex;align-items:center;padding:8px 12px;border-radius:999px;background:#eff6ff;color:var(--primary);font-size:12px;font-weight:800;margin-right:8px;margin-bottom:10px}
.price{font-size:34px;font-weight:800}
.meta{color:var(--muted);font-size:15px;line-height:1.8}
.section-title{font-size:26px;font-weight:800;margin-bottom:14px}
.btn-main{background:linear-gradient(135deg,var(--primary) 0%,#1e40af 100%);color:#fff;border:none;border-radius:16px;padding:13px 18px;font-weight:800}
.btn-main:hover{color:#fff;opacity:.96}
.btn-soft{background:#eff6ff;color:var(--primary);border:none;border-radius:16px;padding:13px 18px;font-weight:800;text-decoration:none}
.btn-soft:hover{text-decoration:none;color:var(--primary);background:#dbeafe}
.form-control{height:52px;border-radius:14px;border:1px solid #cbd5e1}
.info-box{padding:22px}
</style>
</head>
<body>
<div class="site-shell">
    <?php if($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row">
        <div class="col-lg-7 mb-4">
            <div class="panel product-wrap">
                <img class="product-image mb-4" src="<?php echo h(sp_product_image_url($product['image_name'])); ?>" alt="<?php echo h($product['med_name']); ?>">

                <div>
                    <span class="badge-chip"><?php echo h(sp_category_title($conn, $product['category'])); ?></span>
                    <span class="badge-chip"><?php echo (int)$product['med_qty']; ?> in stock</span>
                </div>

                <h1 style="font-size:40px;font-weight:800;"><?php echo h($product['med_name']); ?></h1>
                <div class="meta mb-3"><?php echo h($product['company']); ?><?php if (!empty($product['med_qty_type'])) echo ' • ' . h($product['med_qty_type']); ?><?php if (!empty($product['med_type'])) echo ' • ' . h($product['med_type']); ?></div>

                <div class="price mb-3">EGP <?php echo number_format((float)$product['price'], 2); ?></div>

                <h4 class="section-title">Product Details</h4>
                <div class="meta">
                    <div><strong>Description:</strong> <?php echo h($product['description']); ?></div>
                    <div><strong>Chemicals:</strong> <?php echo h($product['chemicals']); ?></div>
                    <div><strong>Manufacturing Date:</strong> <?php echo h($product['mfd_date']); ?></div>
                    <div><strong>Quantity Type:</strong> <?php echo h($product['med_qty_type']); ?></div>
                    <div><strong>Medicine Type:</strong> <?php echo h($product['med_type']); ?></div>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-4">
            <div class="panel info-box mb-4">
                <h3 class="section-title">Pharmacy Information</h3>
                <div class="meta">
                    <div><strong>Name:</strong> <?php echo h($product['p_name']); ?></div>
                    <div><strong>Phone:</strong> <?php echo h($product['p_phno']); ?></div>
                    <div><strong>Email:</strong> <?php echo h($product['p_email']); ?></div>
                    <div><strong>City:</strong> <?php echo h($product['p_city']); ?></div>
                    <div><strong>Address:</strong> <?php echo h($product['p_address']); ?></div>
                </div>

                <div class="mt-3 d-flex flex-column">
                    <a class="btn-soft mb-2 text-center" href="<?php echo h($backUrl); ?>"><?php echo h($backText); ?></a>
                    <?php if (!empty($product['pharmacy_id'])): ?>
                        <a class="btn-soft mb-2 text-center" href="pharmacy_store.php?pid=<?php echo urlencode($product['pharmacy_id']); ?>">Open Pharmacy Store</a>
                    <?php endif; ?>
                    <?php if (!empty($product['maps_url'])): ?>
                        <a class="btn btn-outline-secondary" target="_blank" href="<?php echo h($product['maps_url']); ?>">Open Pharmacy Location</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel info-box">
                <h3 class="section-title">Order Actions</h3>

                <div class="d-flex flex-column mb-3">
                    <a class="btn-main text-center mb-2" href="product_details.php?<?php echo h($queryBase); ?>&action=add">
                        <i class="fa fa-shopping-cart mr-2"></i>Add to Cart
                    </a>
                    <a class="btn-soft text-center" href="cart.php">Open Cart</a>
                </div>

                <hr>

                <form method="post">
                    <div class="form-group">
                        <label><strong>Buy Now Quantity</strong></label>
                        <input type="number" class="form-control" name="quantity" value="1" min="1" max="<?php echo (int)$product['med_qty']; ?>">
                    </div>
                    <button class="btn-main btn-block" type="submit" name="buy_now">
                        <i class="fa fa-bolt mr-2"></i>Order Now
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>