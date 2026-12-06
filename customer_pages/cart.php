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

function cart_fetch_product(mysqli $conn, string $id): ?array {
    $safe = mysqli_real_escape_string($conn, $id);
    $res = mysqli_query($conn, "SELECT id, med_name, company, price, image_name, pharmacy_id, category FROM products WHERE id='$safe' LIMIT 1");
    return ($res && mysqli_num_rows($res) > 0) ? mysqli_fetch_assoc($res) : null;
}

$message = '';
$error = '';

if ((isset($_GET['action']) && $_GET['action'] === 'add' && isset($_GET['id'])) || isset($_GET['pid'])) {
    $productId = $_GET['id'] ?? $_GET['pid'];
    $productId = trim((string)$productId);
    if ($productId !== '') {
        $product = cart_fetch_product($conn, $productId);
        if ($product) {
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
            $message = 'Product added to cart successfully.';
        } else {
            $error = 'This product could not be found.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_qty'], $_POST['product_id'])) {
        $pid = trim((string)$_POST['product_id']);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        if (isset($_SESSION['cart'][$pid])) {
            $_SESSION['cart'][$pid]['item_quantity'] = $qty;
            $message = 'Cart updated successfully.';
        }
    }

    if (isset($_POST['place_order'])) {
        if (empty($_SESSION['cart'])) {
            $error = 'Your cart is empty.';
        } else {
            $customerEmail = $_SESSION['cust_id'];
            $customerRes = mysqli_query($conn, "SELECT c_fname, c_lname, c_address FROM customer WHERE c_email='" . mysqli_real_escape_string($conn, $customerEmail) . "' LIMIT 1");
            $customer = $customerRes && mysqli_num_rows($customerRes) > 0 ? mysqli_fetch_assoc($customerRes) : ['c_fname' => 'Customer', 'c_lname' => '', 'c_address' => ''];
            $customerName = trim(($customer['c_fname'] ?? 'Customer') . ' ' . ($customer['c_lname'] ?? ''));
            $address = trim((string)($customer['c_address'] ?? 'Not provided'));
            $orderNo = (int)date('Ymd') * 100 + random_int(10, 99);
            $ok = true;
            foreach ($_SESSION['cart'] as $item) {
                $qty = (int)$item['item_quantity'];
                $price = (float)$item['product_price'];
                $total = $qty * $price;
                $stmt = mysqli_prepare($conn, "INSERT INTO orders (cust_id, customer_name, address, order_no, total, item_name, price, qty, total_price, pid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    $pid = $item['pid'] ?: 'p101';
                    mysqli_stmt_bind_param($stmt, 'sssddsdids', $customerEmail, $customerName, $address, $orderNo, $total, $item['item_name'], $price, $qty, $total, $pid);
                    $ok = $ok && mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } else {
                    $ok = false;
                }
            }
            if ($ok) {
                $_SESSION['cart'] = [];
                header('Location: order_history.php?placed=' . urlencode((string)$orderNo));
                exit;
            }
            $error = 'Order could not be placed right now.';
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $pid = trim((string)$_GET['id']);
    if (isset($_SESSION['cart'][$pid])) {
        unset($_SESSION['cart'][$pid]);
        $message = 'Product removed from cart.';
    }
}

$cartItems = array_values($_SESSION['cart']);
$grandTotal = 0.0;
$totalUnits = 0;
foreach ($cartItems as $item) {
    $qty = (int)$item['item_quantity'];
    $grandTotal += ((float)$item['product_price']) * $qty;
    $totalUnits += $qty;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cart | Smart Pharmacy</title>
<link rel="stylesheet" href="../css/bootstrap.min.css">
<style>
*{box-sizing:border-box}
body{margin:0;background:#f5f8ff;font-family:Arial,Helvetica,sans-serif;color:#0f172a}
a{text-decoration:none}
.wrap{max-width:1360px;margin:0 auto;padding:32px 16px}
.shell{background:#fff;border:1px solid #e2e8f0;border-radius:28px;box-shadow:0 18px 45px rgba(15,23,42,.08);overflow:hidden}
.hero{background:linear-gradient(135deg,#0f172a 0%,#2563eb 100%);color:#fff;border-radius:32px;padding:34px 36px;gap:20px}
.hero-title{font-weight:800;font-size:60px;line-height:1;margin:0 0 10px}
.hero-text{margin:0;color:rgba(255,255,255,.92);font-size:18px}
.continue-btn{border-radius:16px;padding:12px 22px;font-weight:700;min-width:220px}

.item{padding:24px 28px;border-bottom:1px solid #eef2f7}
.item:last-child{border-bottom:none}
.cart-row{display:grid;grid-template-columns:88px minmax(0,1.8fr) minmax(110px,.7fr) minmax(210px,1fr) minmax(135px,.9fr);gap:18px;align-items:center}
.cart-row>div{min-width:0}
.thumb{width:88px;height:88px;border-radius:18px;object-fit:cover;background:#eef2ff;display:block}
.product-title{font-size:20px;line-height:1.2;font-weight:800;margin:0 0 10px;word-break:break-word;color:#0f172a}
.small-muted{color:#64748b;font-size:16px;line-height:1.55;word-break:break-word}

.price,.line-total{font-weight:800;color:#0f172a;line-height:1.2;white-space:nowrap}
.price{font-size:16px}
.line-total{font-size:17px}
.price .currency,.line-total .currency{font-size:13px;font-weight:700;color:#64748b;margin-right:6px;letter-spacing:.3px}
.price .amount,.line-total .amount{font-size:17px;font-weight:800;letter-spacing:.15px}

.qty-form{display:flex;align-items:center;gap:10px;justify-content:flex-start;flex-wrap:nowrap}
.qty-input{width:94px;height:54px;border:1px solid #cbd5e1;border-radius:16px;text-align:center;font-size:20px;font-weight:700;padding:8px 10px;flex:0 0 auto;box-shadow:none}
.qty-input:focus{border-color:#2563eb;box-shadow:0 0 0 .15rem rgba(37,99,235,.12)}

.update-btn,.remove-btn,.btn-main{border-radius:14px;font-weight:700;font-size:14px;transition:.2s ease}
.update-btn{min-width:96px;padding:11px 16px;white-space:nowrap}
.total-wrap{display:flex;flex-direction:column;align-items:flex-end;gap:10px;text-align:right}
.remove-btn{display:inline-flex;align-items:center;justify-content:center;min-width:92px;height:40px;padding:0 14px;border-radius:14px;font-size:13px;font-weight:700;white-space:nowrap}
.btn-main{background:#2563eb;color:#fff;border:none;display:inline-block;width:100%;padding:14px 20px}
.btn-main:hover{background:#1d4ed8;color:#fff}
.summary{padding:28px;position:sticky;top:24px}
.summary-title{font-weight:800;font-size:34px;margin-bottom:18px}
.empty{padding:40px;text-align:center}
.summary strong{font-size:22px}
.summary-row{font-size:18px}
.summary-total{font-size:24px !important}
.ghost-btn{border-radius:14px;padding:12px 20px;font-weight:600}

@media (max-width:1399.98px){
  .cart-row{grid-template-columns:82px minmax(0,1.55fr) minmax(100px,.65fr) minmax(185px,.95fr) minmax(126px,.8fr);gap:16px}
  .qty-input{width:88px}
  .update-btn{min-width:90px;padding:10px 14px}
  .remove-btn{min-width:86px}
}

@media (max-width:1199.98px){
  .item{padding:22px}
  .cart-row{grid-template-columns:82px minmax(0,1fr) minmax(100px,.7fr) minmax(190px,1fr);gap:16px}
  .total-wrap{grid-column:2 / -1;flex-direction:row;justify-content:space-between;align-items:center;text-align:left;padding-top:4px}
}

@media (max-width:991.98px){
  .hero-title{font-size:52px}
  .cart-row{grid-template-columns:82px 1fr;gap:14px}
  .price-wrap,.qty-wrap,.total-wrap{padding-left:96px}
  .total-wrap{flex-direction:row;justify-content:space-between;align-items:center;text-align:left}
}

@media (max-width:575.98px){
  .wrap{padding:20px 12px}
  .hero{padding:26px 22px;border-radius:24px}
  .hero-title{font-size:42px}
  .hero-text{font-size:16px}
  .continue-btn{min-width:auto;width:100%}
  .item{padding:18px}
  .cart-row{grid-template-columns:1fr}
  .thumb{width:78px;height:78px}
  .product-title{font-size:18px}
  .small-muted{font-size:15px}
  .price-wrap,.qty-wrap,.total-wrap{padding-left:0}
  .qty-form,.total-wrap{flex-wrap:wrap}
  .update-btn,.qty-input,.remove-btn{width:100%;max-width:none}
  .remove-btn{height:42px}
}
</style>
</head>
<body>
<div class="wrap">
  <div class="hero mb-4 d-flex justify-content-between align-items-center flex-wrap">
    <div>
      <h1 class="hero-title">Your Cart</h1>
      <p class="hero-text">Review your selected medicines before placing the order.</p>
    </div>
    <a href="products.php" class="btn btn-light mt-3 mt-md-0 continue-btn">Continue Shopping</a>
  </div>

  <?php if($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

  <div class="row g-4">
    <div class="col-xl-8 col-lg-7">
      <div class="shell">
        <?php if(empty($cartItems)): ?>
          <div class="empty">
            <h4 class="mb-2">Your cart is empty</h4>
            <p class="small-muted mb-3">Add a product first and it will appear here immediately.</p>
            <a href="products.php" class="btn-main text-decoration-none">Browse Products</a>
          </div>
        <?php else: ?>
          <?php foreach($cartItems as $item): $lineTotal=((float)$item['product_price']) * ((int)$item['item_quantity']); ?>
            <div class="item">
              <div class="cart-row">
                <div>
                  <img class="thumb" src="<?php echo htmlspecialchars(sp_product_image_url($item['image_name'] ?? '')); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                </div>

                <div>
                  <h5 class="product-title"><?php echo htmlspecialchars($item['item_name']); ?></h5>
                  <div class="small-muted">
                    <?php echo htmlspecialchars($item['company'] ?? ''); ?><?php if(!empty($item['category'])) echo ' • ' . htmlspecialchars(sp_category_title($conn, $item['category'])); ?>
                  </div>
                </div>

                <div class="price-wrap">
                  <div class="price">
                    <span class="currency">EGP</span>
                    <span class="amount"><?php echo number_format((float)$item['product_price'], 2); ?></span>
                  </div>
                </div>

                <div class="qty-wrap">
                  <form method="post" class="qty-form">
                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($item['product_id']); ?>">
                    <input type="number" min="1" class="form-control qty-input" name="quantity" value="<?php echo (int)$item['item_quantity']; ?>">
                    <button class="btn btn-outline-primary update-btn" type="submit" name="update_qty">Update</button>
                  </form>
                </div>

                <div class="total-wrap">
                  <div class="line-total">
                    <span class="currency">EGP</span>
                    <span class="amount"><?php echo number_format($lineTotal, 2); ?></span>
                  </div>
                  <a class="btn btn-outline-danger remove-btn" href="cart.php?action=delete&id=<?php echo urlencode($item['product_id']); ?>">Remove</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-xl-4 col-lg-5">
      <div class="shell summary">
        <h4 class="summary-title">Order Summary</h4>
        <div class="d-flex justify-content-between mb-3 summary-row"><span class="small-muted">Items</span><strong><?php echo $totalUnits; ?></strong></div>
        <div class="d-flex justify-content-between mb-4 summary-row"><span class="small-muted">Total</span><strong class="summary-total">EGP <?php echo number_format($grandTotal, 2); ?></strong></div>
        <form method="post"><button type="submit" name="place_order" class="btn-main btn-block" <?php echo empty($cartItems) ? 'disabled' : ''; ?>>Place Order</button></form>
        <a href="order_history.php" class="btn btn-outline-secondary btn-block mt-3 ghost-btn">View Orders</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
