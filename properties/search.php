<?php
require_once __DIR__ . '/../config.php';

// -----------------------------------------------------------------------------
// 1. Sanitize & Normalize Search Parameters
// -----------------------------------------------------------------------------
$location    = trim($_GET['location'] ?? '');
$type        = trim($_GET['type'] ?? '');
$min_price   = trim($_GET['min_price'] ?? '');
$max_price   = trim($_GET['max_price'] ?? '');
// Backwards compatibility: if 'price' is passed from legacy forms, treat as max_price
if ($max_price === '' && isset($_GET['price']) && trim($_GET['price']) !== '') {
    $max_price = trim($_GET['price']);
}

// Support both 'rent_period' and legacy 'rent_type'
$rent_period = trim($_GET['rent_period'] ?? $_GET['rent_type'] ?? '');

$sort        = trim($_GET['sort'] ?? 'newest');
$view_mode   = trim($_GET['view'] ?? 'grid');
if (!in_array($view_mode, ['grid', 'list', 'map'])) {
    $view_mode = 'grid';
}

$page        = max(1, intval($_GET['page'] ?? 1));
$perPage     = 9;

// Validate numeric inputs
$min_price_num = ($min_price !== '' && is_numeric($min_price) && (float)$min_price >= 0) ? (float)$min_price : null;
$max_price_num = ($max_price !== '' && is_numeric($max_price) && (float)$max_price >= 0) ? (float)$max_price : null;

// Ensure min_price doesn't exceed max_price if both are provided
$price_error = false;
if ($min_price_num !== null && $max_price_num !== null && $min_price_num > $max_price_num) {
    $price_error = true;
}

// -----------------------------------------------------------------------------
// 2. Fetch Available Filter Options from Database (Dynamic)
// -----------------------------------------------------------------------------
try {
    $citiesStmt = $pdo->query("SELECT DISTINCT city_name FROM cities WHERE city_name IS NOT NULL AND city_name != '' ORDER BY city_name ASC");
    $availableCities = $citiesStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $availableCities = ['Tangier', 'Casablanca', 'Rabat', 'Marrakech', 'Agadir'];
}

$availableTypes = [
    'Apartment'  => 'Apartment',
    'House'      => 'House',
    'Villa'      => 'Villa',
    'Studio'     => 'Studio',
    'Commercial' => 'Commercial'
];

$availablePeriods = [
    'daily'   => 'Daily',
    'weekly'  => 'Weekly',
    'monthly' => 'Monthly'
];

// Query min and max prices from database for dual slider range defaults
try {
    $minMaxRow = $pdo->query("SELECT MIN(price) as min_db, MAX(price) as max_db FROM properties WHERE status = 'approved'")->fetch(PDO::FETCH_ASSOC);
    $sliderMinBound = 0;
    $sliderMaxBound = !empty($minMaxRow['max_db']) ? (int)ceil((float)$minMaxRow['max_db'] / 5000) * 5000 : 50000;
} catch (Exception $e) {
    $sliderMinBound = 0;
    $sliderMaxBound = 50000;
}

// -----------------------------------------------------------------------------
// 3. Build Safe Parameterized SQL Query
// -----------------------------------------------------------------------------
$whereClauses = ["p.status = 'approved'"];
$queryParams  = [];

if ($location !== '') {
    $whereClauses[] = "(c.city_name LIKE :loc_city OR p.address LIKE :loc_addr OR p.title LIKE :loc_title)";
    $queryParams[':loc_city']  = "%{$location}%";
    $queryParams[':loc_addr']  = "%{$location}%";
    $queryParams[':loc_title'] = "%{$location}%";
}

if ($type !== '') {
    $whereClauses[] = "LOWER(p.type) = LOWER(:type)";
    $queryParams[':type'] = $type;
}

if ($min_price_num !== null) {
    $whereClauses[] = "p.price >= :min_price";
    $queryParams[':min_price'] = $min_price_num;
}

if ($max_price_num !== null) {
    $whereClauses[] = "p.price <= :max_price";
    $queryParams[':max_price'] = $max_price_num;
}

if ($rent_period !== '') {
    $whereClauses[] = "LOWER(p.rent_type) = LOWER(:rent_period)";
    $queryParams[':rent_period'] = $rent_period;
}

$whereSql = implode(' AND ', $whereClauses);

// -----------------------------------------------------------------------------
// 4. Count Total Results
// -----------------------------------------------------------------------------
$countSql = "SELECT COUNT(DISTINCT p.id_property) as total
             FROM properties p
             LEFT JOIN cities c ON p.id_city = c.id_city
             WHERE {$whereSql}";

$stmtCount = $pdo->prepare($countSql);
$stmtCount->execute($queryParams);
$total = (int)$stmtCount->fetchColumn();

$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages && $total > 0) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// -----------------------------------------------------------------------------
// 5. Fetch Paginated Property Records with Primary Image & Image Count
// -----------------------------------------------------------------------------
$allowedSort = [
    'newest'     => 'p.id_property DESC',
    'oldest'     => 'p.id_property ASC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'popular'    => 'p.rooms DESC, p.id_property DESC'
];
$orderBy = $allowedSort[$sort] ?? 'p.id_property DESC';

$selectSql = "SELECT p.*, c.city_name,
              (SELECT i.image_path FROM images i WHERE i.id_property = p.id_property ORDER BY i.id_image ASC LIMIT 1) AS image_path,
              (SELECT COUNT(i.id_image) FROM images i WHERE i.id_property = p.id_property) AS total_images
              FROM properties p
              LEFT JOIN cities c ON p.id_city = c.id_city
              WHERE {$whereSql}
              GROUP BY p.id_property
              ORDER BY {$orderBy}
              LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($selectSql);
foreach ($queryParams as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare discovery and map data with resolved image paths
$discoveryData = $properties;
$mapData = [];
foreach ($discoveryData as &$p) {
    $rawImg = $p['image_path'] ?? '';
    if (!empty($rawImg) && file_exists(__DIR__ . '/../' . $rawImg)) {
        $p['resolved_image'] = '../' . htmlspecialchars($rawImg);
    } elseif (!empty($rawImg) && file_exists(__DIR__ . '/' . $rawImg)) {
        $p['resolved_image'] = htmlspecialchars($rawImg);
    } else {
        $p['resolved_image'] = '../assets/images/landing/hero-facade.jpg';
    }

    $lat = isset($p['latitude']) && is_numeric($p['latitude']) ? (float)$p['latitude'] : null;
    $lng = isset($p['longitude']) && is_numeric($p['longitude']) ? (float)$p['longitude'] : null;

    if ($lat !== null && $lng !== null && ($lat != 0 || $lng != 0)) {
        $mapData[] = [
            'id_property'     => (int)$p['id_property'],
            'title'           => $p['title'] ?? 'Property',
            'price'           => (float)$p['price'],
            'formatted_price' => number_format((float)$p['price'], 0, '.', ',') . ' MAD',
            'rent_type'       => ucfirst(strtolower($p['rent_type'] ?? 'monthly')),
            'type'            => $p['type'] ?? 'Property',
            'city_name'       => $p['city_name'] ?? 'Tangier',
            'address'         => $p['address'] ?? '',
            'rooms'           => (int)($p['rooms'] ?? 0),
            'bathrooms'       => (int)($p['bathrooms'] ?? 0),
            'resolved_image'  => $p['resolved_image'],
            'latitude'        => $lat,
            'longitude'       => $lng,
            'details_url'     => '../detailsProperty.php?id=' . (int)$p['id_property']
        ];
    }
}
unset($p);

// Count active filters (for UI badge)
$activeFiltersCount = 0;
if ($location !== '') $activeFiltersCount++;
if ($type !== '') $activeFiltersCount++;
if ($min_price !== '') $activeFiltersCount++;
if ($max_price !== '') $activeFiltersCount++;
if ($rent_period !== '') $activeFiltersCount++;

// Helper to build preserved query string
if (!function_exists('buildSearchQuery')) {
    function buildSearchQuery(array $overrides = []): string {
        $params = [
            'location'    => $_GET['location'] ?? '',
            'type'        => $_GET['type'] ?? '',
            'min_price'   => $_GET['min_price'] ?? '',
            'max_price'   => $_GET['max_price'] ?? ($_GET['price'] ?? ''),
            'rent_period' => $_GET['rent_period'] ?? ($_GET['rent_type'] ?? ''),
            'sort'        => $_GET['sort'] ?? '',
            'view'        => $_GET['view'] ?? '',
            'page'        => $_GET['page'] ?? ''
        ];
        foreach ($overrides as $k => $v) {
            $params[$k] = $v;
        }
        // Filter out empty params
        $filtered = array_filter($params, fn($val) => $val !== '' && $val !== null);
        return http_build_query($filtered);
    }
}

// Enable transparent header exactly like landinPage.php for the hero section
$header_transparent = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Properties — Rentora</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Leaflet Map CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    maxWidth: {
                        '8xl': '88rem',     /* 1408px */
                        '9xl': '96rem',     /* 1536px */
                        '10xl': '98.5rem',  /* 1576px */
                    },
                    colors: {
                        rentora: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                            dark: '#0f382c',
                            emerald: '#059669',
                            forest: '#042f2e'
                        },
                        sand: {
                            50: '#faf8f5',
                            100: '#f5f0e8',
                            200: '#e8decb',
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
                        serif: ['"Playfair Display"', 'Georgia', 'serif'],
                    },
                    boxShadow: {
                        'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.05)',
                        'card': '0 10px 30px -5px rgba(0, 0, 0, 0.07)',
                        'card-hover': '0 20px 35px -10px rgba(0, 0, 0, 0.12)',
                    }
                }
            }
        }
    </script>
    
    <style>
        html { scroll-behavior: smooth; }
        .hero-banner-bg {
            background-image: linear-gradient(180deg, rgba(4, 47, 46, 0.45) 0%, rgba(4, 47, 46, 0.8) 100%), url('../assets/images/landing/hero-forest-villa.jpg');
            background-size: cover;
            background-position: center 35%;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Dual Range Slider Styles */
        .range-slider-container {
            position: relative;
            height: 24px;
            display: flex;
            align-items: center;
        }
        .range-slider-track {
            position: absolute;
            width: 100%;
            height: 6px;
            background-color: #e2e8f0;
            border-radius: 3px;
            z-index: 1;
        }
        .range-slider-progress {
            position: absolute;
            height: 6px;
            background-color: #059669;
            border-radius: 3px;
            z-index: 2;
        }
        .range-slider-input {
            position: absolute;
            width: 100%;
            height: 6px;
            background: none;
            pointer-events: none;
            -webkit-appearance: none;
            appearance: none;
            z-index: 3;
            margin: 0;
        }
        .range-slider-input::-webkit-slider-thumb {
            height: 18px;
            width: 18px;
            border-radius: 50%;
            background: #059669;
            border: 2.5px solid #ffffff;
            box-shadow: 0 1px 4px rgba(0,0,0,0.3);
            pointer-events: auto;
            -webkit-appearance: none;
            cursor: pointer;
            transition: transform 0.15s ease, background-color 0.15s ease;
        }
        .range-slider-input::-webkit-slider-thumb:hover {
            transform: scale(1.15);
            background-color: #047857;
        }
        .range-slider-input::-moz-range-thumb {
            height: 18px;
            width: 18px;
            border-radius: 50%;
            background: #059669;
            border: 2.5px solid #ffffff;
            box-shadow: 0 1px 4px rgba(0,0,0,0.3);
            pointer-events: auto;
            cursor: pointer;
            transition: transform 0.15s ease, background-color 0.15s ease;
        }
        .range-slider-input::-moz-range-thumb:hover {
            transform: scale(1.15);
            background-color: #047857;
        }

        /* Heart Favorite Subtle Animation */
        @keyframes heartPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.25); }
            100% { transform: scale(1); }
        }
        .btn-heart.active i {
            color: #ef4444;
            font-weight: 900;
            animation: heartPulse 0.35s ease-in-out;
        }

        /* Toast notification */
        .toast-msg {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #0f172a;
            color: #ffffff;
            padding: 12px 20px;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.3);
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 9999;
            opacity: 0;
            transform: translateY(12px);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            pointer-events: none;
        }
        .toast-msg.show {
            opacity: 1;
            transform: translateY(0);
        }

        /* Leaflet Map Custom Marker & Popup Styles */
        .rentora-map-pin {
            background: #0f382c;
            color: #ffffff;
            font-weight: 700;
            font-size: 11px;
            padding: 4px 9px;
            border-radius: 9999px;
            box-shadow: 0 4px 12px rgba(15, 56, 44, 0.35);
            white-space: nowrap;
            border: 2px solid #ffffff;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .rentora-map-pin:hover, .rentora-map-pin.active {
            transform: scale(1.12) translateY(-2px);
            background: #059669;
            box-shadow: 0 8px 18px rgba(5, 150, 105, 0.45);
            z-index: 9999 !important;
        }
        .leaflet-popup-content-wrapper {
            padding: 0;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
        .leaflet-popup-content {
            margin: 0 !important;
            line-height: normal;
        }
        .leaflet-popup-tip {
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }
        .leaflet-container a.leaflet-popup-close-button {
            top: 8px;
            right: 8px;
            color: #ffffff;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            padding: 0;
            transition: background 0.15s ease;
        }
        .leaflet-container a.leaflet-popup-close-button:hover {
            background: rgba(15, 23, 42, 0.9);
            color: #ffffff;
        }

        /* Modern Google Maps-Inspired Map Controls */
        .rentora-map-controls {
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: auto;
        }
        .rentora-map-control-btn {
            width: 40px;
            height: 40px;
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid rgba(226, 232, 240, 0.95);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #334155;
            font-size: 14px;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            outline: none;
        }
        .rentora-map-control-btn:hover {
            background: #f8fafc;
            color: #0f382c;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.12);
            transform: translateY(-1px);
        }
        .rentora-map-control-btn:active {
            transform: translateY(0);
        }
        .rentora-map-control-btn.active {
            background: #0f382c;
            color: #ffffff;
            border-color: #0f382c;
        }
        .rentora-map-zoom-group {
            display: flex;
            flex-direction: column;
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid rgba(226, 232, 240, 0.95);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .rentora-map-zoom-group .rentora-map-zoom-btn {
            width: 40px;
            height: 38px;
            background: #ffffff;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #334155;
            font-size: 13px;
            transition: all 0.15s ease;
            outline: none;
        }
        .rentora-map-zoom-group .rentora-map-zoom-btn:first-child {
            border-bottom: 1px solid rgba(226, 232, 240, 0.85);
        }
        .rentora-map-zoom-group .rentora-map-zoom-btn:hover {
            background: #f8fafc;
            color: #0f382c;
        }
        .rentora-map-zoom-group .rentora-map-zoom-btn:active {
            background: #e2e8f0;
        }
        .rentora-map-layer-switcher {
            display: flex;
            align-items: center;
            background: #ffffff;
            border-radius: 12px;
            padding: 3px;
            border: 1px solid rgba(226, 232, 240, 0.95);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            gap: 2px;
        }
        .rentora-map-layer-btn {
            padding: 6px 11px;
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            border-radius: 9px;
            cursor: pointer;
            transition: all 0.15s ease;
            border: none;
            background: transparent;
            display: flex;
            align-items: center;
            gap: 5px;
            outline: none;
            user-select: none;
        }
        .rentora-map-layer-btn:hover {
            color: #0f382c;
            background: #f1f5f9;
        }
        .rentora-map-layer-btn.active {
            background: #0f382c;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(15, 56, 44, 0.25);
        }
        #rentoraMapWrapper:fullscreen {
            width: 100vw !important;
            height: 100vh !important;
            border-radius: 0 !important;
            border: none !important;
            max-height: 100vh !important;
        }
        #rentoraMapWrapper:-webkit-full-screen {
            width: 100vw !important;
            height: 100vh !important;
            border-radius: 0 !important;
            border: none !important;
            max-height: 100vh !important;
        }
        .rentora-user-location-pin {
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body class="bg-[#faf8f5] text-slate-800 font-sans antialiased selection:bg-emerald-600 selection:text-white min-h-screen flex flex-col">

    <!-- Toast Popup for Share / Actions -->
    <div id="toastMessage" class="toast-msg">
        <i class="fa-solid fa-circle-check text-emerald-400"></i>
        <span id="toastText">Link copied to clipboard!</span>
    </div>

    <!-- Hero Wrapper with Integrated Transparent Header (identical to landinPage.php) -->
    <div class="relative w-full overflow-hidden hero-banner-bg border-b border-emerald-950/20">
        
        <!-- Component: Redesigned Public Header -->
        <div class="relative z-20 w-full">
            <?php include __DIR__ . '/../includes/header.php'; ?>
        </div>

        <!-- 2. Hero Search Section -->
        <section class="relative text-white pt-24 pb-20 md:pt-28 md:pb-24 px-4 sm:px-6 lg:px-8 2xl:px-10">
            <div class="max-w-7xl 2xl:max-w-10xl mx-auto">
                <div class="text-center max-w-3xl mx-auto mb-10">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-white/10 backdrop-blur-md text-emerald-200 border border-white/15 mb-4">
                        <i class="fa-solid fa-sparkles text-emerald-300"></i> Tangier & Beyond Real Estate
                    </span>
                    <h1 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-serif font-bold tracking-tight text-white drop-shadow-sm leading-tight">
                        Find your place to <span class="italic font-normal text-emerald-300">feel at home</span>
                    </h1>
                    <p class="mt-4 text-base sm:text-lg text-emerald-50/90 font-normal max-w-2xl mx-auto">
                        Discover verified apartments, villas, and studios for rent across Morocco with zero hidden fees.
                    </p>
                </div>

                <!-- Top Search Bar Form (Strict 5 fields in requested order) -->
                <div class="bg-white rounded-2xl shadow-2xl p-4 sm:p-5 md:p-6 text-slate-800 border border-slate-100 max-w-6xl 2xl:max-w-10xl mx-auto backdrop-blur-sm">
                    <form action="search.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 md:gap-4 items-end">
                        <input type="hidden" name="view" value="<?= htmlspecialchars($view_mode) ?>">
                        
                        <!-- 1. Location -->
                        <div class="lg:col-span-3">
                            <label for="top_location" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-emerald-600"></i> Location
                            </label>
                            <div class="relative">
                                <input type="text" 
                                       id="top_location" 
                                       name="location" 
                                       value="<?= htmlspecialchars($location ?? '') ?>" 
                                       placeholder="e.g. Tangier, Malabata..." 
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition">
                            </div>
                        </div>

                        <!-- 2. Property Type -->
                        <div class="lg:col-span-2">
                            <label for="top_type" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 flex items-center gap-1.5">
                                <i class="fa-solid fa-house-chimney text-emerald-600"></i> Property Type
                            </label>
                            <select id="top_type" name="type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition cursor-pointer">
                                <option value="">Any type</option>
                                <?php foreach ($availableTypes as $val => $lbl): ?>
                                    <option value="<?= htmlspecialchars($val) ?>" <?= (strcasecmp($type, $val) === 0) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lbl) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- 3. Minimum Price -->
                        <div class="lg:col-span-2">
                            <label for="top_min_price" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 flex items-center gap-1.5">
                                <i class="fa-solid fa-coins text-emerald-600"></i> Min Price
                            </label>
                            <input type="number" 
                                   id="top_min_price" 
                                   name="min_price" 
                                   value="<?= htmlspecialchars($min_price ?? '') ?>" 
                                   placeholder="Min (MAD)" 
                                   min="0" 
                                   step="100" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition">
                        </div>

                        <!-- 4. Maximum Price -->
                        <div class="lg:col-span-2">
                            <label for="top_max_price" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 flex items-center gap-1.5">
                                <i class="fa-solid fa-money-bill-wave text-emerald-600"></i> Max Price
                            </label>
                            <input type="number" 
                                   id="top_max_price" 
                                   name="max_price" 
                                   value="<?= htmlspecialchars($max_price ?? '') ?>" 
                                   placeholder="Max (MAD)" 
                                   min="0" 
                                   step="100" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition">
                        </div>

                        <!-- 5. Rent Period -->
                        <div class="lg:col-span-2">
                            <label for="top_rent_period" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 flex items-center gap-1.5">
                                <i class="fa-solid fa-calendar-days text-emerald-600"></i> Rent Period
                            </label>
                            <select id="top_rent_period" name="rent_period" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition cursor-pointer">
                                <option value="">Any period</option>
                                <?php foreach ($availablePeriods as $val => $lbl): ?>
                                    <option value="<?= htmlspecialchars($val) ?>" <?= (strcasecmp($rent_period, $val) === 0) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lbl) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Search Submit Action -->
                        <div class="lg:col-span-1">
                            <button type="submit" class="w-full bg-[#0f382c] hover:bg-[#16533f] text-white font-bold py-2.5 px-3 rounded-xl shadow hover:shadow-md transition flex items-center justify-center gap-2 group">
                                <i class="fa-solid fa-magnifying-glass text-sm group-hover:scale-110 transition-transform"></i>
                                <span class="text-sm">Search</span>
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </section>
    </div>

    <!-- 3. Main Content: Sidebar Filters + Results Grid -->
    <main class="w-full max-w-7xl 2xl:max-w-10xl mx-auto px-4 sm:px-6 lg:px-8 2xl:px-10 py-10 flex-1">
        
        <!-- Validation Warning if Min > Max -->
        <?php if ($price_error): ?>
            <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 flex items-center gap-3">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 text-lg"></i>
                <div>
                    <p class="font-semibold text-sm">Invalid price range</p>
                    <p class="text-xs text-amber-700">Minimum price cannot be greater than Maximum price. Please adjust your price filters.</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Results Toolbar: Total Results, Removable Chips, Grid/List Toggle & Sorting -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between pb-6 border-b border-slate-200/80 gap-4">
            
            <div>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg font-bold shadow-sm">
                        <i class="fa-solid fa-house-chimney"></i>
                    </div>
                    <div class="flex items-baseline gap-2.5">
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                            Available properties
                        </h2>
                        <span class="text-sm text-slate-400 font-normal">
                            <?= $total ?> <?= ($total === 1) ? 'property' : 'properties' ?> found
                        </span>
                    </div>
                </div>
                
                <!-- Search Removable Filter Chips -->
                <div class="flex flex-wrap items-center gap-2 mt-3 text-xs">
                        <?php if ($location): ?>
                            <a href="?<?= buildSearchQuery(['location' => '']) ?>" 
                               title="Remove location filter" 
                               class="group inline-flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full font-medium transition border border-emerald-200">
                                <i class="fa-solid fa-location-dot text-[10px]"></i>
                                <span><?= htmlspecialchars($location) ?></span>
                                <i class="fa-solid fa-xmark text-[10px] text-emerald-600 group-hover:text-emerald-900 ml-0.5"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($type): ?>
                            <a href="?<?= buildSearchQuery(['type' => '']) ?>" 
                               title="Remove property type filter" 
                               class="group inline-flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full font-medium transition border border-emerald-200">
                                <i class="fa-solid fa-tag text-[10px]"></i>
                                <span><?= htmlspecialchars(ucfirst($type)) ?></span>
                                <i class="fa-solid fa-xmark text-[10px] text-emerald-600 group-hover:text-emerald-900 ml-0.5"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($min_price): ?>
                            <a href="?<?= buildSearchQuery(['min_price' => '']) ?>" 
                               title="Remove min price filter" 
                               class="group inline-flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full font-medium transition border border-emerald-200">
                                <span>Min: <?= number_format((float)$min_price) ?> MAD</span>
                                <i class="fa-solid fa-xmark text-[10px] text-emerald-600 group-hover:text-emerald-900 ml-0.5"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($max_price): ?>
                            <a href="?<?= buildSearchQuery(['max_price' => '']) ?>" 
                               title="Remove max price filter" 
                               class="group inline-flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full font-medium transition border border-emerald-200">
                                <span>Max: <?= number_format((float)$max_price) ?> MAD</span>
                                <i class="fa-solid fa-xmark text-[10px] text-emerald-600 group-hover:text-emerald-900 ml-0.5"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($rent_period): ?>
                            <a href="?<?= buildSearchQuery(['rent_period' => '']) ?>" 
                               title="Remove rent period filter" 
                               class="group inline-flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full font-medium transition border border-emerald-200">
                                <i class="fa-solid fa-clock text-[10px]"></i>
                                <span><?= htmlspecialchars(ucfirst($rent_period)) ?></span>
                                <i class="fa-solid fa-xmark text-[10px] text-emerald-600 group-hover:text-emerald-900 ml-0.5"></i>
                            </a>
                        <?php endif; ?>
                        <?php if ($activeFiltersCount > 0): ?>
                            <a href="search.php" class="text-emerald-700 hover:text-emerald-800 font-semibold underline underline-offset-2 ml-1 text-xs transition">
                                Clear all
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            <!-- Toolbar Actions: Mobile Button, View Mode Toggle, Sorting -->
            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-3 pt-2 lg:pt-0">
                
                <!-- Mobile Filter Toggle Button -->
                <button type="button" 
                        id="mobileFilterToggleBtn" 
                        class="lg:hidden inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition shadow-sm">
                    <i class="fa-solid fa-sliders text-emerald-600"></i>
                    <span>Filters <?= ($activeFiltersCount > 0) ? "({$activeFiltersCount})" : '' ?></span>
                </button>

                <!-- Discover Properties Button -->
                <?php if (!empty($properties)): ?>
                <button type="button" 
                        id="discoverPropertiesBtn"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition shadow-sm"
                        title="Discover Properties">
                    <i class="fa-solid fa-compass text-xs"></i>
                    <span class="hidden sm:inline">Discover</span>
                </button>
                <?php endif; ?>

                <!-- Grid / List / Map View Mode Toggle -->
                <div class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-100/80 p-1 shadow-sm" id="viewModeToggleGroup">
                    <button type="button" 
                       data-view="grid"
                       onclick="switchViewMode('grid')"
                       title="Grid View"
                       class="view-mode-btn inline-flex items-center justify-center w-8 h-8 rounded-lg text-sm transition <?= ($view_mode === 'grid') ? 'bg-white text-emerald-700 shadow-sm font-bold' : 'text-slate-500 hover:text-slate-800' ?>">
                        <i class="fa-solid fa-grip"></i>
                    </button>
                    <button type="button" 
                       data-view="list"
                       onclick="switchViewMode('list')"
                       title="List View"
                       class="view-mode-btn inline-flex items-center justify-center w-8 h-8 rounded-lg text-sm transition <?= ($view_mode === 'list') ? 'bg-white text-emerald-700 shadow-sm font-bold' : 'text-slate-500 hover:text-slate-800' ?>">
                        <i class="fa-solid fa-list"></i>
                    </button>
                    <button type="button" 
                       data-view="map"
                       onclick="switchViewMode('map')"
                       title="Map View"
                       class="view-mode-btn inline-flex items-center justify-center w-8 h-8 rounded-lg text-sm transition <?= ($view_mode === 'map') ? 'bg-white text-emerald-700 shadow-sm font-bold' : 'text-slate-500 hover:text-slate-800' ?>">
                        <i class="fa-solid fa-map-location-dot"></i>
                    </button>
                </div>

                <!-- Sort Dropdown Form -->
                <form method="GET" action="search.php" class="flex items-center gap-2" id="sortForm">
                    <!-- Preserve existing filters & view -->
                    <input type="hidden" name="location" value="<?= htmlspecialchars($location ?? '') ?>">
                    <input type="hidden" name="type" value="<?= htmlspecialchars($type ?? '') ?>">
                    <input type="hidden" name="min_price" value="<?= htmlspecialchars($min_price ?? '') ?>">
                    <input type="hidden" name="max_price" value="<?= htmlspecialchars($max_price ?? '') ?>">
                    <input type="hidden" name="rent_period" value="<?= htmlspecialchars($rent_period ?? '') ?>">
                    <input type="hidden" name="view" value="<?= htmlspecialchars($view_mode) ?>">
                    
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-arrow-down-up-across-line absolute left-3 text-xs text-slate-500 pointer-events-none"></i>
                        <select name="sort" 
                                onchange="document.getElementById('sortForm').submit();" 
                                class="appearance-none bg-white border border-slate-300 rounded-xl pl-8 pr-8 py-2 text-sm font-medium text-slate-700 hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer shadow-sm">
                            <option value="newest" <?= ($sort === 'newest') ? 'selected' : '' ?>>Newest first</option>
                            <option value="popular" <?= ($sort === 'popular') ? 'selected' : '' ?>>Most Popular</option>
                            <option value="price_asc" <?= ($sort === 'price_asc') ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= ($sort === 'price_desc') ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="oldest" <?= ($sort === 'oldest') ? 'selected' : '' ?>>Oldest First</option>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-3 text-[10px] text-slate-400 pointer-events-none"></i>
                    </div>
                </form>
            </div>

        </div>

        <div class="flex flex-col lg:flex-row gap-8 2xl:gap-10 items-start w-full relative pt-[28px]" style="padding-top: 28px;">
            
            <!-- Mobile Drawer Overlay -->
            <div id="filterDrawerOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 hidden lg:hidden transition-opacity duration-300"></div>

            <!-- 4. Left Sidebar / Mobile Filter Drawer: Refine Results -->
            <aside id="filtersSidebar" 
                   class="fixed lg:sticky top-0 lg:top-24 right-0 lg:right-auto h-full lg:h-auto w-[85%] sm:w-[360px] lg:w-[300px] xl:w-[315px] 2xl:w-[320px] max-h-screen lg:max-h-[calc(100vh-120px)] overflow-y-auto z-50 lg:z-10 bg-white rounded-l-2xl lg:rounded-2xl border border-slate-200/80 p-6 2xl:p-7 shadow-2xl lg:shadow-soft flex-shrink-0 transform translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
                
                <div class="flex items-center justify-between pb-4 mb-5 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-emerald-600"></i> Refine results
                    </h3>
                    <div class="flex items-center gap-2">
                        <?php if ($activeFiltersCount > 0): ?>
                            <a href="search.php" class="text-xs text-emerald-600 hover:text-emerald-800 font-semibold transition">
                                Clear All
                            </a>
                        <?php endif; ?>
                        <!-- Close button for mobile drawer -->
                        <button type="button" id="closeFilterDrawerBtn" class="lg:hidden text-slate-400 hover:text-slate-600 p-1.5 rounded-lg text-lg">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <form method="GET" action="search.php" class="space-y-6" id="sidebarFilterForm">
                    <!-- Preserve sort & view selection -->
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort ?? '') ?>">
                    <input type="hidden" name="view" value="<?= htmlspecialchars($view_mode) ?>">

                    <!-- 1. Location -->
                    <div>
                        <label for="side_location" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Location / City
                        </label>
                        <div class="relative">
                            <input type="text" 
                                   id="side_location" 
                                   name="location" 
                                   value="<?= htmlspecialchars($location ?? '') ?>" 
                                   placeholder="e.g. Tangier" 
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition">
                            <i class="fa-solid fa-location-dot absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        </div>
                    </div>

                    <!-- 2. Property Type (Radio/Check style) -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2.5">
                            Property Type
                        </label>
                        <div class="space-y-1.5">
                            <label class="flex items-center gap-3 p-2 rounded-xl hover:bg-slate-50 cursor-pointer text-sm text-slate-700 transition">
                                <input type="radio" name="type" value="" <?= ($type === '') ? 'checked' : '' ?> class="text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <span class="font-medium">All Types</span>
                            </label>
                            <?php 
                            $typeIcons = [
                                'Apartment'  => 'fa-building',
                                'House'      => 'fa-house',
                                'Villa'      => 'fa-landmark',
                                'Studio'     => 'fa-door-open',
                                'Commercial' => 'fa-store'
                            ];
                            foreach ($availableTypes as $val => $lbl): 
                                $icon = $typeIcons[$val] ?? 'fa-house-chimney';
                            ?>
                                <label class="flex items-center gap-3 p-2 rounded-xl hover:bg-slate-50 cursor-pointer text-sm text-slate-700 transition">
                                    <input type="radio" name="type" value="<?= htmlspecialchars($val) ?>" <?= (strcasecmp($type, $val) === 0) ? 'checked' : '' ?> class="text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                    <i class="fa-solid <?= $icon ?> text-slate-400 w-4 text-center text-xs"></i>
                                    <span class="font-medium"><?= htmlspecialchars($lbl) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 3. Rent Period -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2.5">
                            Rent Period
                        </label>
                        <div class="space-y-1.5">
                            <label class="flex items-center gap-3 p-2 rounded-xl hover:bg-slate-50 cursor-pointer text-sm text-slate-700 transition">
                                <input type="radio" name="rent_period" value="" <?= ($rent_period === '') ? 'checked' : '' ?> class="text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                <span class="font-medium">Any Period</span>
                            </label>
                            <?php 
                            $periodIcons = [
                                'daily'   => 'fa-sun',
                                'weekly'  => 'fa-calendar-week',
                                'monthly' => 'fa-calendar'
                            ];
                            foreach ($availablePeriods as $val => $lbl): 
                                $pIcon = $periodIcons[$val] ?? 'fa-clock';
                            ?>
                                <label class="flex items-center gap-3 p-2 rounded-xl hover:bg-slate-50 cursor-pointer text-sm text-slate-700 transition">
                                    <input type="radio" name="rent_period" value="<?= htmlspecialchars($val) ?>" <?= (strcasecmp($rent_period, $val) === 0) ? 'checked' : '' ?> class="text-emerald-600 focus:ring-emerald-500 h-4 w-4">
                                    <i class="fa-solid <?= $pIcon ?> text-slate-400 w-4 text-center text-xs"></i>
                                    <span class="font-medium"><?= htmlspecialchars($lbl) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 4. Price Range (Dual Slider & Inputs) -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                                Price Range (MAD)
                            </label>
                            <span id="priceRangeDisplay" class="text-xs font-semibold text-emerald-700">
                                <?= $min_price !== '' ? number_format((float)$min_price) : '0' ?> - <?= $max_price !== '' ? number_format((float)$max_price) : number_format($sliderMaxBound) ?>
                            </span>
                        </div>
                        
                        <!-- Dual Range Slider Controls -->
                        <div class="range-slider-container mb-3.5">
                            <div class="range-slider-track"></div>
                            <div id="rangeProgress" class="range-slider-progress"></div>
                            <input type="range" 
                                   id="sliderMinInput" 
                                   min="<?= $sliderMinBound ?>" 
                                   max="<?= $sliderMaxBound ?>" 
                                   step="250" 
                                   value="<?= $min_price_num !== null ? (int)$min_price_num : $sliderMinBound ?>" 
                                   class="range-slider-input">
                            <input type="range" 
                                   id="sliderMaxInput" 
                                   min="<?= $sliderMinBound ?>" 
                                   max="<?= $sliderMaxBound ?>" 
                                   step="250" 
                                   value="<?= $max_price_num !== null ? (int)$max_price_num : $sliderMaxBound ?>" 
                                   class="range-slider-input">
                        </div>

                        <!-- Numeric inputs -->
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <span class="text-[11px] text-slate-400 block mb-1">Min Price</span>
                                <input type="number" 
                                       id="side_min_price"
                                       name="min_price" 
                                       value="<?= htmlspecialchars($min_price ?? '') ?>" 
                                       placeholder="0" 
                                       min="0" 
                                       step="100" 
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition">
                            </div>
                            <div>
                                <span class="text-[11px] text-slate-400 block mb-1">Max Price</span>
                                <input type="number" 
                                       id="side_max_price"
                                       name="max_price" 
                                       value="<?= htmlspecialchars($max_price ?? '') ?>" 
                                       placeholder="Any" 
                                       min="0" 
                                       step="100" 
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition">
                            </div>
                        </div>
                    </div>

                    <!-- Submit & Reset Actions -->
                    <div class="pt-2 space-y-2">
                        <button type="submit" class="w-full bg-[#0f382c] hover:bg-[#16533f] text-white font-bold py-2.5 rounded-xl shadow-sm hover:shadow transition flex items-center justify-center gap-2 text-sm">
                            <i class="fa-solid fa-filter text-xs"></i> Apply Filters
                        </button>
                        <a href="search.php" class="w-full border border-slate-300 hover:border-slate-400 bg-white hover:bg-slate-50 text-slate-700 font-semibold py-2.5 rounded-xl transition flex items-center justify-center gap-2 text-sm shadow-sm">
                            <i class="fa-solid fa-rotate-left text-xs text-slate-500"></i> Reset Filters
                        </a>
                    </div>
                </form>
            </aside>

            <!-- 5. Right Column: Property Cards Grid / List -->
            <section class="flex-1 min-w-0 w-full">
                
                <?php if (empty($properties)): ?>
                    <!-- Empty State -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-soft">
                        <div class="w-20 h-20 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-5 text-3xl">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </div>
                        <h3 class="text-xl font-bold text-slate-900 mb-2">No properties matched your search</h3>
                        <p class="text-slate-500 text-sm max-w-md mx-auto mb-6">
                            We couldn't find any approved properties matching your current filter criteria. Try adjusting or clearing your filters.
                        </p>
                        <a href="search.php" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-6 py-2.5 rounded-xl transition shadow-sm text-sm">
                            <i class="fa-solid fa-rotate-left"></i> Clear All Filters
                        </a>
                    </div>
                <?php else: ?>
                    
                    <!-- MAP VIEW -->
                    <div id="viewContainerMap" class="<?= ($view_mode === 'map') ? '' : 'hidden' ?> w-full">
                        <div id="rentoraMapWrapper" class="relative w-full h-[620px] 2xl:h-[720px] rounded-2xl overflow-hidden border border-slate-200/80 shadow-soft bg-slate-100">
                            <!-- Map Canvas -->
                            <div id="rentoraPropertyMap" class="w-full h-full z-0"></div>

                            <!-- Floating Stats Badge (Top Left) -->
                            <div class="absolute top-4 left-4 z-10 bg-white/95 backdrop-blur-md px-3.5 py-2 rounded-xl shadow-md border border-slate-200/80 flex items-center gap-2.5 pointer-events-none">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span class="text-xs font-bold text-slate-800">
                                    <?= count($mapData) ?> <?= (count($mapData) === 1) ? 'property' : 'properties' ?> on map
                                </span>
                            </div>

                            <!-- Map Controls Panel (Top Right): Layer Switcher, Fullscreen, Location, Zoom -->
                            <div class="rentora-map-controls" id="rentoraMapControls">
                                <!-- Layer Switcher -->
                                <div class="rentora-map-layer-switcher" role="group" aria-label="Map Layer">
                                    <button type="button" id="mapLayerStandardBtn" class="rentora-map-layer-btn active" title="Standard Map">
                                        <i class="fa-solid fa-map text-[11px]"></i>
                                        <span>Map</span>
                                    </button>
                                    <button type="button" id="mapLayerSatelliteBtn" class="rentora-map-layer-btn" title="Satellite Imagery">
                                        <i class="fa-solid fa-earth-americas text-[11px]"></i>
                                        <span>Satellite</span>
                                    </button>
                                </div>

                                <!-- Fullscreen Toggle -->
                                <button type="button" id="mapFullscreenBtn" class="rentora-map-control-btn ml-auto" title="Expand Fullscreen" aria-label="Toggle Fullscreen">
                                    <i class="fa-solid fa-expand" id="mapFullscreenIcon"></i>
                                </button>

                                <!-- Geolocation (My Location) -->
                                <button type="button" id="mapLocationBtn" class="rentora-map-control-btn ml-auto" title="Center on My Location" aria-label="My Location">
                                    <i class="fa-solid fa-location-crosshairs"></i>
                                </button>

                                <!-- Zoom Controls Group -->
                                <div class="rentora-map-zoom-group ml-auto" role="group" aria-label="Zoom Controls">
                                    <button type="button" id="mapZoomInBtn" class="rentora-map-zoom-btn" title="Zoom in" aria-label="Zoom in">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                    <button type="button" id="mapZoomOutBtn" class="rentora-map-zoom-btn" title="Zoom out" aria-label="Zoom out">
                                        <i class="fa-solid fa-minus"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Recenter Action Button (Bottom Right) -->
                            <button type="button" 
                                    id="mapRecenterBtn" 
                                    title="Fit all markers" 
                                    class="absolute bottom-4 right-4 z-10 bg-white hover:bg-slate-50 text-slate-700 px-3.5 py-2 rounded-xl shadow-md border border-slate-200/80 text-xs font-bold flex items-center gap-2 transition hover:text-emerald-700">
                                <i class="fa-solid fa-arrows-to-dot text-emerald-600"></i>
                                <span>Fit All</span>
                            </button>
                        </div>
                    </div>

                    <!-- LIST VIEW -->
                    <div id="viewContainerList" class="<?= ($view_mode === 'list') ? '' : 'hidden' ?> space-y-6">
                            <?php foreach ($properties as $prop): 
                                $rawImg = $prop['image_path'] ?? '';
                                if (!empty($rawImg) && file_exists(__DIR__ . '/../' . $rawImg)) {
                                    $imgSrc = '../' . htmlspecialchars($rawImg);
                                } elseif (!empty($rawImg) && file_exists(__DIR__ . '/' . $rawImg)) {
                                    $imgSrc = htmlspecialchars($rawImg);
                                } else {
                                    $imgSrc = '../assets/images/landing/hero-facade.jpg';
                                }
                                
                                $formattedPrice = number_format((float)$prop['price'], 0, '.', ',');
                                $rentTypeLabel  = ucfirst(htmlspecialchars($prop['rent_type'] ?? 'monthly'));
                                $typeLabel      = htmlspecialchars($prop['type'] ?? 'Property');
                                $cityLabel      = htmlspecialchars($prop['city_name'] ?? 'Tangier');
                                $addressLabel   = htmlspecialchars($prop['address'] ?? '');
                                $imgCount       = max(1, (int)($prop['total_images'] ?? 1));
                                $propUrl        = '../detailsProperty.php?id=' . (int)$prop['id_property'];
                            ?>
                                <article class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-soft hover:shadow-card-hover transition-all duration-300 flex flex-col sm:flex-row group">
                                    <!-- Image Header -->
                                    <div class="relative w-full sm:w-72 md:w-80 h-56 sm:h-auto flex-shrink-0 overflow-hidden bg-slate-100">
                                        <a href="<?= $propUrl ?>" class="block w-full h-full">
                                            <img src="<?= $imgSrc ?>" 
                                                 alt="<?= htmlspecialchars($prop['title']) ?>" 
                                                 loading="lazy"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out">
                                        </a>

                                        <!-- Badges -->
                                        <div class="absolute top-3.5 left-3.5 flex items-center gap-2">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-600 text-white shadow-sm">
                                                For Rent
                                            </span>
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/95 backdrop-blur-sm text-slate-800 shadow-sm">
                                                <?= $typeLabel ?>
                                            </span>
                                        </div>

                                        <!-- Image Counter Badge -->
                                        <?php if ($imgCount > 1): ?>
                                            <div class="absolute bottom-3 left-3 flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-900/75 backdrop-blur-sm text-white shadow-sm">
                                                <i class="fa-solid fa-camera text-[10px]"></i>
                                                <span><?= $imgCount ?></span>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Action Buttons: Favorite & Share -->
                                        <div class="absolute top-3.5 right-3.5 flex items-center gap-1.5">
                                            <button type="button" 
                                                    aria-label="Share property"
                                                    onclick="shareProperty('<?= htmlspecialchars(addslashes($prop['title'])) ?>', '<?= $propUrl ?>')"
                                                    class="w-9 h-9 rounded-full bg-white/95 backdrop-blur-sm text-slate-600 hover:text-emerald-600 hover:bg-white flex items-center justify-center shadow-sm transition">
                                                <i class="fa-solid fa-share-nodes text-xs"></i>
                                            </button>
                                            <button type="button" 
                                                    aria-label="Add to wishlist" 
                                                    onclick="toggleFavorite(this, <?= (int)$prop['id_property'] ?>)"
                                                    class="btn-heart w-9 h-9 rounded-full bg-white/95 backdrop-blur-sm text-slate-600 hover:text-rose-500 hover:bg-white flex items-center justify-center shadow-sm transition">
                                                <i class="fa-regular fa-heart text-sm"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Details Body -->
                                    <div class="p-6 2xl:p-7 flex-1 flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between gap-3 mb-2">
                                                <p class="text-xs 2xl:text-sm text-slate-500 flex items-center gap-1.5 font-medium">
                                                    <i class="fa-solid fa-location-dot text-emerald-600"></i>
                                                    <span class="truncate"><?= $cityLabel ?><?= $addressLabel ? ', ' . $addressLabel : '' ?></span>
                                                </p>
                                                <span class="text-lg 2xl:text-xl font-extrabold text-emerald-700">
                                                    <?= $formattedPrice ?> MAD <span class="text-xs text-slate-400 font-normal">/ <?= strtolower($rentTypeLabel) ?></span>
                                                </span>
                                            </div>

                                            <h3 class="font-bold text-slate-900 text-lg 2xl:text-xl mb-3 group-hover:text-emerald-700 transition">
                                                <a href="<?= $propUrl ?>">
                                                    <?= htmlspecialchars($prop['title']) ?>
                                                </a>
                                            </h3>

                                            <p class="text-slate-500 text-sm line-clamp-2 mb-4">
                                                <?= htmlspecialchars($prop['discription'] ?? '') ?>
                                            </p>

                                            <div class="flex items-center gap-5 text-xs 2xl:text-sm text-slate-500 pb-4 mb-4 border-b border-slate-100">
                                                <span class="flex items-center gap-1.5">
                                                    <i class="fa-solid fa-bed text-slate-400"></i>
                                                    <?= (int)$prop['rooms'] ?> Rooms
                                                </span>
                                                <span class="flex items-center gap-1.5">
                                                    <i class="fa-solid fa-bath text-slate-400"></i>
                                                    <?= (int)$prop['bathrooms'] ?> Baths
                                                </span>
                                                <span class="flex items-center gap-1.5">
                                                    <i class="fa-solid fa-calendar-check text-slate-400"></i>
                                                    <?= $rentTypeLabel ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-end">
                                            <a href="<?= $propUrl ?>" 
                                               class="inline-flex items-center gap-2 bg-[#0f382c] hover:bg-[#16533f] text-white text-xs 2xl:text-sm font-bold px-5 py-2.5 rounded-xl transition duration-200 shadow-sm hover:shadow">
                                                <i class="fa-regular fa-eye text-sm"></i>
                                                <span>View Details</span>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <!-- GRID VIEW (3 Columns on Large Desktop, 2 on Tablet/Laptop, 1 on Mobile) -->
                        <div id="viewContainerGrid" class="<?= ($view_mode === 'grid') ? '' : 'hidden' ?> grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 2xl:grid-cols-3 gap-6 2xl:gap-8">
                            <?php foreach ($properties as $prop): 
                                $rawImg = $prop['image_path'] ?? '';
                                if (!empty($rawImg) && file_exists(__DIR__ . '/../' . $rawImg)) {
                                    $imgSrc = '../' . htmlspecialchars($rawImg);
                                } elseif (!empty($rawImg) && file_exists(__DIR__ . '/' . $rawImg)) {
                                    $imgSrc = htmlspecialchars($rawImg);
                                } else {
                                    $imgSrc = '../assets/images/landing/hero-facade.jpg';
                                }
                                
                                $formattedPrice = number_format((float)$prop['price'], 0, '.', ',');
                                $rentTypeLabel  = ucfirst(htmlspecialchars($prop['rent_type'] ?? 'monthly'));
                                $typeLabel      = htmlspecialchars($prop['type'] ?? 'Property');
                                $cityLabel      = htmlspecialchars($prop['city_name'] ?? 'Tangier');
                                $addressLabel   = htmlspecialchars($prop['address'] ?? '');
                                $imgCount       = max(1, (int)($prop['total_images'] ?? 1));
                                $propUrl        = '../detailsProperty.php?id=' . (int)$prop['id_property'];
                            ?>
                                <article class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-soft hover:shadow-card-hover transition-all duration-300 flex flex-col group">
                                    
                                    <!-- Card Image Header with generous proportional height -->
                                    <div class="relative h-64 sm:h-72 2xl:h-80 w-full overflow-hidden bg-slate-100">
                                        <a href="<?= $propUrl ?>" class="block w-full h-full">
                                            <img src="<?= $imgSrc ?>" 
                                                 alt="<?= htmlspecialchars($prop['title']) ?>" 
                                                 loading="lazy"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out">
                                        </a>
                                        
                                        <!-- Badges -->
                                        <div class="absolute top-4 left-4 flex items-center gap-2">
                                            <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-600 text-white shadow-sm">
                                                For Rent
                                            </span>
                                            <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/95 backdrop-blur-sm text-slate-800 shadow-sm">
                                                <?= $typeLabel ?>
                                            </span>
                                        </div>

                                        <!-- Multiple Images Counter Badge -->
                                        <?php if ($imgCount > 1): ?>
                                            <div class="absolute bottom-3 left-4 flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-900/75 backdrop-blur-sm text-white shadow-sm z-10">
                                                <i class="fa-solid fa-camera text-[10px]"></i>
                                                <span><?= $imgCount ?></span>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Action Buttons: Favorite & Share -->
                                        <div class="absolute top-4 right-4 flex items-center gap-2 z-10">
                                            <button type="button" 
                                                    aria-label="Share property"
                                                    onclick="shareProperty('<?= htmlspecialchars(addslashes($prop['title'])) ?>', '<?= $propUrl ?>')"
                                                    class="w-9 h-9 rounded-full bg-white/95 backdrop-blur-sm text-slate-600 hover:text-emerald-600 hover:bg-white flex items-center justify-center shadow-sm transition">
                                                <i class="fa-solid fa-share-nodes text-xs"></i>
                                            </button>
                                            <button type="button" 
                                                    aria-label="Add to wishlist" 
                                                    onclick="toggleFavorite(this, <?= (int)$prop['id_property'] ?>)"
                                                    class="btn-heart w-9 h-9 rounded-full bg-white/95 backdrop-blur-sm text-slate-600 hover:text-rose-500 hover:bg-white flex items-center justify-center shadow-sm transition">
                                                <i class="fa-regular fa-heart text-sm"></i>
                                            </button>
                                        </div>

                                        <!-- Bottom subtle gradient overlay -->
                                        <div class="absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-black/40 to-transparent pointer-events-none"></div>
                                    </div>

                                    <!-- Card Content -->
                                    <div class="p-6 2xl:p-7 flex-1 flex flex-col justify-between">
                                        <div>
                                            <!-- Title -->
                                            <h3 class="font-bold text-slate-900 text-lg 2xl:text-xl mb-1.5 group-hover:text-emerald-700 transition line-clamp-1">
                                                <a href="<?= $propUrl ?>">
                                                    <?= htmlspecialchars($prop['title']) ?>
                                                </a>
                                            </h3>

                                            <!-- Location -->
                                            <p class="text-xs 2xl:text-sm text-slate-500 flex items-center gap-1.5 mb-3 font-medium">
                                                <i class="fa-solid fa-location-dot text-emerald-600"></i>
                                                <span class="truncate"><?= $cityLabel ?><?= $addressLabel ? ', ' . $addressLabel : '' ?></span>
                                            </p>

                                            <!-- Price -->
                                            <div class="mb-3.5">
                                                <span class="text-xl 2xl:text-2xl font-extrabold text-emerald-700 tracking-tight">
                                                    <?= $formattedPrice ?> MAD
                                                </span>
                                                <span class="text-xs 2xl:text-sm text-slate-400 font-medium ml-1">
                                                    / <?= strtolower($rentTypeLabel) ?>
                                                </span>
                                            </div>

                                            <!-- Key Specs -->
                                            <div class="flex items-center justify-between text-xs 2xl:text-sm text-slate-600 py-3 border-t border-slate-100 mb-4">
                                                <span class="flex items-center gap-1.5 font-medium">
                                                    <i class="fa-solid fa-house-chimney text-slate-400"></i>
                                                    <?= $typeLabel ?>
                                                </span>
                                                <span class="flex items-center gap-1.5 font-medium">
                                                    <i class="fa-solid fa-expand text-slate-400"></i>
                                                    <?= (int)$prop['rooms'] ?> Rooms
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Full-width View Details CTA Action Button (matches mockup) -->
                                        <div>
                                            <a href="<?= $propUrl ?>" 
                                               class="w-full bg-[#0f382c] hover:bg-[#16533f] text-white text-xs 2xl:text-sm font-bold py-2.5 2xl:py-3 px-4 rounded-xl transition duration-200 flex items-center justify-center gap-2 shadow-sm hover:shadow">
                                                <i class="fa-regular fa-eye text-sm"></i>
                                                <span>View Details</span>
                                            </a>
                                        </div>

                                    </div>

                                </article>
                            <?php endforeach; ?>
                        </div>

                    <!-- 6. Pagination Navigation (Clean minimal matching mockup) -->
                    <div id="resultsPagination" class="<?= ($view_mode === 'map') ? 'hidden' : '' ?>">
                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-12 flex justify-center items-center gap-2" aria-label="Search results pagination">
                            
                            <!-- Previous Page -->
                            <?php if ($page > 1): ?>
                                <a href="?<?= buildSearchQuery(['page' => $page - 1]) ?>" 
                                   title="Previous Page"
                                   class="w-10 h-10 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-semibold text-sm transition shadow-sm flex items-center justify-center">
                                    <i class="fa-solid fa-chevron-left text-xs"></i>
                                </a>
                            <?php endif; ?>

                            <!-- Numbered Pages -->
                            <div class="flex items-center gap-2">
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <?php if ($p === $page): ?>
                                        <span class="w-10 h-10 rounded-xl bg-[#0f382c] text-white font-bold text-sm flex items-center justify-center shadow-sm">
                                            <?= $p ?>
                                        </span>
                                    <?php elseif ($p == 1 || $p == $totalPages || ($p >= $page - 2 && $p <= $page + 2)): ?>
                                        <a href="?<?= buildSearchQuery(['page' => $p]) ?>" 
                                           class="w-10 h-10 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-semibold text-sm flex items-center justify-center transition shadow-sm">
                                            <?= $p ?>
                                        </a>
                                    <?php elseif ($p == $page - 3 || $p == $page + 3): ?>
                                        <span class="w-6 text-center text-slate-400">...</span>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>

                            <!-- Next Page -->
                            <?php if ($page < $totalPages): ?>
                                <a href="?<?= buildSearchQuery(['page' => $page + 1]) ?>" 
                                   title="Next Page"
                                   class="w-10 h-10 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-semibold text-sm transition shadow-sm flex items-center justify-center">
                                    <i class="fa-solid fa-chevron-right text-xs"></i>
                                </a>
                            <?php endif; ?>

                        </nav>
                    <?php endif; ?>
                    </div>

                <?php endif; ?>

            </section>

        </div>

    </main>

    <!-- 7. Reused Rentora Public Footer -->
    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <!-- =====================================================================
         Rentora Discovery — Modal (Phase 1: UI Structure Only)
         ===================================================================== -->
    <div id="discoverModal" 
         class="fixed inset-0 z-[60] hidden"
         role="dialog" 
         aria-modal="true" 
         aria-labelledby="discoverModalTitle">
        
        <!-- Backdrop -->
        <div id="discoverBackdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        
        <!-- Modal Panel -->
        <div class="relative z-10 flex items-center justify-center min-h-screen p-4 sm:p-6">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md sm:max-w-lg overflow-hidden border border-slate-200/80 max-h-[90vh] overflow-y-auto">
                
                <!-- Header -->
                <div class="flex items-center justify-between px-5 sm:px-6 py-4 border-b border-slate-100 sticky top-0 bg-white z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-compass"></i>
                        </div>
                        <h3 id="discoverModalTitle" class="text-lg font-bold text-slate-900 tracking-tight">Discover Properties</h3>
                    </div>
                    <button type="button" 
                            id="discoverCloseBtn"
                            class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition"
                            aria-label="Close discovery modal">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
                
                <!-- Property Image Area -->
                <div id="discoverImageWrap" class="relative h-52 sm:h-60 bg-slate-100 overflow-hidden">
                    <img id="discoverImg" 
                         src="../assets/images/landing/hero-facade.jpg" 
                         alt="Property preview" 
                         class="w-full h-full object-cover">
                    
                    <!-- Progress Badge -->
                    <div class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-900/75 backdrop-blur-sm text-white shadow-sm">
                        <i class="fa-solid fa-layer-group text-[10px]"></i>
                        <span id="discoverProgress">0 of 0 discovered</span>
                    </div>
                    
                    <!-- Type Badge -->
                    <div class="absolute top-3 right-3">
                        <span id="discoverTypeBadge" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/95 backdrop-blur-sm text-slate-800 shadow-sm">
                            Property
                        </span>
                    </div>

                    <!-- Action Buttons: Save & Share -->
                    <div class="absolute bottom-3 right-3 flex items-center gap-1.5 z-10">
                        <button type="button" 
                                id="discoverShareBtn"
                                aria-label="Share property"
                                class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white/95 backdrop-blur-sm text-slate-600 hover:text-emerald-600 hover:bg-white flex items-center justify-center shadow-sm transition"
                                title="Share property">
                            <i class="fa-solid fa-share-nodes text-xs"></i>
                        </button>
                        <button type="button" 
                                id="discoverSaveBtn"
                                aria-label="Save property" 
                                class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white/95 backdrop-blur-sm text-slate-600 hover:text-emerald-600 hover:bg-white flex items-center justify-center shadow-sm transition"
                                title="Save property">
                            <i id="discoverSaveIcon" class="fa-regular fa-bookmark text-xs"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Property Details -->
                <div id="discoverCardBody" class="px-5 sm:px-6 pt-5 pb-4">
                    <!-- Title -->
                    <h4 id="discoverPropTitle" class="font-bold text-slate-900 text-lg mb-1.5 line-clamp-2">
                        Property Title
                    </h4>
                    
                    <!-- Location -->
                    <p class="text-xs sm:text-sm text-slate-500 flex items-center gap-1.5 mb-3 font-medium">
                        <i class="fa-solid fa-location-dot text-emerald-600"></i>
                        <span id="discoverLocation">City, Address</span>
                    </p>
                    
                    <!-- Price -->
                    <div class="flex items-baseline gap-1.5 mb-4">
                        <span id="discoverPrice" class="text-xl font-extrabold text-emerald-700 tracking-tight">0 MAD</span>
                        <span id="discoverRentPeriod" class="text-xs text-slate-400 font-medium">/ monthly</span>
                    </div>
                    
                    <!-- Specs Row -->
                    <div id="discoverSpecs" class="flex items-center gap-5 text-xs text-slate-500 pb-4 mb-4 border-b border-slate-100">
                        <span class="flex items-center gap-1.5">
                            <i class="fa-solid fa-house-chimney text-slate-400"></i>
                            <span id="discoverType">Type</span>
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i class="fa-solid fa-bed text-slate-400"></i>
                            <span id="discoverRooms">0</span> Rooms
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i class="fa-solid fa-bath text-slate-400"></i>
                            <span id="discoverBaths">0</span> Baths
                        </span>
                    </div>
                    
                    <!-- View Details Button -->
                    <a id="discoverViewDetails" 
                       href="#" 
                       class="w-full bg-[#0f382c] hover:bg-[#16533f] text-white text-sm font-bold py-2.5 rounded-xl transition duration-200 flex items-center justify-center gap-2 shadow-sm hover:shadow mb-4">
                        <i class="fa-regular fa-eye text-sm"></i>
                        <span>View Details</span>
                    </a>
                    
                    <!-- Action Buttons: Skip / Like / Surprise Me -->
                    <div class="flex items-center gap-2.5">
                        <button type="button" 
                                id="discoverSkipBtn" 
                                class="flex-1 inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition shadow-sm">
                            <i class="fa-solid fa-forward-step text-xs text-slate-500"></i>
                            <span>Skip</span>
                        </button>
                        <button type="button" 
                                id="discoverLikeBtn" 
                                class="flex-1 inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-sm font-semibold transition shadow-sm">
                            <i class="fa-solid fa-heart text-xs"></i>
                            <span>Like</span>
                        </button>
                        <button type="button" 
                                id="discoverSurpriseBtn" 
                                class="flex-1 inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-700 text-sm font-semibold transition shadow-sm">
                            <i class="fa-solid fa-shuffle text-xs"></i>
                            <span>Surprise</span>
                        </button>
                    </div>
                </div>

                <!-- Discovery Complete State (Hidden by default) -->
                <div id="discoverCompleteState" class="hidden px-5 sm:px-6 py-8 text-center border-b border-slate-100">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3.5 text-2xl shadow-sm">
                        <i class="fa-solid fa-flag-checkered"></i>
                    </div>
                    <h4 class="text-lg font-bold text-slate-900 mb-1.5">Discovery Complete!</h4>
                    <p class="text-slate-500 text-xs sm:text-sm max-w-xs mx-auto mb-3">
                        You have explored all available properties on this page.
                    </p>
                    <div id="discoverCompleteLikedSummary" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        <i class="fa-solid fa-heart text-rose-500"></i>
                        <span id="discoverCompleteLikedText">0 properties liked</span>
                    </div>
                </div>
                
                <!-- Liked Properties Section -->
                <div id="discoverLikedSection" class="border-t border-slate-100 px-5 sm:px-6 py-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-sm font-bold text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-heart text-rose-500 text-xs"></i>
                            Liked Properties
                            <span id="discoverLikedCount" class="text-xs font-normal text-slate-400">(0)</span>
                        </h4>
                    </div>
                    <ul id="discoverLikedList" class="space-y-2 text-sm text-slate-600 max-h-40 overflow-y-auto">
                        <!-- Liked property items will be populated dynamically in Phase 2 -->
                    </ul>
                    <p id="discoverLikedEmpty" class="text-xs text-slate-400 italic">No liked properties yet. Tap Like to save properties you love.</p>
                </div>
                
                <!-- Restart Discovery -->
                <div class="px-5 sm:px-6 pb-5 pt-1">
                    <button type="button" 
                            id="discoverRestartBtn" 
                            class="w-full border border-slate-300 hover:border-slate-400 bg-white hover:bg-slate-50 text-slate-700 font-semibold py-2 rounded-xl transition text-sm flex items-center justify-center gap-2 shadow-sm">
                        <i class="fa-solid fa-rotate-left text-xs text-slate-500"></i>
                        <span>Restart Discovery</span>
                    </button>
                </div>
                
            </div>
        </div>
    </div>

    <!-- Client-side Interactive Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Mobile Filter Drawer Open/Close Logic
            const toggleBtn = document.getElementById('mobileFilterToggleBtn');
            const closeBtn = document.getElementById('closeFilterDrawerBtn');
            const sidebar = document.getElementById('filtersSidebar');
            const overlay = document.getElementById('filterDrawerOverlay');
            
            function openDrawer() {
                if (sidebar) sidebar.classList.remove('translate-x-full');
                if (overlay) overlay.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }

            function closeDrawer() {
                if (sidebar) sidebar.classList.add('translate-x-full');
                if (overlay) overlay.classList.add('hidden');
                document.body.style.overflow = '';
            }

            if (toggleBtn) toggleBtn.addEventListener('click', openDrawer);
            if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
            if (overlay) overlay.addEventListener('click', closeDrawer);

            window.addEventListener('resize', function() {
                if (window.innerWidth >= 1024) {
                    closeDrawer();
                }
            });

            // 2. Dual Range Slider Synchronization
            const sliderMin = document.getElementById('sliderMinInput');
            const sliderMax = document.getElementById('sliderMaxInput');
            const inputMin = document.getElementById('side_min_price');
            const inputMax = document.getElementById('side_max_price');
            const rangeProgress = document.getElementById('rangeProgress');
            const rangeDisplay = document.getElementById('priceRangeDisplay');

            const minBound = <?= (int)$sliderMinBound ?>;
            const maxBound = <?= (int)$sliderMaxBound ?>;

            function updateSliderProgress() {
                if (!sliderMin || !sliderMax || !rangeProgress) return;
                
                let minVal = parseInt(sliderMin.value);
                let maxVal = parseInt(sliderMax.value);

                if (minVal > maxVal) {
                    const temp = minVal;
                    sliderMin.value = maxVal;
                    sliderMax.value = temp;
                    minVal = parseInt(sliderMin.value);
                    maxVal = parseInt(sliderMax.value);
                }

                const leftPercent = ((minVal - minBound) / (maxBound - minBound)) * 100;
                const rightPercent = 100 - (((maxVal - minBound) / (maxBound - minBound)) * 100);

                rangeProgress.style.left = leftPercent + '%';
                rangeProgress.style.right = rightPercent + '%';

                if (rangeDisplay) {
                    rangeDisplay.textContent = minVal.toLocaleString() + ' - ' + maxVal.toLocaleString() + ' MAD';
                }
            }

            if (sliderMin && sliderMax) {
                sliderMin.addEventListener('input', function() {
                    let minVal = parseInt(sliderMin.value);
                    let maxVal = parseInt(sliderMax.value);
                    if (minVal > maxVal - 250) {
                        sliderMin.value = maxVal - 250;
                    }
                    if (inputMin) inputMin.value = sliderMin.value;
                    updateSliderProgress();
                });

                sliderMax.addEventListener('input', function() {
                    let minVal = parseInt(sliderMin.value);
                    let maxVal = parseInt(sliderMax.value);
                    if (maxVal < minVal + 250) {
                        sliderMax.value = minVal + 250;
                    }
                    if (inputMax) inputMax.value = sliderMax.value;
                    updateSliderProgress();
                });

                if (inputMin) {
                    inputMin.addEventListener('input', function() {
                        const val = parseInt(inputMin.value) || minBound;
                        sliderMin.value = Math.max(minBound, Math.min(val, parseInt(sliderMax.value)));
                        updateSliderProgress();
                    });
                }

                if (inputMax) {
                    inputMax.addEventListener('input', function() {
                        const val = parseInt(inputMax.value) || maxBound;
                        sliderMax.value = Math.min(maxBound, Math.max(val, parseInt(sliderMin.value)));
                        updateSliderProgress();
                    });
                }

                updateSliderProgress();
            }

            // 3. Load Wishlist from localStorage
            try {
                const savedFavs = JSON.parse(localStorage.getItem('rentora_favorites') || '[]');
                document.querySelectorAll('.btn-heart').forEach(btn => {
                    const propId = btn.getAttribute('data-id');
                    if (propId && savedFavs.includes(parseInt(propId))) {
                        btn.classList.add('active');
                    }
                });
            } catch (e) {}

            // ---- Discovery Modal Interaction (Phase 2A, 2B & 2C) ----
            const discoveryItems = <?= json_encode(array_values($discoveryData ?? []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

            // In-memory Discovery State
            let currentIndex = -1;
            let visitedIds = [];
            let likedProperties = [];

            // UI Elements
            const discoverBtn = document.getElementById('discoverPropertiesBtn');
            const discoverModal = document.getElementById('discoverModal');
            const discoverCloseBtn = document.getElementById('discoverCloseBtn');
            const discoverBackdrop = document.getElementById('discoverBackdrop');
            const discoverPanel = discoverModal ? discoverModal.querySelector('div > div') : null;

            const discoverImageWrap = document.getElementById('discoverImageWrap');
            const discoverCardBody = document.getElementById('discoverCardBody');
            const discoverCompleteState = document.getElementById('discoverCompleteState');
            const discoverCompleteLikedText = document.getElementById('discoverCompleteLikedText');

            const discoverSkipBtn = document.getElementById('discoverSkipBtn');
            const discoverLikeBtn = document.getElementById('discoverLikeBtn');
            const discoverSurpriseBtn = document.getElementById('discoverSurpriseBtn');
            const discoverRestartBtn = document.getElementById('discoverRestartBtn');
            const discoverSaveBtn = document.getElementById('discoverSaveBtn');
            const discoverSaveIcon = document.getElementById('discoverSaveIcon');
            const discoverShareBtn = document.getElementById('discoverShareBtn');

            function getNextUnvisitedIndex(fromIndex) {
                if (!discoveryItems || discoveryItems.length === 0) return -1;
                // Forward search
                for (let i = fromIndex + 1; i < discoveryItems.length; i++) {
                    if (!visitedIds.includes(discoveryItems[i].id_property)) {
                        return i;
                    }
                }
                // Wrap around search
                for (let i = 0; i <= fromIndex; i++) {
                    if (!visitedIds.includes(discoveryItems[i].id_property)) {
                        return i;
                    }
                }
                return -1;
            }

            function getRandomUnvisitedIndex() {
                if (!discoveryItems || discoveryItems.length === 0) return -1;
                const unvisitedIndices = [];
                for (let i = 0; i < discoveryItems.length; i++) {
                    const id = discoveryItems[i].id_property;
                    if (!visitedIds.includes(id) && i !== currentIndex) {
                        unvisitedIndices.push(i);
                    }
                }
                if (unvisitedIndices.length === 0) return -1;
                const randomIndex = Math.floor(Math.random() * unvisitedIndices.length);
                return unvisitedIndices[randomIndex];
            }

            function showCompleteState() {
                if (discoverImageWrap) discoverImageWrap.classList.add('hidden');
                if (discoverCardBody) discoverCardBody.classList.add('hidden');
                if (discoverCompleteState) discoverCompleteState.classList.remove('hidden');

                const progressEl = document.getElementById('discoverProgress');
                if (progressEl) {
                    progressEl.textContent = `${visitedIds.length} of ${discoveryItems.length} discovered`;
                }

                if (discoverCompleteLikedText) {
                    const count = likedProperties.length;
                    discoverCompleteLikedText.textContent = `${count} ${count === 1 ? 'property' : 'properties'} liked`;
                }
            }

            function showCardState() {
                if (discoverCompleteState) discoverCompleteState.classList.add('hidden');
                if (discoverImageWrap) discoverImageWrap.classList.remove('hidden');
                if (discoverCardBody) discoverCardBody.classList.remove('hidden');
            }

            function renderDiscoveryProperty(prop) {
                showCardState();

                const fallbackImg = '../assets/images/landing/hero-facade.jpg';
                const progressEl = document.getElementById('discoverProgress');
                const imgEl = document.getElementById('discoverImg');
                const typeBadgeEl = document.getElementById('discoverTypeBadge');
                const titleEl = document.getElementById('discoverPropTitle');
                const locEl = document.getElementById('discoverLocation');
                const priceEl = document.getElementById('discoverPrice');
                const rentEl = document.getElementById('discoverRentPeriod');
                const typeEl = document.getElementById('discoverType');
                const roomsEl = document.getElementById('discoverRooms');
                const bathsEl = document.getElementById('discoverBaths');
                const viewDetailsEl = document.getElementById('discoverViewDetails');

                if (!prop) {
                    if (progressEl) progressEl.textContent = '0 of 0 discovered';
                    if (titleEl) titleEl.textContent = 'No properties available';
                    if (locEl) locEl.textContent = 'No location';
                    if (priceEl) priceEl.textContent = '0 MAD';
                    if (imgEl) {
                        imgEl.src = fallbackImg;
                        imgEl.alt = 'No property preview';
                    }
                    if (viewDetailsEl) viewDetailsEl.href = '#';
                    updateSaveButtonState(null);
                    return;
                }

                // Progress based on unique visited count
                if (progressEl) {
                    const count = Math.min(visitedIds.length, discoveryItems.length);
                    progressEl.textContent = `${count} of ${discoveryItems.length} discovered`;
                }

                if (imgEl) {
                    imgEl.src = prop.resolved_image || fallbackImg;
                    imgEl.alt = prop.title || 'Property preview';
                    imgEl.onerror = function() {
                        this.onerror = null;
                        this.src = fallbackImg;
                    };
                }

                if (typeBadgeEl) {
                    typeBadgeEl.textContent = prop.type || 'Property';
                }

                if (titleEl) {
                    titleEl.textContent = prop.title || 'Untitled Property';
                }

                if (locEl) {
                    const parts = [];
                    if (prop.city_name) parts.push(prop.city_name);
                    if (prop.address) parts.push(prop.address);
                    locEl.textContent = parts.length > 0 ? parts.join(', ') : 'Location not specified';
                }

                if (priceEl) {
                    const numPrice = parseFloat(prop.price);
                    priceEl.textContent = !isNaN(numPrice) ? numPrice.toLocaleString('en-US') + ' MAD' : 'Price on request';
                }

                if (rentEl) {
                    const period = (prop.rent_type || 'monthly').toLowerCase();
                    rentEl.textContent = `/ ${period}`;
                }

                if (typeEl) {
                    typeEl.textContent = prop.type || 'Property';
                }

                if (roomsEl) {
                    roomsEl.textContent = (prop.rooms !== null && prop.rooms !== undefined) ? prop.rooms : '0';
                }

                if (bathsEl) {
                    bathsEl.textContent = (prop.bathrooms !== null && prop.bathrooms !== undefined) ? prop.bathrooms : '0';
                }

                if (viewDetailsEl) {
                    viewDetailsEl.href = '../detailsProperty.php?id=' + encodeURIComponent(prop.id_property);
                }

                updateSaveButtonState(prop.id_property);
            }

            function updateLikedListUI() {
                const countEl = document.getElementById('discoverLikedCount');
                const listEl = document.getElementById('discoverLikedList');
                const emptyEl = document.getElementById('discoverLikedEmpty');

                if (countEl) {
                    countEl.textContent = `(${likedProperties.length})`;
                }

                if (!listEl) return;
                listEl.innerHTML = '';

                if (likedProperties.length === 0) {
                    if (emptyEl) emptyEl.classList.remove('hidden');
                } else {
                    if (emptyEl) emptyEl.classList.add('hidden');
                    likedProperties.forEach(prop => {
                        const li = document.createElement('li');
                        li.className = 'flex items-center justify-between p-2 rounded-xl bg-slate-50 border border-slate-100 gap-3';

                        const leftDiv = document.createElement('div');
                        leftDiv.className = 'flex items-center gap-2.5 min-w-0';

                        const thumb = document.createElement('img');
                        thumb.src = prop.resolved_image || '../assets/images/landing/hero-facade.jpg';
                        thumb.alt = prop.title || 'Property';
                        thumb.className = 'w-10 h-10 rounded-lg object-cover flex-shrink-0';
                        thumb.onerror = function() {
                            this.onerror = null;
                            this.src = '../assets/images/landing/hero-facade.jpg';
                        };

                        const infoDiv = document.createElement('div');
                        infoDiv.className = 'min-w-0';

                        const titleP = document.createElement('p');
                        titleP.className = 'font-semibold text-xs text-slate-800 truncate';
                        titleP.textContent = prop.title || 'Untitled Property';

                        const priceP = document.createElement('p');
                        priceP.className = 'text-[11px] text-emerald-700 font-bold';
                        const num = parseFloat(prop.price);
                        priceP.textContent = !isNaN(num) ? num.toLocaleString('en-US') + ' MAD' : '';

                        infoDiv.appendChild(titleP);
                        infoDiv.appendChild(priceP);
                        leftDiv.appendChild(thumb);
                        leftDiv.appendChild(infoDiv);

                        const viewLink = document.createElement('a');
                        viewLink.href = '../detailsProperty.php?id=' + encodeURIComponent(prop.id_property);
                        viewLink.className = 'text-xs text-emerald-700 hover:text-emerald-900 font-bold px-2 py-1 rounded-lg hover:bg-emerald-50 transition flex-shrink-0';
                        viewLink.textContent = 'View';

                        li.appendChild(leftDiv);
                        li.appendChild(viewLink);
                        listEl.appendChild(li);
                    });
                }
            }

            function advanceToNextProperty() {
                const nextIndex = getNextUnvisitedIndex(currentIndex);
                if (nextIndex === -1) {
                    showCompleteState();
                } else {
                    currentIndex = nextIndex;
                    const nextProp = discoveryItems[currentIndex];
                    if (nextProp && !visitedIds.includes(nextProp.id_property)) {
                        visitedIds.push(nextProp.id_property);
                    }
                    renderDiscoveryProperty(nextProp);
                }
            }

            function handleSkip() {
                if (!discoveryItems || discoveryItems.length === 0) return;
                if (discoverCompleteState && !discoverCompleteState.classList.contains('hidden')) return;

                const currentProp = discoveryItems[currentIndex];
                if (currentProp && !visitedIds.includes(currentProp.id_property)) {
                    visitedIds.push(currentProp.id_property);
                }
                advanceToNextProperty();
            }

            function handleLike() {
                if (!discoveryItems || discoveryItems.length === 0) return;
                if (discoverCompleteState && !discoverCompleteState.classList.contains('hidden')) return;

                const currentProp = discoveryItems[currentIndex];
                if (currentProp) {
                    if (!visitedIds.includes(currentProp.id_property)) {
                        visitedIds.push(currentProp.id_property);
                    }
                    const alreadyLiked = likedProperties.some(p => p.id_property === currentProp.id_property);
                    if (!alreadyLiked) {
                        likedProperties.push(currentProp);
                        updateLikedListUI();
                        if (typeof showToast === 'function') {
                            showToast('Added to Liked Properties!');
                        }
                    }
                }
                advanceToNextProperty();
            }

            function handleSurprise() {
                if (!discoveryItems || discoveryItems.length === 0) return;
                if (discoverCompleteState && !discoverCompleteState.classList.contains('hidden')) return;

                // 1. Mark current property as visited
                const currentProp = discoveryItems[currentIndex];
                if (currentProp && !visitedIds.includes(currentProp.id_property)) {
                    visitedIds.push(currentProp.id_property);
                }

                // 2. Select random unvisited property (excluding current and previously visited)
                const nextIndex = getRandomUnvisitedIndex();

                if (nextIndex === -1) {
                    showCompleteState();
                } else {
                    currentIndex = nextIndex;
                    const nextProp = discoveryItems[currentIndex];
                    if (nextProp && !visitedIds.includes(nextProp.id_property)) {
                        visitedIds.push(nextProp.id_property);
                    }
                    renderDiscoveryProperty(nextProp);
                    if (typeof showToast === 'function') {
                        showToast('Surprise pick!');
                    }
                }
            }

            function restartDiscovery() {
                if (!discoveryItems || discoveryItems.length === 0) return;
                visitedIds = [];
                currentIndex = 0;
                const firstProp = discoveryItems[0];
                if (firstProp) {
                    visitedIds.push(firstProp.id_property);
                    renderDiscoveryProperty(firstProp);
                }
            }

            function updateSaveButtonState(propId) {
                if (!discoverSaveBtn || !discoverSaveIcon) return;
                if (!propId) {
                    discoverSaveBtn.classList.remove('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
                    discoverSaveBtn.classList.add('bg-white/95', 'text-slate-600');
                    discoverSaveIcon.className = 'fa-regular fa-bookmark text-xs text-slate-600';
                    discoverSaveBtn.setAttribute('title', 'Save property');
                    discoverSaveBtn.setAttribute('aria-label', 'Save property');
                    return;
                }

                let isSaved = false;
                try {
                    const savedFavs = JSON.parse(localStorage.getItem('rentora_favorites') || '[]');
                    isSaved = savedFavs.includes(parseInt(propId));
                } catch (e) {}

                if (isSaved) {
                    discoverSaveBtn.classList.add('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
                    discoverSaveBtn.classList.remove('bg-white/95', 'text-slate-600');
                    discoverSaveIcon.className = 'fa-solid fa-bookmark text-xs text-emerald-600';
                    discoverSaveBtn.setAttribute('title', 'Remove from Saved');
                    discoverSaveBtn.setAttribute('aria-label', 'Remove from Saved');
                } else {
                    discoverSaveBtn.classList.remove('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
                    discoverSaveBtn.classList.add('bg-white/95', 'text-slate-600');
                    discoverSaveIcon.className = 'fa-regular fa-bookmark text-xs text-slate-600';
                    discoverSaveBtn.setAttribute('title', 'Save property');
                    discoverSaveBtn.setAttribute('aria-label', 'Save property');
                }
            }

            function handleDiscoverySave() {
                if (!discoveryItems || discoveryItems.length === 0) return;
                const currentProp = discoveryItems[currentIndex];
                if (!currentProp) return;

                const propId = parseInt(currentProp.id_property);
                try {
                    let savedFavs = JSON.parse(localStorage.getItem('rentora_favorites') || '[]');
                    if (savedFavs.includes(propId)) {
                        savedFavs = savedFavs.filter(id => id !== propId);
                        if (typeof showToast === 'function') {
                            showToast('Removed from saved properties');
                        }
                    } else {
                        savedFavs.push(propId);
                        if (typeof showToast === 'function') {
                            showToast('Property saved!');
                        }
                    }
                    localStorage.setItem('rentora_favorites', JSON.stringify(savedFavs));
                    updateSaveButtonState(propId);

                    // Sync with any property cards rendered on page
                    document.querySelectorAll(`.btn-heart[data-id="${propId}"]`).forEach(btn => {
                        if (savedFavs.includes(propId)) {
                            btn.classList.add('active');
                        } else {
                            btn.classList.remove('active');
                        }
                    });
                } catch (e) {}
            }

            function handleDiscoveryShare() {
                if (!discoveryItems || discoveryItems.length === 0) return;
                const currentProp = discoveryItems[currentIndex];
                if (!currentProp) return;

                const title = currentProp.title || 'Property';
                const relativeUrl = '../detailsProperty.php?id=' + encodeURIComponent(currentProp.id_property);
                if (typeof shareProperty === 'function') {
                    shareProperty(title, relativeUrl);
                }
            }

            function openDiscover() {
                if (!discoverModal) return;
                if (discoveryItems && discoveryItems.length > 0) {
                    if (currentIndex === -1) {
                        currentIndex = 0;
                        visitedIds = [discoveryItems[0].id_property];
                        renderDiscoveryProperty(discoveryItems[0]);
                    } else if (discoverCompleteState && !discoverCompleteState.classList.contains('hidden')) {
                        showCompleteState();
                    } else {
                        renderDiscoveryProperty(discoveryItems[currentIndex]);
                    }
                } else {
                    renderDiscoveryProperty(null);
                }
                updateLikedListUI();
                discoverModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                discoverModal.setAttribute('aria-hidden', 'false');
                if (discoverBtn) discoverBtn.setAttribute('aria-expanded', 'true');
            }

            function closeDiscover() {
                if (!discoverModal) return;
                discoverModal.classList.add('hidden');
                document.body.style.overflow = '';
                discoverModal.setAttribute('aria-hidden', 'true');
                if (discoverBtn) discoverBtn.setAttribute('aria-expanded', 'false');
            }

            // ---- View Mode Switcher (Grid / List / Map) & Interactive Map ----
            let propertyMap = null;
            let propertyMarkersGroup = null;
            const mapProperties = <?= json_encode(array_values($mapData ?? []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            let currentViewMode = <?= json_encode($view_mode); ?>;

            function switchViewMode(mode) {
                const validModes = ['grid', 'list', 'map'];
                if (!validModes.includes(mode)) mode = 'grid';
                currentViewMode = mode;

                // 1. Toggle Containers
                const gridContainer = document.getElementById('viewContainerGrid');
                const listContainer = document.getElementById('viewContainerList');
                const mapContainer = document.getElementById('viewContainerMap');
                const pagination = document.getElementById('resultsPagination');

                if (gridContainer) gridContainer.classList.toggle('hidden', mode !== 'grid');
                if (listContainer) listContainer.classList.toggle('hidden', mode !== 'list');
                if (mapContainer) mapContainer.classList.toggle('hidden', mode !== 'map');
                if (pagination) pagination.classList.toggle('hidden', mode === 'map');

                // 2. Toggle Button States
                document.querySelectorAll('.view-mode-btn').forEach(btn => {
                    const btnView = btn.getAttribute('data-view');
                    if (btnView === mode) {
                        btn.className = 'view-mode-btn inline-flex items-center justify-center w-8 h-8 rounded-lg text-sm transition bg-white text-emerald-700 shadow-sm font-bold';
                    } else {
                        btn.className = 'view-mode-btn inline-flex items-center justify-center w-8 h-8 rounded-lg text-sm transition text-slate-500 hover:text-slate-800';
                    }
                });

                // 3. Update hidden form inputs
                document.querySelectorAll('input[name="view"]').forEach(input => {
                    input.value = mode;
                });

                // 4. Update URL without reload
                try {
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('view', mode);
                    window.history.replaceState({ view: mode }, '', currentUrl.toString());
                } catch (e) {}

                // 5. If map mode, initialize or refresh map
                if (mode === 'map') {
                    setTimeout(() => {
                        initPropertyMap();
                        if (propertyMap) {
                            propertyMap.invalidateSize();
                            fitMapBounds();
                        }
                    }, 60);
                }
            }

            function initPropertyMap() {
                if (propertyMap) {
                    propertyMap.invalidateSize();
                    return;
                }
                const mapElement = document.getElementById('rentoraPropertyMap');
                if (!mapElement || typeof L === 'undefined') return;

                const defaultCenter = [35.7705, -5.8344];
                propertyMap = L.map('rentoraPropertyMap', {
                    center: defaultCenter,
                    zoom: 13,
                    scrollWheelZoom: false,
                    zoomControl: false // Using custom Google Maps-styled zoom controls
                });

                // Create dedicated labels pane so street & place names render above satellite imagery
                // but below overlays (accuracy circles: z-400) and markers (property pins: z-600)
                propertyMap.createPane('labelsPane');
                const labelsPane = propertyMap.getPane('labelsPane');
                labelsPane.style.zIndex = 450;
                labelsPane.style.pointerEvents = 'none'; // Critical: ensures markers & map clicks are never blocked

                // Standard OpenStreetMap Tile Layer (complete with streets, neighborhoods, places, POIs)
                const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors'
                });

                // Esri World Imagery Satellite Tile Layer (Real aerial/satellite imagery)
                const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
                });

                // Hybrid Reference Overlays for Satellite Mode:
                // 1) Street names, highways, roads & road labels
                const esriTransportationLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', {
                    pane: 'labelsPane',
                    maxNativeZoom: 15,
                    maxZoom: 19,
                    attribution: 'Roads &copy; Esri, DeLorme, HERE, TomTom'
                });

                // 2) City names, neighborhoods, places & landmarks
                const esriBoundariesLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                    pane: 'labelsPane',
                    maxNativeZoom: 15,
                    maxZoom: 19,
                    attribution: 'Places &copy; Esri'
                });

                // Default standard layer
                osmLayer.addTo(propertyMap);
                let currentMapLayer = 'standard';

                // --- 1. Zoom Controls ---
                const zoomInBtn = document.getElementById('mapZoomInBtn');
                const zoomOutBtn = document.getElementById('mapZoomOutBtn');
                if (zoomInBtn) {
                    zoomInBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        if (propertyMap) propertyMap.zoomIn();
                    });
                }
                if (zoomOutBtn) {
                    zoomOutBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        if (propertyMap) propertyMap.zoomOut();
                    });
                }

                // --- 2. Fullscreen Mode ---
                const fullscreenBtn = document.getElementById('mapFullscreenBtn');
                const fullscreenIcon = document.getElementById('mapFullscreenIcon');
                const mapWrapper = document.getElementById('rentoraMapWrapper');

                function toggleFullscreen() {
                    if (!mapWrapper) return;
                    const isFull = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
                    if (!isFull) {
                        if (mapWrapper.requestFullscreen) {
                            mapWrapper.requestFullscreen();
                        } else if (mapWrapper.webkitRequestFullscreen) {
                            mapWrapper.webkitRequestFullscreen();
                        } else if (mapWrapper.mozRequestFullScreen) {
                            mapWrapper.mozRequestFullScreen();
                        } else if (mapWrapper.msRequestFullscreen) {
                            mapWrapper.msRequestFullscreen();
                        }
                    } else {
                        if (document.exitFullscreen) {
                            document.exitFullscreen();
                        } else if (document.webkitExitFullscreen) {
                            document.webkitExitFullscreen();
                        } else if (document.mozCancelFullScreen) {
                            document.mozCancelFullScreen();
                        } else if (document.msExitFullscreen) {
                            document.msExitFullscreen();
                        }
                    }
                }

                if (fullscreenBtn) {
                    fullscreenBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        toggleFullscreen();
                    });
                }

                function onFullscreenChange() {
                    const isFull = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
                    if (fullscreenIcon) {
                        fullscreenIcon.className = isFull ? 'fa-solid fa-compress' : 'fa-solid fa-expand';
                    }
                    if (fullscreenBtn) {
                        fullscreenBtn.classList.toggle('active', isFull);
                        fullscreenBtn.title = isFull ? 'Exit Fullscreen' : 'Expand Fullscreen';
                    }
                    setTimeout(() => {
                        if (propertyMap) propertyMap.invalidateSize();
                    }, 180);
                }

                document.addEventListener('fullscreenchange', onFullscreenChange);
                document.addEventListener('webkitfullscreenchange', onFullscreenChange);
                document.addEventListener('mozfullscreenchange', onFullscreenChange);
                document.addEventListener('MSFullscreenChange', onFullscreenChange);

                // --- 3. My Location (Geolocation) ---
                let userLocationMarker = null;
                let userLocationAccuracyCircle = null;
                const locationBtn = document.getElementById('mapLocationBtn');

                if (locationBtn) {
                    locationBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        if (!navigator.geolocation) {
                            if (typeof showToast === 'function') {
                                showToast('Geolocation is not supported by your browser.');
                            } else {
                                alert('Geolocation is not supported by your browser.');
                            }
                            return;
                        }

                        locationBtn.classList.add('animate-pulse');
                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                locationBtn.classList.remove('animate-pulse');
                                locationBtn.classList.add('active');
                                const userLat = position.coords.latitude;
                                const userLng = position.coords.longitude;
                                const accuracy = position.coords.accuracy;

                                if (userLocationMarker) propertyMap.removeLayer(userLocationMarker);
                                if (userLocationAccuracyCircle) propertyMap.removeLayer(userLocationAccuracyCircle);

                                userLocationAccuracyCircle = L.circle([userLat, userLng], {
                                    radius: accuracy,
                                    color: '#2563eb',
                                    fillColor: '#60a5fa',
                                    fillOpacity: 0.15,
                                    weight: 1.5
                                }).addTo(propertyMap);

                                const userIcon = L.divIcon({
                                    html: '<div style="width:16px;height:16px;background:#2563eb;border:3px solid #ffffff;border-radius:50%;box-shadow:0 0 10px rgba(37,99,235,0.7);"></div>',
                                    className: 'rentora-user-location-pin',
                                    iconSize: [16, 16],
                                    iconAnchor: [8, 8]
                                });

                                userLocationMarker = L.marker([userLat, userLng], { icon: userIcon }).addTo(propertyMap);
                                userLocationMarker.bindPopup('<div class="p-2 font-bold text-xs text-slate-800">Your Current Location</div>');
                                propertyMap.setView([userLat, userLng], Math.max(propertyMap.getZoom(), 14), { animate: true });
                                if (typeof showToast === 'function') {
                                    showToast('Location centered successfully!');
                                }
                            },
                            (error) => {
                                locationBtn.classList.remove('animate-pulse');
                                locationBtn.classList.remove('active');
                                let errMsg = 'Unable to retrieve your location.';
                                if (error.code === error.PERMISSION_DENIED) {
                                    errMsg = 'Location permission denied by browser.';
                                } else if (error.code === error.POSITION_UNAVAILABLE) {
                                    errMsg = 'Location information is unavailable.';
                                } else if (error.code === error.TIMEOUT) {
                                    errMsg = 'Location request timed out. Please try again.';
                                }
                                if (typeof showToast === 'function') {
                                    showToast(errMsg);
                                } else {
                                    alert(errMsg);
                                }
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 30000
                            }
                        );
                    });
                }

                // --- 4. Satellite / Standard Layer Switcher ---
                const layerStandardBtn = document.getElementById('mapLayerStandardBtn');
                const layerSatelliteBtn = document.getElementById('mapLayerSatelliteBtn');

                function switchMapLayer(mode) {
                    if (!propertyMap || currentMapLayer === mode) return;
                    if (mode === 'satellite') {
                        // Switch to Satellite Hybrid: Remove standard layer, add satellite imagery + transparent label overlays
                        if (propertyMap.hasLayer(osmLayer)) propertyMap.removeLayer(osmLayer);
                        
                        if (!propertyMap.hasLayer(satelliteLayer)) satelliteLayer.addTo(propertyMap);
                        if (!propertyMap.hasLayer(esriTransportationLayer)) esriTransportationLayer.addTo(propertyMap);
                        if (!propertyMap.hasLayer(esriBoundariesLayer)) esriBoundariesLayer.addTo(propertyMap);

                        currentMapLayer = 'satellite';
                        if (layerStandardBtn) layerStandardBtn.classList.remove('active');
                        if (layerSatelliteBtn) layerSatelliteBtn.classList.add('active');
                    } else {
                        // Switch to Standard: Remove satellite imagery & hybrid label overlays, restore standard OSM
                        if (propertyMap.hasLayer(satelliteLayer)) propertyMap.removeLayer(satelliteLayer);
                        if (propertyMap.hasLayer(esriTransportationLayer)) propertyMap.removeLayer(esriTransportationLayer);
                        if (propertyMap.hasLayer(esriBoundariesLayer)) propertyMap.removeLayer(esriBoundariesLayer);

                        if (!propertyMap.hasLayer(osmLayer)) osmLayer.addTo(propertyMap);

                        currentMapLayer = 'standard';
                        if (layerStandardBtn) layerStandardBtn.classList.add('active');
                        if (layerSatelliteBtn) layerSatelliteBtn.classList.remove('active');
                    }
                }

                if (layerStandardBtn) {
                    layerStandardBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        switchMapLayer('standard');
                    });
                }
                if (layerSatelliteBtn) {
                    layerSatelliteBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        switchMapLayer('satellite');
                    });
                }

                propertyMarkersGroup = L.featureGroup().addTo(propertyMap);

                mapProperties.forEach(prop => {
                    if (!prop.latitude || !prop.longitude) return;

                    const pinHtml = `
                        <div class="rentora-map-pin">
                            <i class="fa-solid fa-house-chimney text-[9px]"></i>
                            <span>${prop.formatted_price}</span>
                        </div>
                    `;

                    const customIcon = L.divIcon({
                        html: pinHtml,
                        className: 'rentora-div-icon',
                        iconSize: [84, 26],
                        iconAnchor: [42, 13],
                        popupAnchor: [0, -14]
                    });

                    const popupHtml = `
                        <div class="w-64 max-w-xs overflow-hidden rounded-xl bg-white text-slate-800 font-sans">
                            <div class="relative h-32 w-full overflow-hidden bg-slate-100">
                                <img src="${prop.resolved_image}" alt="${prop.title}" class="w-full h-full object-cover">
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#0f382c] text-white shadow-sm">
                                    ${prop.type}
                                </span>
                                <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/95 text-slate-800 shadow-sm">
                                    ${prop.rent_type}
                                </span>
                            </div>
                            <div class="p-3">
                                <div class="text-xs font-extrabold text-emerald-700 mb-1">
                                    ${prop.formatted_price} <span class="text-[10px] font-normal text-slate-400">/ ${prop.rent_type.toLowerCase()}</span>
                                </div>
                                <h4 class="font-bold text-slate-900 text-sm mb-1 line-clamp-1">
                                    <a href="${prop.details_url}" class="hover:text-emerald-700 transition">${prop.title}</a>
                                </h4>
                                <p class="text-[11px] text-slate-500 flex items-center gap-1 mb-2.5 truncate">
                                    <i class="fa-solid fa-location-dot text-emerald-600"></i>
                                    <span>${prop.city_name}${prop.address ? ', ' + prop.address : ''}</span>
                                </p>
                                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                                    <span class="text-[11px] text-slate-500 font-medium">
                                        <i class="fa-solid fa-bed text-slate-400 mr-1"></i>${prop.rooms}
                                        <i class="fa-solid fa-bath text-slate-400 ml-2 mr-1"></i>${prop.bathrooms}
                                    </span>
                                    <a href="${prop.details_url}" class="inline-flex items-center gap-1 bg-[#0f382c] hover:bg-[#16533f] text-white text-[11px] font-bold px-2.5 py-1.5 rounded-lg transition">
                                        <span>Details</span>
                                        <i class="fa-solid fa-arrow-right text-[9px]"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    `;

                    const marker = L.marker([prop.latitude, prop.longitude], { icon: customIcon });
                    marker.bindPopup(popupHtml, { maxWidth: 280, minWidth: 240 });
                    propertyMarkersGroup.addLayer(marker);
                });

                if (mapProperties.length > 0) {
                    fitMapBounds();
                }

                const recenterBtn = document.getElementById('mapRecenterBtn');
                if (recenterBtn) {
                    recenterBtn.addEventListener('click', fitMapBounds);
                }
            }

            function fitMapBounds() {
                if (!propertyMap || !propertyMarkersGroup) return;
                const bounds = propertyMarkersGroup.getBounds();
                if (bounds.isValid()) {
                    propertyMap.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
                }
            }

            // Expose globally
            window.switchViewMode = switchViewMode;
            window.initPropertyMap = initPropertyMap;
            window.getPropertyMap = () => propertyMap;

            // View toggle button listeners
            document.querySelectorAll('.view-mode-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const view = this.getAttribute('data-view');
                    if (view) switchViewMode(view);
                });
            });

            // Initialize map if started in map view
            if (currentViewMode === 'map') {
                setTimeout(initPropertyMap, 100);
            }

            if (discoverBtn) discoverBtn.addEventListener('click', openDiscover);
            if (discoverCloseBtn) discoverCloseBtn.addEventListener('click', closeDiscover);
            if (discoverBackdrop) discoverBackdrop.addEventListener('click', closeDiscover);
            if (discoverSkipBtn) discoverSkipBtn.addEventListener('click', handleSkip);
            if (discoverLikeBtn) discoverLikeBtn.addEventListener('click', handleLike);
            if (discoverSurpriseBtn) discoverSurpriseBtn.addEventListener('click', handleSurprise);
            if (discoverRestartBtn) discoverRestartBtn.addEventListener('click', restartDiscovery);
            if (discoverSaveBtn) discoverSaveBtn.addEventListener('click', handleDiscoverySave);
            if (discoverShareBtn) discoverShareBtn.addEventListener('click', handleDiscoveryShare);

            // Prevent backdrop close when clicking inside the modal panel
            if (discoverPanel) {
                discoverPanel.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
            // Escape key handling
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && discoverModal && !discoverModal.classList.contains('hidden')) {
                    closeDiscover();
                }
            });
        });

        // Toast Helper
        function showToast(message) {
            const toast = document.getElementById('toastMessage');
            const toastText = document.getElementById('toastText');
            if (toast && toastText) {
                toastText.textContent = message;
                toast.classList.add('show');
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 2800);
            }
        }

        // Share Property Link
        function shareProperty(title, relativeUrl) {
            const fullUrl = window.location.origin + window.location.pathname.replace(/\/properties\/[^\/]*$/, '/') + relativeUrl.replace(/^\.\.\//, '');
            if (navigator.share) {
                navigator.share({
                    title: title + ' — Rentora',
                    url: fullUrl
                }).catch(() => {});
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(fullUrl).then(() => {
                    showToast('Property link copied to clipboard!');
                }).catch(() => {
                    showToast('Link: ' + fullUrl);
                });
            } else {
                showToast('Link: ' + fullUrl);
            }
        }

        // Favorite Toggle Interaction
        function toggleFavorite(btn, propId) {
            btn.classList.toggle('active');
            try {
                let savedFavs = JSON.parse(localStorage.getItem('rentora_favorites') || '[]');
                if (btn.classList.contains('active')) {
                    if (!savedFavs.includes(propId)) savedFavs.push(propId);
                    showToast('Saved to your favorites!');
                } else {
                    savedFavs = savedFavs.filter(id => id !== propId);
                    showToast('Removed from favorites');
                }
                localStorage.setItem('rentora_favorites', JSON.stringify(savedFavs));
            } catch (e) {}
        }
    </script>

</body>
</html>
