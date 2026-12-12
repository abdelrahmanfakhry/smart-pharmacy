<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (isset($_SESSION['cust_id']) && $_SESSION['cust_id'] !== '') {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = '';
$data = [
    'c_fname' => '',
    'c_lname' => '',
    'c_username' => '',
    'c_email' => '',
    'c_phnno' => '',
    'city' => '',
    'country' => 'Egypt',
    'c_address' => '',
    'zip_code' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $key => $value) {
        $data[$key] = trim($_POST[$key] ?? '');
    }
    $password = trim($_POST['c_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($data['c_fname'] === '') $errors[] = 'First name is required.';
    if ($data['c_lname'] === '') $errors[] = 'Last name is required.';
    if ($data['c_username'] === '') $errors[] = 'Username is required.';
    if ($data['c_email'] === '' || !filter_var($data['c_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if ($password === '' || strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirmPassword) $errors[] = 'Password confirmation does not match.';

    if (!$errors) {
        $email = mysqli_real_escape_string($conn, $data['c_email']);
        $username = mysqli_real_escape_string($conn, $data['c_username']);
        $check = mysqli_query($conn, "SELECT c_email FROM customer WHERE c_email='$email' OR c_username='$username' LIMIT 1");
        if ($check && mysqli_num_rows($check) > 0) {
            $errors[] = 'This email or username is already registered.';
        }
    }

    if (!$errors) {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO customer (c_email, c_username, c_fname, c_lname, c_password, c_address, c_phnno, city, country, zip_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'ssssssssss',
                $data['c_email'],
                $data['c_username'],
                $data['c_fname'],
                $data['c_lname'],
                $password,
                $data['c_address'],
                $data['c_phnno'],
                $data['city'],
                $data['country'],
                $data['zip_code']
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['cust_id'] = $data['c_email'];
                $_SESSION['cust_name'] = $data['c_fname'];
                header('Location: dashboard.php');
                exit;
            }

            $errors[] = 'Registration failed. Please try again.';
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = 'Could not prepare the registration form.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #0f172a;
            --accent: #06b6d4;
            --bg: #f4f8ff;
            --card: rgba(255,255,255,0.96);
            --text: #0f172a;
            --muted: #64748b;
            --border: #dbe6ff;
            --success-bg: #ecfdf5;
            --success-text: #065f46;
            --danger-bg: #fef2f2;
            --danger-text: #991b1b;
            --shadow: 0 24px 60px rgba(15, 23, 42, 0.10);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(37,99,235,0.18), transparent 28%),
                radial-gradient(circle at bottom right, rgba(6,182,212,0.18), transparent 30%),
                linear-gradient(135deg, #e8f0ff 0%, #f8fbff 55%, #ecfeff 100%);
        }
        .page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 26px;
        }
        .shell {
            width: 100%;
            max-width: 1240px;
            background: var(--card);
            border-radius: 34px;
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.7);
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 820px;
        }
        .aside {
            padding: 48px 46px;
            background: linear-gradient(145deg, #0f172a 0%, #1d4ed8 58%, #06b6d4 100%);
            color: white;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
        }
        .aside-inner {
            position: relative;
            z-index: 1;
            max-width: 470px;
            margin: 0 auto;
        }
        .aside::before,
        .aside::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
        }
        .aside::before {
            width: 280px;
            height: 280px;
            right: -80px;
            top: -90px;
        }
        .aside::after {
            width: 210px;
            height: 210px;
            left: -60px;
            bottom: -70px;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 28px;
            font-size: 22px;
            font-weight: 800;
        }
        .brand img {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            padding: 8px;
            background: rgba(255,255,255,0.15);
        }
        .eyebrow {
            display: inline-flex;
            padding: 10px 16px;
            border-radius: 999px;
            background: rgba(255,255,255,0.14);
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .aside h1 {
            margin: 0 0 18px;
            font-size: 36px;
            line-height: 1.15;
            max-width: 420px;
        }
        .aside p {
            margin: 0 0 24px;
            color: rgba(255,255,255,0.88);
            line-height: 1.75;
            font-size: 15px;
            max-width: 430px;
        }
        .glance-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-top: 26px;
        }
        .glance-card {
            padding: 16px 18px;
            border-radius: 20px;
            background: rgba(255,255,255,0.11);
            min-height: 108px;
        }
        .glance-card.wide {
            grid-column: 1 / -1;
        }
        .glance-card strong {
            display: block;
            margin-bottom: 6px;
            font-size: 15px;
        }
        .glance-card span {
            color: rgba(255,255,255,0.84);
            font-size: 14px;
            line-height: 1.55;
        }
        .content {
            padding: 44px 42px;
            background: linear-gradient(180deg, rgba(255,255,255,0.98) 0%, rgba(248,250,255,0.98) 100%);
            display: flex;
            align-items: center;
        }
        .content-inner {
            width: 100%;
            max-width: 560px;
            margin: 0 auto;
        }
        .head-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }
        .head-row a {
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }
        .head-row a:hover { color: var(--primary); }
        .title h2 {
            margin: 0 0 10px;
            font-size: 34px;
        }
        .title p {
            margin: 0 0 24px;
            color: var(--muted);
            line-height: 1.7;
        }
        .alert {
            border-radius: 16px;
            padding: 14px 16px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert-danger {
            background: var(--danger-bg);
            color: var(--danger-text);
            border: 1px solid #fecaca;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
        .field {
            margin-bottom: 16px;
        }
        .field.full {
            grid-column: 1 / -1;
        }
        .field label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .field input,
        .field textarea {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: #fff;
            outline: none;
            font-size: 15px;
            transition: 0.2s ease;
        }
        .field input {
            height: 54px;
            padding: 0 15px;
        }
        .field textarea {
            min-height: 110px;
            padding: 14px 15px;
            resize: vertical;
        }
        .field input:focus,
        .field textarea:focus {
            border-color: #93c5fd;
            box-shadow: 0 0 0 4px rgba(37,99,235,0.12);
        }
        .helper {
            margin-top: 4px;
            font-size: 12px;
            color: var(--muted);
        }
        .submit {
            margin-top: 10px;
            width: 100%;
            height: 56px;
            border: none;
            border-radius: 18px;
            background: linear-gradient(135deg, #1d4ed8 0%, #06b6d4 100%);
            color: white;
            font-weight: 800;
            font-size: 16px;
            cursor: pointer;
            box-shadow: 0 18px 28px rgba(37,99,235,0.18);
        }
        .foot-note {
            margin-top: 18px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            color: var(--muted);
            font-size: 14px;
        }
        .foot-note a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
        }
        @media (max-width: 991px) {
            .shell { grid-template-columns: 1fr; min-height: auto; }
            .aside, .content { padding: 32px 22px; }
            .aside h1 { font-size: 32px; }
            .grid { grid-template-columns: 1fr; }
            .glance-grid { grid-template-columns: 1fr; }
            .glance-card.wide { grid-column: auto; }
        }
    </style>
</head>
<body>
<div class="page">
    <div class="shell">
        <section class="aside">
            <div class="aside-inner">
                <div class="brand">
                    <img src="../images/logo.png" alt="Smart Pharmacy">
                    <span>Smart Pharmacy</span>
                </div>
                <div class="eyebrow">Create account</div>
                <h1>Create your pharmacy account in a cleaner balanced layout.</h1>
                <p>We reduced the oversized empty space on the left and kept this panel more compact, so the registration form feels visually equal and more professional.</p>

                <div class="glance-grid">
                    <div class="glance-card">
                        <strong>Fast signup</strong>
                        <span>Enter your basic details once and continue directly to your account.</span>
                    </div>
                    <div class="glance-card">
                        <strong>Better access</strong>
                        <span>Browse products, track orders, and reach pharmacy tools faster.</span>
                    </div>
                    <div class="glance-card wide">
                        <strong>Balanced design</strong>
                        <span>The left side is now more compact and centered, while the form side keeps the visual weight so both halves feel equal.</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="content-inner">
            <div class="head-row">
                <a href="../front_page.php">← Back to home</a>
                <a href="customer_login.php">Already have an account?</a>
            </div>

            <div class="title">
                <h2>Create your account</h2>
                <p>Fill in your details below. Once registration succeeds, you will be redirected to your customer home automatically.</p>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $item): ?>
                        <div><?php echo htmlspecialchars($item); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="grid">
                    <div class="field">
                        <label for="c_fname">First name</label>
                        <input type="text" id="c_fname" name="c_fname" value="<?php echo htmlspecialchars($data['c_fname']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="c_lname">Last name</label>
                        <input type="text" id="c_lname" name="c_lname" value="<?php echo htmlspecialchars($data['c_lname']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="c_username">Username</label>
                        <input type="text" id="c_username" name="c_username" value="<?php echo htmlspecialchars($data['c_username']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="c_email">Email address</label>
                        <input type="email" id="c_email" name="c_email" value="<?php echo htmlspecialchars($data['c_email']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="c_password">Password</label>
                        <input type="password" id="c_password" name="c_password" required>
                        <div class="helper">Use at least 6 characters.</div>
                    </div>

                    <div class="field">
                        <label for="confirm_password">Confirm password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>

                    <div class="field">
                        <label for="c_phnno">Phone number</label>
                        <input type="text" id="c_phnno" name="c_phnno" value="<?php echo htmlspecialchars($data['c_phnno']); ?>">
                    </div>

                    <div class="field">
                        <label for="city">City</label>
                        <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($data['city']); ?>">
                    </div>

                    <div class="field">
                        <label for="country">Country</label>
                        <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($data['country']); ?>">
                    </div>

                    <div class="field">
                        <label for="zip_code">ZIP code</label>
                        <input type="text" id="zip_code" name="zip_code" value="<?php echo htmlspecialchars($data['zip_code']); ?>">
                    </div>

                    <div class="field full">
                        <label for="c_address">Address</label>
                        <textarea id="c_address" name="c_address" placeholder="Street, area, building, and other delivery details"><?php echo htmlspecialchars($data['c_address']); ?></textarea>
                    </div>
                </div>

                <button type="submit" class="submit">Create Account</button>
            </form>

            <div class="foot-note">
                <span>By creating an account, you can continue directly to the customer home page.</span>
                <a href="customer_login.php">Sign in instead</a>
            </div>
            </div>
        </section>
    </div>
</div>
</body>
</html>
