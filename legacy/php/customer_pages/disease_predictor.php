<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['cust_id'])) {
    header('Location: customer_login.php');
    exit;
}

$mainSymptoms = [];
$res = mysqli_query($conn, "SELECT DISTINCT main_symp FROM symp_dis_relation ORDER BY main_symp ASC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $mainSymptoms[] = $row['main_symp'];
    }
}

$selectedMain = trim($_POST['category'] ?? '');
$selectedSymptoms = $_POST['symp'] ?? [];
$availableSymptoms = [];
$predictions = [];

if ($selectedMain !== '') {
    $mainSafe = mysqli_real_escape_string($conn, $selectedMain);
    $symRes = mysqli_query($conn, "SELECT symptoms.id, symptoms.symptoms FROM symp_dis_relation LEFT JOIN symptoms ON symp_dis_relation.id=symptoms.id WHERE symp_dis_relation.main_symp='$mainSafe' GROUP BY symptoms.id, symptoms.symptoms ORDER BY symptoms.symptoms ASC");
    if ($symRes) {
        while ($row = mysqli_fetch_assoc($symRes)) {
            $availableSymptoms[] = $row;
        }
    }
}

if ($selectedMain !== '' && !empty($selectedSymptoms)) {
    $safeIds = array_map('intval', $selectedSymptoms);
    $idList = implode(',', $safeIds);
    if ($idList !== '') {
        $mainSafe = mysqli_real_escape_string($conn, $selectedMain);
        $sql = "SELECT diseases.dis_id, diseases.disease, COUNT(symp_dis_relation.id) AS matched_count
                FROM diseases
                JOIN symp_dis_relation ON diseases.dis_id = symp_dis_relation.dis_id
                WHERE symp_dis_relation.main_symp='$mainSafe' AND symp_dis_relation.id IN ($idList)
                GROUP BY diseases.dis_id, diseases.disease
                ORDER BY matched_count DESC, diseases.disease ASC";
        $predRes = mysqli_query($conn, $sql);
        if ($predRes) {
            while ($row = mysqli_fetch_assoc($predRes)) {
                $predictions[] = $row;
            }
        }
    }
}

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disease Predictor | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        :root{--primary:#2563eb;--dark:#0f172a;--muted:#64748b;--bg:#f5f8ff;--card:#fff;--border:#e2e8f0;--radius:22px;--shadow:0 18px 45px rgba(15,23,42,.08)}
        body{margin:0;font-family:Arial,Helvetica,sans-serif;background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);color:var(--dark)}
        .topbar{position:sticky;top:0;z-index:1000;background:rgba(255,255,255,.9);backdrop-filter:blur(14px);border-bottom:1px solid rgba(148,163,184,.2);box-shadow:0 8px 22px rgba(15,23,42,.05)}
        .brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:var(--dark);font-weight:800;font-size:20px}.brand img{width:44px;height:44px;border-radius:14px;background:#eff6ff;padding:7px}.brand small{display:block;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.6px}
        .nav-link-custom,.mini-link{color:#334155;font-weight:700;text-decoration:none}.nav-link-custom{margin-right:14px;padding:8px 2px}.nav-link-custom:hover,.nav-link-custom.active,.mini-link:hover{color:var(--primary);text-decoration:none}.mini-link{display:inline-flex;align-items:center;gap:7px;padding:10px 12px;border-radius:12px}.mini-link:hover{background:#eff6ff}
        .page-shell{padding:36px 0 60px}.hero{background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%);color:#fff;border-radius:30px;padding:36px;box-shadow:0 24px 55px rgba(29,78,216,.22)}
        .panel{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow)}.panel-body{padding:26px}.form-control{height:52px;border-radius:14px;border:1px solid #cbd5e1}
        .btn-main{background:var(--primary);color:#fff;border:none;border-radius:14px;padding:12px 20px;font-weight:700}.symptom-box{max-height:320px;overflow:auto;border:1px solid var(--border);border-radius:18px;padding:16px;background:#f8fbff}
        .result-card{padding:20px;height:100%}.badge-soft{display:inline-flex;align-items:center;padding:8px 12px;border-radius:999px;background:#eff6ff;color:var(--primary);font-weight:700;font-size:13px}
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
                <li class="nav-item"><a class="nav-link-custom active" href="disease_predictor.php">Disease Predictor</a></li>
            </ul>
            <div class="d-flex align-items-center flex-wrap">
                <a class="mini-link" href="cart.php"><i class="fa fa-shopping-cart"></i> Cart</a>
                <a class="mini-link" href="profile.php"><i class="fa fa-user-o"></i> Profile</a>
                <a class="btn btn-sm btn-outline-primary" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</nav>
<div class="container page-shell">
    <section class="hero mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 style="font-size:40px;font-weight:800;">Symptom-based disease predictor.</h1>
                <p class="mb-0">Choose a main symptom, refine with additional symptoms, and view the most likely disease matches based on the project dataset.</p>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0"><div class="panel panel-body"><h4 style="font-weight:800;">Important</h4><p class="mb-0" style="color:var(--muted);">This feature is informational only and should never replace a licensed doctor or pharmacist.</p></div></div>
        </div>
    </section>

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="panel panel-body">
                <form method="post">
                    <label style="font-weight:700;">Main Symptom</label>
                    <select class="form-control mb-3" name="category" onchange="this.form.submit()">
                        <option value="">Select main symptom</option>
                        <?php foreach ($mainSymptoms as $item): ?>
                            <option value="<?php echo h($item); ?>" <?php echo $selectedMain === $item ? 'selected' : ''; ?>><?php echo h(ucwords($item)); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label style="font-weight:700;">Refine Symptoms</label>
                    <div class="symptom-box mb-3">
                        <?php if (count($availableSymptoms) > 0): ?>
                            <?php foreach ($availableSymptoms as $symptom): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="symp[]" value="<?php echo h($symptom['id']); ?>" id="symp_<?php echo h($symptom['id']); ?>" <?php echo in_array($symptom['id'], $selectedSymptoms) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="symp_<?php echo h($symptom['id']); ?>"><?php echo h($symptom['symptoms']); ?></label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="mb-0" style="color:var(--muted);">Choose a main symptom first.</p>
                        <?php endif; ?>
                    </div>
                    <button class="btn-main w-100" type="submit">Predict Possible Diseases</button>
                </form>
            </div>
        </div>
        <div class="col-lg-7 mb-4">
            <div class="panel panel-body">
                <h2 style="font-size:28px;font-weight:800;">Possible Matches</h2>
                <p style="color:var(--muted);">Results are ranked by the number of matching symptoms from the dataset.</p>
                <?php if (!empty($predictions)): ?>
                    <div class="row">
                        <?php foreach ($predictions as $prediction): ?>
                            <div class="col-md-6 mb-3">
                                <div class="panel result-card">
                                    <span class="badge-soft mb-3"><?php echo h($prediction['matched_count']); ?> symptom matches</span>
                                    <h4 style="font-weight:800;"><?php echo h($prediction['disease']); ?></h4>
                                    <p class="mb-0" style="color:var(--muted);">Use this as a support hint, then confirm with a healthcare professional.</p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="panel result-card text-center">
                        <h4 style="font-weight:800;">No prediction yet</h4>
                        <p class="mb-0" style="color:var(--muted);">Select a main symptom and check more symptoms to see possible matches.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<footer class="footer-clean"><div class="container d-flex justify-content-between flex-wrap"><span>Smart Pharmacy</span><span>Disease Predictor</span></div></footer>
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
