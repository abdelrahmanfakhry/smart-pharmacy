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

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function categories_table_exists(mysqli $conn): bool {
    $res = mysqli_query($conn, "SHOW TABLES LIKE 'categories'");
    return $res && mysqli_num_rows($res) > 0;
}

function category_exists(mysqli $conn, string $id): bool {
    $safe = mysqli_real_escape_string($conn, $id);
    $res = mysqli_query($conn, "SELECT id FROM categories WHERE id='$safe' LIMIT 1");
    return $res && mysqli_num_rows($res) === 1;
}

function category_name_exists(mysqli $conn, string $name, string $excludeId = ''): bool {
    $safeName = mysqli_real_escape_string($conn, $name);
    $sql = "SELECT id FROM categories WHERE name='$safeName'";
    if ($excludeId !== '') {
        $safeId = mysqli_real_escape_string($conn, $excludeId);
        $sql .= " AND id <> '$safeId'";
    }
    $sql .= " LIMIT 1";
    $res = mysqli_query($conn, $sql);
    return $res && mysqli_num_rows($res) > 0;
}

function category_slug_exists(mysqli $conn, string $slug, string $excludeId = ''): bool {
    $safeSlug = mysqli_real_escape_string($conn, $slug);
    $sql = "SELECT id FROM categories WHERE slug='$safeSlug'";
    if ($excludeId !== '') {
        $safeId = mysqli_real_escape_string($conn, $excludeId);
        $sql .= " AND id <> '$safeId'";
    }
    $sql .= " LIMIT 1";
    $res = mysqli_query($conn, $sql);
    return $res && mysqli_num_rows($res) > 0;
}

if (!categories_table_exists($conn)) {
    die('Categories table was not found. Please create the categories table first.');
}

/*
|--------------------------------------------------------------------------
| Add Category
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name        = trim((string)($_POST['name'] ?? ''));
    $slugInput   = trim((string)($_POST['slug'] ?? ''));
    $slug        = $slugInput !== '' ? sp_slugify($slugInput) : sp_slugify($name);
    $image_path  = trim((string)($_POST['image_path'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $sort_order  = (int)($_POST['sort_order'] ?? 0);
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '') {
        $error = 'Category name is required.';
    } elseif ($slug === '') {
        $error = 'Category slug is invalid.';
    } elseif (category_name_exists($conn, $name)) {
        $error = 'Category name already exists.';
    } elseif (category_slug_exists($conn, $slug)) {
        $error = 'Category slug already exists.';
    } else {
        if ($image_path === '') {
            $image_path = 'logo.png';
        }
        if ($description === '') {
            $description = 'Browse products and featured items in this category.';
        }

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO categories (name, slug, image_path, description, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'ssssii',
                $name,
                $slug,
                $image_path,
                $description,
                $is_active,
                $sort_order
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = 'Category added successfully.';
            } else {
                $error = 'Could not add category.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare add category request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Save Category
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $categoryId   = trim((string)($_POST['category_id'] ?? ''));
    $name         = trim((string)($_POST['name'] ?? ''));
    $slugInput    = trim((string)($_POST['slug'] ?? ''));
    $slug         = $slugInput !== '' ? sp_slugify($slugInput) : sp_slugify($name);
    $image_path   = trim((string)($_POST['image_path'] ?? ''));
    $description  = trim((string)($_POST['description'] ?? ''));
    $sort_order   = (int)($_POST['sort_order'] ?? 0);
    $is_active    = isset($_POST['is_active']) ? 1 : 0;

    if ($categoryId === '' || $name === '') {
        $error = 'Category id and name are required.';
    } elseif ($slug === '') {
        $error = 'Category slug is invalid.';
    } elseif (!category_exists($conn, $categoryId)) {
        $error = 'Category record was not found.';
    } elseif (category_name_exists($conn, $name, $categoryId)) {
        $error = 'Category name already exists.';
    } elseif (category_slug_exists($conn, $slug, $categoryId)) {
        $error = 'Category slug already exists.';
    } else {
        if ($image_path === '') {
            $image_path = 'logo.png';
        }
        if ($description === '') {
            $description = 'Browse products and featured items in this category.';
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE categories
             SET name = ?, slug = ?, image_path = ?, description = ?, is_active = ?, sort_order = ?
             WHERE id = ?
             LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'ssssiis',
                $name,
                $slug,
                $image_path,
                $description,
                $is_active,
                $sort_order,
                $categoryId
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = 'Category updated successfully.';
            } else {
                $error = 'Could not update category.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare category update request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Delete Category
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    $categoryId = trim((string)($_POST['category_id'] ?? ''));

    if ($categoryId === '') {
        $error = 'Invalid category delete request.';
    } elseif (!category_exists($conn, $categoryId)) {
        $error = 'Category record was not found.';
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $categoryId);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Category deleted successfully.';
            } else {
                $error = 'Could not delete category.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare category delete request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Toggle Active
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_category_active'])) {
    $categoryId = trim((string)($_POST['category_id'] ?? ''));
    $newValue   = isset($_POST['is_active']) ? 1 : 0;

    if ($categoryId === '') {
        $error = 'Invalid category active update request.';
    } elseif (!category_exists($conn, $categoryId)) {
        $error = 'Category record was not found.';
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE categories SET is_active = ? WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'is', $newValue, $categoryId);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Category visibility updated successfully.';
            } else {
                $error = 'Could not update category visibility.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare category visibility update request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Fetch Categories
|--------------------------------------------------------------------------
*/
$where = '';
if ($search !== '') {
    $safe = mysqli_real_escape_string($conn, $search);
    $where = "WHERE name LIKE '%$safe%' OR slug LIKE '%$safe%' OR description LIKE '%$safe%'";
}

$categories = [];
$sql = "
    SELECT id, name, slug, image_path, description, is_active, sort_order
    FROM categories
    $where
    ORDER BY sort_order ASC, name ASC
";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $categories[] = $row;
    }
}

$totalCategories = count($categories);
$activeCount = 0;
foreach ($categories as $category) {
    if ((int)($category['is_active'] ?? 0) === 1) {
        $activeCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories | Smart Pharmacy Admin</title>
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
        .search-box .form-control{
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
        .badge-active{
            background:#dcfce7;
            color:#166534;
            padding:7px 10px;
            border-radius:999px;
            font-size:12px;
            font-weight:800;
        }
        .badge-inactive{
            background:#fee2e2;
            color:#b91c1c;
            padding:7px 10px;
            border-radius:999px;
            font-size:12px;
            font-weight:800;
        }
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
        .category-thumb{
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
                <li class="nav-item"><a class="nav-link-custom" href="products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link-custom active" href="categories.php">Categories</a></li>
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
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:12px;">
            <div>
                <h1 style="font-size:40px;font-weight:800;">Manage categories</h1>
                <p class="mb-0">Control category titles, slugs, visibility, ordering, image path, and descriptions used across the system.</p>
            </div>
            <button class="btn btn-light" data-toggle="modal" data-target="#addCategoryModal" style="font-weight:800;border-radius:14px;padding:12px 20px;">
                <i class="fa fa-plus mr-2"></i>Add Category
            </button>
        </div>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Visible Categories</div>
                <div class="metric-value"><?php echo number_format($totalCategories); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Active Categories</div>
                <div class="metric-value"><?php echo number_format($activeCount); ?></div>
            </div>
        </div>
    </div>

    <div class="panel-card mb-4 search-box">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Search categories</h3>
                <p class="small-muted mb-0">Search by category name, slug, or description.</p>
            </div>
        </div>

        <form method="get">
            <div class="row align-items-center">
                <div class="col-lg-9 mb-3 mb-lg-0">
                    <input class="form-control" type="text" name="search" placeholder="Search categories..." value="<?php echo h($search); ?>">
                </div>
                <div class="col-lg-3">
                    <div class="d-flex">
                        <button class="btn-main flex-fill mr-2" type="submit"><i class="fa fa-search mr-2"></i>Search</button>
                        <a class="btn btn-outline-secondary flex-fill" href="categories.php">Clear</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Category records</h3>
                <p class="small-muted mb-0">Manage product categories used in customer and pharmacy pages.</p>
            </div>
        </div>

        <?php if ($categories): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Slug</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th style="min-width:280px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img class="category-thumb mr-3" src="<?php echo h(sp_image_url($category['image_path'] ?? 'logo.png')); ?>" alt="<?php echo h($category['name']); ?>">
                                        <div>
                                            <strong><?php echo h($category['name']); ?></strong><br>
                                            <span class="small-muted"><?php echo h($category['description']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo h($category['slug']); ?></td>
                                <td><?php echo h($category['sort_order']); ?></td>
                                <td>
                                    <?php if ((int)($category['is_active'] ?? 0) === 1): ?>
                                        <span class="badge-active">Active</span>
                                    <?php else: ?>
                                        <span class="badge-inactive">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap" style="gap:8px;">
                                        <button
                                            type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            data-toggle="modal"
                                            data-target="#editModal<?php echo h($category['id']); ?>">
                                            Edit
                                        </button>

                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="category_id" value="<?php echo h($category['id']); ?>">
                                            <input type="hidden" name="is_active" value="<?php echo ((int)($category['is_active'] ?? 0) === 1) ? '0' : '1'; ?>">
                                            <button type="submit" name="toggle_category_active" class="btn btn-outline-info btn-sm">
                                                <?php echo ((int)($category['is_active'] ?? 0) === 1) ? 'Deactivate' : 'Activate'; ?>
                                            </button>
                                        </form>

                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                            <input type="hidden" name="category_id" value="<?php echo h($category['id']); ?>">
                                            <button type="submit" name="delete_category" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="editModal<?php echo h($category['id']); ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                                    <div class="modal-content">
                                        <form method="post">
                                            <div class="modal-header">
                                                <h5 class="modal-title" style="font-weight:800;">Edit Category: <?php echo h($category['name']); ?></h5>
                                                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                            </div>

                                            <div class="modal-body">
                                                <input type="hidden" name="category_id" value="<?php echo h($category['id']); ?>">

                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label>Name *</label>
                                                        <input class="form-control" name="name" value="<?php echo h($category['name']); ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>Slug</label>
                                                        <input class="form-control" name="slug" value="<?php echo h($category['slug']); ?>">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>Image Path</label>
                                                        <input class="form-control" name="image_path" value="<?php echo h($category['image_path']); ?>">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>Sort Order</label>
                                                        <input class="form-control" type="number" name="sort_order" value="<?php echo h($category['sort_order']); ?>">
                                                    </div>
                                                    <div class="col-12 mb-3">
                                                        <label>Description</label>
                                                        <textarea class="form-control" name="description" rows="4"><?php echo h($category['description']); ?></textarea>
                                                    </div>
                                                    <div class="col-12 mb-3">
                                                        <div class="form-control d-flex align-items-center" style="height:52px;">
                                                            <label class="mb-0">
                                                                <input type="checkbox" name="is_active" value="1" <?php echo ((int)($category['is_active'] ?? 0) === 1) ? 'checked' : ''; ?>>
                                                                <span class="ml-2">Category is active</span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                                                <button type="submit" name="save_category" class="btn-main">Save Changes</button>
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
            <div class="alert alert-light mb-0">No category records found.</div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="addCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title" style="font-weight:800;">Add New Category</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Name *</label>
                            <input class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Slug</label>
                            <input class="form-control" name="slug" placeholder="optional-auto-generated">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Image Path</label>
                            <input class="form-control" name="image_path" placeholder="example.jpg">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Sort Order</label>
                            <input class="form-control" type="number" name="sort_order" value="0">
                        </div>
                        <div class="col-12 mb-3">
                            <label>Description</label>
                            <textarea class="form-control" name="description" rows="4"></textarea>
                        </div>
                        <div class="col-12 mb-3">
                            <div class="form-control d-flex align-items-center" style="height:52px;">
                                <label class="mb-0">
                                    <input type="checkbox" name="is_active" value="1" checked>
                                    <span class="ml-2">Category is active</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" name="add_category" class="btn-main">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>