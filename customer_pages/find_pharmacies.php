<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['cust_id'])) {
    header('Location: customer_login.php');
    exit;
}

$search = trim($_GET['city'] ?? '');
$pharmacies = [];

if ($search !== '') {
    $searchSafe = mysqli_real_escape_string($conn, $search);
    $sql = "
        SELECT p_id, p_name, p_email, p_address, p_city, p_zipcode, p_phno, latitude, longitude, maps_url
        FROM pharmacy
        WHERE (p_city LIKE '%$searchSafe%' OR p_name LIKE '%$searchSafe%')
        ORDER BY p_city ASC, p_name ASC
    ";
} else {
    $sql = "
        SELECT p_id, p_name, p_email, p_address, p_city, p_zipcode, p_phno, latitude, longitude, maps_url
        FROM pharmacy
        ORDER BY p_city ASC, p_name ASC
        LIMIT 50
    ";
}

$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $lat = isset($row['latitude']) ? (float)$row['latitude'] : null;
        $lng = isset($row['longitude']) ? (float)$row['longitude'] : null;

        $row['latitude'] = ($lat !== 0.0 || $row['latitude'] === '0' || $row['latitude'] === 0) ? $row['latitude'] : null;
        $row['longitude'] = ($lng !== 0.0 || $row['longitude'] === '0' || $row['longitude'] === 0) ? $row['longitude'] : null;

        if (empty($row['maps_url']) && $row['latitude'] !== null && $row['longitude'] !== null && $row['latitude'] !== '' && $row['longitude'] !== '') {
            $row['maps_url'] = 'https://www.google.com/maps?q=' . $row['latitude'] . ',' . $row['longitude'];
        }

        $pharmacies[] = $row;
    }
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Pharmacy | Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="../images/icon.png">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        :root{
            --primary:#2563eb;
            --dark:#0f172a;
            --muted:#64748b;
            --bg:#f5f8ff;
            --card:#fff;
            --border:#e2e8f0;
            --radius:22px;
            --shadow:0 18px 45px rgba(15,23,42,.08);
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
            background:rgba(255,255,255,.9);
            backdrop-filter:blur(14px);
            border-bottom:1px solid rgba(148,163,184,.2);
            box-shadow:0 8px 22px rgba(15,23,42,.05);
        }
        .brand{
            display:flex;
            align-items:center;
            gap:12px;
            text-decoration:none;
            color:var(--dark);
            font-weight:800;
            font-size:20px;
        }
        .brand img{
            width:44px;
            height:44px;
            border-radius:14px;
            background:#eff6ff;
            padding:7px;
        }
        .brand small{
            display:block;
            color:var(--muted);
            font-size:11px;
            text-transform:uppercase;
            letter-spacing:.6px;
        }
        .nav-link-custom,.mini-link{
            color:#334155;
            font-weight:700;
            text-decoration:none;
        }
        .nav-link-custom{
            margin-right:14px;
            padding:8px 2px;
        }
        .nav-link-custom:hover,
        .nav-link-custom.active,
        .mini-link:hover{
            color:var(--primary);
            text-decoration:none;
        }
        .mini-link{
            display:inline-flex;
            align-items:center;
            gap:7px;
            padding:10px 12px;
            border-radius:12px;
        }
        .mini-link:hover{
            background:#eff6ff;
        }
        .page-shell{
            padding:36px 0 60px;
        }
        .hero{
            background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 60%,#38bdf8 100%);
            color:#fff;
            border-radius:30px;
            padding:36px;
            box-shadow:0 24px 55px rgba(29,78,216,.22);
        }
        .panel{
            background:var(--card);
            border:1px solid var(--border);
            border-radius:var(--radius);
            box-shadow:var(--shadow);
        }
        .summary-card{
            padding:22px;
            height:100%;
        }
        .search-panel{
            padding:22px;
            margin-top:-28px;
            position:relative;
            z-index:2;
        }
        .form-control{
            height:52px;
            border-radius:14px;
            border:1px solid #cbd5e1;
        }
        .btn-main{
            background:var(--primary);
            color:#fff;
            border:none;
            border-radius:14px;
            padding:12px 20px;
            font-weight:700;
        }
        .btn-main:hover{
            color:#fff;
            opacity:.96;
        }
        .btn-soft{
            background:#eff6ff;
            color:var(--primary);
            border:1px solid #dbeafe;
            border-radius:14px;
            padding:12px 18px;
            font-weight:700;
        }
        .btn-soft:hover{
            color:var(--primary);
            text-decoration:none;
            background:#dbeafe;
        }
        .icon-wrap{
            width:52px;
            height:52px;
            border-radius:16px;
            background:#dbeafe;
            color:var(--primary);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:22px;
            margin-bottom:14px;
        }
        .map-card{
            padding:18px;
            height:100%;
        }
        #pharmacyMap{
            width:100%;
            height:620px;
            border-radius:18px;
            border:1px solid var(--border);
        }
        .list-card{
            padding:18px;
            height:100%;
            max-height:620px;
            overflow:hidden;
            display:flex;
            flex-direction:column;
        }
        .list-scroll{
            overflow:auto;
            padding-right:4px;
        }
        .pharmacy-item{
            border:1px solid var(--border);
            border-radius:18px;
            padding:18px;
            margin-bottom:14px;
            background:#fff;
            transition:.2s ease;
        }
        .pharmacy-item.active,
        .pharmacy-item:hover{
            border-color:#93c5fd;
            box-shadow:0 12px 28px rgba(37,99,235,.10);
        }
        .pharmacy-title{
            font-size:20px;
            font-weight:800;
            margin-bottom:8px;
        }
        .meta{
            color:var(--muted);
            margin-bottom:8px;
            line-height:1.6;
        }
        .badge-chip{
            display:inline-flex;
            align-items:center;
            padding:7px 12px;
            border-radius:999px;
            font-size:12px;
            font-weight:800;
            margin-bottom:10px;
            margin-right:8px;
        }
        .badge-nearest{
            background:#dcfce7;
            color:#15803d;
        }
        .badge-distance{
            background:#fef3c7;
            color:#a16207;
        }
        .badge-location{
            background:#eff6ff;
            color:#1d4ed8;
        }
        .small-note{
            color:var(--muted);
            font-size:14px;
        }
        .footer-clean{
            background:#0f172a;
            color:#e2e8f0;
            border-radius:28px 28px 0 0;
            padding:36px 0 22px;
            margin-top:40px;
        }
        .leaflet-popup-content-wrapper{
            border-radius:16px;
        }
        .leaflet-popup-content{
            margin:14px 16px;
            font-family:Arial,Helvetica,sans-serif;
        }
        @media(max-width:991px){
            .navbar-collapse{padding-top:12px}
            .hero{padding:26px}
            #pharmacyMap{height:420px}
            .list-card{max-height:none}
        }
    </style>
</head>
<body>
<nav class="topbar navbar navbar-expand-lg navbar-light">
    <div class="container py-2">
        <a class="brand" href="dashboard.php">
            <img src="../images/logo.png" alt="Smart Pharmacy">
            <span><small>Customer Area</small>Smart Pharmacy</span>
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link-custom" href="dashboard.php">Home</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="products.php?type=general_purpose">Products</a></li>
                <li class="nav-item"><a class="nav-link-custom active" href="find_pharmacies.php">Find Pharmacy</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="substitute_search.php">Substitute Search</a></li>
                <li class="nav-item"><a class="nav-link-custom" href="disease_predictor.php">Disease Predictor</a></li>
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
                <h1 style="font-size:40px;font-weight:800;">Find nearby pharmacies faster.</h1>
                <p class="mb-0">Search by city or pharmacy name, view exact pharmacy markers, and rank pharmacies by distance from your current location.</p>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0">
                <div class="panel summary-card">
                    <div class="icon-wrap"><i class="fa fa-map-marker"></i></div>
                    <h4 style="font-weight:800;">Live location search</h4>
                    <p class="mb-0" style="color:var(--muted);">This version uses saved pharmacy coordinates for better nearest-pharmacy results and more accurate map markers.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="panel search-panel mb-4">
        <form method="get">
            <div class="row align-items-center">
                <div class="col-lg-7 mb-3 mb-lg-0">
                    <input class="form-control" type="text" name="city" placeholder="Search by city or pharmacy name" value="<?php echo h($search); ?>">
                </div>
                <div class="col-lg-2 mb-3 mb-lg-0">
                    <button class="btn-main w-100" type="submit"><i class="fa fa-search"></i> Search</button>
                </div>
                <div class="col-lg-3">
                    <button class="btn-soft w-100" type="button" id="findNearestBtn"><i class="fa fa-location-arrow"></i> Find Nearest</button>
                </div>
            </div>
        </form>
        <div class="small-note mt-3">
            Use <strong>Find Nearest</strong> to sort pharmacies by distance from your current location.
        </div>
    </section>

    <div class="row">
        <div class="col-lg-7 mb-4">
            <div class="panel map-card">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <div>
                        <h3 style="font-weight:800;margin-bottom:4px;">Pharmacy map</h3>
                        <p class="small-note mb-0">Only pharmacies with saved coordinates will appear on the map.</p>
                    </div>
                </div>
                <div id="pharmacyMap"></div>
            </div>
        </div>

        <div class="col-lg-5 mb-4">
            <div class="panel list-card">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <div>
                        <h3 style="font-weight:800;margin-bottom:4px;">Available pharmacies</h3>
                        <p class="small-note mb-0"><?php echo count($pharmacies); ?> result(s)</p>
                    </div>
                </div>

                <div class="list-scroll" id="pharmacyList">
                    <?php if (count($pharmacies) > 0): ?>
                        <?php foreach ($pharmacies as $index => $pharmacy): ?>
                            <?php
                                $hasCoords = $pharmacy['latitude'] !== null && $pharmacy['latitude'] !== '' && $pharmacy['longitude'] !== null && $pharmacy['longitude'] !== '';
                                $directionsUrl = !empty($pharmacy['maps_url'])
                                    ? $pharmacy['maps_url']
                                    : ($hasCoords ? ('https://www.google.com/maps?q=' . rawurlencode($pharmacy['latitude'] . ',' . $pharmacy['longitude'])) : '#');
                            ?>
                            <div class="pharmacy-item" id="pharmacy-card-<?php echo (int)$index; ?>">
                                <div class="pharmacy-title"><?php echo h($pharmacy['p_name']); ?></div>

                                <div>
                                    <?php if ($hasCoords): ?>
                                        <span class="badge-chip badge-location">Map Enabled</span>
                                    <?php else: ?>
                                        <span class="badge-chip badge-distance" style="background:#fee2e2;color:#b91c1c;">No Coordinates</span>
                                    <?php endif; ?>
                                </div>

                                <p class="meta"><i class="fa fa-map-pin"></i> <?php echo h($pharmacy['p_address']); ?>, <?php echo h($pharmacy['p_city']); ?> <?php echo h($pharmacy['p_zipcode']); ?></p>
                                <p class="meta"><i class="fa fa-envelope-o"></i> <?php echo h($pharmacy['p_email']); ?></p>
                                <p class="meta"><i class="fa fa-phone"></i> <?php echo h($pharmacy['p_phno']); ?></p>

                                <div class="distance-wrap mb-2" id="distance-wrap-<?php echo (int)$index; ?>" style="display:none;">
                                    <span class="badge-chip badge-distance" id="distance-badge-<?php echo (int)$index; ?>"></span>
                                </div>

                                <div class="d-flex flex-wrap" style="gap:10px;">
                                    <?php if ($hasCoords): ?>
                                        <button type="button" class="btn btn-outline-primary btn-sm focus-map-btn" data-index="<?php echo (int)$index; ?>">Show on Map</button>
                                        <a class="btn btn-outline-secondary btn-sm" target="_blank" href="<?php echo h($directionsUrl); ?>">Directions</a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled>No Map Yet</button>
                                    <?php endif; ?>

                                    <a class="btn btn-primary btn-sm view-store-btn"
                                       href="pharmacy_store.php?pid=<?php echo urlencode($pharmacy['p_id']); ?>"
                                       data-pharmacy-id="<?php echo h($pharmacy['p_id']); ?>">
                                        View Pharmacy Store
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="panel p-4 text-center">
                            <h3 style="font-weight:800;">No pharmacies found</h3>
                            <p style="color:var(--muted);">Try another city or pharmacy name.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="footer-clean">
    <div class="container d-flex justify-content-between flex-wrap">
        <span>Smart Pharmacy</span>
        <span>Find Pharmacy</span>
    </div>
</footer>

<script>
const pharmacies = <?php echo json_encode($pharmacies, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<script>
const map = L.map('pharmacyMap').setView([30.0444, 31.2357], 6);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

let userMarker = null;
let pharmacyMarkers = [];

function escapeHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function focusPharmacy(index) {
    const item = pharmacies[index];
    if (!item || !item.latitude || !item.longitude) return;

    map.setView([parseFloat(item.latitude), parseFloat(item.longitude)], 15);

    if (pharmacyMarkers[index]) {
        pharmacyMarkers[index].openPopup();
    }

    document.querySelectorAll('.pharmacy-item').forEach(el => el.classList.remove('active'));
    const activeCard = document.getElementById('pharmacy-card-' + index);
    if (activeCard) {
        activeCard.classList.add('active');
        activeCard.scrollIntoView({behavior:'smooth', block:'nearest'});
    }
}

function toRad(value) {
    return value * Math.PI / 180;
}

function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);

    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);

    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

function loadMarkers() {
    const bounds = [];

    pharmacies.forEach((pharmacy, index) => {
        if (pharmacy.latitude && pharmacy.longitude) {
            const lat = parseFloat(pharmacy.latitude);
            const lng = parseFloat(pharmacy.longitude);
            const directionsUrl = pharmacy.maps_url && pharmacy.maps_url.trim() !== ''
                ? pharmacy.maps_url
                : ('https://www.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng));

            const popupHtml = `
                <div style="min-width:220px;">
                    <div style="font-weight:800;font-size:16px;margin-bottom:6px;">${escapeHtml(pharmacy.p_name)}</div>
                    <div style="color:#64748b;margin-bottom:6px;">${escapeHtml(pharmacy.p_address)}, ${escapeHtml(pharmacy.p_city)}</div>
                    <div style="margin-bottom:4px;"><strong>Phone:</strong> ${escapeHtml(pharmacy.p_phno)}</div>
                    <div style="margin-bottom:8px;"><strong>Email:</strong> ${escapeHtml(pharmacy.p_email)}</div>
                    <a target="_blank" href="${escapeHtml(directionsUrl)}">Open directions</a>
                </div>
            `;

            const marker = L.marker([lat, lng]).addTo(map).bindPopup(popupHtml);
            marker.on('click', () => focusPharmacy(index));
            pharmacyMarkers[index] = marker;
            bounds.push([lat, lng]);
        }
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, {padding:[40,40]});
    }
}

function renderNearest(userLat, userLng) {
    pharmacies.forEach((pharmacy, index) => {
        if (pharmacy.latitude && pharmacy.longitude) {
            const distance = calculateDistance(
                userLat,
                userLng,
                parseFloat(pharmacy.latitude),
                parseFloat(pharmacy.longitude)
            );

            pharmacy.distance = distance;

            const wrap = document.getElementById('distance-wrap-' + index);
            const badge = document.getElementById('distance-badge-' + index);

            if (wrap && badge) {
                wrap.style.display = 'block';
                badge.textContent = distance.toFixed(2) + ' km away';
            }
        }
    });

    const sorted = pharmacies
        .map((pharmacy, index) => ({pharmacy, index}))
        .filter(x =>
            x.pharmacy.latitude &&
            x.pharmacy.longitude &&
            typeof x.pharmacy.distance === 'number'
        )
        .sort((a, b) => a.pharmacy.distance - b.pharmacy.distance);

    if (sorted.length > 0) {
        const list = document.getElementById('pharmacyList');

        document.querySelectorAll('.badge-nearest').forEach(el => el.remove());

        sorted.forEach((entry, rank) => {
            const card = document.getElementById('pharmacy-card-' + entry.index);
            if (!card) return;

            if (rank === 0) {
                const nearest = document.createElement('span');
                nearest.className = 'badge-chip badge-nearest';
                nearest.textContent = 'Nearest Pharmacy';
                card.insertBefore(nearest, card.firstChild);
            }

            list.appendChild(card);
        });

        focusPharmacy(sorted[0].index);
    }
}

function savePharmacyDistances() {
    const distanceMap = {};

    pharmacies.forEach((pharmacy) => {
        if (pharmacy.p_id && typeof pharmacy.distance === 'number') {
            distanceMap[String(pharmacy.p_id)] = {
                distance: pharmacy.distance,
                nearest: false
            };
        }
    });

    const sorted = Object.entries(distanceMap).sort((a, b) => a[1].distance - b[1].distance);
    if (sorted.length > 0) {
        distanceMap[sorted[0][0]].nearest = true;
    }

    localStorage.setItem('smart_pharmacy_distances', JSON.stringify(distanceMap));
}

const originalRenderNearest = renderNearest;
renderNearest = function(userLat, userLng) {
    originalRenderNearest(userLat, userLng);
    savePharmacyDistances();
};

function locateUserAndFindNearest() {
    if (!navigator.geolocation) {
        alert('Geolocation is not supported in this browser.');
        return;
    }

    navigator.geolocation.getCurrentPosition(
        function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            if (userMarker) {
                map.removeLayer(userMarker);
            }

            userMarker = L.marker([lat, lng]).addTo(map).bindPopup('Your current location');
            renderNearest(lat, lng);
        },
        function() {
            alert('Could not access your location. Please allow location access and try again.');
        },
        {
            enableHighAccuracy: true,
            timeout: 10000
        }
    );
}

document.getElementById('findNearestBtn').addEventListener('click', locateUserAndFindNearest);

document.querySelectorAll('.focus-map-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        focusPharmacy(parseInt(this.getAttribute('data-index'), 10));
    });
});

document.querySelectorAll('.view-store-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        savePharmacyDistances();
    });
});

loadMarkers();
</script>
</body>
</html>