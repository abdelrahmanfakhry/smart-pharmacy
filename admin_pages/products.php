<?php
session_start();
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../includes/category_helper.php';

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../pharmacy_pages/login.php');
    exit;
}

$message = '';
$error = '';
$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? 'all');

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function product_exists(mysqli $conn, string $id): bool {
    $safe = mysqli_real_escape_string($conn, $id);
    $res = mysqli_query($conn, "SELECT id FROM products WHERE id='$safe' LIMIT 1");
    return $res && mysqli_num_rows($res) === 1;
}

/*
|--------------------------------------------------------------------------
| Delete Product
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $productId = trim((string)($_POST['product_id'] ?? ''));

    if ($productId === '') {
        $error = 'Invalid product delete request.';
    } elseif (!product_exists($conn, $productId)) {
        $error = 'Product record was not found.';
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $productId);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Product deleted successfully.';
            } else {
                $error = 'Could not delete product.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare delete request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Save Product
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $productId    = trim((string)($_POST['product_id'] ?? ''));
    $med_name     = trim((string)($_POST['med_name'] ?? ''));
    $company      = trim((string)($_POST['company'] ?? ''));
    $med_qty_type = trim((string)($_POST['med_qty_type'] ?? ''));
    $med_type     = trim((string)($_POST['med_type'] ?? ''));
    $med_qty      = (int)($_POST['med_qty'] ?? 0);
    $price        = (float)($_POST['price'] ?? 0);
    $category     = trim((string)($_POST['category'] ?? ''));
    $chemicals    = trim((string)($_POST['chemicals'] ?? ''));
    $description  = trim((string)($_POST['description'] ?? ''));
    $mfd_date     = trim((string)($_POST['mfd_date'] ?? ''));

    if ($productId === '' || $med_name === '' || $company === '' || $category === '') {
        $error = 'Please fill all required product fields.';
    } elseif (!product_exists($conn, $productId)) {
        $error = 'Product record was not found.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET med_name = ?, company = ?, med_qty_type = ?, med_type = ?, med_qty = ?, price = ?, category = ?, chemicals = ?, description = ?, mfd_date = ?
             WHERE id = ?
             LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'ssssidsssss',
                $med_name,
                $company,
                $med_qty_type,
                $med_type,
                $med_qty,
                $price,
                $category,
                $chemicals,
                $description,
                $mfd_date,
                $productId
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = 'Product updated successfully.';
            } else {
                $error = 'Could not update product.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare product update request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/
$categories = sp_get_categories($conn);

$whereParts = [];

if ($search !== '') {
    $safe = mysqli_real_escape_string($conn, $search);
    $whereParts[] = "(p.med_name LIKE '%$safe%' OR p.company LIKE '%$safe%' OR p.category LIKE '%$safe%' OR p.pharmacy_id LIKE '%$safe%' OR ph.p_name LIKE '%$safe%')";
}

if ($categoryFilter !== 'all') {
    $safeCategory = mysqli_real_escape_string($conn, $categoryFilter);
    $whereParts[] = "p.category = '$safeCategory'";
}

$whereSql = '';
if (!empty($whereParts)) {
    $whereSql = 'WHERE ' . implode(' AND ', $whereParts);
}

/*
|--------------------------------------------------------------------------
| Fetch Products
|--------------------------------------------------------------------------
*/
$products = [];
$sql = "
    SELECT
        p.id,
        p.med_name,
        p.company,
        p.med_qty_type,
        p.med_type,
        p.med_qty,
        p.price,
        p.category,
        p.image_name,
        p.chemicals,
        p.description,
        p.mfd_date,
        p.pharmacy_id,
        ph.p_name AS pharmacy_name
    FROM products p
    LEFT JOIN pharmacy ph ON ph.p_id = p.pharmacy_id
    $whereSql
    ORDER BY p.id DESC
";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $products[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Counts
|--------------------------------------------------------------------------
*/
$totalProducts = count($products);
$totalStock = 0;
$totalValue = 0.0;
$lowStockCount = 0;

foreach ($products as $product) {
    $qty = (int)($product['med_qty'] ?? 0);
    $price = (float)($product['price'] ?? 0);

    $totalStock += $qty;
    $totalValue += ($qty * $price);

    if ($qty <= 10) {
        $lowStockCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | Smart Pharmacy Admin</title>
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
        .category-select{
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
        .stock-badge{
            display:inline-flex;
            align-items:center;
            padding:7px 10px;
            border-radius:999px;
            font-size:12px;
            font-weight:800;
        }
        .stock-ok{background:#dcfce7;color:#166534}
        .stock-low{background:#fee2e2;color:#b91c1c}
        .modal-content{
            border:none;
            border-radius:22px;
            box-shadow:0 24px 55px rgba(15,23,42,.16);
        }
        .modal-header,.modal-footer{
            border:none;
        }
        .form-control{
            border-radius:14px;
            border:1px solid #cbd5e1;
        }
        .product-thumb{
            width:58px;
            height:58px;
            border-radius:14px;
            object-fit:cover;
            background:#eef2ff;
            border:1px solid #e2e8f0;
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
                <li class="nav-item"><a class="nav-link-custom active" href="products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="orders.php">Orders</a></li>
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
        <h1 style="font-size:40px;font-weight:800;">Manage products</h1>
        <p class="mb-0">Review all product rows, search across pharmacies, update medicine details, and remove invalid products when needed.</p>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Visible Products</div>
                <div class="metric-value"><?php echo number_format($totalProducts); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Visible Units</div>
                <div class="metric-value"><?php echo number_format($totalStock); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Low Stock</div>
                <div class="metric-value"><?php echo number_format($lowStockCount); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Stock Value</div>
                <div class="metric-value">EGP <?php echo number_format($totalValue, 2); ?></div>
            </div>
        </div>
    </div>

    <div class="panel-card mb-4 search-box">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Search and filter products</h3>
                <p class="small-muted mb-0">Search by medicine name, company, category, pharmacy id, or pharmacy name.</p>
            </div>
        </div>

        <form method="get">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-3 mb-lg-0">
                    <input class="form-control" type="text" name="search" placeholder="Search products..." value="<?php echo h($search); ?>">
                </div>
                <div class="col-lg-3 mb-3 mb-lg-0">
                    <select class="form-control category-select" name="category">
                        <option value="all" <?php echo $categoryFilter === 'all' ? 'selected' : ''; ?>>All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <?php $slug = (string)($category['slug'] ?? ''); ?>
                            <?php $title = $category['title'] ?? $category['name'] ?? $slug; ?>
                            <option value="<?php echo h($slug); ?>" <?php echo $categoryFilter === $slug ? 'selected' : ''; ?>>
                                <?php echo h($title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3">
                    <div class="d-flex">
                        <button class="btn-main flex-fill mr-2" type="submit"><i class="fa fa-search mr-2"></i>Apply</button>
                        <a class="btn btn-outline-secondary flex-fill" href="products.php">Clear</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Product records</h3>
                <p class="small-muted mb-0">Manage medicine details and stock across all pharmacies.</p>
            </div>
        </div>

        <?php if ($products): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Pharmacy</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th style="min-width:280px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <?php $qty = (int)($product['med_qty'] ?? 0); ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img class="product-thumb mr-3" src="<?php echo h(sp_product_image_url($product['image_name'] ?? '')); ?>" alt="<?php echo h($product['med_name']); ?>">
                                        <div>
                                            <strong><?php echo h($product['med_name']); ?></strong><br>
                                            <span class="small-muted"><?php echo h($product['company']); ?></span><br>
                                            <span class="small-muted">ID: <?php echo h($product['id']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?php echo h($product['pharmacy_name'] ?: 'Unknown Pharmacy'); ?></strong><br>
                                    <span class="small-muted"><?php echo h($product['pharmacy_id']); ?></span>
                                </td>
                                <td><?php echo h(sp_category_title($conn, (string)$product['category'])); ?></td>
                                <td>EGP <?php echo number_format((float)$product['price'], 2); ?></td>
                                <td>
                                    <span class="stock-badge <?php echo $qty <= 10 ? 'stock-low' : 'stock-ok'; ?>">
                                        <?php echo $qty; ?> units
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap" style="gap:8px;">
                                        <button
                                            type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            data-toggle="modal"
                                            data-target="#editModal<?php echo h($product['id']); ?>">
                                            Edit
                                        </button>

                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                            <input type="hidden" name="product_id" value="<?php echo h($product['id']); ?>">
                                            <button type="submit" name="delete_product" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="editModal<?php echo h($product['id']); ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                                    <div class="modal-content">
                                        <form method="post">
                                            <div class="modal-header">
                                                <h5 class="modal-title" style="font-weight:800;">Edit Product: <?php echo h($product['med_name']); ?></h5>
                                                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                            </div>

                                            <div class="modal-body">
                                                <input type="hidden" name="product_id" value="<?php echo h($product['id']); ?>">

                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label>Medicine Name *</label>
                                                        <input class="form-control" name="med_name" value="<?php echo h($product['med_name']); ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>Company *</label>
                                                        <input class="form-control" name="company" value="<?php echo h($product['company']); ?>" required>
                                                    </div>

                                                    <div class="col-md-4 mb-3">
                                                        <label>Quantity Type</label>
                                                        <input class="form-control" name="med_qty_type" value="<?php echo h($product['med_qty_type']); ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label>Medicine Type</label>
                                                        <input class="form-control" name="med_type" value="<?php echo h($product['med_type']); ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label>Stock Quantity</label>
                                                        <input class="form-control" type="number" min="0" name="med_qty" value="<?php echo h($product['med_qty']); ?>">
                                                    </div>

                                                    <div class="col-md-4 mb-3">
                                                        <label>Price</label>
                                                        <input class="form-control" type="number" min="0" step="0.01" name="price" value="<?php echo h($product['price']); ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label>Category *</label>
                                                        <select class="form-control" name="category" required>
                                                            <?php foreach ($categories as $category): ?>
                                                                <?php $slug = (string)($category['slug'] ?? ''); ?>
                                                                <?php $title = $category['title'] ?? $category['name'] ?? $slug; ?>
                                                                <option value="<?php echo h($slug); ?>" <?php echo ((string)$product['category'] === $slug) ? 'selected' : ''; ?>>
                                                                    <?php echo h($title); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label>MFD Date</label>
                                                        <input class="form-control" type="date" name="mfd_date" value="<?php echo h($product['mfd_date']); ?>">
                                                    </div>

                                                    <div class="col-12 mb-3">
                                                        <label>Chemicals</label>
                                                        <input class="form-control" name="chemicals" value="<?php echo h($product['chemicals']); ?>">
                                                    </div>

                                                    <div class="col-12 mb-3">
                                                        <label>Description</label>
                                                        <textarea class="form-control" name="description" rows="4"><?php echo h($product['description']); ?></textarea>
                                                    </div>

                                                    <div class="col-12">
                                                        <div class="small-muted">
                                                            Pharmacy: <strong><?php echo h($product['pharmacy_name'] ?: 'Unknown Pharmacy'); ?></strong>
                                                            (<?php echo h($product['pharmacy_id']); ?>)
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                                                <button type="submit" name="save_product" class="btn-main">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-light mb-0">No product records found.</div>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>