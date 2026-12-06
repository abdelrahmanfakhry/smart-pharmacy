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

function customer_exists(mysqli $conn, string $email): bool {
    $safe = mysqli_real_escape_string($conn, $email);
    $res = mysqli_query($conn, "SELECT c_email FROM customer WHERE c_email='$safe' LIMIT 1");
    return $res && mysqli_num_rows($res) === 1;
}

function customer_email_exists(mysqli $conn, string $email, string $excludeEmail = ''): bool {
    $safeEmail = mysqli_real_escape_string($conn, $email);
    $sql = "SELECT c_email FROM customer WHERE c_email='$safeEmail'";
    if ($excludeEmail !== '') {
        $safeExclude = mysqli_real_escape_string($conn, $excludeEmail);
        $sql .= " AND c_email <> '$safeExclude'";
    }
    $sql .= " LIMIT 1";
    $res = mysqli_query($conn, $sql);
    return $res && mysqli_num_rows($res) > 0;
}

function customer_username_exists(mysqli $conn, string $username, string $excludeEmail = ''): bool {
    $safeUsername = mysqli_real_escape_string($conn, $username);
    $sql = "SELECT c_email FROM customer WHERE c_username='$safeUsername'";
    if ($excludeEmail !== '') {
        $safeExclude = mysqli_real_escape_string($conn, $excludeEmail);
        $sql .= " AND c_email <> '$safeExclude'";
    }
    $sql .= " LIMIT 1";
    $res = mysqli_query($conn, $sql);
    return $res && mysqli_num_rows($res) > 0;
}

/*
|--------------------------------------------------------------------------
| Handle Delete
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_customer'])) {
    $c_email = trim((string)($_POST['c_email'] ?? ''));

    if ($c_email === '') {
        $error = 'Invalid customer delete request.';
    } elseif (!customer_exists($conn, $c_email)) {
        $error = 'Customer record was not found.';
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM customer WHERE c_email = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $c_email);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Customer deleted successfully.';
            } else {
                $error = 'Could not delete customer. This customer may still be linked to orders.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare delete request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Handle Edit Save
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_customer'])) {
    $original_email = trim((string)($_POST['original_email'] ?? ''));
    $c_email        = trim((string)($_POST['c_email'] ?? ''));
    $c_username     = trim((string)($_POST['c_username'] ?? ''));
    $c_fname        = trim((string)($_POST['c_fname'] ?? ''));
    $c_lname        = trim((string)($_POST['c_lname'] ?? ''));
    $c_address      = trim((string)($_POST['c_address'] ?? ''));
    $city           = trim((string)($_POST['city'] ?? ''));
    $country        = trim((string)($_POST['country'] ?? ''));
    $zip_code       = trim((string)($_POST['zip_code'] ?? ''));
    $c_phnno        = trim((string)($_POST['c_phnno'] ?? ''));

    if ($original_email === '' || $c_email === '' || $c_username === '' || $c_fname === '') {
        $error = 'Please fill all required customer fields.';
    } elseif (!filter_var($c_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid customer email.';
    } elseif (!customer_exists($conn, $original_email)) {
        $error = 'Customer record was not found.';
    } elseif (customer_email_exists($conn, $c_email, $original_email)) {
        $error = 'Customer email already exists.';
    } elseif (customer_username_exists($conn, $c_username, $original_email)) {
        $error = 'Customer username already exists.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE customer
             SET c_email = ?, c_username = ?, c_fname = ?, c_lname = ?, c_address = ?, c_phnno = ?, city = ?, country = ?, zip_code = ?
             WHERE c_email = ?
             LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'ssssssssss',
                $c_email,
                $c_username,
                $c_fname,
                $c_lname,
                $c_address,
                $c_phnno,
                $city,
                $country,
                $zip_code,
                $original_email
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = 'Customer updated successfully.';
            } else {
                $error = 'Could not update customer.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Could not prepare customer update request.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Fetch Customers
|--------------------------------------------------------------------------
*/
$where = '';
if ($search !== '') {
    $safe = mysqli_real_escape_string($conn, $search);
    $where = "WHERE c_email LIKE '%$safe%' OR c_username LIKE '%$safe%' OR c_fname LIKE '%$safe%' OR c_lname LIKE '%$safe%' OR city LIKE '%$safe%'";
}

$customers = [];
$sql = "
    SELECT c_email, c_username, c_fname, c_lname, c_address, c_phnno, city, country, zip_code, created_at
    FROM customer
    $where
    ORDER BY created_at DESC, c_email DESC
";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $customers[] = $row;
    }
}

$totalCustomers = count($customers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers | Smart Pharmacy Admin</title>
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
                <li class="nav-item"><a class="nav-link-custom" href="pharmacies.php">Pharmacies</a></li>
                <li class="nav-item"><a class="nav-link-custom active" href="customers.php">Customers</a></li>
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
        <h1 style="font-size:40px;font-weight:800;">Manage customers</h1>
        <p class="mb-0">Review all customer accounts, update their data, and remove records when needed.</p>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="metric-card">
                <div class="metric-label">Visible Customers</div>
                <div class="metric-value"><?php echo number_format($totalCustomers); ?></div>
            </div>
        </div>
    </div>

    <div class="panel-card mb-4 search-box">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Search customers</h3>
                <p class="small-muted mb-0">Search by email, username, first name, last name, or city.</p>
            </div>
        </div>

        <form method="get">
            <div class="row align-items-center">
                <div class="col-lg-9 mb-3 mb-lg-0">
                    <input class="form-control" type="text" name="search" placeholder="Search customers..." value="<?php echo h($search); ?>">
                </div>
                <div class="col-lg-3">
                    <div class="d-flex">
                        <button class="btn-main flex-fill mr-2" type="submit"><i class="fa fa-search mr-2"></i>Search</button>
                        <a class="btn btn-outline-secondary flex-fill" href="customers.php">Clear</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h3 style="font-weight:800;margin-bottom:4px;">Customer records</h3>
                <p class="small-muted mb-0">Manage customer details and remove records if needed.</p>
            </div>
        </div>

        <?php if ($customers): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>Customer</th>
                            <th>City</th>
                            <th>Phone</th>
                            <th>Created</th>
                            <th style="min-width:220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?php echo h($customer['c_email']); ?></td>
                                <td>
                                    <strong><?php echo h(trim(($customer['c_fname'] ?? '') . ' ' . ($customer['c_lname'] ?? ''))); ?></strong><br>
                                    <span class="small-muted">@<?php echo h($customer['c_username']); ?></span><br>
                                    <span class="small-muted"><?php echo h($customer['c_address']); ?></span>
                                </td>
                                <td><?php echo h($customer['city']); ?></td>
                                <td><?php echo h($customer['c_phnno']); ?></td>
                                <td><?php echo h($customer['created_at']); ?></td>
                                <td>
                                    <div class="d-flex flex-wrap" style="gap:8px;">
                                        <button
                                            type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            data-toggle="modal"
                                            data-target="#editCustomerModal<?php echo md5((string)$customer['c_email']); ?>">
                                            Edit
                                        </button>

                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this customer? This may fail if related orders still exist.');">
                                            <input type="hidden" name="c_email" value="<?php echo h($customer['c_email']); ?>">
                                            <button type="submit" name="delete_customer" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-light mb-0">No customer records found.</div>
        <?php endif; ?>
    </div>
</div>

<?php foreach ($customers as $customer): ?>
    <div class="modal fade" id="editCustomerModal<?php echo md5((string)$customer['c_email']); ?>" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title" style="font-weight:800;">Edit Customer: <?php echo h($customer['c_email']); ?></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" name="original_email" value="<?php echo h($customer['c_email']); ?>">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Email *</label>
                                <input class="form-control" type="email" name="c_email" value="<?php echo h($customer['c_email']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Username *</label>
                                <input class="form-control" name="c_username" value="<?php echo h($customer['c_username']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>First Name *</label>
                                <input class="form-control" name="c_fname" value="<?php echo h($customer['c_fname']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Last Name</label>
                                <input class="form-control" name="c_lname" value="<?php echo h($customer['c_lname']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Phone</label>
                                <input class="form-control" name="c_phnno" value="<?php echo h($customer['c_phnno']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>City</label>
                                <input class="form-control" name="city" value="<?php echo h($customer['city']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Country</label>
                                <input class="form-control" name="country" value="<?php echo h($customer['country']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Zip Code</label>
                                <input class="form-control" name="zip_code" value="<?php echo h($customer['zip_code']); ?>">
                            </div>
                            <div class="col-12 mb-3">
                                <label>Address</label>
                                <input class="form-control" name="c_address" value="<?php echo h($customer['c_address']); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" name="save_customer" class="btn-main">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>