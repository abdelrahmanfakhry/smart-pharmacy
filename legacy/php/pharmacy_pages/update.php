<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['pharm_id'])) {
    header('Location: login.php');
    exit;
}

$pharmId = mysqli_real_escape_string($conn, (string)$_SESSION['pharm_id']);
$id = mysqli_real_escape_string($conn, (string)($_GET['id'] ?? ''));

if ($id === '') {
    header('Location: inventory.php');
    exit;
}

$res = mysqli_query($conn, "SELECT * FROM products WHERE id='$id' AND pharmacy_id='$pharmId' LIMIT 1");
if (!$res || mysqli_num_rows($res) === 0) {
    header('Location: inventory.php');
    exit;
}

$product = mysqli_fetch_assoc($res);
$message = '';
$error = '';

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function categoryTableExists($conn) {
    $res = mysqli_query($conn, "SHOW TABLES LIKE 'categories'");
    return $res && mysqli_num_rows($res) > 0;
}

function fetchCategories($conn) {
    $defaults = [
        ['slug' => 'general_purpose', 'name' => 'General Medicines'],
        ['slug' => 'personal_care', 'name' => 'Personal Care'],
        ['slug' => 'medical_equipments', 'name' => 'Medical Equipment'],
        ['slug' => 'health_conditions', 'name' => 'Health Condition Based'],
        ['slug' => 'homeopathy', 'name' => 'Homeopathy'],
        ['slug' => 'wellness_essentials', 'name' => 'Wellness Essentials'],
    ];

    $categories = [];
    if (categoryTableExists($conn)) {
        $sql = "SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC";
        $res = mysqli_query($conn, $sql);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $categories[] = $row;
            }
        }
    }

    if (!$categories) {
        foreach ($defaults as $item) {
            $categories[] = ['id' => null, 'name' => $item['name'], 'slug' => $item['slug']];
        }
    }

    return $categories;
}

$categories = fetchCategories($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $med_name = trim($_POST['med_name'] ?? '');
    $med_qty_type = trim($_POST['med_qty_type'] ?? '');
    $med_qty = (int)($_POST['med_qty'] ?? 0);
    $med_type = trim($_POST['med_type'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $company = trim($_POST['company'] ?? '');
    $chemicals = trim($_POST['chemicals'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $mfd_date = trim($_POST['mfd_date'] ?? '');
    $category = trim($_POST['category'] ?? '');

    $filename = $product['image_name'];
    if (!empty($_FILES['image']['name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '-', basename($_FILES['image']['name']));
        $filename = time() . '-med-' . $safeName;
        @move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../medicine_images/' . $filename);
    }

    if ($med_name === '' || $med_qty_type === '' || $med_type === '' || $company === '' || $category === '') {
        $error = 'Please fill all required fields.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET med_name=?, med_qty_type=?, med_qty=?, med_type=?, price=?, company=?, chemicals=?, description=?, mfd_date=?, category=?, image_name=?
             WHERE id=? AND pharmacy_id=?"
        );
        mysqli_stmt_bind_param(
            $stmt,
            'ssisdssssssss',
            $med_name,
            $med_qty_type,
            $med_qty,
            $med_type,
            $price,
            $company,
            $chemicals,
            $description,
            $mfd_date,
            $category,
            $filename,
            $id,
            $pharmId
        );

        if (mysqli_stmt_execute($stmt)) {
            $message = 'Medicine updated successfully.';
            $refresh = mysqli_query($conn, "SELECT * FROM products WHERE id='$id' AND pharmacy_id='$pharmId' LIMIT 1");
            if ($refresh && mysqli_num_rows($refresh) > 0) {
                $product = mysqli_fetch_assoc($refresh);
            }
        } else {
            $error = 'Could not update medicine.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Medicine | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <style>
        :root {
            --primary:#2563eb;
            --dark:#0f172a;
            --muted:#64748b;
            --bg:#f5f8ff;
            --card:#fff;
            --border:#e2e8f0;
            --radius:22px;
            --shadow:0 18px 45px rgba(15,23,42,.08);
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
            background:rgba(255,255,255,.9);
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
        .nav-link-custom,.mini-link {
            color:#334155;
            font-weight:700;
            text-decoration:none;
        }
        .nav-link-custom {
            margin-right:14px;
            padding:8px 2px;
        }
        .nav-link-custom:hover,.nav-link-custom.active,.mini-link:hover {
            color:var(--primary);
            text-decoration:none;
        }
        .mini-link {
            display:inline-flex;
            align-items:center;
            gap:7px;
            padding:10px 12px;
            border-radius:12px;
        }
        .mini-link:hover {
            background:#eff6ff;
        }
        .page-shell {
            padding:36px 0 60px;
        }
        .hero {
            background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%);
            color:#fff;
            border-radius:30px;
            padding:36px;
            box-shadow:0 24px 55px rgba(29,78,216,.22);
        }
        .panel {
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--radius);
            box-shadow:var(--shadow);
        }
        .form-panel {
            padding:26px;
        }
        .form-control, .custom-select {
            height:50px;
            border-radius:14px;
            border:1px solid #cbd5e1;
        }
        .textarea {
            min-height:120px;
            padding-top:12px;
            height:auto;
        }
        .btn-main {
            background:var(--primary);
            color:#fff;
            border:none;
            border-radius:14px;
            padding:12px 20px;
            font-weight:700;
        }
        .btn-main:hover {
            color:#fff;
            opacity:.95;
        }
        .helper-note {
            font-size:13px;
            color:var(--muted);
            margin-top:6px;
        }
        .footer-clean {
            background:#0f172a;
            color:#e2e8f0;
            border-radius:28px 28px 0 0;
            padding:36px 0 22px;
            margin-top:40px;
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
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link-custom" href="inventory.php">Inventory</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="insert.php">Add Medicine</a></li>
                <li class="nav-item"><a class="nav-link-custom active" href="#">Edit</a></li>
            </ul>
            <div class="d-flex align-items-center flex-wrap">
                <a class="mini-link" href="inventory.php">Inventory</a>
                <a class="btn btn-sm btn-outline-primary" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="container page-shell">
    <section class="hero mb-4">
        <h1 style="font-size:40px;font-weight:800;">Edit medicine record</h1>
        <p class="mb-0">Update stock, category, price, and other details for this product.</p>
    </section>

    <?php if($message): ?>
        <div class="alert alert-success"><?php echo h($message); ?></div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger"><?php echo h($error); ?></div>
    <?php endif; ?>

    <div class="panel form-panel">
        <form method="post" enctype="multipart/form-data">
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
                    <label>Quantity Type *</label>
                    <input class="form-control" name="med_qty_type" value="<?php echo h($product['med_qty_type']); ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label>Stock Quantity *</label>
                    <input class="form-control" type="number" name="med_qty" min="0" value="<?php echo h($product['med_qty']); ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label>Medicine Type *</label>
                    <input class="form-control" name="med_type" value="<?php echo h($product['med_type']); ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label>Price</label>
                    <input class="form-control" type="number" step="0.01" name="price" value="<?php echo h($product['price']); ?>">
                </div>

                <div class="col-md-8 mb-3">
                    <label>Category *</label>
                    <select class="custom-select" name="category" required>
                        <option value="">Choose a category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo h($category['slug']); ?>" <?php echo ($product['category'] === $category['slug']) ? 'selected' : ''; ?>>
                                <?php echo h($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="helper-note">Categories are loaded dynamically from the categories table.</div>
                </div>

                <div class="col-md-4 mb-3">
                    <label>MFD Date</label>
                    <input class="form-control" type="date" name="mfd_date" value="<?php echo h($product['mfd_date']); ?>">
                </div>

                <div class="col-md-8 mb-3">
                    <label>Chemicals</label>
                    <input class="form-control" name="chemicals" value="<?php echo h($product['chemicals']); ?>">
                </div>

                <div class="col-md-12 mb-3">
                    <label>Description</label>
                    <textarea class="form-control textarea" name="description"><?php echo h($product['description']); ?></textarea>
                </div>

                <div class="col-md-12 mb-3">
                    <label>Current Image</label>
                    <div>
                        <img src="<?php echo h($product['image_name'] ? '../medicine_images/' . rawurlencode($product['image_name']) : '../images/logo.png'); ?>" alt="image" style="width:120px;height:120px;object-fit:cover;border-radius:16px;border:1px solid #e2e8f0;">
                    </div>
                </div>

                <div class="col-md-12 mb-4">
                    <label>Replace Image</label>
                    <input class="form-control" type="file" name="image" accept="image/*">
                </div>
            </div>

            <button class="btn-main" type="submit">Save Changes</button>
        </form>
    </div>
</div>

<footer class="footer-clean">
    <div class="container d-flex justify-content-between flex-wrap">
        <span>Smart Pharmacy</span>
        <span>Edit Medicine</span>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
?>