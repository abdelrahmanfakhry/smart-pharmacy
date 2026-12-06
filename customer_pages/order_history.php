<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['cust_id'])) {
    header('Location: customer_login.php');
    exit;
}

$customerEmail = mysqli_real_escape_string($conn, $_SESSION['cust_id']);
$customerName = 'Customer';

$customerRow = mysqli_query($conn, "SELECT c_fname FROM customer WHERE c_email='$customerEmail' LIMIT 1");
if ($customerRow && mysqli_num_rows($customerRow) > 0) {
    $customerName = mysqli_fetch_assoc($customerRow)['c_fname'] ?: 'Customer';
}

$allowedStatuses = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'processing' => 'Processing',
    'out_for_delivery' => 'Out for Delivery',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function statusLabel($status, $allowedStatuses) {
    return $allowedStatuses[$status] ?? ucfirst(str_replace('_', ' ', (string)$status));
}

function statusClass($status) {
    switch ($status) {
        case 'confirmed': return 'status-confirmed';
        case 'processing': return 'status-processing';
        case 'out_for_delivery': return 'status-delivery';
        case 'delivered': return 'status-delivered';
        case 'cancelled': return 'status-cancelled';
        default: return 'status-pending';
    }
}

$hasUpdatedAt = false;
$columnsRes = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'updated_at'");
if ($columnsRes && mysqli_num_rows($columnsRes) > 0) {
    $hasUpdatedAt = true;
}

$orders = [];

$sql = "
    SELECT
        order_no,
        MAX(date) AS order_date,
        MAX(total) AS order_total,
        MAX(address) AS order_address,
        COUNT(*) AS item_count,
        MAX(status) AS order_status" .
        ($hasUpdatedAt ? ", MAX(updated_at) AS order_updated_at" : "") . "
    FROM orders
    WHERE cust_id='$customerEmail'
    GROUP BY order_no
    ORDER BY MAX(date) DESC
";

$res = mysqli_query($conn, $sql);

if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $items = [];
        $orderNo = mysqli_real_escape_string($conn, $row['order_no']);

        $itemSql = "
            SELECT item_name, qty, price, total_price, status
            FROM orders
            WHERE cust_id='$customerEmail' AND order_no='$orderNo'
            ORDER BY id DESC
        ";
        $itemRes = mysqli_query($conn, $itemSql);

        if ($itemRes) {
            while ($item = mysqli_fetch_assoc($itemRes)) {
                $items[] = $item;
            }
        }

        $row['items'] = $items;
        $orders[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        :root{
            --primary:#2563eb;
            --dark:#0f172a;
            --muted:#64748b;
            --bg:#f5f8ff;
            --card:#fff;
            --border:#e2e8f0;
            --radius:22px;
            --shadow:0 18px 45px rgba(15,23,42,.08)
        }
        body{
            margin:0;
            font-family:Arial,Helvetica,sans-serif;
            background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);
            color:var(--dark)
        }
        .topbar{
            position:sticky;
            top:0;
            z-index:1000;
            background:rgba(255,255,255,.9);
            backdrop-filter:blur(14px);
            border-bottom:1px solid rgba(148,163,184,.2);
            box-shadow:0 8px 22px rgba(15,23,42,.05)
        }
        .brand{
            display:flex;
            align-items:center;
            gap:12px;
            text-decoration:none;
            color:var(--dark);
            font-weight:800;
            font-size:20px
        }
        .brand img{
            width:44px;
            height:44px;
            border-radius:14px;
            background:#eff6ff;
            padding:7px
        }
        .brand small{
            display:block;
            color:var(--muted);
            font-size:11px;
            text-transform:uppercase;
            letter-spacing:.6px
        }
        .nav-link-custom,.mini-link{
            color:#334155;
            font-weight:700;
            text-decoration:none
        }
        .nav-link-custom{
            margin-right:14px;
            padding:8px 2px;
            position:relative
        }
        .nav-link-custom.active,.nav-link-custom:hover,.mini-link:hover{
            color:var(--primary);
            text-decoration:none
        }
        .mini-link{
            display:inline-flex;
            align-items:center;
            gap:7px;
            padding:10px 12px;
            border-radius:12px
        }
        .mini-link:hover{
            background:#eff6ff
        }
        .page-shell{
            padding:36px 0 60px
        }
        .hero{
            background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%);
            color:#fff;
            border-radius:30px;
            padding:36px;
            box-shadow:0 24px 55px rgba(29,78,216,.22)
        }
        .hero p{
            color:rgba(255,255,255,.88);
            max-width:720px
        }
        .panel{
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--radius);
            box-shadow:var(--shadow)
        }
        .summary-card{
            padding:22px;
            height:100%
        }
        .summary-icon{
            width:52px;
            height:52px;
            border-radius:16px;
            background:#dbeafe;
            color:var(--primary);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:22px;
            margin-bottom:12px
        }
        .order-card{
            padding:24px;
            margin-bottom:22px
        }
        .order-meta{
            display:flex;
            flex-wrap:wrap;
            gap:12px;
            color:var(--muted);
            font-size:14px
        }
        .pill{
            display:inline-flex;
            align-items:center;
            padding:8px 12px;
            border-radius:999px;
            background:#eff6ff;
            color:var(--primary);
            font-weight:700;
            font-size:13px
        }
        .status-badge{
            display:inline-flex;
            align-items:center;
            padding:8px 14px;
            border-radius:999px;
            font-weight:700;
            font-size:13px
        }
        .status-pending{
            background:#eef2ff;
            color:#475569
        }
        .status-confirmed{
            background:#dbeafe;
            color:#1d4ed8
        }
        .status-processing{
            background:#dbeafe;
            color:#1e40af
        }
        .status-delivery{
            background:#fef3c7;
            color:#b45309
        }
        .status-delivered{
            background:#dcfce7;
            color:#15803d
        }
        .status-cancelled{
            background:#fee2e2;
            color:#dc2626
        }
        .table-wrap{
            overflow:auto;
            border:1px solid var(--border);
            border-radius:18px
        }
        .table{
            margin-bottom:0
        }
        .table thead th{
            border-top:none;
            background:#f8fbff;
            color:#475569;
            font-size:13px;
            text-transform:uppercase;
            letter-spacing:.5px
        }
        .btn-main,.btn-soft{
            border:none;
            border-radius:14px;
            padding:11px 16px;
            font-weight:700;
            text-decoration:none;
            display:inline-flex;
            align-items:center;
            justify-content:center
        }
        .btn-main{
            background:var(--primary);
            color:#fff
        }
        .btn-soft{
            background:#eff6ff;
            color:var(--primary)
        }
        .footer-clean{
            background:#0f172a;
            color:#e2e8f0;
            border-radius:28px 28px 0 0;
            padding:36px 0 22px;
            margin-top:40px
        }
        @media(max-width:991px){
            .navbar-collapse{padding-top:12px}
            .hero{padding:26px}
        }
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="container py-2">
        <a class="brand" href="dashboard.php">
            <img src="../images/logo.png" alt="Smart Pharmacy">
            <span><small>Customer Area</small>Smart Pharmacy</span>
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link-custom" href="dashboard.php">Home</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="products.php?type=general_purpose">Products</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="find_pharmacies.php">Find Pharmacy</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="substitute_search.php">Substitute Search</a></li>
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
                <span class="pill mb-3">Orders for <?php echo h($customerName); ?></span>
                <h1 style="font-size:42px;font-weight:800;">Track every order in one clear place.</h1>
                <p class="mb-0">Review previous purchases, monitor delivery status, and open invoice PDFs without digging through old pages.</p>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0">
                <div class="panel summary-card">
                    <div class="summary-icon"><i class="fa fa-shopping-bag"></i></div>
                    <h4 style="font-weight:800;"><?php echo count($orders); ?> Orders</h4>
                    <p class="mb-0" style="color:var(--muted);">Your latest order activity appears below with grouped items, invoice access, and live delivery status.</p>
                </div>
            </div>
        </div>
    </section>

    <?php if (count($orders) > 0): ?>
        <?php foreach ($orders as $order): ?>
            <section class="panel order-card">
                <div class="d-flex justify-content-between align-items-start flex-wrap mb-3">
                    <div>
                        <div class="d-flex align-items-center flex-wrap mb-2" style="gap:10px;">
                            <div class="pill">Order #<?php echo h($order['order_no']); ?></div>
                            <div class="status-badge <?php echo statusClass($order['order_status']); ?>">
                                <?php echo h(statusLabel($order['order_status'], $allowedStatuses)); ?>
                            </div>
                        </div>

                        <div class="order-meta">
                            <span><i class="fa fa-calendar-o"></i> <?php echo h(date('d M Y, h:i A', strtotime($order['order_date']))); ?></span>
                            <span><i class="fa fa-cube"></i> <?php echo h($order['item_count']); ?> items</span>
                            <span><i class="fa fa-map-marker"></i> <?php echo h($order['order_address']); ?></span>
                            <?php if ($hasUpdatedAt && !empty($order['order_updated_at'])): ?>
                                <span><i class="fa fa-refresh"></i> Updated <?php echo h(date('d M Y, h:i A', strtotime($order['order_updated_at']))); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="text-lg-right mt-3 mt-lg-0">
                        <div style="font-size:30px;font-weight:800;">EGP <?php echo number_format((float)$order['order_total'], 2); ?></div>
                        <a class="btn-soft mt-2" href="generate_pdf.php?pdf=<?php echo urlencode($order['order_no']); ?>">
                            <i class="fa fa-file-pdf-o mr-2"></i>Open Invoice
                        </a>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order['items'] as $item): ?>
                                <tr>
                                    <td><?php echo h($item['item_name']); ?></td>
                                    <td><?php echo h($item['qty']); ?></td>
                                    <td>EGP <?php echo number_format((float)$item['price'], 2); ?></td>
                                    <td>EGP <?php echo number_format((float)$item['total_price'], 2); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo statusClass($item['status'] ?? $order['order_status']); ?>">
                                            <?php echo h(statusLabel($item['status'] ?? $order['order_status'], $allowedStatuses)); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    <?php else: ?>
        <section class="panel p-4 p-lg-5 text-center">
            <h3 style="font-weight:800;">No orders yet</h3>
            <p style="color:var(--muted);">Start browsing products and your completed orders will appear here automatically.</p>
            <a class="btn-main" href="products.php?type=general_purpose">Shop Medicines</a>
        </section>
    <?php endif; ?>
</div>

<footer class="footer-clean">
    <div class="container d-flex justify-content-between flex-wrap">
        <span>Smart Pharmacy</span>
        <span>Order History</span>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>