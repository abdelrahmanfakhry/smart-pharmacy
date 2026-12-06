<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['pharm_id']) || $_SESSION['pharm_id'] === '') {
    header('Location: login.php');
    exit;
}

$pharmId = mysqli_real_escape_string($conn, (string)$_SESSION['pharm_id']);
$pharmName = $_SESSION['pharm_name'] ?? 'Pharmacy';
$pharmCity = '';
$pharmEmail = '';

$pharmacyRes = mysqli_query($conn, "SELECT p_name, p_city, p_email FROM pharmacy WHERE p_id='$pharmId' LIMIT 1");
if ($pharmacyRes && mysqli_num_rows($pharmacyRes) === 1) {
    $p = mysqli_fetch_assoc($pharmacyRes);
    $pharmName = $p['p_name'] ?: $pharmName;
    $pharmCity = $p['p_city'] ?? '';
    $pharmEmail = $p['p_email'] ?? '';
}

function one_value($conn, $sql, $field = null) {
    $res = mysqli_query($conn, $sql);
    if (!$res) return 0;
    $row = mysqli_fetch_assoc($res);
    if (!$row) return 0;
    if ($field !== null && isset($row[$field])) return $row[$field] ?? 0;
    $vals = array_values($row);
    return $vals[0] ?? 0;
}

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function product_img($img) {
    return $img ? '../medicine_images/' . rawurlencode($img) : '../images/logo.png';
}

$totalProducts = (int) one_value($conn, "SELECT COUNT(*) FROM products WHERE pharmacy_id='$pharmId'");
$totalUnits = (int) one_value($conn, "SELECT COALESCE(SUM(med_qty),0) FROM products WHERE pharmacy_id='$pharmId'");
$lowStockCount = (int) one_value($conn, "SELECT COUNT(*) FROM products WHERE pharmacy_id='$pharmId' AND COALESCE(med_qty,0) <= 10");
$totalSales = (float) one_value($conn, "SELECT COALESCE(SUM(total_price),0) FROM orders WHERE pid='$pharmId'");
$totalOrders = (int) one_value($conn, "SELECT COUNT(DISTINCT order_no) FROM orders WHERE pid='$pharmId'");

$recentProducts = [];
$r1 = mysqli_query($conn, "SELECT id, med_name, company, category, med_qty, price, image_name FROM products WHERE pharmacy_id='$pharmId' ORDER BY id DESC LIMIT 6");
if ($r1) {
    while ($row = mysqli_fetch_assoc($r1)) {
        $recentProducts[] = $row;
    }
}

$recentOrders = [];
$r2 = mysqli_query($conn, "SELECT order_no, item_name, qty, total_price, date FROM orders WHERE pid='$pharmId' ORDER BY date DESC, order_no DESC LIMIT 6");
if ($r2) {
    while ($row = mysqli_fetch_assoc($r2)) {
        $recentOrders[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Dashboard | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        :root{
            --primary:#2563eb;
            --primary-dark:#0f172a;
            --bg:#f3f7ff;
            --card:#fff;
            --text:#0f172a;
            --muted:#64748b;
            --border:#dbe6f5;
            --shadow:0 20px 45px rgba(15,23,42,.08);
            --radius:22px
        }

        *{box-sizing:border-box}

        body{
            margin:0;
            background:linear-gradient(180deg,#edf4ff 0%,#f7fbff 100%);
            font-family:Arial,Helvetica,sans-serif;
            color:var(--text)
        }

        .topbar{
            position:sticky;
            top:0;
            z-index:1000;
            background:rgba(255,255,255,.94);
            backdrop-filter:blur(16px);
            border-bottom:1px solid rgba(148,163,184,.14);
            box-shadow:0 10px 30px rgba(15,23,42,.05)
        }

        .topbar-shell{
            max-width:1480px;
            width:100%;
            padding:0 20px;
            display:flex;
            align-items:center;
            gap:16px
        }

        .brand{
            display:flex;
            align-items:center;
            gap:12px;
            text-decoration:none;
            color:var(--primary-dark);
            font-weight:800;
            flex-shrink:0
        }

        .brand img{
            width:48px;
            height:48px;
            border-radius:15px;
            background:#eff6ff;
            padding:7px;
            box-shadow:0 8px 18px rgba(37,99,235,.16)
        }

        .brand-title{
            line-height:1.05;
            font-size:18px
        }

        .brand small{
            display:block;
            color:var(--muted);
            font-size:11px;
            font-weight:700;
            letter-spacing:.7px;
            text-transform:uppercase;
            margin-top:4px
        }

        .main-nav{
            display:flex;
            align-items:center;
            justify-content:center;
            gap:4px;
            flex-wrap:wrap;
            margin:0 8px;
            min-width:0;
            flex:1 1 auto
        }

        .nav-link-custom{
            color:#334155;
            font-weight:700;
            text-decoration:none;
            position:relative;
            padding:10px 12px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            border-radius:12px;
            white-space:nowrap;
            font-size:14px;
            transition:.2s ease
        }

        .nav-link-custom:hover,
        .nav-link-custom.active{
            color:var(--primary);
            background:#eff6ff;
            text-decoration:none
        }

        .nav-link-custom.active:after{
            content:"";
            position:absolute;
            left:14px;
            right:14px;
            bottom:6px;
            height:3px;
            border-radius:999px;
            background:linear-gradient(90deg,var(--primary),#60a5fa)
        }

        .nav-actions{
            display:flex;
            align-items:center;
            gap:10px;
            flex-shrink:0;
            margin-left:auto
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
            transition:.2s ease
        }

        .mini-link:hover{
            background:#eff6ff;
            color:var(--primary);
            text-decoration:none
        }

        .quick-btn{
            background:#eff6ff;
            color:var(--primary)
        }

        .logout-btn{
            border-radius:12px;
            padding:10px 18px;
            font-weight:700;
            white-space:nowrap
        }

        .hero{
            background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 58%,#22c55e 100%);
            color:#fff;
            border-radius:30px;
            padding:42px;
            box-shadow:0 25px 60px rgba(29,78,216,.22);
            position:relative;
            overflow:hidden
        }

        .hero:before,
        .hero:after{
            content:"";
            position:absolute;
            border-radius:999px;
            background:rgba(255,255,255,.09)
        }

        .hero:before{
            width:280px;
            height:280px;
            right:-90px;
            top:-70px
        }

        .hero:after{
            width:180px;
            height:180px;
            right:180px;
            bottom:-60px
        }

        .mini-badge{
            display:inline-block;
            padding:8px 14px;
            border-radius:999px;
            background:rgba(255,255,255,.16);
            margin-bottom:14px;
            font-size:13px;
            font-weight:700
        }

        .hero-side{
            background:rgba(255,255,255,.14);
            border:1px solid rgba(255,255,255,.14);
            border-radius:24px;
            padding:28px;
            backdrop-filter:blur(10px)
        }

        .hero-side-icon{
            width:76px;
            height:76px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            border-radius:20px;
            background:rgba(255,255,255,.18);
            font-size:28px;
            margin-bottom:18px
        }

        .stat-card,.table-card,.product-card{
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--radius);
            box-shadow:var(--shadow)
        }

        .stat-card{
            padding:24px;
            height:100%
        }

        .stat-icon{
            width:54px;
            height:54px;
            border-radius:16px;
            background:#dbeafe;
            color:var(--primary);
            display:inline-flex;
            align-items:center;
            justify-content:center;
            font-size:24px;
            margin-bottom:16px
        }

        .stat-value{
            font-size:28px;
            font-weight:800;
            line-height:1
        }

        .stat-label{
            color:var(--muted);
            font-weight:700;
            margin-top:8px
        }

        .section-title{
            font-size:28px;
            font-weight:800;
            margin-bottom:8px
        }

        .section-subtitle{
            color:var(--muted);
            margin-bottom:0
        }

        .quick-grid a{
            display:block;
            padding:18px;
            border:1px solid var(--border);
            border-radius:18px;
            text-decoration:none;
            color:var(--text);
            font-weight:800;
            background:#fff;
            transition:.2s ease;
            height:100%
        }

        .quick-grid a:hover{
            transform:translateY(-4px);
            box-shadow:var(--shadow);
            border-color:#bfdbfe;
            color:var(--primary)
        }

        .quick-grid small{
            display:block;
            color:var(--muted);
            font-weight:600;
            margin-top:6px
        }

        .product-card{
            overflow:hidden;
            height:100%
        }

        .product-card img{
            width:100%;
            height:190px;
            object-fit:cover;
            background:#eef2ff
        }

        .product-card .body{
            padding:18px
        }

        .badge-soft{
            display:inline-block;
            padding:6px 10px;
            border-radius:999px;
            background:#eff6ff;
            color:var(--primary);
            font-size:12px;
            font-weight:800
        }

        .stock-low{
            background:#fff1f2;
            color:#e11d48
        }

        .table-card{
            padding:22px
        }

        .table thead th{
            border-top:none;
            color:#475569;
            font-size:13px;
            text-transform:uppercase;
            letter-spacing:.04em
        }

        .table td{
            vertical-align:middle
        }

        .empty-note{
            padding:26px;
            color:var(--muted)
        }

        @media (min-width:992px){
            .navbar-expand-lg .navbar-collapse{
                display:flex!important;
                align-items:center;
                justify-content:space-between;
                flex-basis:auto;
                gap:10px;
                min-width:0;
                flex:1 1 auto
            }

            .navbar-nav.main-nav{
                flex-direction:row
            }
        }

        @media (max-width:1199px){
            .topbar-shell{
                padding:0 14px;
                gap:10px
            }

            .brand img{
                width:42px;
                height:42px
            }

            .brand-title{
                font-size:16px
            }

            .nav-link-custom{
                padding:9px 10px;
                font-size:13px
            }

            .mini-link{
                padding:9px 10px;
                font-size:13px
            }

            .logout-btn{
                padding:9px 14px;
                font-size:13px
            }
        }

        @media (max-width:991px){
            .topbar-shell{
                display:flex;
                flex-wrap:wrap;
                gap:10px;
                padding-left:15px;
                padding-right:15px
            }

            .main-nav,
            .nav-actions{
                flex-direction:column;
                align-items:stretch;
                width:100%;
                margin:0;
                gap:6px
            }

            .nav-link-custom,
            .mini-link,
            .logout-btn{
                width:100%;
                justify-content:flex-start
            }

            .hero{
                padding:28px
            }

            .hero-side{
                margin-top:18px
            }
        }
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="container-fluid topbar-shell py-2">
        <a class="brand" href="dashboard.php">
            <img src="images/logo.png" alt="Smart Pharmacy Logo">
            <div class="brand-title">
                <span>Smart Pharmacy</span>
                <small>pharmacy panel</small>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav main-nav">
                <li class="nav-item"><a class="nav-link-custom active" href="dashboard.php">Overview</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="inventory.php">Inventory</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="insert.php">Add Medicine</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="sales_report.php">Sales</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="profile.php">Profile</a></li>
            </ul>

            <div class="nav-actions">
                <a class="mini-link quick-btn" href="insert.php"><i class="fa fa-plus-circle"></i> Add</a>
                <a class="btn btn-outline-primary logout-btn" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4 py-lg-5">
    <section class="hero mb-4">
        <span class="mini-badge">Welcome back, <?php echo h($pharmName); ?></span>
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h1 class="mb-3" style="font-size:42px;font-weight:800;">Manage your pharmacy from one clean control hub.</h1>
                <p class="mb-4">Review stock, add medicines, check recent orders, and watch low-stock items without relying on the broken legacy layout.</p>
                <div>
                    <a href="insert.php" class="btn btn-light mr-2 mb-2" style="font-weight:800;border-radius:16px;padding:12px 20px;">Add Medicine</a>
                    <a href="inventory.php" class="btn btn-outline-light mr-2 mb-2" style="font-weight:800;border-radius:16px;padding:12px 20px;">Open Inventory</a>
                    <a href="orders.php" class="btn btn-outline-light mb-2" style="font-weight:800;border-radius:16px;padding:12px 20px;">Open Orders</a>
                </div>
            </div>

            <div class="col-lg-5 mt-4 mt-lg-0">
                <div class="hero-side">
                    <div class="hero-side-icon"><i class="fa fa-medkit"></i></div>
                    <h4 style="font-weight:800;">Pharmacy status</h4>
                    <p class="mb-1" style="color:rgba(255,255,255,.9)"><?php echo h($pharmCity ?: 'City not set yet'); ?></p>
                    <p class="mb-0" style="color:rgba(255,255,255,.82)"><?php echo h($pharmEmail ?: 'Update profile to complete pharmacy info'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <div class="row">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-cube"></i></div>
                    <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
                    <div class="stat-label">Medicines listed</div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-archive"></i></div>
                    <div class="stat-value"><?php echo number_format($totalUnits); ?></div>
                    <div class="stat-label">Units in stock</div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-shopping-bag"></i></div>
                    <div class="stat-value"><?php echo number_format($totalOrders); ?></div>
                    <div class="stat-label">Orders recorded</div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa fa-line-chart"></i></div>
                    <div class="stat-value">EGP <?php echo number_format($totalSales, 2); ?></div>
                    <div class="stat-label">Total sales</div>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h2 class="section-title">Quick actions</h2>
                <p class="section-subtitle">Jump directly to the pages the pharmacy needs most.</p>
            </div>
        </div>

        <div class="row quick-grid">
            <div class="col-lg-3 col-md-6 mb-4">
                <a href="insert.php">
                    <i class="fa fa-plus-circle"></i> Add medicine
                    <small>Create a new product and upload its image.</small>
                </a>
            </div>

   

            <div class="col-lg-3 col-md-6 mb-4">
                <a href="orders.php">
                    <i class="fa fa-shopping-bag"></i> Orders
                    <small>Review customer orders and update delivery status.</small>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <a href="sales_report.php">
                    <i class="fa fa-bar-chart"></i> Sales report
                    <small>Review sales totals and exported reporting pages.</small>
                </a>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <a href="display.php">
                    <i class="fa fa-th-large"></i> Display medicines
                    <small>Open a simplified visual list of available products.</small>
                </a>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <div class="row">
            <div class="col-lg-7 mb-4">
                <div class="table-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h3 style="font-size:24px;font-weight:800;margin:0;">Recent medicines</h3>
                            <p class="section-subtitle">Latest items added to this pharmacy.</p>
                        </div>
                        <a href="inventory.php" class="btn btn-outline-primary">View all</a>
                    </div>

                    <?php if ($recentProducts): ?>
                        <div class="row">
                            <?php foreach ($recentProducts as $product): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="product-card">
                                        <img src="<?php echo h(product_img($product['image_name'] ?? '')); ?>" alt="<?php echo h($product['med_name'] ?? 'Product'); ?>">
                                        <div class="body">
                                            <div class="mb-2">
                                                <span class="badge-soft <?php echo ((int)($product['med_qty'] ?? 0) <= 10) ? 'stock-low' : ''; ?>">
                                                    <?php echo ((int)($product['med_qty'] ?? 0) <= 10) ? 'Low stock' : 'In stock'; ?>
                                                </span>
                                            </div>
                                            <h5 style="font-weight:800;"><?php echo h($product['med_name'] ?? ''); ?></h5>
                                            <div style="color:#64748b;font-size:14px;">
                                                <?php echo h($product['company'] ?? ''); ?>
                                                <?php if(!empty($product['category'])) echo ' • ' . h($product['category']); ?>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <strong>EGP <?php echo number_format((float)($product['price'] ?? 0), 2); ?></strong>
                                                <span style="color:#64748b;">Qty: <?php echo (int)($product['med_qty'] ?? 0); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-note">No medicines added yet. Start by adding the first item to your inventory.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5 mb-4">
                <div class="table-card h-100">
                    <h3 style="font-size:24px;font-weight:800;margin-bottom:6px;">Low-stock attention</h3>
                    <p class="section-subtitle mb-3">Products with quantity 10 or less need restocking soon.</p>
                    <div class="mb-3">
                        <span class="badge-soft stock-low"><?php echo number_format($lowStockCount); ?> low-stock products</span>
                    </div>

                    <?php
                    $lowRes = mysqli_query($conn, "SELECT med_name, med_qty FROM products WHERE pharmacy_id='$pharmId' AND COALESCE(med_qty,0) <= 10 ORDER BY med_qty ASC, med_name ASC LIMIT 8");
                    $hasLow = $lowRes && mysqli_num_rows($lowRes) > 0;
                    ?>

                    <?php if ($hasLow): ?>
                        <ul class="list-group list-group-flush">
                            <?php while($lr = mysqli_fetch_assoc($lowRes)): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span><?php echo h($lr['med_name']); ?></span>
                                    <strong><?php echo (int)$lr['med_qty']; ?></strong>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <div class="empty-note px-0">Great news. There are no low-stock items right now.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-4">
        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                <div>
                    <h3 style="font-size:24px;font-weight:800;margin:0;">Recent orders</h3>
                    <p class="section-subtitle">Latest order rows tied to this pharmacy.</p>
                </div>
                <a href="orders.php" class="btn btn-outline-primary">Open orders</a>
            </div>

            <?php if ($recentOrders): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td>#<?php echo h($order['order_no']); ?></td>
                                    <td><?php echo h($order['item_name']); ?></td>
                                    <td><?php echo (int)$order['qty']; ?></td>
                                    <td>EGP <?php echo number_format((float)$order['total_price'], 2); ?></td>
                                    <td><?php echo h($order['date']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-note">No orders have been recorded for this pharmacy yet.</div>
            <?php endif; ?>
        </div>
    </section>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>