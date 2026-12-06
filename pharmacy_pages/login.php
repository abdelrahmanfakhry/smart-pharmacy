<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (
    (isset($_SESSION['pharm_id']) && $_SESSION['pharm_id'] !== '') ||
    (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true)
) {
    if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
        header('Location: ../admin_pages/dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter pharmacy email and password.';
    } else {
        $safeEmail = mysqli_real_escape_string($conn, $email);
        $result = mysqli_query($conn, "
            SELECT p_id, p_name, p_password, is_admin
            FROM pharmacy
            WHERE p_email='$safeEmail'
            LIMIT 1
        ");

        if ($result && mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);
            $storedPassword = (string)($row['p_password'] ?? '');
            $isAdmin = (int)($row['is_admin'] ?? 0) === 1;

            $passwordMatches = ($password === $storedPassword) || password_verify($password, $storedPassword);

            if ($passwordMatches) {
                session_regenerate_id(true);

                if ($isAdmin) {
                    $_SESSION['is_admin'] = true;
                    $_SESSION['admin_email'] = $email;
                    $_SESSION['admin_name'] = $row['p_name'] ?: 'Admin';
                    header('Location: ../admin_pages/dashboard.php');
                    exit;
                } else {
                    unset($_SESSION['is_admin'], $_SESSION['admin_email'], $_SESSION['admin_name']);
                    $_SESSION['pharm_id'] = $row['p_id'];
                    $_SESSION['pharm_name'] = $row['p_name'];
                    header('Location: dashboard.php');
                    exit;
                }
            }
        }

        $error = 'Invalid pharmacy login credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Login | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <style>
        :root{--primary:#2563eb;--dark:#0f172a;--muted:#64748b;--card:rgba(255,255,255,.96);--border:#dbe6ff;--shadow:0 24px 60px rgba(37,99,235,.16)}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;font-family:Arial,Helvetica,sans-serif;color:var(--dark);background:radial-gradient(circle at top left,rgba(37,99,235,.22),transparent 28%),radial-gradient(circle at bottom right,rgba(6,182,212,.22),transparent 28%),linear-gradient(135deg,#dbeafe 0%,#eff6ff 45%,#ecfeff 100%)}
        .page{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:28px}.shell{width:100%;max-width:1160px;display:grid;grid-template-columns:1fr 1fr;background:var(--card);border:1px solid rgba(255,255,255,.65);border-radius:32px;overflow:hidden;box-shadow:var(--shadow);backdrop-filter:blur(12px)}
        .showcase{padding:56px;background:linear-gradient(145deg,#0f172a 0%,#1d4ed8 58%,#06b6d4 100%);color:#fff;position:relative;overflow:hidden}.showcase:before,.showcase:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.08)}.showcase:before{width:260px;height:260px;top:-90px;right:-60px}.showcase:after{width:180px;height:180px;bottom:-60px;left:-40px}
        .brand{display:inline-flex;align-items:center;gap:14px;margin-bottom:28px;font-size:22px;font-weight:800}.brand img{width:54px;height:54px;border-radius:16px;background:rgba(255,255,255,.18);padding:8px}.badge{display:inline-flex;padding:10px 16px;border-radius:999px;background:rgba(255,255,255,.14);font-size:13px;font-weight:700;margin-bottom:18px}.showcase h1{margin:0 0 18px;font-size:42px;line-height:1.1}.showcase p{margin:0 0 24px;color:rgba(255,255,255,.88);line-height:1.7}.feature{padding:16px 18px;border-radius:20px;background:rgba(255,255,255,.11);margin-top:14px}
        .form-wrap{padding:56px 48px;display:flex;flex-direction:column;justify-content:center;background:linear-gradient(180deg,rgba(255,255,255,.98) 0%,rgba(248,250,255,.98) 100%)}.top-links{display:flex;justify-content:space-between;gap:12px;margin-bottom:24px;flex-wrap:wrap}.top-links a{color:var(--muted);text-decoration:none;font-size:14px;font-weight:700}.top-links a:hover{color:var(--primary)}.eyebrow{color:var(--primary);font-size:13px;text-transform:uppercase;letter-spacing:.12em;font-weight:800;margin-bottom:10px}.form-wrap h2{margin:0 0 10px;font-size:34px}.form-wrap p{margin:0 0 24px;color:var(--muted);line-height:1.7}.alert{padding:14px 16px;border-radius:16px;margin-bottom:18px;font-size:14px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca}.field{margin-bottom:18px}.field label{display:block;margin-bottom:8px;font-size:14px;font-weight:700}.field input{width:100%;height:56px;border-radius:18px;border:1px solid var(--border);background:#fff;padding:0 16px;font-size:15px;outline:none}.field input:focus{border-color:#93c5fd;box-shadow:0 0 0 4px rgba(37,99,235,.12)}.btn-main{width:100%;height:56px;border:none;border-radius:18px;background:linear-gradient(135deg,#1d4ed8 0%,#0ea5e9 100%);color:#fff;font-weight:800;font-size:16px;cursor:pointer;box-shadow:0 18px 28px rgba(37,99,235,.2)}
        .demo{margin-top:18px;color:var(--muted);font-size:14px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
        @media(max-width:991px){.shell{grid-template-columns:1fr}.showcase,.form-wrap{padding:34px 24px}.showcase h1{font-size:34px}}
    </style>
</head>
<body>
<div class="page"><div class="shell"><section class="showcase"><div class="brand"><img src="../images/logo.png" alt="Smart Pharmacy"><span>Smart Pharmacy</span></div><div class="badge">Pharmacy Access</div><h1>Manage inventory with a cleaner pharmacy workflow.</h1><p>Sign in to add medicines, update stock, review your pharmacy products, and keep the inventory flow stable before the redesign phase.</p><div class="feature"><strong>Inventory control</strong><br><span>Track products, update quantities, and manage medicine records from one place.</span></div><div class="feature"><strong>Simple product management</strong><br><span>Use add, edit, and display pages without relying on the broken legacy dashboard.</span></div></section><section class="form-wrap"><div class="top-links"><a href="../front_page.php">← Back to home</a><a href="../customer_pages/customer_login.php">Customer Login</a></div><div class="eyebrow">Login</div><h2>Sign in to pharmacy panel</h2><p>Use the registered pharmacy email and password to continue to inventory management or admin dashboard.</p><?php if($error!==''): ?><div class="alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?><form method="post"><div class="field"><label for="email">Pharmacy Email</label><input id="email" name="email" type="email" value="<?php echo htmlspecialchars($email); ?>" required></div><div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required></div><button class="btn-main" type="submit">Sign In</button></form></section></div></div>
</body>
</html>