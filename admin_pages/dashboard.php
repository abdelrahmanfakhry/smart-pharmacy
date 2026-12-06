<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../pharmacy_pages/login.php');
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Admin';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function table_exists(mysqli $conn, string $table): bool {
    $safe = mysqli_real_escape_string($conn, $table);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '$safe'");
    return $res && mysqli_num_rows($res) > 0;
}

function one_value(mysqli $conn, string $sql, $default = 0) {
    $res = mysqli_query($conn, $sql);
    if (!$res) {
        return $default;
    }
    $row = mysqli_fetch_row($res);
    return $row[0] ?? $default;
}

$totalPharmacies = (int) one_value($conn, "SELECT COUNT(*) FROM pharmacy", 0);
$totalCustomers  = (int) one_value($conn, "SELECT COUNT(*) FROM customer", 0);
$totalProducts   = (int) one_value($conn, "SELECT COUNT(*) FROM products", 0);
$totalOrders     = (int) one_value($conn, "SELECT COUNT(DISTINCT order_no) FROM orders", 0);
$totalRevenue    = (float) one_value($conn, "SELECT COALESCE(SUM(total_price),0) FROM orders", 0);

$totalCategories = 0;
if (table_exists($conn, 'categories')) {
    $totalCategories = (int) one_value($conn, "SELECT COUNT(*) FROM categories WHERE is_active = 1", 0);
}

$recentPharmacies = [];
$pharmacyRes = mysqli_query($conn, "
    SELECT p_id, p_name, p_email, p_city, p_phno, is_admin
    FROM pharmacy
    ORDER BY created_at DESC, p_id DESC
    LIMIT 6
");
if ($pharmacyRes) {
    while ($row = mysqli_fetch_assoc($pharmacyRes)) {
        $recentPharmacies[] = $row;
    }
}

$recentOrders = [];
$orderRes = mysqli_query($conn, "
    SELECT id, order_no, customer_name, item_name, qty, total_price, status, pid, date
    FROM orders
    ORDER BY id DESC
    LIMIT 8
");
if ($orderRes) {
    while ($row = mysqli_fetch_assoc($orderRes)) {
        $recentOrders[] = $row;
    }
}

function status_badge_class(string $status): string {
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
    <title>Admin Dashboard | Smart Pharmacy</title>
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
        .brand:hover{
            text-decoration:none;
            color:var(--dark);
        }
        .brand img{
            width:48px;
            height:48px;
            border-radius:15px;
            background:#eff6ff;
            padding:7px;
            box-shadow:0 8px 18px rgba(37,99,235,.16);
        }
        .brand-title{
            line-height:1.05;
            font-size:18px;
        }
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
        .nav-link-custom:hover,
        .nav-link-custom.active{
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
            padding:38px;
            box-shadow:0 24px 55px rgba(29,78,216,.22);
            position:relative;
            overflow:hidden;
        }
        .hero:before,.hero:after{
            content:"";
            position:absolute;
            border-radius:999px;
            background:rgba(255,255,255,.09);
        }
        .hero:before{
            width:280px;
            height:280px;
            right:-90px;
            top:-70px;
        }
        .hero:after{
            width:180px;
            height:180px;
            right:180px;
            bottom:-60px;
        }
        .mini-badge{
            display:inline-block;
            padding:8px 14px;
            border-radius:999px;
            background:rgba(255,255,255,.16);
            margin-bottom:14px;
            font-size:13px;
            font-weight:700;
        }
        .hero-side{
            background:rgba(255,255,255,.14);
            border:1px solid rgba(255,255,255,.14);
            border-radius:24px;
            padding:26px;
            backdrop-filter:blur(10px);
        }
        .hero-side-icon{
            width:74px;
            height:74px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            border-radius:20px;
            background:rgba(255,255,255,.18);
            font-size:28px;
            margin-bottom:16px;
        }
        .metric-card,
        .panel-card,
        .quick-card{
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--radius);
            box-shadow:var(--shadow);
        }
        .metric-card{
            padding:24px;
            height:100%;
        }
        .metric-icon{
            width:54px;
            height:54px;
            border-radius:16px;
            background:#dbeafe;
            color:var(--primary);
            display:inline-flex;
            align-items:center;
            justify-content:center;
            font-size:24px;
            margin-bottom:16px;
        }
        .metric-value{
            font-size:34px;
            font-weight:800;
            line-height:1;
        }
        .metric-label{
            color:var(--muted);
            font-weight:700;
            margin-top:8px;
        }
        .section-title{
            font-size:28px;
            font-weight:800;
            margin-bottom:8px;
        }
        .section-subtitle{
            color:var(--muted);
            margin-bottom:0;
        }
        .quick-card{
            display:block;
            padding:18px;
            text-decoration:none;
            color:var(--dark);
            height:100%;
            transition:.2s ease;
        }
        .quick-card:hover{
            transform:translateY(-4px);
            box-shadow:0 24px 48px rgba(15,23,42,.10);
            border-color:#bfdbfe;
            color:var(--primary);
            text-decoration:none;
        }
        .quick-card small{
            display:block;
            color:var(--muted);
            font-weight:600;
            margin-top:6px;
        }
        .panel-card{
            padding:22px;
        }
        .table thead th{
            border-top:none;
            color:#475569;
            font-size:13px;
            text-transform:uppercase;
            letter-spacing:.04em;
        }
        .table td{
            vertical-align:middle;
        }
        .badge-admin{
            background:#ede9fe;
            color:#6d28d9;
            padding:7px 10px;
            border-radius:999px;
            font-size:12px;
            font-weight:800;
        }
        .empty-note{
            color:var(--muted);
            padding:20px 0;
        }
        @media (min-width:992px){
            .navbar-expand-lg .navbar-collapse{
                display:flex!important;
                align-items:center;
                justify-content:space-between;
                flex-basis:auto;
                gap:12px;
                min-width:0;
            }
            .navbar-nav.main-nav{
                flex-direction:row;
            }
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
            .hero{
                padding:28px;
            }
            .hero-side{
                margin-top:18px;
            }
            .page-shell{
                padding-left:15px;
                padding-right:15px;
            }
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
                <li class="nav-item"><a class="nav-link-custom active" href="dashboard.php">Overview</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="pharmacies.php">Pharmacies</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="customers.php">Customers</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="categories.php">Categories</a></li>
            </ul>

            <div class="nav-actions">
                <a class="mini-link" href="../pharmacy_pages/login.php"><i class="fa fa-sign-in"></i> Login Page</a>
                <a class="btn btn-outline-primary logout-btn" href="../pharmacy_pages/logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="page-shell">
    <section class="hero mb-4">
        <span class="mini-badge">Welcome back, <?php echo h($adminName); ?></span>
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h1 class="mb-3" style="font-size:42px;font-weight:800;">Manage the full Smart Pharmacy system from one admin hub.</h1>
                <p class="mb-4">Review pharmacies, customers, products, orders, categories, and sales numbers from one cleaner dashboard before opening each management page.</p>
            </div>
            <div class="col-lg-5 mt-4 mt-lg-0">
                <div class="hero-side">
                    <div class="hero-side-icon"><i class="fa fa-shield"></i></div>
                    <h4 style="font-weight:800;">Admin control</h4>
                    <p class="mb-0" style="color:rgba(255,255,255,.88);">This area is reserved for system-level management, data review, and future control pages for all platform entities.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <div class="row">
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="metric-card">
                    <div class="metric-icon"><i class="fa fa-hospital-o"></i></div>
                    <div class="metric-value"><?php echo number_format($totalPharmacies); ?></div>
                    <div class="metric-label">Pharmacies</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="metric-card">
                    <div class="metric-icon"><i class="fa fa-users"></i></div>
                    <div class="metric-value"><?php echo number_format($totalCustomers); ?></div>
                    <div class="metric-label">Customers</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="metric-card">
                    <div class="metric-icon"><i class="fa fa-medkit"></i></div>
                    <div class="metric-value"><?php echo number_format($totalProducts); ?></div>
                    <div class="metric-label">Products</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="metric-card">
                    <div class="metric-icon"><i class="fa fa-shopping-bag"></i></div>
                    <div class="metric-value"><?php echo number_format($totalOrders); ?></div>
                    <div class="metric-label">Orders</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="metric-card">
                    <div class="metric-icon"><i class="fa fa-th-large"></i></div>
                    <div class="metric-value"><?php echo number_format($totalCategories); ?></div>
                    <div class="metric-label">Categories</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6 mb-4">
                <div class="metric-card">
                    <div class="metric-icon"><i class="fa fa-line-chart"></i></div>
                    <div class="metric-value" style="font-size:26px;">EGP <?php echo number_format($totalRevenue, 2); ?></div>
                    <div class="metric-label">Revenue</div>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h2 class="section-title">Quick management</h2>
                <p class="section-subtitle">Open the main admin sections directly from here.</p>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <a class="quick-card" href="pharmacies.php">
                    <i class="fa fa-hospital-o"></i> Pharmacies
                    <small>Review and manage pharmacy accounts.</small>
                </a>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <a class="quick-card" href="customers.php">
                    <i class="fa fa-users"></i> Customers
                    <small>Check customer accounts and details.</small>
                </a>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <a class="quick-card" href="products.php">
                    <i class="fa fa-medkit"></i> Products
                    <small>Manage all listed products.</small>
                </a>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <a class="quick-card" href="orders.php">
                    <i class="fa fa-shopping-cart"></i> Orders
                    <small>Review all platform orders.</small>
                </a>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <a class="quick-card" href="categories.php">
                    <i class="fa fa-th-large"></i> Categories
                    <small>Control dynamic category records.</small>
                </a>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <a class="quick-card" href="../front_page.php">
                    <i class="fa fa-home"></i> Front Page
                    <small>Return to the public entry page.</small>
                </a>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="panel-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h3 style="font-size:24px;font-weight:800;margin:0;">Recent Pharmacies</h3>
                            <p class="section-subtitle">Latest pharmacy records in the system.</p>
                        </div>
                        <a href="pharmacies.php" class="btn btn-outline-primary">View All</a>
                    </div>

                    <?php if ($recentPharmacies): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>City</th>
                                        <th>Phone</th>
                                        <th>Type</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentPharmacies as $pharmacy): ?>
                                        <tr>
                                            <td><?php echo h($pharmacy['p_id']); ?></td>
                                            <td>
                                                <strong><?php echo h($pharmacy['p_name']); ?></strong><br>
                                                <span style="color:#64748b;font-size:13px;"><?php echo h($pharmacy['p_email']); ?></span>
                                            </td>
                                            <td><?php echo h($pharmacy['p_city']); ?></td>
                                            <td><?php echo h($pharmacy['p_phno']); ?></td>
                                            <td>
                                                <?php if ((int)($pharmacy['is_admin'] ?? 0) === 1): ?>
                                                    <span class="badge-admin">Admin</span>
                                                <?php else: ?>
                                                    <span class="badge badge-light">Pharmacy</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-note">No pharmacy records found.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="panel-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h3 style="font-size:24px;font-weight:800;margin:0;">Recent Orders</h3>
                            <p class="section-subtitle">Latest order rows across the whole platform.</p>
                        </div>
                        <a href="orders.php" class="btn btn-outline-primary">View All</a>
                    </div>

                    <?php if ($recentOrders): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Customer</th>
                                        <th>Item</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td>
                                                <strong>#<?php echo h($order['order_no']); ?></strong><br>
                                                <span style="color:#64748b;font-size:13px;"><?php echo h($order['date']); ?></span>
                                            </td>
                                            <td><?php echo h($order['customer_name']); ?></td>
                                            <td><?php echo h($order['item_name']); ?></td>
                                            <td>EGP <?php echo number_format((float)$order['total_price'], 2); ?></td>
                                            <td>
                                                <span class="badge <?php echo status_badge_class((string)($order['status'] ?? 'pending')); ?>">
                                                    <?php echo h(ucwords(str_replace('_', ' ', (string)($order['status'] ?? 'pending')))); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-note">No orders found yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>