<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['pharm_id'])) {
    header('Location: login.php');
    exit;
}

$sessionPharmacy = trim((string)$_SESSION['pharm_id']);
$pharmacyId = '';
$pharmacyName = 'Smart Pharmacy';

$stmt = mysqli_prepare(
    $conn,
    "SELECT p_id, p_name, p_email, p_username
     FROM pharmacy
     WHERE p_id = ? OR p_email = ? OR p_username = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'sss', $sessionPharmacy, $sessionPharmacy, $sessionPharmacy);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res && mysqli_num_rows($res) > 0) {
    $row = mysqli_fetch_assoc($res);
    $pharmacyId = (string)($row['p_id'] ?? '');
    $pharmacyName = (string)($row['p_name'] ?? $pharmacyName);
}

$totalRows = 0;
$totalRevenue = 0.0;
$recentRows = [];

if ($pharmacyId !== '') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS line_count, COALESCE(SUM(total_price), 0) AS revenue
         FROM orders
         WHERE pid = ?"
    );
    mysqli_stmt_bind_param($stmt, 's', $pharmacyId);
    mysqli_stmt_execute($stmt);
    $agg = mysqli_stmt_get_result($stmt);
    if ($agg && ($row = mysqli_fetch_assoc($agg))) {
        $totalRows = (int)$row['line_count'];
        $totalRevenue = (float)$row['revenue'];
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, cust_id, customer_name, address, date, order_no, total, item_name, price, qty, total_price, pid
         FROM orders
         WHERE pid = ?
         ORDER BY id DESC
         LIMIT 12"
    );
    mysqli_stmt_bind_param($stmt, 's', $pharmacyId);
    mysqli_stmt_execute($stmt);
    $orderRes = mysqli_stmt_get_result($stmt);
    if ($orderRes) {
        while ($row = mysqli_fetch_assoc($orderRes)) {
            $recentRows[] = $row;
        }
    }
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <style>
        :root {
            --primary:#2563eb;
            --dark:#0f172a;
            --muted:#64748b;
            --card:#fff;
            --border:#dbe4f0;
            --radius:22px;
            --shadow:0 20px 50px rgba(15,23,42,.08);
        }
        body {
            margin:0;
            font-family:Arial,Helvetica,sans-serif;
            background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);
            color:var(--dark);
        }
        .topbar {
            position:sticky;
            top:0;
            z-index:1000;
            background:rgba(255,255,255,.92);
            backdrop-filter:blur(14px);
            border-bottom:1px solid rgba(148,163,184,.2);
            box-shadow:0 8px 22px rgba(15,23,42,.05);
        }
        .brand {
            display:flex;
            align-items:center;
            gap:12px;
            text-decoration:none;
            color:var(--dark);
            font-weight:800;
            font-size:20px;
        }
        .brand img {
            width:44px;
            height:44px;
            border-radius:14px;
            background:#eff6ff;
            padding:7px;
        }
        .nav-link-custom {
            color:#334155;
            font-weight:700;
            text-decoration:none;
            margin-right:14px;
            padding:8px 2px;
        }
        .nav-link-custom:hover,
        .nav-link-custom.active {
            color:var(--primary);
            text-decoration:none;
        }
        .page-shell {
            padding:36px 0 60px;
        }
        .hero {
            background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%);
            color:#fff;
            border-radius:30px;
            padding:34px;
            box-shadow:0 24px 55px rgba(29,78,216,.22);
        }
        .metric-card,.table-card {
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--radius);
            box-shadow:var(--shadow);
        }
        .metric-card {
            padding:24px;
            height:100%;
        }
        .metric-label {
            color:var(--muted);
            font-weight:700;
            margin-bottom:6px;
        }
        .metric-value {
            font-size:34px;
            font-weight:800;
        }
        .table-card {
            padding:22px;
        }
        .export-btn {
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 10px 18px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .export-btn:hover {
            color: #fff;
            text-decoration: none;
            opacity: .95;
        }
        table {
            margin-bottom:0 !important;
        }
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="container py-2">
        <a class="brand" href="dashboard.php">
            <img src="../images/logo.png" alt="Smart Pharmacy">
            <span>Smart Pharmacy</span>
        </a>
        <div class="ml-auto d-flex align-items-center flex-wrap">
            <a class="nav-link-custom" href="dashboard.php">Dashboard</a>
            <a class="nav-link-custom" href="inventory.php">Inventory</a>
            <a class="nav-link-custom" href="insert.php">Add Medicine</a>
            <a class="nav-link-custom active" href="sales_report.php">Sales</a>
            <a class="btn btn-sm btn-outline-primary" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container page-shell">
    <section class="hero mb-4">
        <h1 style="font-size:40px;font-weight:800;">Sales report</h1>
        <p class="mb-0">Track pharmacy revenue and recent order activity in one place.</p>
    </section>

    <div class="row mb-4">
        <div class="col-md-4 mb-4">
            <div class="metric-card">
                <div class="metric-label">Pharmacy</div>
                <div class="metric-value" style="font-size:26px;"><?php echo h($pharmacyName); ?></div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="metric-card">
                <div class="metric-label">Order Lines</div>
                <div class="metric-value"><?php echo number_format($totalRows); ?></div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="metric-card">
                <div class="metric-label">Revenue</div>
                <div class="metric-value">EGP <?php echo number_format($totalRevenue, 2); ?></div>
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Recent orders</h3>
                <p style="color:#64748b;margin:0;">Latest order lines linked to this pharmacy.</p>
            </div>

            <a href="csv.php" class="export-btn mt-3 mt-md-0">
                Export CSV
            </a>
        </div>

        <?php if ($recentRows): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order No</th>
                            <th>Customer</th>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Unit Price</th>
                            <th>Total</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRows as $order): ?>
                            <tr>
                                <td><?php echo h($order['order_no']); ?></td>
                                <td><?php echo h($order['customer_name']); ?></td>
                                <td><?php echo h($order['item_name']); ?></td>
                                <td><?php echo h($order['qty']); ?></td>
                                <td>EGP <?php echo number_format((float)$order['price'], 2); ?></td>
                                <td>EGP <?php echo number_format((float)$order['total_price'], 2); ?></td>
                                <td><?php echo h($order['date']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-light mb-0">
                No sales recorded for this pharmacy yet.
                <div class="mt-3">
                    <a href="csv.php" class="export-btn">Export CSV</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>