<?php
require_once 'config.php';

// Search filters from query parameters
$location  = trim($_GET['location'] ?? '');
$type      = trim($_GET['type'] ?? '');
$price     = trim($_GET['price'] ?? '');
$rent_type = trim($_GET['rent_type'] ?? '');

// Fetch Moroccan cities for the search filter
$cities_stmt = $pdo->query("SELECT id_city, city_name FROM cities ORDER BY city_name ASC");
$cities_list = $cities_stmt->fetchAll(PDO::FETCH_ASSOC);

// Build dynamic search query with prepared statements for security
$sql = "SELECT p.*, c.city_name, i.image_path 
        FROM properties p 
        LEFT JOIN cities c ON p.id_city = c.id_city
        LEFT JOIN images i ON p.id_property = i.id_property 
        WHERE p.status = 'approved'";

$params = [];

if (!empty($location)) {
    $sql .= " AND (c.city_name LIKE :location OR p.address LIKE :location OR p.title LIKE :location)";
    $params[':location'] = '%' . $location . '%';
}

if (!empty($type)) {
    $sql .= " AND p.type = :type";
    $params[':type'] = $type;
}

if (!empty($price) && is_numeric($price)) {
    $sql .= " AND p.price <= :price";
    $params[':price'] = (float)$price;
}

if (!empty($rent_type)) {
    $sql .= " AND p.rent_type = :rent_type";
    $params[':rent_type'] = $rent_type;
}

$sql .= " GROUP BY p.id_property ORDER BY p.id_property DESC LIMIT 9";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Enable transparent header for the hero experience
$header_transparent = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rentora — Discover Exceptional Rental Properties</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS (Play CDN for modern utilities & glassmorphism) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: {
                            50: '#f2fbf7',
                            100: '#e1f7ed',
                            600: '#0d9488',
                            700: '#0f766e',
                            800: '#115e59',
                            900: '#134e4a',
                            950: '#042f2e',
                        },
                        sand: {
                            50: '#faf8f5',
                            100: '#f3efe6',
                            200: '#e5ded1',
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        serif: ['"Playfair Display"', 'Georgia', 'serif'],
                    }
                }
            }
        }
    </script>
    
    <style>
        html {
            scroll-behavior: smooth;
        }
        .hero-bg-zoom {
            transition: transform 10s ease-out;
        }
        .hero-container:hover .hero-bg-zoom {
            transform: scale(1.03);
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.35);
        }
        .feature-badge {
            background: rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.28);
        }
        .hero-title-scaled {
            font-size: clamp(2.5rem, 5.5vw, 5.2rem);
            line-height: 1.08;
            max-width: 900px;
        }
        .hero-sub-scaled {
            font-size: clamp(1rem, 1.6vw, 1.35rem);
            line-height: 1.55;
            max-width: 750px;
        }
        .search-container-scaled {
            max-width: 1240px;
            width: 90%;
        }
        .search-field-control {
            height: 56px;
            font-size: 16px;
        }
        .price-input-control {
            height: 56px;
            font-size: 16px;
            padding: 0 14px;
            min-width: 170px;
            width: 100%;
        }
        .search-btn-control {
            height: 56px;
            padding: 0 38px;
            font-size: 17px;
        }
    </style>
</head>
<body class="bg-[#faf8f5] text-slate-800 font-sans antialiased selection:bg-emerald-500 selection:text-white">

    <!-- Hero Wrapper with Integrated Transparent Header -->
    <div class="relative w-full overflow-hidden hero-container min-h-screen min-h-[100dvh] flex flex-col justify-between">
        
        <!-- Background Image with Forest Villa Atmosphere -->
        <div class="absolute inset-0 z-0">
            <img src="assets/images/landing/hero-forest-villa.jpg" 
                 alt="Luxury Architectural Forest Villa in Tangier" 
                 class="w-full h-full object-cover object-center hero-bg-zoom">
            <!-- Deep Forest Ambient Gradient Overlay -->
            <div class="absolute inset-0 bg-gradient-to-b from-slate-950/75 via-slate-900/55 to-slate-950/85"></div>
        </div>

        <!-- Component: Redesigned Public Header -->
        <div class="relative z-20 w-full">
            <?php include 'includes/header.php'; ?>
        </div>

        <!-- Hero Content & Search Panel -->
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 my-auto pt-28 pb-14 sm:pt-32 sm:pb-16 md:pt-36 md:pb-20 w-full flex flex-col items-center text-center">
            
            <!-- Curated Tag / Pill -->
            <div class="inline-flex items-center gap-2.5 px-[22px] py-[10px] rounded-full feature-badge text-emerald-300 text-[15px] font-medium tracking-wide mb-8 shadow-sm">
                <i class="fa-solid fa-leaf text-emerald-400 text-sm"></i>
                <span>Tangier’s Premier Rental Platform</span>
            </div>

            <!-- Hero Headline -->
            <h1 class="hero-title-scaled font-serif font-semibold text-white tracking-tight mx-auto">
                Discover Better Ways to Find Your Next Home
            </h1>

            <!-- Subtitle -->
            <p class="mt-6 hero-sub-scaled text-slate-200/90 font-light mx-auto">
                Discover verified apartments, villas, and long-term rentals across Tangier’s most sought-after neighborhoods—directly from trusted owners.
            </p>

            <!-- Search Panel Form -->
            <div class="search-container-scaled mt-12 mx-auto">
                <form action="properties/search.php" method="GET" class="glass-panel p-6 sm:p-7 md:p-[28px_32px] rounded-2xl shadow-2xl text-left transition-all">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-4 lg:gap-5 items-end">
                        
                        <!-- 1. Location / City (col 3 on desktop, col 1 on tablet) -->
                        <div class="flex flex-col md:col-span-1 lg:col-span-3">
                            <label class="text-[13px] font-bold uppercase tracking-wider text-slate-500 mb-2 flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-location-dot text-emerald-600 text-sm"></i> Location
                            </label>
                            <div class="relative">
                                <input type="text" 
                                       name="location" 
                                       value="<?php echo htmlspecialchars($location); ?>" 
                                       placeholder="e.g. Tangier, Malabata..." 
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 search-field-control font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition">
                            </div>
                        </div>

                        <!-- 2. Property Type (col 3 on desktop, col 1 on tablet) -->
                        <div class="flex flex-col md:col-span-1 lg:col-span-3">
                            <label class="text-[13px] font-bold uppercase tracking-wider text-slate-500 mb-2 flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-house-chimney text-emerald-600 text-sm"></i> Property Type
                            </label>
                            <select name="type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 search-field-control font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition cursor-pointer">
                                <option value="">All Types</option>
                                <option value="Apartment" <?php echo ($type === 'Apartment') ? 'selected' : ''; ?>>Apartment</option>
                                <option value="Villa" <?php echo ($type === 'Villa') ? 'selected' : ''; ?>>Villa</option>
                                <option value="Studio" <?php echo ($type === 'Studio') ? 'selected' : ''; ?>>Studio</option>
                                <option value="House" <?php echo ($type === 'House') ? 'selected' : ''; ?>>House</option>
                                <option value="Commercial" <?php echo ($type === 'Commercial') ? 'selected' : ''; ?>>Commercial</option>
                            </select>
                        </div>

                        <!-- 3. Rental Period (col 2 on desktop, col 1 on tablet) -->
                        <div class="flex flex-col md:col-span-1 lg:col-span-2">
                            <label class="text-[13px] font-bold uppercase tracking-wider text-slate-500 mb-2 flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-calendar-days text-emerald-600 text-sm"></i> Rent Period
                            </label>
                            <select name="rent_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 search-field-control font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition cursor-pointer">
                                <option value="">Any Period</option>
                                <option value="daily" <?php echo ($rent_type === 'daily') ? 'selected' : ''; ?>>Daily</option>
                                <option value="weekly" <?php echo ($rent_type === 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                                <option value="monthly" <?php echo ($rent_type === 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                            </select>
                        </div>

                        <!-- 4. Max Price & Submit Button (col 4 on desktop, col 1 on tablet) -->
                        <div class="flex flex-col md:col-span-1 lg:col-span-4">
                            <label class="text-[13px] font-bold uppercase tracking-wider text-slate-500 mb-2 flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-coins text-emerald-600 text-sm"></i> Max Price (DH)
                            </label>
                            <div class="flex items-center gap-3">
                                <div class="flex-1 min-w-[140px] sm:min-w-[170px]">
                                    <input type="number" 
                                           name="price" 
                                           value="<?php echo htmlspecialchars($price); ?>" 
                                           placeholder="e.g. 10000" 
                                           min="0" 
                                           step="100"
                                           class="price-input-control bg-slate-50 border border-slate-200 rounded-xl font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:bg-white transition">
                                </div>
                                <button type="submit" 
                                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold search-btn-control rounded-xl shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2.5 group flex-shrink-0">
                                    <i class="fa-solid fa-magnifying-glass text-sm transition-transform group-hover:scale-110"></i>
                                    <span>Search</span>
                                </button>
                            </div>
                        </div>

                    </div>
                </form>
            </div>

            <!-- Trust Indicators / Highlights -->
            <div class="mt-10 flex flex-wrap items-center justify-center gap-[40px] text-[16px] text-slate-200 font-medium">
                <span class="inline-flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-400 text-[20px]"></i> Verified Listings Only
                </span>
                <span class="inline-flex items-center gap-2.5">
                    <i class="fa-solid fa-handshake text-emerald-400 text-[20px]"></i> Direct Landlord Connection
                </span>
                <span class="inline-flex items-center gap-2.5">
                    <i class="fa-solid fa-shield-halved text-emerald-400 text-[20px]"></i> Secure & Transparent
                </span>
            </div>

        </div>
    </div>

    <!-- Browse by Property Type Section -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="text-center mb-12 space-y-4">
        <p class="text-sm uppercase text-emerald-600 font-medium tracking-widest">PROPERTY COLLECTION</p>
        <h2 class="text-4xl font-serif font-bold text-slate-900">Find a Place That Feels Like Home.</h2>
        <p class="text-lg text-slate-600">Explore thoughtfully selected spaces designed around your lifestyle.</p>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Apartments (full width) -->
        <a href="index.php?type=Apartment" class="relative col-span-1 h-[500px] rounded-2xl overflow-hidden group">
            <img src="assets/images/property-types/apartments.jpg" alt="Apartments" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
            <div class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-black/40"></div>
            <div class="absolute bottom-4 left-4 text-white bg-black/30 px-3 py-2 rounded">
                <span class="text-2xl font-semibold">01</span>
                <h3 class="text-3xl font-semibold">Apartments</h3>
                <p class="text-emerald-400">Urban living, redefined.</p>
            </div>
        </a>
        <!-- Villas -->
        <a href="index.php?type=Villa" class="relative col-span-1 h-[360px] rounded-2xl overflow-hidden group">>
            <img src="assets/images/property-types/villas.jpg" alt="Villas" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
            <div class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-black/40"></div>
            <div class="absolute bottom-4 left-4 text-white bg-black/30 px-3 py-2 rounded">
                <span class="text-2xl font-semibold">02</span>
                <h3 class="text-2xl font-semibold">Villas</h3>
                <p class="text-emerald-400">Space, privacy and elegance.</p>
            </div>
        </a>
        <!-- Houses -->
        <a href="index.php?type=House" class="relative col-span-1 h-[360px] rounded-2xl overflow-hidden group">>
            <img src="assets/images/property-types/houses.jpg" alt="Houses" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
            <div class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-black/40"></div>
            <div class="absolute bottom-4 left-4 text-white bg-black/30 px-3 py-2 rounded">
                <span class="text-2xl font-semibold">03</span>
                <h3 class="text-3xl font-semibold">Houses</h3>
                <p class="text-emerald-400">A place for everyday living.</p>
            </div>
        </a>
        <!-- Studios (full width) -->
        <a href="index.php?type=Studio" class="relative col-span-1 h-[500px] rounded-2xl overflow-hidden group">
            <img src="assets/images/property-types/studios.jpg" alt="Studios" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
            <div class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-black/40"></div>
            <div class="absolute bottom-4 left-4 text-white bg-black/30 px-3 py-2 rounded">
                <span class="text-2xl font-semibold">04</span>
                <h3 class="text-3xl font-semibold">Studios</h3>
                <p class="text-emerald-400">Small spaces, big possibilities.</p>
            </div>
        </a>
    </div>
</section>

<!-- Featured Properties Section (Integrated with Real Backend Data) -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 pb-4 border-b border-slate-200">
            <div>
                <span class="text-xs uppercase tracking-widest font-bold text-emerald-600">Premium Portfolio</span>
                <h2 class="text-2xl sm:text-3xl font-serif font-bold text-slate-900 mt-1">Featured Moroccan Rentals</h2>
                <p class="text-slate-500 text-sm mt-1">Showing <?php echo count($properties); ?> approved propert<?php echo count($properties) === 1 ? 'y' : 'ies'; ?> available now</p>
            </div>
            
            <a href="index.php" class="mt-4 md:mt-0 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition">
                <span>Browse All Properties</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Properties Grid -->
        <?php if (!empty($properties)): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($properties as $prop): ?>
                    <a href="detailsProperty.php?id=<?php echo (int)$prop['id_property']; ?>" 
                       class="group bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-xl border border-slate-100 transition-all duration-300 flex flex-col">
                        
                        <!-- Property Image -->
                        <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100">
                            <?php 
                            $image_src = !empty($prop['image_path']) ? htmlspecialchars($prop['image_path']) : 'assets/images/property-1.jpg';
                            ?>
                            <img src="<?php echo $image_src; ?>" 
                                 alt="<?php echo htmlspecialchars($prop['title']); ?>" 
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                 onerror="this.src='assets/images/property-1.jpg';">
                            
                            <!-- Rent Type Tag -->
                            <div class="absolute top-3 left-3 bg-slate-900/80 backdrop-blur-sm text-white text-xs font-semibold px-2.5 py-1 rounded-md uppercase tracking-wider">
                                <?php echo htmlspecialchars($prop['rent_type'] ?? 'monthly'); ?>
                            </div>

                            <!-- City Badge -->
                            <?php if (!empty($prop['city_name'])): ?>
                                <div class="absolute bottom-3 left-3 bg-white/90 backdrop-blur-sm text-slate-800 text-xs font-semibold px-2.5 py-1 rounded-md flex items-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-location-dot text-emerald-600"></i>
                                    <span><?php echo htmlspecialchars($prop['city_name']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Property Details -->
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between text-xs text-slate-500 mb-1.5">
                                    <span class="font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded"><?php echo htmlspecialchars($prop['type']); ?></span>
                                    <span>Ref #<?php echo (int)$prop['id_property']; ?></span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900 group-hover:text-emerald-700 transition line-clamp-1">
                                    <?php echo htmlspecialchars($prop['title']); ?>
                                </h3>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                                    <?php echo htmlspecialchars($prop['discription'] ?? $prop['address'] ?? 'Verified rental property in Tangier.'); ?>
                                </p>
                            </div>

                            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                                <div>
                                    <span class="text-lg font-bold text-slate-900">
                                        <?php echo number_format((float)$prop['price'], 0, '.', ' '); ?> <span class="text-xs font-medium text-slate-500">DH</span>
                                    </span>
                                    <span class="text-xs text-slate-400">/ <?php echo htmlspecialchars($prop['rent_type'] ?? 'month'); ?></span>
                                </div>

                                <div class="flex items-center gap-3 text-xs text-slate-500 font-medium">
                                    <?php if (!empty($prop['rooms'])): ?>
                                        <span title="Bedrooms"><i class="fa-solid fa-bed text-slate-400"></i> <?php echo (int)$prop['rooms']; ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($prop['bathrooms'])): ?>
                                        <span title="Bathrooms"><i class="fa-solid fa-bath text-slate-400"></i> <?php echo (int)$prop['bathrooms']; ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- Empty state when no filters match -->
            <div class="bg-white rounded-2xl p-12 text-center border border-slate-200/80 shadow-sm max-w-lg mx-auto">
                <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-4 text-xl">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800">No properties found</h3>
                <p class="text-sm text-slate-500 mt-1">Try relaxing your search criteria or resetting filters to see available listings.</p>
                <a href="landinPage.php" class="mt-4 inline-block bg-emerald-600 text-white text-xs font-semibold px-4 py-2 rounded-lg hover:bg-emerald-700 transition">
                    Reset Filters
                </a>
            </div>
        <?php endif; ?>

    </main>

    <!-- Public Footer Inclusion -->
    <?php include 'includes/footer.php'; ?>

</body>
</html>
