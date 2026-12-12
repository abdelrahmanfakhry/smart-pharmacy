<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['pharm_id'])) {
    header('Location: login.php');
    exit;
}

$pharmId = (string)$_SESSION['pharm_id'];
$message = '';
$error = '';

$defaultCategories = [
    ['slug' => 'general_purpose', 'name' => 'General Medicines', 'image_path' => 'general_purpose_meds.jpg', 'image_name' => 'general_purpose_meds.jpg', 'description' => 'Pain relief, cold, fever and daily essentials.', 'sort_order' => 1],
    ['slug' => 'personal_care', 'name' => 'Personal Care', 'image_path' => 'toothbrush-soap-bath-bomb-pink-salt-cosmetics-products-white-background_23-2147818067.jpg', 'image_name' => 'toothbrush-soap-bath-bomb-pink-salt-cosmetics-products-white-background_23-2147818067.jpg', 'description' => 'Hair, skin and hygiene care products.', 'sort_order' => 2],
    ['slug' => 'medical_equipments', 'name' => 'Medical Equipment', 'image_path' => 'medical equipments.jpg', 'image_name' => 'medical equipments.jpg', 'description' => 'Thermometers, masks and monitoring tools.', 'sort_order' => 3],
    ['slug' => 'health_conditions', 'name' => 'Health Condition Based', 'image_path' => 'hands-cardiology_23-2147661828.jpg', 'image_name' => 'hands-cardiology_23-2147661828.jpg', 'description' => 'Products grouped by specific health needs.', 'sort_order' => 4],
    ['slug' => 'homeopathy', 'name' => 'Homeopathy', 'image_path' => 'medical-treatment_23-2148108989.jpg', 'image_name' => 'medical-treatment_23-2148108989.jpg', 'description' => 'Alternative care and homeopathy products.', 'sort_order' => 5],
    ['slug' => 'wellness_essentials', 'name' => 'Wellness Essentials', 'image_path' => 'ss-pharmaceuticals-pills-drugs-medical-health.jpg', 'image_name' => 'ss-pharmaceuticals-pills-drugs-medical-health.jpg', 'description' => 'Daily wellness picks, supplements and routine essentials.', 'sort_order' => 6],
];

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function categoryTableExists($conn) {
    $res = mysqli_query($conn, "SHOW TABLES LIKE 'categories'");
    return $res && mysqli_num_rows($res) > 0;
}

function slugifyCategory($text) {
    $text = strtolower(trim((string)$text));
    $text = preg_replace('/[^a-z0-9]+/i', '_', $text);
    return trim($text, '_');
}

function fetchCategories($conn, $defaults) {
    $categories = [];
    if (categoryTableExists($conn)) {
        $sql = "SELECT id, name, slug, image_path, image_name, description, sort_order
                FROM categories
                WHERE is_active = 1
                ORDER BY sort_order ASC, name ASC";
        $res = mysqli_query($conn, $sql);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $categories[] = $row;
            }
        }
    }

    if (!$categories) {
        foreach ($defaults as $cat) {
            $categories[] = $cat;
        }
    }

    return $categories;
}

function nextSortOrder($conn) {
    if (!categoryTableExists($conn)) {
        return 99;
    }
    $res = mysqli_query($conn, "SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order FROM categories");
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        return (int)$row['next_order'];
    }
    return 99;
}

function saveCategoryImage($file) {
    if (empty($file['name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => true, 'filename' => ''];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'error' => 'Category image must be JPG, JPEG, PNG, or WEBP.'];
    }

    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '-', basename($file['name']));
    $finalName = time() . '-' . $safeName;
    $target = __DIR__ . '/../images/' . $finalName;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['ok' => false, 'error' => 'Could not upload category image.'];
    }

    return ['ok' => true, 'filename' => $finalName];
}

function createOrGetCategory($conn, $name, $slug, $description, $imageFile) {
    $name = trim((string)$name);
    $slug = slugifyCategory($slug ?: $name);
    $description = trim((string)$description);

    if ($name === '') {
        return ['ok' => false, 'error' => 'Please enter a category name.'];
    }
    if ($slug === '') {
        return ['ok' => false, 'error' => 'Please enter a valid category slug.'];
    }

    if (!categoryTableExists($conn)) {
        return ['ok' => true, 'slug' => $slug, 'name' => $name];
    }

    $check = mysqli_prepare($conn, "SELECT id, name, slug FROM categories WHERE slug = ? LIMIT 1");
    mysqli_stmt_bind_param($check, 's', $slug);
    mysqli_stmt_execute($check);
    $existing = mysqli_stmt_get_result($check);
    if ($existing && mysqli_num_rows($existing) > 0) {
        $row = mysqli_fetch_assoc($existing);
        return ['ok' => true, 'slug' => $row['slug'], 'name' => $row['name'], 'existing' => true];
    }

    $upload = saveCategoryImage($imageFile);
    if (!$upload['ok']) {
        return ['ok' => false, 'error' => $upload['error']];
    }

    $filename = $upload['filename'] !== '' ? $upload['filename'] : 'logo.png';
    $sortOrder = nextSortOrder($conn);

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO categories (name, slug, image_path, image_name, description, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, 1)"
    );
    mysqli_stmt_bind_param($stmt, 'sssssi', $name, $slug, $filename, $filename, $description, $sortOrder);

    if (!mysqli_stmt_execute($stmt)) {
        return ['ok' => false, 'error' => 'Could not save category.'];
    }

    return ['ok' => true, 'slug' => $slug, 'name' => $name, 'existing' => false];
}

$categories = fetchCategories($conn, $defaultCategories);

$selectedCategory = trim($_POST['category'] ?? '');
$customCategoryName = trim($_POST['custom_category_name'] ?? '');
$customCategorySlug = trim($_POST['custom_category_slug'] ?? '');
$customCategoryDescription = trim($_POST['custom_category_description'] ?? '');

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

    if ($selectedCategory === 'custom') {
        $created = createOrGetCategory(
            $conn,
            $customCategoryName,
            $customCategorySlug,
            $customCategoryDescription,
            $_FILES['custom_category_image'] ?? []
        );

        if (!$created['ok']) {
            $error = $created['error'];
        } else {
            $selectedCategory = $created['slug'];
            $message = !empty($created['existing']) ? 'Category already existed, so it was selected automatically.' : 'New category created successfully.';
            $categories = fetchCategories($conn, $defaultCategories);
        }
    }

    if ($error === '') {
        if ($med_name === '' || $med_qty_type === '' || $med_type === '' || $company === '' || $selectedCategory === '') {
            $error = 'Please fill all required fields.';
        } else {
            $filename = '';
            if (!empty($_FILES['image']['name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
                $imgExt = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $safeMedicine = preg_replace('/[^A-Za-z0-9._-]/', '-', basename($_FILES['image']['name']));
                $filename = time() . '-med-' . $safeMedicine;
                @move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../medicine_images/' . $filename);
            }

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO products (pharmacy_id, med_name, med_qty_type, med_qty, med_type, price, company, chemicals, description, mfd_date, category, image_name)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param(
                $stmt,
                'sssisdssssss',
                $pharmId,
                $med_name,
                $med_qty_type,
                $med_qty,
                $med_type,
                $price,
                $company,
                $chemicals,
                $description,
                $mfd_date,
                $selectedCategory,
                $filename
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = $message ? $message . ' Medicine added successfully.' : 'Medicine added successfully.';
                $_POST = [];
                $selectedCategory = '';
                $customCategoryName = '';
                $customCategorySlug = '';
                $customCategoryDescription = '';
            } else {
                $error = 'Could not add medicine.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Medicine | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #0f172a;
            --bg: #f5f8ff;
            --card: #ffffff;
            --muted: #64748b;
            --border: #dbe4f0;
            --radius: 22px;
            --shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: linear-gradient(180deg, #eef4ff 0%, #f8fbff 100%); color: var(--primary-dark); }
        .topbar { position: sticky; top: 0; z-index: 1000; background: rgba(255,255,255,.92); backdrop-filter: blur(14px); border-bottom: 1px solid rgba(148,163,184,.2); box-shadow: 0 8px 22px rgba(15,23,42,.05); }
        .brand { display: flex; align-items: center; gap: 12px; text-decoration: none; color: var(--primary-dark); font-weight: 800; font-size: 20px; }
        .brand img { width: 44px; height: 44px; border-radius: 14px; background: #eff6ff; padding: 7px; }
        .nav-link-custom, .mini-link { color: #334155; font-weight: 700; text-decoration: none; }
        .nav-link-custom { margin-right: 14px; padding: 8px 2px; }
        .nav-link-custom:hover, .nav-link-custom.active, .mini-link:hover { color: var(--primary); text-decoration: none; }
        .mini-link { display: inline-flex; align-items: center; gap: 7px; padding: 10px 12px; border-radius: 12px; }
        .mini-link:hover { background: #eff6ff; }
        .page-shell { padding: 36px 0 60px; }
        .hero { background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 60%, #38bdf8 100%); color: #fff; border-radius: 30px; padding: 36px; box-shadow: 0 24px 55px rgba(29,78,216,.22); }
        .panel { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); }
        .form-panel { padding: 26px; }
        label { font-weight: 700; margin-bottom: 8px; }
        .form-control, .custom-select { height: 50px; border-radius: 14px; border: 1px solid #cbd5e1; }
        textarea.form-control { min-height: 120px; padding-top: 12px; height: auto; }
        input[type="file"].form-control { height: auto; padding: 10px 12px; }
        .btn-main { background: var(--primary); color: #fff; border: none; border-radius: 14px; padding: 12px 20px; font-weight: 700; }
        .btn-main:hover { color: #fff; opacity: .95; }
        .btn-soft { background: #eff6ff; color: var(--primary); border: 1px solid #bfdbfe; border-radius: 14px; padding: 12px 16px; font-weight: 700; }
        .category-hint { padding: 16px 18px; background: #f8fbff; border: 1px dashed #cbd5e1; border-radius: 16px; color: var(--muted); margin-top: 10px; }
        .footer-clean { background: #0f172a; color: #e2e8f0; border-radius: 28px 28px 0 0; padding: 36px 0 22px; margin-top: 40px; }
        .modal-content { border-radius: 22px; border: 1px solid var(--border); }
        .modal-header { border-bottom: 1px solid #e2e8f0; }
        .helper-note { font-size: 13px; color: var(--muted); margin-top: 6px; }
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
                <li class="nav-item"><a class="nav-link-custom active" href="insert.php">Add Medicine</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="display.php">Display</a></li>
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
        <h1 style="font-size:40px;font-weight:800;">Add medicine</h1>
        <p class="mb-0">Use the dynamic categories table below. You can add a new category from the same page with its own image and description.</p>
    </section>

    <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

    <div class="panel form-panel">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <div>
                <h2 style="font-size:28px;font-weight:800;margin-bottom:6px;">Medicine details</h2>
                <p style="color:#64748b;margin:0;">Categories in this form are loaded dynamically from the <strong>categories</strong> table.</p>
            </div>
            <button class="btn-soft mt-3 mt-md-0" type="button" data-toggle="modal" data-target="#customCategoryModal">+ Add Category</button>
        </div>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="custom_category_name" id="customCategoryNameHidden" value="<?php echo h($customCategoryName); ?>">
            <input type="hidden" name="custom_category_slug" id="customCategorySlugHidden" value="<?php echo h($customCategorySlug); ?>">
            <input type="hidden" name="custom_category_description" id="customCategoryDescriptionHidden" value="<?php echo h($customCategoryDescription); ?>">

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="med_name">Medicine Name *</label>
                    <input id="med_name" class="form-control" name="med_name" value="<?php echo h($_POST['med_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="company">Company *</label>
                    <input id="company" class="form-control" name="company" value="<?php echo h($_POST['company'] ?? ''); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="med_qty_type">Quantity Type *</label>
                    <input id="med_qty_type" class="form-control" name="med_qty_type" placeholder="strip of 10 tablets" value="<?php echo h($_POST['med_qty_type'] ?? ''); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="med_qty">Stock Quantity *</label>
                    <input id="med_qty" class="form-control" type="number" name="med_qty" min="0" value="<?php echo h($_POST['med_qty'] ?? '0'); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="med_type">Medicine Type *</label>
                    <input id="med_type" class="form-control" name="med_type" placeholder="tablet / syrup" value="<?php echo h($_POST['med_type'] ?? ''); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="price">Price</label>
                    <input id="price" class="form-control" type="number" step="0.01" name="price" value="<?php echo h($_POST['price'] ?? '0'); ?>">
                </div>
                <div class="col-md-8 mb-3">
                    <label for="categorySelect">Category *</label>
                    <select class="custom-select" name="category" id="categorySelect" required>
                        <option value="">Choose a category</option>
                        <?php
                        $knownSlugs = [];
                        foreach ($categories as $option):
                            $slug = (string)($option['slug'] ?? '');
                            $name = (string)($option['name'] ?? '');
                            if ($slug === '' || $name === '') continue;
                            $knownSlugs[] = $slug;
                        ?>
                            <option value="<?php echo h($slug); ?>" <?php echo ($selectedCategory === $slug) ? 'selected' : ''; ?>>
                                <?php echo h($name); ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="custom" <?php echo ($selectedCategory === 'custom') ? 'selected' : ''; ?>>Custom Category</option>
                    </select>
                    <div class="helper-note">Choose from the available categories to keep products consistent.</div>
                </div>
                <div class="col-md-12 mb-3">
                    <div class="category-hint">New categories are saved to the database and become available immediately across the pharmacy and customer pages.</div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="mfd_date">MFD Date</label>
                    <input id="mfd_date" class="form-control" type="date" name="mfd_date" value="<?php echo h($_POST['mfd_date'] ?? ''); ?>">
                </div>
                <div class="col-md-8 mb-3">
                    <label for="chemicals">Chemicals</label>
                    <input id="chemicals" class="form-control" name="chemicals" value="<?php echo h($_POST['chemicals'] ?? ''); ?>">
                </div>
                <div class="col-md-12 mb-3">
                    <label for="description">Description</label>
                    <textarea id="description" class="form-control" name="description"><?php echo h($_POST['description'] ?? ''); ?></textarea>
                </div>
                <div class="col-md-12 mb-4">
                    <label for="image">Product Image</label>
                    <input id="image" class="form-control" type="file" name="image" accept="image/*">
                </div>
            </div>

            <button class="btn-main" type="submit">Add Medicine</button>
        </form>
    </div>
</div>

<div class="modal fade" id="customCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-weight:800;">Add Custom Category</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" class="form-control" id="customCategoryName" value="<?php echo h($customCategoryName); ?>" placeholder="Example: Mother & Baby Essentials">
                </div>
                <div class="form-group">
                    <label>Internal Slug</label>
                    <input type="text" class="form-control" id="customCategorySlug" value="<?php echo h($customCategorySlug); ?>" placeholder="example: mother_baby_essentials">
                    <div class="helper-note">If left empty, it will be generated automatically from the name.</div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea class="form-control" id="customCategoryDescription" placeholder="Short description for this category"><?php echo h($customCategoryDescription); ?></textarea>
                </div>
                <div class="form-group mb-0">
                    <label>Category Image</label>
                    <input type="file" class="form-control" id="customCategoryImage" accept="image/*">
                    <div class="helper-note">This image will be uploaded when you submit the medicine form.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn-main" id="saveCustomCategory">Use This Category</button>
            </div>
        </div>
    </div>
</div>

<footer class="footer-clean">
    <div class="container d-flex justify-content-between flex-wrap">
        <span>Smart Pharmacy</span>
        <span>Add Medicine</span>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script>
(function () {
    var saveBtn = document.getElementById('saveCustomCategory');
    var categorySelect = document.getElementById('categorySelect');
    var nameInput = document.getElementById('customCategoryName');
    var slugInput = document.getElementById('customCategorySlug');
    var descInput = document.getElementById('customCategoryDescription');
    var imageInput = document.getElementById('customCategoryImage');
    var medicineForm = document.querySelector('form[method="post"]');

    function slugify(text) {
        return (text || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
    }

    saveBtn.addEventListener('click', function () {
        var categoryName = nameInput.value.trim();
        var categorySlug = slugInput.value.trim() || slugify(categoryName);
        var categoryDescription = descInput.value.trim();

        if (!categoryName) {
            alert('Please enter a category name first.');
            return;
        }

        document.getElementById('customCategoryNameHidden').value = categoryName;
        document.getElementById('customCategorySlugHidden').value = categorySlug;
        document.getElementById('customCategoryDescriptionHidden').value = categoryDescription;

        if (imageInput.files.length > 0) {
            var oldInput = medicineForm.querySelector('input[name="custom_category_image"]');
            if (oldInput) oldInput.remove();
            imageInput.name = 'custom_category_image';
            medicineForm.appendChild(imageInput);
        }

        var existing = Array.prototype.find.call(categorySelect.options, function (option) {
            return option.value === categorySlug;
        });

        if (!existing) {
            var option = document.createElement('option');
            option.value = 'custom';
            option.textContent = categoryName + ' (New)';
            categorySelect.appendChild(option);
        }

        categorySelect.value = 'custom';
        $('#customCategoryModal').modal('hide');
    });
})();
</script>
</body>
</html>
