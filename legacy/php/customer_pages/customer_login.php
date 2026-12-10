<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (isset($_SESSION['cust_id']) && $_SESSION['cust_id'] !== '') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $safeEmail = mysqli_real_escape_string($conn, $email);
        $query = mysqli_query($conn, "SELECT c_email, c_fname, c_password FROM customer WHERE c_email='$safeEmail' LIMIT 1");

        if ($query && mysqli_num_rows($query) === 1) {
            $user = mysqli_fetch_assoc($query);
            $storedPassword = (string)($user['c_password'] ?? '');
            $passwordMatches = ($password === $storedPassword) || password_verify($password, $storedPassword);

            if ($passwordMatches) {
                $_SESSION['cust_id'] = $user['c_email'];
                $_SESSION['cust_name'] = $user['c_fname'] ?: 'Customer';
                header('Location: dashboard.php');
                exit;
            }
        }

        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1e40af;
            --accent: #06b6d4;
            --bg: #eef4ff;
            --card: rgba(255,255,255,0.96);
            --text: #0f172a;
            --muted: #64748b;
            --border: #dbe6ff;
            --danger: #dc2626;
            --shadow: 0 24px 60px rgba(37, 99, 235, 0.16);
            --radius: 28px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(37,99,235,0.22), transparent 28%),
                radial-gradient(circle at bottom right, rgba(6,182,212,0.22), transparent 28%),
                linear-gradient(135deg, #dbeafe 0%, #eff6ff 45%, #ecfeff 100%);
        }
        .page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px;
        }
        .shell {
            width: 100%;
            max-width: 1160px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            background: var(--card);
            border: 1px solid rgba(255,255,255,0.65);
            border-radius: 32px;
            overflow: hidden;
            box-shadow: var(--shadow);
            backdrop-filter: blur(12px);
        }
        .showcase {
            position: relative;
            padding: 56px;
            background: linear-gradient(145deg, #0f172a 0%, #1d4ed8 58%, #06b6d4 100%);
            color: white;
            overflow: hidden;
        }
        .showcase::before,
        .showcase::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
        }
        .showcase::before {
            width: 260px;
            height: 260px;
            top: -90px;
            right: -60px;
        }
        .showcase::after {
            width: 180px;
            height: 180px;
            bottom: -60px;
            left: -40px;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 32px;
            font-weight: 800;
            font-size: 22px;
        }
        .brand img {
            width: 54px;
            height: 54px;
            object-fit: cover;
            border-radius: 16px;
            background: rgba(255,255,255,0.18);
            padding: 8px;
        }
        .mini-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            border-radius: 999px;
            background: rgba(255,255,255,0.14);
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 18px;
        }
        .showcase h1 {
            margin: 0 0 18px;
            font-size: 44px;
            line-height: 1.1;
        }
        .showcase p {
            margin: 0 0 28px;
            max-width: 520px;
            color: rgba(255,255,255,0.9);
            font-size: 17px;
            line-height: 1.7;
        }
        .feature-list {
            display: grid;
            gap: 16px;
            margin-top: 26px;
        }
        .feature-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 16px 18px;
            border-radius: 20px;
            background: rgba(255,255,255,0.11);
        }
        .feature-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: rgba(255,255,255,0.18);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 700;
        }
        .feature-item strong {
            display: block;
            margin-bottom: 4px;
            font-size: 15px;
        }
        .feature-item span {
            color: rgba(255,255,255,0.82);
            font-size: 14px;
            line-height: 1.5;
        }
        .form-wrap {
            padding: 56px 52px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: linear-gradient(180deg, rgba(255,255,255,0.98) 0%, rgba(248,250,255,0.98) 100%);
        }
        .form-top {
            margin-bottom: 28px;
        }
        .eyebrow {
            color: var(--primary);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            font-weight: 800;
            margin-bottom: 10px;
        }
        .form-top h2 {
            margin: 0 0 10px;
            font-size: 34px;
        }
        .form-top p {
            margin: 0;
            color: var(--muted);
            line-height: 1.7;
        }
        .alert {
            padding: 14px 16px;
            border-radius: 16px;
            margin-bottom: 18px;
            font-size: 14px;
        }
        .alert-danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .field {
            margin-bottom: 18px;
        }
        .field label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 700;
        }
        .input-wrap {
            position: relative;
        }
        .field input {
            width: 100%;
            height: 56px;
            border-radius: 18px;
            border: 1px solid var(--border);
            background: #fff;
            padding: 0 16px;
            font-size: 15px;
            outline: none;
            transition: 0.2s ease;
        }
        .field input:focus {
            border-color: #93c5fd;
            box-shadow: 0 0 0 4px rgba(37,99,235,0.12);
        }
        .actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 8px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .check-row {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--muted);
            font-size: 14px;
        }
        .btn-main {
            width: 100%;
            height: 56px;
            border: none;
            border-radius: 18px;
            background: linear-gradient(135deg, #1d4ed8 0%, #0ea5e9 100%);
            color: white;
            font-weight: 800;
            font-size: 16px;
            cursor: pointer;
            box-shadow: 0 18px 28px rgba(37,99,235,0.2);
        }
        .btn-main:hover { opacity: 0.96; }
        .sub-row {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            color: var(--muted);
            font-size: 14px;
        }
        .sub-row a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
        }
        .top-links {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .ghost-link {
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }
        .ghost-link:hover { color: var(--primary); }
        @media (max-width: 991px) {
            .shell {
                grid-template-columns: 1fr;
            }
            .showcase, .form-wrap {
                padding: 34px 24px;
            }
            .showcase h1 { font-size: 34px; }
        }
    </style>
</head>
<body>
<div class="page">
    <div class="shell">
        <section class="showcase">
            <div class="brand">
                <img src="../images/logo.png" alt="Smart Pharmacy">
                <span>Smart Pharmacy</span>
            </div>
            <div class="mini-badge">Customer Access</div>
            <h1>Welcome back to your smarter pharmacy experience.</h1>
            <p>Sign in to browse medicines, manage your cart, review previous orders, and quickly reach the services you use most.</p>

            <div class="feature-list">
                <div class="feature-item">
                    <div class="feature-icon">01</div>
                    <div>
                        <strong>Fast medicine browsing</strong>
                        <span>Jump into curated categories, featured products, and cleaner product pages.</span>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">02</div>
                    <div>
                        <strong>Nearby pharmacy support</strong>
                        <span>Search pharmacies faster and move through your order flow with fewer steps.</span>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">03</div>
                    <div>
                        <strong>Health tools in one place</strong>
                        <span>Access substitute search, disease predictor, and order history from one clean home page.</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="form-wrap">
            <div class="top-links">
                <a class="ghost-link" href="../front_page.php">← Back to home</a>
                <a class="ghost-link" href="register.php">Create account</a>
            </div>

            <div class="form-top">
                <div class="eyebrow">Login</div>
                <h2>Sign in to your account</h2>
                <p>Use your registered email and password to continue to your home page.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="field">
                    <label for="email">Email address</label>
                    <div class="input-wrap">
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="name@example.com" required>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    </div>
                </div>

                <div class="actions">
                    <label class="check-row">
                        <input type="checkbox" checked>
                        <span>Keep me signed in on this device</span>
                    </label>
                    <a class="ghost-link" href="register.php">Need an account?</a>
                </div>

                <button type="submit" class="btn-main">Sign In</button>
            </form>

            <div class="sub-row">
                <span>Demo account: <strong>demo@smartpharmacy.com</strong></span>
                <span>Password: <strong>123456</strong></span>
            </div>
        </section>
    </div>
</div>
</body>
</html>
