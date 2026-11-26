<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_transparent_header = isset($header_transparent) && $header_transparent === true;
$current_page = basename($_SERVER['PHP_SELF'] ?? '');

// Calculate base path to ensure links work from both root (landinPage.php) and subdirectories (properties/search.php)
$script_path = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$app_base = (strpos($script_path, '/properties/') !== false) ? '../' : '';
?>
<!--  Rentora Main Header -->
<header class="main-header <?php echo $is_transparent_header ? 'header-glass' : ''; ?>">     
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- ⬅ Logo (Always on the Left) -->
    <a href="<?php echo $app_base; ?>landinPage.php" class="logo-container" style="display: inline-flex; align-items: center; gap: 11px; text-decoration: none;">
        <svg width="38" height="40" viewBox="0 0 38 42" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="rentoraShieldGrad" x1="4" y1="2" x2="34" y2="40" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#34D399"/>
                    <stop offset="100%" stop-color="#059669"/>
                </linearGradient>
            </defs>
            <path d="M19 2.5L34 8.5V20.5C34 30.2 27.6 37.8 19 40C10.4 37.8 4 30.2 4 20.5V8.5L19 2.5Z" 
                  fill="#10B981" fill-opacity="0.14" stroke="url(#rentoraShieldGrad)" stroke-width="2.5" stroke-linejoin="round"/>
            <path d="M11.5 19.5L19 13L26.5 19.5" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M14 18.5V27.5H24V18.5" stroke="#34D399" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M17.5 27.5V23.2C17.5 22.3716 18.1716 21.7 19 21.7C19.8284 21.7 20.5 22.3716 20.5 23.2V27.5" fill="#FFFFFF"/>
        </svg>
        <span class="logo-text" style="font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; font-size: 22px; font-weight: 700; letter-spacing: -0.025em; color: #FFFFFF;">
            Rentora
        </span>
    </a>

    <!-- Desktop Navigation Links (Hidden under 1024px) -->
    <nav class="navbar desktop-nav">
        <a href="<?php echo $app_base; ?>landinPage.php" class="nav-link <?php echo ($current_page === 'landinPage.php' || $current_page === '') ? 'active' : ''; ?>">Home</a>
        <a href="<?php echo $app_base; ?>index.php" class="nav-link <?php echo in_array($current_page, ['index.php', 'detailsProperty.php', 'houses.php']) ? 'active' : ''; ?>">Properties</a>
        <a href="<?php echo $app_base; ?>properties/search.php" class="nav-link <?php echo ($current_page === 'search.php') ? 'active' : ''; ?>">Search</a>
        <a href="<?php echo $app_base; ?>landinPage.php#about" class="nav-link">About</a>
        <a href="<?php echo $app_base; ?>contact.php" class="nav-link <?php echo ($current_page === 'contact.php') ? 'active' : ''; ?>">Contact</a>
    </nav>

    <!-- Header Actions (List Property, Auth, and Mobile Toggle) -->
    <div class="header-right-side">
        <!-- Always Visible Action CTA on Tablet & Desktop -->
        <a href="<?php echo $app_base; ?>add.php" class="nav-link add-house <?php echo ($current_page === 'add.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-circle-plus"></i> <span>List Property</span>
        </a>

        <!-- User Authentication Section -->
        <div class="auth-container">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php 
                $profile_url = $app_base . 'tanentProfile.php'; 
                if (isset($_SESSION['user_role'])) {
                    if ($_SESSION['user_role'] === 'admin') {
                        $profile_url = $app_base . 'admin/admin-dashboard.php';
                    } elseif ($_SESSION['user_role'] === 'owner') {
                        $profile_url = $app_base . 'owner/myPropertiy.php';
                    } elseif ($_SESSION['user_role'] === 'tenant') {
                        $profile_url = $app_base . 'tanentProfile.php';
                    }
                }
                ?>
                <a href="<?php echo htmlspecialchars($profile_url); ?>" class="btn-account">
                    <i class="fa-solid fa-user-circle"></i> <span>My Account</span>
                </a>
                <a href="<?php echo $app_base; ?>logout.php" class="btn-logout" title="Sign Out">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            <?php else: ?>
                <a href="<?php echo $app_base; ?>login.php" class="btn-login hidden-mobile">Log In</a>
                <a href="<?php echo $app_base; ?>register.php" class="btn-signup">Sign Up</a>
            <?php endif; ?>
        </div>

        <!-- Hamburger Button (Visible under 1024px) -->    
        <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation drawer">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>

    <!-- Mobile / Tablet Drawer Navigation Overlay -->
    <div class="drawer-overlay" id="drawerOverlay"></div>
    <div class="mobile-drawer" id="mobileDrawer">
        <div class="drawer-header">
            <span class="drawer-title">Menu</span>
            <button class="drawer-close-btn" id="drawerCloseBtn" aria-label="Close menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <!-- 1. Navigation Links -->
        <nav class="drawer-nav">
            <a href="<?php echo $app_base; ?>landinPage.php" class="drawer-link <?php echo ($current_page === 'landinPage.php' || $current_page === '') ? 'active' : ''; ?>">
                <i class="fa-solid fa-house"></i> Home
            </a>
            <a href="<?php echo $app_base; ?>index.php" class="drawer-link <?php echo in_array($current_page, ['index.php', 'detailsProperty.php', 'houses.php']) ? 'active' : ''; ?>">
                <i class="fa-solid fa-building"></i> Properties
            </a>
            <a href="<?php echo $app_base; ?>properties/search.php" class="drawer-link <?php echo ($current_page === 'search.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </a>
            <a href="<?php echo $app_base; ?>landinPage.php#about" class="drawer-link">
                <i class="fa-solid fa-circle-info"></i> About
            </a>
            <a href="<?php echo $app_base; ?>contact.php" class="drawer-link <?php echo ($current_page === 'contact.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-envelope"></i> Contact
            </a>
        </nav>

        <!-- 2. Action Button (List Property) -->
        <div class="drawer-action-block">
            <a href="<?php echo $app_base; ?>add.php" class="drawer-btn-add">
                <i class="fa-solid fa-circle-plus"></i> List Property
            </a>
        </div>

        <!-- 3. Authentication Buttons (Log In, Sign Up) -->
        <div class="drawer-auth">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?php echo htmlspecialchars($profile_url); ?>" class="drawer-btn-account">
                    <i class="fa-solid fa-user-circle"></i> My Account
                </a>
                <a href="<?php echo $app_base; ?>logout.php" class="btn-logout-full">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out
                </a>
            <?php else: ?>
                <a href="<?php echo $app_base; ?>login.php" class="btn-login-full">Log In</a>
                <a href="<?php echo $app_base; ?>register.php" class="btn-signup-full">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<style>
/* Base Reset for Header Component */
.main-header {
    display: flex; 
    justify-content: space-between; 
    align-items: center;
    padding: 0 5%;
    min-height: 90px;
    background-color: #ffffff;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    width: 100%;
    position: relative;
    z-index: 1000;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* Glassmorphism Header when activated (on Hero / Landing Page) */
.main-header.header-glass {
    position: absolute;
    top: 0;
    left: 0;
    min-height: 90px;
    padding: 0 5%;
    background: rgba(15, 23, 42, 0.35);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.15);
}

.main-header.header-glass .logo-text {
    color: #ffffff;
}

.main-header.header-glass .logo-icon-wrap {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.25);
    color: #6ee7b7;
}

.main-header.header-glass .nav-link {
    color: rgba(255, 255, 255, 0.88);
}

.main-header.header-glass .nav-link:hover,
.main-header.header-glass .nav-link.active {
    color: #ffffff;
}

.main-header.header-glass .nav-link.active::after {
    background-color: #10b981;
}

.main-header.header-glass .btn-login {
    color: #ffffff;
    border-color: rgba(255, 255, 255, 0.35);
}

.main-header.header-glass .btn-login:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.6);
}

.main-header.header-glass .btn-signup {
    background: #10b981;
    color: #ffffff;
}

.main-header.header-glass .btn-signup:hover {
    background: #059669;
}

.main-header.header-glass .mobile-menu-btn {
    color: #ffffff;
}

/* Logo Elements */
.logo-container {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none; 
    transition: opacity 0.2s ease;
}

.logo-container:hover {
    opacity: 0.92;
}

.brand-svg-logo {
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    transition: transform 0.25s ease;
}

.logo-container:hover .brand-svg-logo {
    transform: scale(1.05);
}

.logo-text { 
    font-size: 26px; 
    font-weight: 600; 
    color: #0f172a; 
    letter-spacing: -0.015em;
    font-family: 'Playfair Display', Georgia, serif;
}

/* Header Right Navigation */
.header-right-side {
    display: flex; 
    align-items: center;
    gap: 16px; 
}

.desktop-nav { 
    display: flex; 
    align-items: center; 
    gap: 28px;
}

.nav-link { 
    text-decoration: none; 
    color: #475569;
    font-size: 16px; 
    font-weight: 500; 
    position: relative;
    padding: 8px 4px;
    transition: color 0.2s ease;
}

.nav-link:hover { 
    color: #059669; 
}

.nav-link.active {
    color: #0f172a;
    font-weight: 600;
}

.nav-link.active::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 100%;
    height: 2.5px;
    background-color: #059669;
    border-radius: 2px;
}

.nav-link.add-house {
    background-color: #059669; 
    color: #ffffff !important;
    padding: 10px 18px; 
    border-radius: 10px; 
    display: inline-flex;
    align-items: center; 
    gap: 8px;
    font-weight: 600; 
    font-size: 15px;
    box-shadow: 0 2px 8px rgba(5, 150, 105, 0.25);
    transition: all 0.2s ease;
    white-space: nowrap;
}

.nav-link.add-house:hover {
    background-color: #047857;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35);
}

.nav-link.add-house::after {
    display: none;
}

/* Authentication Controls */
.auth-container { 
    display: flex;
    align-items: center;
    gap: 12px;
}

.btn-login { 
    text-decoration: none; 
    color: #334155;
    font-size: 15px;
    font-weight: 600; 
    padding: 9px 18px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.btn-login:hover {
    background-color: #f1f5f9;
    color: #0f172a;
}

.btn-signup { 
    text-decoration: none; 
    background-color: #059669; 
    color: #ffffff;
    padding: 9px 20px;
    border-radius: 10px;
    font-size: 15px; 
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(5, 150, 105, 0.2);
    transition: all 0.2s ease;
    white-space: nowrap;
}

.btn-signup:hover {
    background-color: #047857;
    transform: translateY(-1px);
}

.btn-account { 
    text-decoration: none;
    background-color: #f8fafc;
    color: #0f172a;
    padding: 9px 18px;
    border-radius: 10px;
    border: 1px solid #e2e8f0; 
    font-weight: 600; 
    font-size: 15px;
    display: inline-flex;
    align-items: center;
    gap: 8px; 
    transition: all 0.2s ease;
    white-space: nowrap;
}

.btn-account:hover {
    background-color: #f1f5f9;
}

.btn-logout {
    text-decoration: none;
    color: #ef4444;
    font-size: 0.95rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #fef2f2;
    transition: all 0.2s ease;
}

.btn-logout:hover {
    background-color: #fee2e2;
    color: #dc2626;
}

.mobile-menu-btn { 
    display: none;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 10px;
    font-size: 1.25rem; 
    color: #1e293b;
    cursor: pointer;
    padding: 8px 12px;
    transition: all 0.2s ease;
}

.mobile-menu-btn:hover {
    background: rgba(255, 255, 255, 0.22);
}

/* Mobile & Tablet Drawer Styles */
.drawer-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
    z-index: 10001;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s ease, visibility 0.3s ease;
}

.drawer-overlay.active {
    opacity: 1;
    visibility: visible;
}

.mobile-drawer {
    position: fixed;
    top: 0;
    right: 0;
    width: 320px;
    max-width: 85vw;
    height: 100vh;
    background: #0f172a;
    border-left: 1px solid rgba(255, 255, 255, 0.12);
    box-shadow: -10px 0 35px rgba(0, 0, 0, 0.4);
    z-index: 10002;
    transform: translateX(100%);
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    display: flex;
    flex-direction: column;
    padding: 24px;
}

.mobile-drawer.active {
    transform: translateX(0);
}

.drawer-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.drawer-title {
    font-size: 18px;
    font-weight: 700;
    color: #ffffff;
    font-family: 'Plus Jakarta Sans', sans-serif;
}

.drawer-close-btn {
    background: rgba(255, 255, 255, 0.1);
    border: none;
    color: #ffffff;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    transition: background 0.2s ease;
}

.drawer-close-btn:hover {
    background: rgba(255, 255, 255, 0.2);
}

.drawer-nav {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 24px;
    flex: 1;
}

.drawer-link {
    display: flex;
    align-items: center;
    gap: 12px;
    color: rgba(255, 255, 255, 0.85);
    text-decoration: none;
    font-size: 16px;
    font-weight: 500;
    padding: 12px 14px;
    border-radius: 10px;
    transition: all 0.2s ease;
}

.drawer-link:hover, .drawer-link.active {
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
}

.drawer-link.active {
    color: #34d399;
    font-weight: 600;
}

.drawer-link.drawer-add-house {
    background: #059669;
    color: #ffffff;
    margin-top: 12px;
    justify-content: center;
    font-weight: 600;
}

.drawer-auth {
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.btn-login-full, .btn-signup-full, .btn-logout-full {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    transition: all 0.2s ease;
}

.btn-login-full {
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
}

.btn-signup-full {
    background: #059669;
    color: #ffffff;
}

.btn-logout-full {
    background: #ef4444;
    color: #ffffff;
}

/* Responsive Breakpoints for Tablet & Mobile */
@media (max-width: 1023px) {
    /* Hide desktop navigation links and all desktop actions under 1024px */
    .desktop-nav {
        display: none !important;
    }

    .nav-link.add-house {
        display: none !important;
    }

    .auth-container {
        display: none !important;
    }

    /* Keep header right side minimal with only the hamburger icon */
    .header-right-side {
        gap: 0;
    }

    /* Show hamburger menu toggle */
    .mobile-menu-btn { 
        display: inline-flex; 
        align-items: center;
        justify-content: center;
    }
}

.drawer-action-block {
    margin: 16px 0;
}

.drawer-btn-add {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: #059669;
    color: #ffffff;
    padding: 13px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 15px;
    font-weight: 600;
    box-shadow: 0 4px 14px rgba(5, 150, 105, 0.35);
    transition: all 0.2s ease;
}

.drawer-btn-add:hover {
    background: #047857;
    transform: translateY(-1px);
}

.drawer-btn-account {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.12);
    color: #ffffff;
    padding: 12px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    transition: all 0.2s ease;
}

.drawer-btn-account:hover {
    background: rgba(255, 255, 255, 0.2);
}

@media (max-width: 640px) {
    .main-header {
        padding: 0 4%;
        min-height: 75px;
    }
    .main-header.header-glass {
        min-height: 75px;
        padding: 0 4%;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const menuBtn = document.getElementById('mobileMenuBtn');
    const drawer = document.getElementById('mobileDrawer');
    const overlay = document.getElementById('drawerOverlay');
    const closeBtn = document.getElementById('drawerCloseBtn');

    function openDrawer() {
        if (drawer) drawer.classList.add('active');
        if (overlay) overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeDrawer() {
        if (drawer) drawer.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (menuBtn) menuBtn.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (overlay) overlay.addEventListener('click', closeDrawer);

    // Auto-close and reset mobile drawer state when resizing past 1024px desktop breakpoint
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 1024) {
            closeDrawer();
        }
    });

    // Client-side smooth scroll for in-page anchors without full reload
    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href && href.startsWith('#')) {
                const targetId = href.substring(1);
                const targetElement = document.getElementById(targetId);
                if (targetElement) {
                    e.preventDefault();
                    targetElement.scrollIntoView({ behavior: 'smooth' });
                    closeDrawer();
                }
            }
        });
    });
});
</script>
