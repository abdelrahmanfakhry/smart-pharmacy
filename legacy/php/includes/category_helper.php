<?php
if (!function_exists('sp_default_categories')) {
    function sp_default_categories(): array {
        return [
            [
                'title' => 'General Medicines',
                'slug' => 'general_purpose',
                'image_path' => 'general_purpose_meds.jpg',
                'description' => 'Pain relief, cold, fever and daily essentials.'
            ],
            [
                'title' => 'Personal Care',
                'slug' => 'personal_care',
                'image_path' => 'toothbrush-soap-bath-bomb-pink-salt-cosmetics-products-white-background_23-2147818067.jpg',
                'description' => 'Hair, skin and hygiene care products.'
            ],
            [
                'title' => 'Medical Equipment',
                'slug' => 'medical_equipments',
                'image_path' => 'medical equipments.jpg',
                'description' => 'Thermometers, masks and monitoring tools.'
            ],
            [
                'title' => 'Health Condition Based',
                'slug' => 'health_conditions',
                'image_path' => 'hands-cardiology_23-2147661828.jpg',
                'description' => 'Products grouped by specific health needs.'
            ],
            [
                'title' => 'Homeopathy',
                'slug' => 'homeopathy',
                'image_path' => 'medical-treatment_23-2148108989.jpg',
                'description' => 'Alternative care and homeopathy products.'
            ],
            [
                'title' => 'Wellness Essentials',
                'slug' => 'wellness_essentials',
                'image_path' => 'ss-pharmaceuticals-pills-drugs-medical-health.jpg',
                'description' => 'Daily wellness picks, supplements and routine essentials.'
            ],
        ];
    }
}

if (!function_exists('sp_categories_table_exists')) {
    function sp_categories_table_exists(mysqli $conn): bool {
        $res = mysqli_query($conn, "SHOW TABLES LIKE 'categories'");
        return $res && mysqli_num_rows($res) > 0;
    }
}

if (!function_exists('sp_slugify')) {
    function sp_slugify(string $value): string {
        $value = trim(strtolower($value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        return trim((string)$value, '_');
    }
}

if (!function_exists('sp_get_categories')) {
    function sp_get_categories(mysqli $conn): array {
        if (sp_categories_table_exists($conn)) {
            $rows = [];
            $sql = "SELECT id, name, slug, COALESCE(NULLIF(image_path,''), 'logo.png') AS image_path,
                           COALESCE(NULLIF(description,''), 'Browse products and featured items in this category.') AS description
                    FROM categories
                    WHERE is_active = 1
                    ORDER BY sort_order ASC, name ASC";
            $res = mysqli_query($conn, $sql);
            if ($res) {
                while ($row = mysqli_fetch_assoc($res)) {
                    if (empty($row['slug'])) {
                        $row['slug'] = sp_slugify($row['name']);
                    }
                    $rows[] = $row;
                }
            }
            if (!empty($rows)) {
                return $rows;
            }
        }
        return sp_default_categories();
    }
}

if (!function_exists('sp_find_category_by_slug')) {
    function sp_find_category_by_slug(mysqli $conn, string $slug): ?array {
        $slug = trim($slug);
        if ($slug === '') {
            return null;
        }
        $categories = sp_get_categories($conn);
        foreach ($categories as $category) {
            if (($category['slug'] ?? '') === $slug) {
                return $category;
            }
        }
        foreach ($categories as $category) {
            if (sp_slugify((string)($category['title'] ?? $category['name'] ?? '')) === $slug) {
                return $category;
            }
        }
        return null;
    }
}

if (!function_exists('sp_category_title')) {
    function sp_category_title(mysqli $conn, string $slug): string {
        $found = sp_find_category_by_slug($conn, $slug);
        return $found['title'] ?? $found['name'] ?? ucwords(str_replace('_', ' ', $slug));
    }
}

if (!function_exists('sp_image_url')) {
    function sp_image_url(?string $filename, string $base = '../images/'): string {
        $filename = trim((string)$filename);
        if ($filename === '') {
            $filename = 'logo.png';
        }
        return $base . rawurlencode($filename);
    }
}

if (!function_exists('sp_product_image_url')) {
    function sp_product_image_url(?string $filename): string {
        $filename = trim((string)$filename);
        if ($filename === '') {
            return '../images/logo.png';
        }
        return '../medicine_images/' . rawurlencode($filename);
    }
}
