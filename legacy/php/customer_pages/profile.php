<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['cust_id'])) {
    header('Location: customer_login.php');
    exit;
}

$email = mysqli_real_escape_string($conn, $_SESSION['cust_id']);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['c_fname'] ?? '');
    $lastName = trim($_POST['c_lname'] ?? '');
    $username = trim($_POST['c_username'] ?? '');
    $phone = trim($_POST['c_phnno'] ?? '');
    $address = trim($_POST['c_address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $zip = trim($_POST['zip_code'] ?? '');
    $ongoing = trim($_POST['ongoing_meds'] ?? '');
    $medicalCond = trim($_POST['medical_cond'] ?? '');
    $allergies = trim($_POST['allergies'] ?? '');
    $age = trim($_POST['age'] ?? '');
    $weight = trim($_POST['weight'] ?? '');
    $height = trim($_POST['height'] ?? '');
    $blood = trim($_POST['blood_grp'] ?? '');

    if ($firstName === '' || $lastName === '' || $username === '') {
        $error = 'First name, last name, and username are required.';
    } else {
        $usernameSafe = mysqli_real_escape_string($conn, $username);
        $checkUser = mysqli_query($conn, "SELECT c_email FROM customer WHERE c_username='$usernameSafe' AND c_email<>'$email' LIMIT 1");
        if ($checkUser && mysqli_num_rows($checkUser) > 0) {
            $error = 'That username is already in use.';
        } else {
            $updateCustomer = "UPDATE customer SET
                c_fname='" . mysqli_real_escape_string($conn, $firstName) . "',
                c_lname='" . mysqli_real_escape_string($conn, $lastName) . "',
                c_username='$usernameSafe',
                c_phnno='" . mysqli_real_escape_string($conn, $phone) . "',
                c_address='" . mysqli_real_escape_string($conn, $address) . "',
                city='" . mysqli_real_escape_string($conn, $city) . "',
                country='" . mysqli_real_escape_string($conn, $country) . "',
                zip_code='" . mysqli_real_escape_string($conn, $zip) . "'
                WHERE c_email='$email'";
            mysqli_query($conn, $updateCustomer);

            $exists = mysqli_query($conn, "SELECT id FROM medical_info WHERE cust_id='$email' LIMIT 1");
            if ($exists && mysqli_num_rows($exists) > 0) {
                $updateMedical = "UPDATE medical_info SET
                    ongoing_meds='" . mysqli_real_escape_string($conn, $ongoing) . "',
                    medical_cond='" . mysqli_real_escape_string($conn, $medicalCond) . "',
                    allergies='" . mysqli_real_escape_string($conn, $allergies) . "',
                    age=" . ($age === '' ? 'NULL' : (int)$age) . ",
                    weight=" . ($weight === '' ? 'NULL' : (float)$weight) . ",
                    height=" . ($height === '' ? 'NULL' : (float)$height) . ",
                    blood_grp='" . mysqli_real_escape_string($conn, $blood) . "'
                    WHERE cust_id='$email'";
                mysqli_query($conn, $updateMedical);
            } else {
                $insertMedical = "INSERT INTO medical_info (cust_id, ongoing_meds, medical_cond, allergies, age, weight, height, blood_grp)
                    VALUES (
                        '$email',
                        '" . mysqli_real_escape_string($conn, $ongoing) . "',
                        '" . mysqli_real_escape_string($conn, $medicalCond) . "',
                        '" . mysqli_real_escape_string($conn, $allergies) . "',
                        " . ($age === '' ? 'NULL' : (int)$age) . ",
                        " . ($weight === '' ? 'NULL' : (float)$weight) . ",
                        " . ($height === '' ? 'NULL' : (float)$height) . ",
                        '" . mysqli_real_escape_string($conn, $blood) . "'
                    )";
                mysqli_query($conn, $insertMedical);
            }
            $message = 'Profile updated successfully.';
        }
    }
}

$customerRes = mysqli_query($conn, "SELECT * FROM customer WHERE c_email='$email' LIMIT 1");
$customer = $customerRes ? mysqli_fetch_assoc($customerRes) : null;
$medicalRes = mysqli_query($conn, "SELECT * FROM medical_info WHERE cust_id='$email' LIMIT 1");
$medical = $medicalRes && mysqli_num_rows($medicalRes) > 0 ? mysqli_fetch_assoc($medicalRes) : [];

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        :root{--primary:#2563eb;--dark:#0f172a;--muted:#64748b;--bg:#f5f8ff;--card:#fff;--border:#e2e8f0;--radius:22px;--shadow:0 18px 45px rgba(15,23,42,.08)}
        body{margin:0;font-family:Arial,Helvetica,sans-serif;background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);color:var(--dark)}
        .topbar{position:sticky;top:0;z-index:1000;background:rgba(255,255,255,.9);backdrop-filter:blur(14px);border-bottom:1px solid rgba(148,163,184,.2);box-shadow:0 8px 22px rgba(15,23,42,.05)}
        .brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:var(--dark);font-weight:800;font-size:20px}.brand img{width:44px;height:44px;border-radius:14px;background:#eff6ff;padding:7px}.brand small{display:block;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.6px}
        .nav-link-custom,.mini-link{color:#334155;font-weight:700;text-decoration:none}.nav-link-custom{margin-right:14px;padding:8px 2px}.nav-link-custom:hover,.nav-link-custom.active,.mini-link:hover{color:var(--primary);text-decoration:none}.mini-link{display:inline-flex;align-items:center;gap:7px;padding:10px 12px;border-radius:12px}.mini-link:hover{background:#eff6ff}
        .page-shell{padding:36px 0 60px}.hero{background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%);color:#fff;border-radius:30px;padding:34px;box-shadow:0 24px 55px rgba(29,78,216,.22)}
        .panel{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow)}
        .form-panel{padding:28px}.section-title{font-size:28px;font-weight:800;margin-bottom:8px}.section-subtitle{color:var(--muted);margin-bottom:24px}
        .form-control{height:50px;border-radius:14px;border:1px solid #cbd5e1}.textarea{min-height:120px;padding-top:12px}.btn-main{background:var(--primary);color:#fff;border:none;border-radius:14px;padding:12px 20px;font-weight:700}
        .small-card{padding:22px;height:100%}.small-icon{width:48px;height:48px;border-radius:14px;background:#dbeafe;color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:12px}
        .footer-clean{background:#0f172a;color:#e2e8f0;border-radius:28px 28px 0 0;padding:36px 0 22px;margin-top:40px}
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="container py-2">
        <a class="brand" href="dashboard.php"><img src="../images/logo.png" alt="Smart Pharmacy"><span><small>Customer Area</small>Smart Pharmacy</span></a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbar"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link-custom" href="dashboard.php">Home</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="products.php?type=general_purpose">Products</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="find_pharmacies.php">Find Pharmacy</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="substitute_search.php">Substitute Search</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="disease_predictor.php">Disease Predictor</a></li>
            </ul>
            <div class="d-flex align-items-center flex-wrap">
                <a class="mini-link" href="cart.php"><i class="fa fa-shopping-cart"></i> Cart</a>
                <a class="mini-link active" href="profile.php"><i class="fa fa-user-o"></i> Profile</a>
                <a class="btn btn-sm btn-outline-primary" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>
<div class="container page-shell">
    <section class="hero mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 style="font-size:40px;font-weight:800;">Manage your account and health details.</h1>
                <p class="mb-0">Keep your personal and medical information updated so orders, delivery, and pharmacy support are faster and more accurate.</p>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0">
                <div class="panel small-card">
                    <div class="small-icon"><i class="fa fa-shield"></i></div>
                    <h4 style="font-weight:800;">Private profile</h4>
                    <p class="mb-0" style="color:var(--muted);">Edit your customer details, address, and optional medical notes from a single page.</p>
                </div>
            </div>
        </div>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row">
        <div class="col-lg-7 mb-4">
            <div class="panel form-panel">
                <h2 class="section-title">Profile Details</h2>
                <p class="section-subtitle">Update your main account information.</p>
                <form method="post">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label>First Name</label><input class="form-control" name="c_fname" value="<?php echo h($customer['c_fname'] ?? ''); ?>" required></div>
                        <div class="col-md-6 mb-3"><label>Last Name</label><input class="form-control" name="c_lname" value="<?php echo h($customer['c_lname'] ?? ''); ?>" required></div>
                        <div class="col-md-6 mb-3"><label>Username</label><input class="form-control" name="c_username" value="<?php echo h($customer['c_username'] ?? ''); ?>" required></div>
                        <div class="col-md-6 mb-3"><label>Email</label><input class="form-control" value="<?php echo h($customer['c_email'] ?? ''); ?>" disabled></div>
                        <div class="col-md-6 mb-3"><label>Phone</label><input class="form-control" name="c_phnno" value="<?php echo h($customer['c_phnno'] ?? ''); ?>"></div>
                        <div class="col-md-6 mb-3"><label>ZIP Code</label><input class="form-control" name="zip_code" value="<?php echo h($customer['zip_code'] ?? ''); ?>"></div>
                        <div class="col-md-6 mb-3"><label>City</label><input class="form-control" name="city" value="<?php echo h($customer['city'] ?? ''); ?>"></div>
                        <div class="col-md-6 mb-3"><label>Country</label><input class="form-control" name="country" value="<?php echo h($customer['country'] ?? ''); ?>"></div>
                        <div class="col-12 mb-3"><label>Address</label><textarea class="form-control textarea" name="c_address"><?php echo h($customer['c_address'] ?? ''); ?></textarea></div>
                    </div>

                    <h3 class="section-title mt-3" style="font-size:24px;">Medical Information</h3>
                    <p class="section-subtitle">Optional health notes for a smarter pharmacy experience.</p>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label>Age</label><input class="form-control" type="number" name="age" value="<?php echo h($medical['age'] ?? ''); ?>"></div>
                        <div class="col-md-6 mb-3"><label>Blood Group</label><input class="form-control" name="blood_grp" value="<?php echo h($medical['blood_grp'] ?? ''); ?>"></div>
                        <div class="col-md-6 mb-3"><label>Weight</label><input class="form-control" type="number" step="0.01" name="weight" value="<?php echo h($medical['weight'] ?? ''); ?>"></div>
                        <div class="col-md-6 mb-3"><label>Height</label><input class="form-control" type="number" step="0.01" name="height" value="<?php echo h($medical['height'] ?? ''); ?>"></div>
                        <div class="col-12 mb-3"><label>Ongoing Medications</label><textarea class="form-control textarea" name="ongoing_meds"><?php echo h($medical['ongoing_meds'] ?? ''); ?></textarea></div>
                        <div class="col-12 mb-3"><label>Medical Conditions</label><textarea class="form-control textarea" name="medical_cond"><?php echo h($medical['medical_cond'] ?? ''); ?></textarea></div>
                        <div class="col-12 mb-3"><label>Allergies</label><textarea class="form-control textarea" name="allergies"><?php echo h($medical['allergies'] ?? ''); ?></textarea></div>
                    </div>
                    <button class="btn-main" type="submit">Save Changes</button>
                </form>
            </div>
        </div>
        <div class="col-lg-5 mb-4">
            <div class="panel form-panel mb-4">
                <h3 class="section-title" style="font-size:24px;">Quick Access</h3>
                <div class="list-group list-group-flush">
                    <a class="list-group-item list-group-item-action" href="order_history.php">View Order History</a>
                    <a class="list-group-item list-group-item-action" href="find_pharmacies.php">Find Nearby Pharmacy</a>
                    <a class="list-group-item list-group-item-action" href="substitute_search.php">Open Substitute Search</a>
                    <a class="list-group-item list-group-item-action" href="disease_predictor.php">Use Disease Predictor</a>
                </div>
            </div>
            <div class="panel form-panel">
                <h3 class="section-title" style="font-size:24px;">Account Snapshot</h3>
                <p style="color:var(--muted);">Name: <strong><?php echo h(($customer['c_fname'] ?? '') . ' ' . ($customer['c_lname'] ?? '')); ?></strong></p>
                <p style="color:var(--muted);">Email: <strong><?php echo h($customer['c_email'] ?? ''); ?></strong></p>
                <p style="color:var(--muted);">City: <strong><?php echo h($customer['city'] ?? 'Not set'); ?></strong></p>
                <p style="color:var(--muted);">Phone: <strong><?php echo h($customer['c_phnno'] ?? 'Not set'); ?></strong></p>
            </div>
        </div>
    </div>
</div>
<footer class="footer-clean"><div class="container d-flex justify-content-between flex-wrap"><span>Smart Pharmacy</span><span>Profile</span></div></footer>
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
