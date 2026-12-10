<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../pharmacy_pages/login.php');
    exit;
}

$message = '';
$error = '';
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? 'all');

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$allowedStatuses = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'processing' => 'Processing',
    'out_for_delivery' => 'Out for Delivery',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

function order_exists(mysqli $conn, string $id): bool {
    $safe = mysqli_real_escape_string($conn, $id);
    $res = mysqli_query($conn, "SELECT id FROM orders WHERE id='$safe' LIMIT 1");
    return $res && mysqli_num_rows($res) === 1;
}

/*
|--------------------------------------------------------------------------
| Update Order Status
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_order_status'])) {
    $orderId = trim((string)($_POST['order_id'] ?? ''));
    $newStatus = trim((string)($_POST['status'] ?? ''));

    if ($orderId === '' || !isset($allowedStatuses[$newStatus])) {
        $error = 'Invalid order status update request.';
    } elseif (!order_exists($conn, $orderId)) {
        $error = 'Order row was not found.';
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $newStatus, $orderId);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Order status updated successfully.';
            } else {
                $error = 'Could not update order status.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare order update request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Delete Order Row
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $orderId = trim((string)($_POST['order_id'] ?? ''));

    if ($orderId === '') {
        $error = 'Invalid order delete request.';
    } elseif (!order_exists($conn, $orderId)) {
        $error = 'Order row was not found.';
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM orders WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $orderId);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Order row deleted successfully.';
            } else {
                $error = 'Could not delete order row.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare order delete request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Counts
|--------------------------------------------------------------------------
*/
$statusCounts = array_fill_keys(array_keys($allowedStatuses), 0);
$totalRows = 0;
$totalRevenue = 0.0;

$countRes = mysqli_query($conn, "SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status");
if ($countRes) {
    while ($row = mysqli_fetch_assoc($countRes)) {
        $status = (string)($row['status'] ?? 'pending');
        if (!isset($statusCounts[$status])) {
            $statusCounts[$status] = 0;
        }
        $statusCounts[$status] = (int)$row['cnt'];
        $totalRows += (int)$row['cnt'];
    }
}

$aggRes = mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) AS total_revenue FROM orders");
if ($aggRes && ($aggRow = mysqli_fetch_assoc($aggRes))) {
    $totalRevenue = (float)($aggRow['total_revenue'] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Fetch Orders
|--------------------------------------------------------------------------
*/
$whereParts = [];

if ($search !== '') {
    $safe = mysqli_real_escape_string($conn, $search);
    $whereParts[] = "(order_no LIKE '%$safe%' OR customer_name LIKE '%$safe%' OR cust_id LIKE '%$safe%' OR item_name LIKE '%$safe%' OR pid LIKE '%$safe%')";
}

if ($statusFilter !== 'all' && isset($allowedStatuses[$statusFilter])) {
    $safeStatus = mysqli_real_escape_string($conn, $statusFilter);
    $whereParts[] = "status = '$safeStatus'";
}

$whereSql = '';
if (!empty($whereParts)) {
    $whereSql = 'WHERE ' . implode(' AND ', $whereParts);
}

$orders = [];
$sql = "
    SELECT id, cust_id, customer_name, address, date, order_no, total, item_name, price, qty, total_price, pid, status
    FROM orders
    $whereSql
    ORDER BY id DESC
";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $orders[] = $row;
    }
}

$visibleRows = count($orders);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders | Smart Pharmacy Admin</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        :root{
            --primary:#2563eb;
            --dark:#0f172a;
            --muted:#64748b;
            --card:#ffffff;
            --border:#dbe4f0;
            --radius:24px;
            --shadow:0 20px 50px rgba(15,23,42,.08);
        }
        *{box-sizing:border-box}
        body{
            margin:0;
            font-family:Arial,Helvetica,sans-serif;
            background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);
            color:var(--dark);
        }
        .topbar{
            position:sticky;
            top:0;
            z-index:1000;
            background:rgba(255,255,255,.94);
            backdrop-filter:blur(14px);
            border-bottom:1px solid rgba(148,163,184,.16);
            box-shadow:0 10px 28px rgba(15,23,42,.05);
        }
        .topbar-shell{
            max-width:1480px;
            width:100%;
            padding:0 24px;
            display:grid;
            grid-template-columns:auto minmax(0,1fr);
            align-items:center;
            gap:18px;
        }
        .brand{
            display:flex;
            align-items:center;
            gap:12px;
            text-decoration:none;
            color:var(--dark);
            font-weight:800;
        }
        .brand:hover{text-decoration:none;color:var(--dark)}
        .brand img{
            width:48px;
            height:48px;
            border-radius:15px;
            background:#eff6ff;
            padding:7px;
            box-shadow:0 8px 18px rgba(37,99,235,.16);
        }
        .brand-title{line-height:1.05;font-size:18px}
        .brand small{
            display:block;
            color:var(--muted);
            font-size:11px;
            font-weight:700;
            letter-spacing:.7px;
            text-transform:uppercase;
            margin-top:4px;
        }
        .main-nav{
            display:flex;
            align-items:center;
            justify-content:center;
            gap:6px;
            flex-wrap:nowrap;
            margin:0 12px;
            min-width:0;
            flex:1 1 auto;
        }
        .nav-link-custom{
            color:#334155;
            font-weight:700;
            text-decoration:none;
            position:relative;
            padding:10px 14px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            border-radius:12px;
            white-space:nowrap;
            font-size:15px;
            transition:.2s ease;
        }
        .nav-link-custom:hover,.nav-link-custom.active{
            color:var(--primary);
            background:#eff6ff;
            text-decoration:none;
        }
        .nav-link-custom.active:after{
            content:"";
            position:absolute;
            left:14px;
            right:14px;
            bottom:6px;
            height:3px;
            border-radius:999px;
            background:linear-gradient(90deg,var(--primary),#60a5fa);
        }
        .nav-actions{
            display:flex;
            align-items:center;
            gap:8px;
            margin-left:auto;
            flex-shrink:0;
        }
        .mini-link{
            display:inline-flex;
            align-items:center;
            gap:8px;
            color:#334155;
            text-decoration:none;
            padding:10px 12px;
            border-radius:12px;
            font-weight:700;
            white-space:nowrap;
            transition:.2s ease;
        }
        .mini-link:hover{
            background:#eff6ff;
            color:var(--primary);
            text-decoration:none;
        }
        .logout-btn{
            border-radius:12px;
            padding:10px 18px;
            font-weight:700;
            white-space:nowrap;
        }
        .page-shell{
            max-width:1480px;
            margin:0 auto;
            padding:34px 24px 60px;
        }
        .hero{
            background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 58%,#38bdf8 100%);
            color:#fff;
            border-radius:30px;
            padding:36px;
            box-shadow:0 24px 55px rgba(29,78,216,.22);
        }
        .metric-card,.panel-card{
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--radius);
            box-shadow:var(--shadow);
        }
        .metric-card{
            padding:22px;
            height:100%;
        }
        .metric-label{
            color:var(--muted);
            font-weight:700;
            margin-bottom:6px;
        }
        .metric-value{
            font-size:30px;
            font-weight:800;
        }
        .panel-card{
            padding:22px;
        }
        .search-box .form-control,
        .status-select{
            height:52px;
            border-radius:14px;
            border:1px solid #cbd5e1;
        }
        .btn-main{
            background:linear-gradient(135deg,var(--primary) 0%,#1e40af 100%);
            color:#fff;
            border:none;
            border-radius:14px;
            padding:12px 18px;
            font-weight:800;
        }
        .btn-main:hover{color:#fff;opacity:.96}
        .small-muted{color:var(--muted);font-size:13px}
        .table thead th{
            border-top:none;
            color:#475569;
            font-size:13px;
            text-transform:uppercase;
            letter-spacing:.04em;
        }
        .table td{vertical-align:middle}
        .status-pill{
            display:inline-flex;
            align-items:center;
            padding:7px 12px;
            border-radius:999px;
            font-size:12px;
            font-weight:800;
        }
        .status-pending{background:#e5e7eb;color:#374151}
        .status-confirmed{background:#dbeafe;color:#1d4ed8}
        .status-processing{background:#dbeafe;color:#1e40af}
        .status-out_for_delivery{background:#fef3c7;color:#a16207}
        .status-delivered{background:#dcfce7;color:#166534}
        .status-cancelled{background:#fee2e2;color:#b91c1c}
        @media (min-width:992px){
            .navbar-expand-lg .navbar-collapse{
                display:flex!important;
                align-items:center;
                justify-content:space-between;
                flex-basis:auto;
                gap:12px;
                min-width:0;
            }
            .navbar-nav.main-nav{flex-direction:row}
        }
        @media (max-width:991px){
            .topbar-shell{
                display:flex;
                flex-wrap:wrap;
                gap:10px;
                padding-left:15px;
                padding-right:15px;
            }
            .main-nav,.nav-actions{
                flex-direction:column;
                align-items:stretch;
                width:100%;
                margin:0;
                gap:6px;
            }
            .nav-link-custom,.mini-link,.logout-btn{
                width:100%;
                justify-content:flex-start;
            }
            .page-shell{
                padding-left:15px;
                padding-right:15px;
            }
            .hero{padding:26px}
        }
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="container-fluid topbar-shell py-2">
        <a class="brand" href="dashboard.php">
            <img src="../images/logo.png" alt="Smart Pharmacy Logo">
            <div class="brand-title">
                <span>Smart Pharmacy</span>
                <small>admin panel</small>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav main-nav">
                <li class="nav-item"><a class="nav-link-custom" href="dashboard.php">Overview</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="pharmacies.php">Pharmacies</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="customers.php">Customers</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link-custom active" href="orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="categories.php">Categories</a></li>
            </ul>

            <div class="nav-actions">
                <a class="mini-link" href="dashboard.php"><i class="fa fa-dashboard"></i> Dashboard</a>
                <a class="btn btn-outline-primary logout-btn" href="../pharmacy_pages/logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="page-shell">
    <section class="hero mb-4">
        <h1 style="font-size:40px;font-weight:800;">Manage orders</h1>
        <p class="mb-0">Review all order rows, search system-wide orders, update delivery status, and remove invalid rows when needed.</p>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">All Order Rows</div>
                <div class="metric-value"><?php echo number_format($totalRows); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Visible Rows</div>
                <div class="metric-value"><?php echo number_format($visibleRows); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Pending Rows</div>
                <div class="metric-value"><?php echo number_format((int)($statusCounts['pending'] ?? 0)); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Revenue</div>
                <div class="metric-value">EGP <?php echo number_format($totalRevenue, 2); ?></div>
            </div>
        </div>
    </div>

    <div class="panel-card mb-4 search-box">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Search and filter orders</h3>
                <p class="small-muted mb-0">Search by order number, customer, email, item, or pharmacy id, then filter by status.</p>
            </div>
        </div>

        <form method="get">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-3 mb-lg-0">
                    <input class="form-control" type="text" name="search" placeholder="Search orders..." value="<?php echo h($search); ?>">
                </div>
                <div class="col-lg-3 mb-3 mb-lg-0">
                    <select class="form-control status-select" name="status">
                        <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                        <?php foreach ($allowedStatuses as $key => $label): ?>
                            <option value="<?php echo h($key); ?>" <?php echo $statusFilter === $key ? 'selected' : ''; ?>>
                                <?php echo h($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3">
                    <div class="d-flex">
                        <button class="btn-main flex-fill mr-2" type="submit"><i class="fa fa-search mr-2"></i>Apply</button>
                        <a class="btn btn-outline-secondary flex-fill" href="orders.php">Clear</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Order records</h3>
                <p class="small-muted mb-0">Each row represents one order item saved in the system.</p>
            </div>
        </div>

        <?php if ($orders): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Item</th>
                            <th>Pharmacy</th>
                            <th>Qty</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th style="min-width:280px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php $statusKey = (string)($order['status'] ?? 'pending'); ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo h($order['order_no']); ?></strong><br>
                                    <span class="small-muted">Row ID: <?php echo h($order['id']); ?></span><br>
                                    <span class="small-muted"><?php echo h($order['date']); ?></span>
                                </td>
                                <td>
                                    <strong><?php echo h($order['customer_name']); ?></strong><br>
                                    <span class="small-muted"><?php echo h($order['cust_id']); ?></span><br>
                                    <span class="small-muted"><?php echo h($order['address']); ?></span>
                                </td>
                                <td>
                                    <strong><?php echo h($order['item_name']); ?></strong><br>
                                    <span class="small-muted">EGP <?php echo number_format((float)$order['price'], 2); ?> each</span>
                                </td>
                                <td><?php echo h($order['pid']); ?></td>
                                <td><?php echo h($order['qty']); ?></td>
                                <td>EGP <?php echo number_format((float)$order['total_price'], 2); ?></td>
                                <td>
                                    <span class="status-pill status-<?php echo h($statusKey); ?>">
                                        <?php echo h($allowedStatuses[$statusKey] ?? ucfirst(str_replace('_', ' ', $statusKey))); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap" style="gap:8px;">
                                        <form method="post" class="d-flex flex-wrap" style="gap:8px;">
                                            <input type="hidden" name="order_id" value="<?php echo h($order['id']); ?>">
                                            <select name="status" class="form-control" style="min-width:170px;height:38px;">
                                                <?php foreach ($allowedStatuses as $key => $label): ?>
                                                    <option value="<?php echo h($key); ?>" <?php echo $statusKey === $key ? 'selected' : ''; ?>>
                                                        <?php echo h($label); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" name="save_order_status" class="btn btn-outline-primary btn-sm">Save</button>
                                        </form>

                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this order row?');">
                                            <input type="hidden" name="order_id" value="<?php echo h($order['id']); ?>">
                                            <button type="submit" name="delete_order" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-light mb-0">No order rows found.</div>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>