<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['pharm_id'])) {
    header('Location: login.php');
    exit;
}

$sessionPharmacy = trim((string)$_SESSION['pharm_id']);
$message = '';
$error = '';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$pharmacy = [
    'p_id' => '',
    'p_username' => '',
    'p_name' => 'Smart Pharmacy',
    'p_email' => $sessionPharmacy,
    'p_address' => '',
    'p_city' => '',
    'p_zipcode' => '',
    'p_phno' => '',
    'latitude' => '',
    'longitude' => '',
    'maps_url' => ''
];

$stmt = mysqli_prepare(
    $conn,
    "SELECT p_id, p_username, p_name, p_email, p_address, p_city, p_zipcode, p_phno, latitude, longitude, maps_url
     FROM pharmacy
     WHERE p_id = ? OR p_email = ? OR p_username = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'sss', $sessionPharmacy, $sessionPharmacy, $sessionPharmacy);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if ($res && mysqli_num_rows($res) > 0) {
    $pharmacy = mysqli_fetch_assoc($res);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p_name = trim($_POST['p_name'] ?? '');
    $p_username = trim($_POST['p_username'] ?? '');
    $p_address = trim($_POST['p_address'] ?? '');
    $p_city = trim($_POST['p_city'] ?? '');
    $p_zipcode = trim($_POST['p_zipcode'] ?? '');
    $p_phno = trim($_POST['p_phno'] ?? '');
    $latitude = trim($_POST['latitude'] ?? '');
    $longitude = trim($_POST['longitude'] ?? '');
    $maps_url = trim($_POST['maps_url'] ?? '');

    if ($p_name === '' || $p_username === '' || $p_city === '') {
        $error = 'Pharmacy name, username, and city are required.';
    } else {
        if ($maps_url === '' && $latitude !== '' && $longitude !== '') {
            $maps_url = 'https://www.google.com/maps?q=' . $latitude . ',' . $longitude;
        }

        $whereValue = $pharmacy['p_id'] !== '' ? $pharmacy['p_id'] : $sessionPharmacy;

        $update = mysqli_prepare(
            $conn,
            "UPDATE pharmacy
             SET p_username = ?, p_name = ?, p_address = ?, p_city = ?, p_zipcode = ?, p_phno = ?, latitude = ?, longitude = ?, maps_url = ?
             WHERE p_id = ? OR p_email = ? OR p_username = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param(
            $update,
            'ssssssssssss',
            $p_username,
            $p_name,
            $p_address,
            $p_city,
            $p_zipcode,
            $p_phno,
            $latitude,
            $longitude,
            $maps_url,
            $whereValue,
            $whereValue,
            $whereValue
        );

        if (mysqli_stmt_execute($update)) {
            $message = 'Profile updated successfully.';
            $pharmacy['p_username'] = $p_username;
            $pharmacy['p_name'] = $p_name;
            $pharmacy['p_address'] = $p_address;
            $pharmacy['p_city'] = $p_city;
            $pharmacy['p_zipcode'] = $p_zipcode;
            $pharmacy['p_phno'] = $p_phno;
            $pharmacy['latitude'] = $latitude;
            $pharmacy['longitude'] = $longitude;
            $pharmacy['maps_url'] = $maps_url;
        } else {
            $error = 'Could not update profile.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Profile | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <style>
        :root {
            --primary:#2563eb;
            --dark:#0f172a;
            --muted:#64748b;
            --card:#fff;
            --border:#dbe4f0;
            --radius:22px;
            --shadow:0 20px 50px rgba(15,23,42,.08);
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
            background:rgba(255,255,255,.92);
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
        .nav-link-custom {
            color:#334155;
            font-weight:700;
            text-decoration:none;
            margin-right:14px;
            padding:8px 2px;
        }
        .nav-link-custom:hover,
        .nav-link-custom.active {
            color:var(--primary);
            text-decoration:none;
        }
        .page-shell {
            padding:36px 0 60px;
        }
        .hero {
            background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%);
            color:#fff;
            border-radius:30px;
            padding:34px;
            box-shadow:0 24px 55px rgba(29,78,216,.22);
        }
        .panel {
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--radius);
            box-shadow:var(--shadow);
            padding:26px;
        }
        .info-card {
            background:#eff6ff;
            border:1px solid #bfdbfe;
            border-radius:20px;
            padding:22px;
            height:100%;
        }
        .form-control {
            height:50px;
            border-radius:14px;
            border:1px solid #cbd5e1;
        }
        textarea.form-control {
            height:auto;
            min-height:90px;
            padding-top:12px;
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
        .btn-soft {
            background:#eff6ff;
            color:var(--primary);
            border:1px solid #bfdbfe;
            border-radius:14px;
            padding:12px 18px;
            font-weight:700;
        }
        .btn-soft:hover {
            color:var(--primary);
            text-decoration:none;
            background:#dbeafe;
        }
        .hint {
            color:#64748b;
            font-size:13px;
            margin-top:6px;
        }
        .summary-link {
            word-break:break-all;
            font-size:14px;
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
        <div class="ml-auto d-flex align-items-center flex-wrap">
            <a class="nav-link-custom" href="dashboard.php">Dashboard</a>
            <a class="nav-link-custom" href="inventory.php">Inventory</a>
            <a class="nav-link-custom" href="insert.php">Add Medicine</a>
            <a class="nav-link-custom active" href="profile.php">Profile</a>
            <a class="btn btn-sm btn-outline-primary" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container page-shell">
    <section class="hero mb-4">
        <h1 style="font-size:40px;font-weight:800;">Pharmacy profile</h1>
        <p class="mb-0">Update pharmacy details and exact location for the map and nearest-pharmacy search.</p>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="info-card">
                <h4 style="font-weight:800;">Profile summary</h4>
                <p style="color:#64748b;">Quick view of the current pharmacy information and map data.</p>
                <hr>
                <p><strong>ID:</strong> <?php echo h($pharmacy['p_id']); ?></p>
                <p><strong>Username:</strong> <?php echo h($pharmacy['p_username']); ?></p>
                <p><strong>Pharmacy:</strong> <?php echo h($pharmacy['p_name']); ?></p>
                <p><strong>Email:</strong> <?php echo h($pharmacy['p_email']); ?></p>
                <p><strong>Phone:</strong> <?php echo h($pharmacy['p_phno']); ?></p>
                <p><strong>City:</strong> <?php echo h($pharmacy['p_city']); ?></p>
                <p><strong>Address:</strong> <?php echo h($pharmacy['p_address']); ?></p>
                <p><strong>Latitude:</strong> <?php echo h($pharmacy['latitude']); ?></p>
                <p><strong>Longitude:</strong> <?php echo h($pharmacy['longitude']); ?></p>
                <p class="mb-0"><strong>Maps URL:</strong><br>
                    <?php if (!empty($pharmacy['maps_url'])): ?>
                        <a class="summary-link" href="<?php echo h($pharmacy['maps_url']); ?>" target="_blank"><?php echo h($pharmacy['maps_url']); ?></a>
                    <?php else: ?>
                        <span>Not set</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="panel">
                <h3 style="font-weight:800;">Edit profile</h3>
                <p style="color:#64748b;">Keep pharmacy information clean and up to date. You can paste coordinates manually or use current browser location.</p>

                <form method="post" id="profileForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Pharmacy Name *</label>
                            <input class="form-control" name="p_name" value="<?php echo h($pharmacy['p_name']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Username *</label>
                            <input class="form-control" name="p_username" value="<?php echo h($pharmacy['p_username']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Email</label>
                            <input class="form-control" value="<?php echo h($pharmacy['p_email']); ?>" disabled>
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

                        <div class="col-md-6 mb-3">
                            <label>Latitude</label>
                            <input class="form-control" id="latitude" name="latitude" value="<?php echo h($pharmacy['latitude']); ?>" placeholder="Example: 30.15437800">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Longitude</label>
                            <input class="form-control" id="longitude" name="longitude" value="<?php echo h($pharmacy['longitude']); ?>" placeholder="Example: 31.39527290">
                        </div>

                        <div class="col-12 mb-3">
                            <label>Google Maps URL</label>
                            <input class="form-control" id="maps_url" name="maps_url" value="<?php echo h($pharmacy['maps_url']); ?>" placeholder="Example: https://www.google.com/maps?q=30.154378,31.3952729&z=17&hl=en">
                            <div class="hint">Optional. If empty, it will be auto-generated from latitude and longitude when both are available.</div>
                        </div>

                        <div class="col-12 mb-3">
                            <button class="btn-soft" type="button" id="useLocationBtn">Use Current Location</button>
                            <div class="hint">This fills latitude, longitude, and Google Maps link using your browser location.</div>
                        </div>

                        <div class="col-12">
                            <button class="btn-main" type="submit">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('useLocationBtn').addEventListener('click', function () {
    if (!navigator.geolocation) {
        alert('Geolocation is not supported in this browser.');
        return;
    }

    navigator.geolocation.getCurrentPosition(
        function (position) {
            const lat = position.coords.latitude.toFixed(8);
            const lng = position.coords.longitude.toFixed(8);

            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            document.getElementById('maps_url').value = 'https://www.google.com/maps?q=' + lat + ',' + lng;
        },
        function () {
            alert('Could not access your location. Please allow location access and try again.');
        },
        {
            enableHighAccuracy: true,
            timeout: 10000
        }
    );
});
</script>
</body>
</html>