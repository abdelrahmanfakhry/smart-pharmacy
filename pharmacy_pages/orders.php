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
$message = '';
$error = '';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$pharmacyStmt = mysqli_prepare(
    $conn,
    "SELECT p_id, p_name, p_email, p_username
     FROM pharmacy
     WHERE p_id = ? OR p_email = ? OR p_username = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($pharmacyStmt, 'sss', $sessionPharmacy, $sessionPharmacy, $sessionPharmacy);
mysqli_stmt_execute($pharmacyStmt);
$pharmacyRes = mysqli_stmt_get_result($pharmacyStmt);
if ($pharmacyRes && mysqli_num_rows($pharmacyRes) > 0) {
    $pharmacy = mysqli_fetch_assoc($pharmacyRes);
    $pharmacyId = (string)($pharmacy['p_id'] ?? '');
    $pharmacyName = (string)($pharmacy['p_name'] ?? $pharmacyName);
}

$allowedStatuses = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'processing' => 'Processing',
    'out_for_delivery' => 'Out for Delivery',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pharmacyId !== '') {
    $orderId = trim((string)($_POST['order_id'] ?? ''));
    $newStatus = trim((string)($_POST['status'] ?? ''));

    if ($orderId === '' || !array_key_exists($newStatus, $allowedStatuses)) {
        $error = 'Invalid order update request.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE orders
             SET status = ?
             WHERE id = ? AND pid = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'sss', $newStatus, $orderId, $pharmacyId);
        if (mysqli_stmt_execute($stmt)) {
            $message = 'Order status updated successfully.';
        } else {
            $error = 'Could not update order status.';
        }
    }
}

$filter = trim((string)($_GET['status'] ?? 'all'));
$orders = [];
$statusCounts = array_fill_keys(array_keys($allowedStatuses), 0);
$totalOrders = 0;

if ($pharmacyId !== '') {
    $countSql = "SELECT status, COUNT(*) AS cnt FROM orders WHERE pid = ? GROUP BY status";
    $countStmt = mysqli_prepare($conn, $countSql);
    mysqli_stmt_bind_param($countStmt, 's', $pharmacyId);
    mysqli_stmt_execute($countStmt);
    $countRes = mysqli_stmt_get_result($countStmt);
    if ($countRes) {
        while ($row = mysqli_fetch_assoc($countRes)) {
            $statusKey = (string)($row['status'] ?? 'pending');
            if (!isset($statusCounts[$statusKey])) {
                $statusCounts[$statusKey] = 0;
            }
            $statusCounts[$statusKey] = (int)$row['cnt'];
            $totalOrders += (int)$row['cnt'];
        }
    }

    $baseSelect = "
        SELECT
            o.id,
            o.cust_id,
            o.customer_name,
            o.address,
            o.date,
            o.order_no,
            o.item_name,
            o.price,
            o.qty,
            o.total_price,
            o.status,
            c.c_phnno AS customer_phone
        FROM orders o
        LEFT JOIN customer c ON c.c_email = o.cust_id
        WHERE o.pid = ?
    ";

    if ($filter !== 'all' && array_key_exists($filter, $allowedStatuses)) {
        $sql = $baseSelect . " AND o.status = ? ORDER BY o.id DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $pharmacyId, $filter);
    } else {
        $sql = $baseSelect . " ORDER BY o.id DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $pharmacyId);
    }

    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $orders[] = $row;
        }
    }
}

function badgeClass($status) {
    switch ($status) {
        case 'confirmed': return 'badge-info';
        case 'processing': return 'badge-primary';
        case 'out_for_delivery': return 'badge-warning';
        case 'delivered': return 'badge-success';
        case 'cancelled': return 'badge-danger';
        default: return 'badge-secondary';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <style>
        :root { --primary:#2563eb; --dark:#0f172a; --muted:#64748b; --card:#fff; --border:#dbe4f0; --radius:22px; --shadow:0 20px 50px rgba(15,23,42,.08); }
        body { margin:0; font-family:Arial,Helvetica,sans-serif; background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%); color:var(--dark); }
        .topbar { position:sticky; top:0; z-index:1000; background:rgba(255,255,255,.92); backdrop-filter:blur(14px); border-bottom:1px solid rgba(148,163,184,.2); box-shadow:0 8px 22px rgba(15,23,42,.05); }
        .brand { display:flex; align-items:center; gap:12px; text-decoration:none; color:var(--dark); font-weight:800; font-size:20px; }
        .brand img { width:44px; height:44px; border-radius:14px; background:#eff6ff; padding:7px; }
        .nav-link-custom { color:#334155; font-weight:700; text-decoration:none; margin-right:14px; padding:8px 2px; }
        .nav-link-custom:hover,.nav-link-custom.active { color:var(--primary); text-decoration:none; }
        .page-shell { padding:36px 0 60px; }
        .hero { background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%); color:#fff; border-radius:30px; padding:34px; box-shadow:0 24px 55px rgba(29,78,216,.22); }
        .metric-card,.table-card,.filter-card { background:var(--card); border:1px solid var(--border); border-radius:var(--radius); box-shadow:var(--shadow); }
        .metric-card { padding:20px; height:100%; }
        .metric-label { color:var(--muted); font-weight:700; margin-bottom:6px; }
        .metric-value { font-size:30px; font-weight:800; }
        .table-card,.filter-card { padding:22px; }
        .status-pill { display:inline-block; padding:8px 14px; border-radius:999px; background:#eff6ff; color:#1d4ed8; font-weight:700; text-decoration:none; margin:0 8px 8px 0; }
        .status-pill.active { background:#2563eb; color:#fff; }
        .status-select { min-width: 180px; }
        .small-muted { color:var(--muted); font-size:13px; }
        table { margin-bottom:0 !important; }
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="container py-2">
        <a class="brand" href="dashboard.php"><img src="../images/logo.png" alt="Smart Pharmacy"><span>Smart Pharmacy</span></a>
        <div class="ml-auto d-flex align-items-center flex-wrap">
            <a class="nav-link-custom" href="dashboard.php">Dashboard</a>
            <a class="nav-link-custom" href="inventory.php">Inventory</a>
            <a class="nav-link-custom" href="insert.php">Add Medicine</a>
            <a class="nav-link-custom active" href="orders.php">Orders</a>
            <a class="btn btn-sm btn-outline-primary" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container page-shell">
    <section class="hero mb-4">
        <h1 style="font-size:40px;font-weight:800;">Order management</h1>
        <p class="mb-0">Receive new orders, review customer delivery details, and move each order through its delivery status.</p>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-4 mb-4">
            <div class="metric-card">
                <div class="metric-label">Pharmacy</div>
                <div class="metric-value" style="font-size:26px;"><?php echo h($pharmacyName); ?></div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="metric-card">
                <div class="metric-label">Total Order Lines</div>
                <div class="metric-value"><?php echo number_format($totalOrders); ?></div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="metric-card">
                <div class="metric-label">Pending</div>
                <div class="metric-value"><?php echo number_format((int)($statusCounts['pending'] ?? 0)); ?></div>
            </div>
        </div>
    </div>

    <div class="filter-card mb-4">
        <h4 style="font-weight:800;">Filter by status</h4>
        <p class="small-muted">Use the status shortcuts to focus on new, active, or completed deliveries.</p>
        <div>
            <a class="status-pill <?php echo $filter === 'all' ? 'active' : ''; ?>" href="orders.php?status=all">All</a>
            <?php foreach ($allowedStatuses as $key => $label): ?>
                <a class="status-pill <?php echo $filter === $key ? 'active' : ''; ?>" href="orders.php?status=<?php echo urlencode($key); ?>">
                    <?php echo h($label); ?> (<?php echo number_format((int)($statusCounts[$key] ?? 0)); ?>)
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Orders received</h3>
                <p class="small-muted mb-0">Each row contains customer and delivery information for one order line.</p>
            </div>
        </div>

        <?php if ($orders): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order No</th>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th style="min-width: 260px;">Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?php echo h($order['order_no']); ?></strong><br>
                                    <span class="small-muted"><?php echo h($order['date']); ?></span>
                                </td>
                                <td>
                                    <?php echo h($order['customer_name']); ?><br>
                                    <span class="small-muted"><?php echo h($order['cust_id']); ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($order['customer_phone'])): ?>
                                        <?php echo h($order['customer_phone']); ?>
                                    <?php else: ?>
                                        <span class="small-muted">Not available</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo h($order['address']); ?></td>
                                <td>
                                    <?php echo h($order['item_name']); ?><br>
                                    <span class="small-muted">EGP <?php echo number_format((float)$order['price'], 2); ?> each</span>
                                </td>
                                <td><?php echo h($order['qty']); ?></td>
                                <td>EGP <?php echo number_format((float)$order['total_price'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo badgeClass($order['status']); ?>">
                                        <?php echo h($allowedStatuses[$order['status']] ?? ucfirst(str_replace('_', ' ', $order['status']))); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" class="form-inline">
                                        <input type="hidden" name="order_id" value="<?php echo h($order['id']); ?>">
                                        <select name="status" class="form-control status-select mr-2">
                                            <?php foreach ($allowedStatuses as $key => $label): ?>
                                                <option value="<?php echo h($key); ?>" <?php echo $order['status'] === $key ? 'selected' : ''; ?>>
                                                    <?php echo h($label); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="btn btn-primary" type="submit">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-light mb-0">No orders found for this pharmacy yet.</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>