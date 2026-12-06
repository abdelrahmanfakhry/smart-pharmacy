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

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function pharmacy_exists(mysqli $conn, string $p_id): bool {
    $safe = mysqli_real_escape_string($conn, $p_id);
    $res = mysqli_query($conn, "SELECT p_id FROM pharmacy WHERE p_id='$safe' LIMIT 1");
    return $res && mysqli_num_rows($res) === 1;
}

function pharmacy_email_exists(mysqli $conn, string $email, string $excludeId = ''): bool {
    $safeEmail = mysqli_real_escape_string($conn, $email);
    $sql = "SELECT p_id FROM pharmacy WHERE p_email='$safeEmail'";
    if ($excludeId !== '') {
        $safeId = mysqli_real_escape_string($conn, $excludeId);
        $sql .= " AND p_id <> '$safeId'";
    }
    $sql .= " LIMIT 1";
    $res = mysqli_query($conn, $sql);
    return $res && mysqli_num_rows($res) > 0;
}

function pharmacy_username_exists(mysqli $conn, string $username, string $excludeId = ''): bool {
    $safeUsername = mysqli_real_escape_string($conn, $username);
    $sql = "SELECT p_id FROM pharmacy WHERE p_username='$safeUsername'";
    if ($excludeId !== '') {
        $safeId = mysqli_real_escape_string($conn, $excludeId);
        $sql .= " AND p_id <> '$safeId'";
    }
    $sql .= " LIMIT 1";
    $res = mysqli_query($conn, $sql);
    return $res && mysqli_num_rows($res) > 0;
}

function generate_next_pharmacy_id(mysqli $conn): string {
    $lastId = 'p100';

    $sql = "
        SELECT p_id
        FROM pharmacy
        WHERE p_id REGEXP '^p[0-9]+$'
        ORDER BY CAST(SUBSTRING(p_id, 2) AS UNSIGNED) DESC
        LIMIT 1
    ";

    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        $lastId = (string)($row['p_id'] ?? 'p100');
    }

    $lastNumber = (int)preg_replace('/[^0-9]/', '', $lastId);
    $nextNumber = $lastNumber + 1;

    return 'p' . $nextNumber;
}

/*
|--------------------------------------------------------------------------
| Handle Add Pharmacy
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_pharmacy'])) {
    $p_id       = generate_next_pharmacy_id($conn);
    $p_username = trim((string)($_POST['p_username'] ?? ''));
    $p_name     = trim((string)($_POST['p_name'] ?? ''));
    $p_email    = trim((string)($_POST['p_email'] ?? ''));
    $p_password = trim((string)($_POST['p_password'] ?? ''));
    $p_address  = trim((string)($_POST['p_address'] ?? ''));
    $p_city     = trim((string)($_POST['p_city'] ?? ''));
    $p_zipcode  = trim((string)($_POST['p_zipcode'] ?? ''));
    $p_phno     = trim((string)($_POST['p_phno'] ?? ''));
    $latitude   = trim((string)($_POST['latitude'] ?? ''));
    $longitude  = trim((string)($_POST['longitude'] ?? ''));
    $maps_url   = trim((string)($_POST['maps_url'] ?? ''));
    $is_admin   = isset($_POST['is_admin']) ? 1 : 0;

    if ($p_username === '' || $p_name === '' || $p_email === '' || $p_password === '' || $p_city === '') {
        $error = 'Please fill all required pharmacy fields.';
    } elseif (!filter_var($p_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid pharmacy email.';
    } elseif (pharmacy_email_exists($conn, $p_email)) {
        $error = 'Pharmacy email already exists.';
    } elseif (pharmacy_username_exists($conn, $p_username)) {
        $error = 'Pharmacy username already exists.';
    } else {
        $hashedPassword = password_hash($p_password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO pharmacy
            (p_id, p_username, p_name, p_email, p_password, is_admin, p_address, p_city, p_zipcode, p_phno, latitude, longitude, maps_url)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'sssssisssssss',
                $p_id,
                $p_username,
                $p_name,
                $p_email,
                $hashedPassword,
                $is_admin,
                $p_address,
                $p_city,
                $p_zipcode,
                $p_phno,
                $latitude,
                $longitude,
                $maps_url
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = 'Pharmacy added successfully with ID: ' . $p_id;
            } else {
                $error = 'Could not add pharmacy.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare add pharmacy request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Handle Delete
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_pharmacy'])) {
    $p_id = trim((string)($_POST['p_id'] ?? ''));

    if ($p_id === '') {
        $error = 'Invalid pharmacy delete request.';
    } elseif (!pharmacy_exists($conn, $p_id)) {
        $error = 'Pharmacy record was not found.';
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM pharmacy WHERE p_id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $p_id);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Pharmacy deleted successfully.';
            } else {
                $error = 'Could not delete pharmacy. It may still be linked to products or orders.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare delete request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Handle Admin Toggle
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_admin'])) {
    $p_id = trim((string)($_POST['p_id'] ?? ''));
    $newValue = isset($_POST['is_admin']) ? 1 : 0;

    if ($p_id === '') {
        $error = 'Invalid admin update request.';
    } elseif (!pharmacy_exists($conn, $p_id)) {
        $error = 'Pharmacy record was not found.';
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE pharmacy SET is_admin = ? WHERE p_id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'is', $newValue, $p_id);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Admin access updated successfully.';
            } else {
                $error = 'Could not update admin access.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare admin update request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Handle Edit Save
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_pharmacy'])) {
    $p_id       = trim((string)($_POST['p_id'] ?? ''));
    $p_username = trim((string)($_POST['p_username'] ?? ''));
    $p_name     = trim((string)($_POST['p_name'] ?? ''));
    $p_email    = trim((string)($_POST['p_email'] ?? ''));
    $p_address  = trim((string)($_POST['p_address'] ?? ''));
    $p_city     = trim((string)($_POST['p_city'] ?? ''));
    $p_zipcode  = trim((string)($_POST['p_zipcode'] ?? ''));
    $p_phno     = trim((string)($_POST['p_phno'] ?? ''));
    $latitude   = trim((string)($_POST['latitude'] ?? ''));
    $longitude  = trim((string)($_POST['longitude'] ?? ''));
    $maps_url   = trim((string)($_POST['maps_url'] ?? ''));
    $is_admin   = isset($_POST['is_admin']) ? 1 : 0;

    if ($p_id === '' || $p_username === '' || $p_name === '' || $p_email === '' || $p_city === '') {
        $error = 'Please fill all required pharmacy fields.';
    } elseif (!filter_var($p_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid pharmacy email.';
    } elseif (!pharmacy_exists($conn, $p_id)) {
        $error = 'Pharmacy record was not found.';
    } elseif (pharmacy_email_exists($conn, $p_email, $p_id)) {
        $error = 'Pharmacy email already exists.';
    } elseif (pharmacy_username_exists($conn, $p_username, $p_id)) {
        $error = 'Pharmacy username already exists.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pharmacy
             SET p_username = ?, p_name = ?, p_email = ?, p_address = ?, p_city = ?, p_zipcode = ?, p_phno = ?, latitude = ?, longitude = ?, maps_url = ?, is_admin = ?
             WHERE p_id = ?
             LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'ssssssssssis',
                $p_username,
                $p_name,
                $p_email,
                $p_address,
                $p_city,
                $p_zipcode,
                $p_phno,
                $latitude,
                $longitude,
                $maps_url,
                $is_admin,
                $p_id
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = 'Pharmacy updated successfully.';
            } else {
                $error = 'Could not update pharmacy.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare pharmacy update request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Fetch list
|--------------------------------------------------------------------------
*/
$where = '';
if ($search !== '') {
    $safe = mysqli_real_escape_string($conn, $search);
    $where = "WHERE p_id LIKE '%$safe%' OR p_username LIKE '%$safe%' OR p_name LIKE '%$safe%' OR p_email LIKE '%$safe%' OR p_city LIKE '%$safe%'";
}

$pharmacies = [];
$sql = "
    SELECT p_id, p_username, p_name, p_email, p_address, p_city, p_zipcode, p_phno, latitude, longitude, maps_url, is_admin, created_at
    FROM pharmacy
    $where
    ORDER BY created_at DESC, p_id DESC
";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $pharmacies[] = $row;
    }
}

$totalPharmacies = count($pharmacies);
$adminCount = 0;
foreach ($pharmacies as $pharmacy) {
    if ((int)($pharmacy['is_admin'] ?? 0) === 1) {
        $adminCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pharmacies | Smart Pharmacy Admin</title>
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
        .badge-admin{
            background:#ede9fe;
            color:#6d28d9;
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
                <li class="nav-item"><a class="nav-link-custom active" href="pharmacies.php">Pharmacies</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="customers.php">Customers</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="products.php">Products</a></li>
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
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:12px;">
            <div>
                <h1 style="font-size:40px;font-weight:800;">Manage pharmacies</h1>
                <p class="mb-0">Review all pharmacy records, update their details, control admin access, and add new pharmacies.</p>
            </div>
            <button class="btn btn-light" data-toggle="modal" data-target="#addPharmacyModal" style="font-weight:800;border-radius:14px;padding:12px 20px;">
                <i class="fa fa-plus mr-2"></i>Add Pharmacy
            </button>
        </div>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Visible Pharmacies</div>
                <div class="metric-value"><?php echo number_format($totalPharmacies); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Admin Accounts</div>
                <div class="metric-value"><?php echo number_format($adminCount); ?></div>
            </div>
        </div>
    </div>

    <div class="panel-card mb-4 search-box">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Search pharmacies</h3>
                <p class="small-muted mb-0">Search by pharmacy id, username, name, email, or city.</p>
            </div>
        </div>

        <form method="get">
            <div class="row align-items-center">
                <div class="col-lg-9 mb-3 mb-lg-0">
                    <input class="form-control" type="text" name="search" placeholder="Search pharmacies..." value="<?php echo h($search); ?>">
                </div>
                <div class="col-lg-3">
                    <div class="d-flex">
                        <button class="btn-main flex-fill mr-2" type="submit"><i class="fa fa-search mr-2"></i>Search</button>
                        <a class="btn btn-outline-secondary flex-fill" href="pharmacies.php">Clear</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Pharmacy records</h3>
                <p class="small-muted mb-0">Manage details, admin access, and deletion for pharmacy accounts.</p>
            </div>
        </div>

        <?php if ($pharmacies): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pharmacy</th>
                            <th>City</th>
                            <th>Phone</th>
                            <th>Type</th>
                            <th>Coordinates</th>
                            <th style="min-width:280px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pharmacies as $pharmacy): ?>
                            <tr>
                                <td><?php echo h($pharmacy['p_id']); ?></td>
                                <td>
                                    <strong><?php echo h($pharmacy['p_name']); ?></strong><br>
                                    <span class="small-muted"><?php echo h($pharmacy['p_email']); ?></span><br>
                                    <span class="small-muted">@<?php echo h($pharmacy['p_username']); ?></span>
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
                                <td>
                                    <?php if ($pharmacy['latitude'] !== null && $pharmacy['latitude'] !== '' && $pharmacy['longitude'] !== null && $pharmacy['longitude'] !== ''): ?>
                                        <span class="small-muted"><?php echo h($pharmacy['latitude']); ?><br><?php echo h($pharmacy['longitude']); ?></span>
                                    <?php else: ?>
                                        <span class="small-muted">Not set</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap" style="gap:8px;">
                                        <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="modal" data-target="#editModal<?php echo h($pharmacy['p_id']); ?>">
                                            Edit
                                        </button>

                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="p_id" value="<?php echo h($pharmacy['p_id']); ?>">
                                            <input type="hidden" name="is_admin" value="<?php echo ((int)($pharmacy['is_admin'] ?? 0) === 1) ? '0' : '1'; ?>">
                                            <button type="submit" name="toggle_admin" class="btn btn-outline-info btn-sm">
                                                <?php echo ((int)($pharmacy['is_admin'] ?? 0) === 1) ? 'Remove Admin' : 'Make Admin'; ?>
                                            </button>
                                        </form>

                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this pharmacy? This may fail if related products or orders still exist.');">
                                            <input type="hidden" name="p_id" value="<?php echo h($pharmacy['p_id']); ?>">
                                            <button type="submit" name="delete_pharmacy" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="editModal<?php echo h($pharmacy['p_id']); ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                                    <div class="modal-content">
                                        <form method="post">
                                            <div class="modal-header">
                                                <h5 class="modal-title" style="font-weight:800;">Edit Pharmacy: <?php echo h($pharmacy['p_name']); ?></h5>
                                                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                                            </div>

                                            <div class="modal-body">
                                                <input type="hidden" name="p_id" value="<?php echo h($pharmacy['p_id']); ?>">

                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label>Username *</label>
                                                        <input class="form-control" name="p_username" value="<?php echo h($pharmacy['p_username']); ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>Pharmacy Name *</label>
                                                        <input class="form-control" name="p_name" value="<?php echo h($pharmacy['p_name']); ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>Email *</label>
                                                        <input class="form-control" type="email" name="p_email" value="<?php echo h($pharmacy['p_email']); ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>Phone</label>
                                                        <input class="form-control" name="p_phno" value="<?php echo h($pharmacy['p_phno']); ?>">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>City *</label>
                                                        <input class="form-control" name="p_city" value="<?php echo h($pharmacy['p_city']); ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label>Zip Code</label>
                                                        <input class="form-control" name="p_zipcode" value="<?php echo h($pharmacy['p_zipcode']); ?>">
                                                    </div>
                                                    <div class="col-12 mb-3">
                                                        <label>Address</label>
                                                        <input class="form-control" name="p_address" value="<?php echo h($pharmacy['p_address']); ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label>Latitude</label>
                                                        <input class="form-control" name="latitude" value="<?php echo h($pharmacy['latitude']); ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label>Longitude</label>
                                                        <input class="form-control" name="longitude" value="<?php echo h($pharmacy['longitude']); ?>">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label>Admin Access</label>
                                                        <div class="form-control d-flex align-items-center" style="height:52px;">
                                                            <label class="mb-0">
                                                                <input type="checkbox" name="is_admin" value="1" <?php echo ((int)($pharmacy['is_admin'] ?? 0) === 1) ? 'checked' : ''; ?>>
                                                                <span class="ml-2">This pharmacy is an admin account</span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 mb-3">
                                                        <label>Maps URL</label>
                                                        <input class="form-control" name="maps_url" value="<?php echo h($pharmacy['maps_url']); ?>">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                                                <button type="submit" name="save_pharmacy" class="btn-main">Save Changes</button>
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
            <div class="alert alert-light mb-0">No pharmacy records found.</div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="addPharmacyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title" style="font-weight:800;">Add New Pharmacy</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Username *</label>
                            <input class="form-control" name="p_username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Pharmacy Name *</label>
                            <input class="form-control" name="p_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Email *</label>
                            <input class="form-control" type="email" name="p_email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Password *</label>
                            <input class="form-control" type="text" name="p_password" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Phone</label>
                            <input class="form-control" name="p_phno">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>City *</label>
                            <input class="form-control" name="p_city" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Zip Code</label>
                            <input class="form-control" name="p_zipcode">
                        </div>
                        <div class="col-12 mb-3">
                            <label>Address</label>
                            <input class="form-control" name="p_address">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Latitude</label>
                            <input class="form-control" name="latitude" placeholder="30.123456">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Longitude</label>
                            <input class="form-control" name="longitude" placeholder="31.123456">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Admin Access</label>
                            <div class="form-control d-flex align-items-center" style="height:52px;">
                                <label class="mb-0">
                                    <input type="checkbox" name="is_admin" value="1">
                                    <span class="ml-2">Create as admin account</span>
                                </label>
                            </div>
                        </div>
                        <div class="col-12 mb-3">
                            <label>Maps URL</label>
                            <input class="form-control" name="maps_url" placeholder="https://www.google.com/maps?q=...">
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" name="add_pharmacy" class="btn-main">Add Pharmacy</button>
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