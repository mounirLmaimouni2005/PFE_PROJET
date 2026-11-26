# Rentora — Project Memory




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
 1. Project Overview & Architecture
- **Application Name**: Rentora
- **Purpose**: Curated real estate rental marketplace for Morocco connecting tenants directly with verified landlords for long-term residencies and seasonal holiday stays.
- **Tech Stack**:
  - **Backend**: Native PHP 8.x with PDO prepared statements
  - **Database**: MySQL / MariaDB (`rentora-db`)
  - **Server Environment**: Apache (XAMPP on Windows)
  - **Frontend**: Semantic HTML5, Vanilla JavaScript, Custom CSS Design System (CSS Custom Properties, Flexbox, CSS Grid)
  - **Typography & Icons**: *Plus Jakarta Sans* / *Inter* via Google Fonts, Font Awesome 6.4

---




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
 2. Verified Database Schema (`rentora-db`)
- `users`: Core authentication (`id_user`, `nom`, `email`, `password`, `phone`, `role` ['tenant', 'owner', 'admin'], `created_at`)
- `cities`: Moroccan regional locations (`id_city`, `name`)
- `properties`: Rental inventory (`id_property`, `id_owner`, `id_city`, `title`, `description`, `price`, `type` ['Apartment', 'Villa', 'Studio', 'House', 'Commercial'], `rent_type` ['daily', 'weekly', 'monthly'], `rooms`, `bathrooms`, `surface`, `address`, `latitude`, `longitude`, `status` ['pending', 'approved', 'rejected'], `created_at`)
- `images`: Multi-image uploads (`id_image`, `id_property`, `image_path`)
- `messages`: Peer-to-peer user messaging (`id_message`, `id_sender`, `id_receiver`, `id_property`, `message`, `created_at`)
- `notifications`: Activity alerts (`id_notification`, `id_user`, `message`, `type`, `is_read`, `created_at`)
- `saved_properties`: User favorites/bookmarks (`id_saved`, `id_user`, `id_property`, `created_at`)
- `reviews`: Tenant ratings and comments (`id_review`, `id_property`, `id_user`, `rating`, `comment`, `created_at`)

---




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
 3. Skill Diagnosis & Updates
- **Evaluated Skill**: `.agents/skills/feature-development/SKILL.md`
- **Diagnosis**: Previous redesign iterations were prone to generic "AI landing page" aesthetics due to missing concrete design tokens, lack of real estate marketplace ergonomics, absence of mobile breakpoint rules, and lack of visual quality assurance requirements.
- **Enhancement**: Updated `feature-development/SKILL.md` using `.agents/skills/creator-skill/skill.md` with:
  - Strict high-end design token specifications (deep sapphire `#1E3A8A`, ochre accent `#D97706`, slate palette `#0F172A` to `#F8FAFC`).
  - Professional real estate UX standards (search console ergonomics, verified badges, specs rows, authentic imagery).
  - Explicit layout decision rules eliminating generic hero patterns and excessive gradients.
  - Multi-viewport responsive rules and mandatory visual QA checklist.

---




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
 4. Homepage Redesign Implementation (Completed)




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
# 4.1 Affected Files
- `index.php`: Complete overhaul of homepage template and backend query orchestration.
- `includes/header.php`: Navigation redesign with sticky header, brand emblem lockup, role-aware user badges, and mobile drawer.
- `includes/footer.php`: 4-column footer structure with platform navigation, category deep-links, contact points, and copyright bar.
- `css/main.css`: Comprehensive design system replacing lines 1294–1773 with zero horizontal overflow.
- `.agents/skills/feature-development/SKILL.md`: Updated with design system standards.




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
# 4.2 Key Structural & UX Upgrades
1. **Header & Navigation**:
   - Modern lockup (`Rentora.`) with sapphire blue emblem and gold dot accent.
   - Fixed relative asset link bug (`../css/main.css` corrected to `css/main.css`).
   - Clean navigation links: *Home*, *Featured*, *Contact*, plus highlighted `+ List Property` button.
   - Authentication bar displaying user session name, role tag (`Owner` / `Tenant` / `Admin`), and sign-out button (or *Sign In* / *Register* when unauthenticated).
   - Responsive hamburger navigation drawer for tablets and mobile devices.

2. **Split Editorial Hero**:
   - Left Column: "Morocco's Verified Rental Marketplace" badge pill, bold headline, value proposition text, and credibility trust chips (100% Verified Hosts, Direct Owner Chat, 0% Platform Markup).
   - Integrated Search Console: Tab bar for stay duration (*All Stays*, *Monthly Stay*, *Short-Term / Daily*), 4-field primary input grid (*Location*, *Property Type*, *Max Budget in DH*, *Bedrooms*), and an expandable *More Filters* drawer (*Min Price*, *Bathrooms*, *Sort By*).
   - Right Column: Luxury showcase card highlighting live handpicked properties from the database with verified badges, Moroccan Dirham (`DH`) pricing, and direct link to listing details.

3. **Trust Metrics Strip**:
   - 4 horizontal credibility pillars: *Admin Verified Listings*, *Direct Landlord Chat*, *Exact Satellite Pinning*, *Flexible Lease Terms*.

4. **Curated Inventory & Featured Listings**:
   - Header with active count pill (e.g. `15 Properties Available`).
   - Quick property type filter pills (*All*, *Apartments*, *Villas*, *Studios*, *Houses*, *Commercial*).
   - Responsive cards grid showcasing real photography from `uploads/properties/` with lease duration pills (*Monthly*, *Weekly*, *Daily*), property type badges, Moroccan Dirham (`DH`) formatted pricing, verified icons, bedroom/bathroom specs, and full-width *View Details* buttons.
   - Graceful empty results state with clear messaging and an instant *Reset All Filters* CTA when searches yield zero matches.

5. **Popular Moroccan Destinations**:
   - Visual destination cards for Tangier, Casablanca, Marrakech, and Rabat with direct filter linking.

6. **The Rentora Standard (Why Rentora)**:
   - Editorial value comparison highlighting direct WhatsApp communication, administrative vetting, and satellite geolocation.

7. **Landlord CTA Banner**:
   - High-contrast banner inviting property owners to list with direct link to `add.php` and support contact.

8. **Main Footer**:
   - 4-column layout covering Brand Mission, Platform Links, Category Deep Links, Direct Support & Social Channels (`@Rentora_houses`), plus copyright bar.

9. **Elimination of Horizontal Overflow**:
   - Replaced legacy `main h2 { transform: translate(700px, 0); }` which previously broke viewport bounds on desktop and mobile. All layout containers enforce `box-sizing: border-box`, `max-width: 100vw`, and `overflow-x: hidden`.


---




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
 6. Part 01: Public Header + Hero Section Redesign (Completed)




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
# 6.1 Objective & Scope
- Redesigned the Public Header and Hero section based on the high-end architectural reference design.
- Implemented the public landing page in [landinPage.php](file:///c:/xampp/htdocs/project_PFE/landinPage.php).
- Kept all administrative, owner, database schemas, and public footers strictly intact without side effects.




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
# 6.2 Affected Files
- [landinPage.php](file:///c:/xampp/htdocs/project_PFE/landinPage.php) (Created): Designated landing page featuring the transparent header integration, full-width forest villa architectural hero, search console, trust badges, and dynamic property grid.
- [includes/header.php](file:///c:/xampp/htdocs/project_PFE/includes/header.php) (Updated): Re-engineered with modern glassmorphism when `$header_transparent = true` (on landing page), while seamlessly maintaining backward-compatibility with opaque background on standard pages (`index.php`, `contact.php`, etc.).
- `assets/images/landing/hero-forest-villa.jpg` (Added): Full-width architectural villa visual with green forest atmosphere.




## Browse by Property Type Redesign (Landing Page)
- Replaced the simple card grid with high‑end vertical cards (380 px tall, rounded‑16px, emerald border on hover).
- Cards now use a background image with a dark gradient overlay, white title and emerald listing count.
- Grid is `grid-cols-1 md:grid-cols-2 lg:grid-cols-4` with `gap-6` (24 px) for consistent spacing across breakpoints.
- Fixed the broken Studios image by re‑using an existing property placeholder (`property-1.jpg`).
- Added smooth hover lift (`translate-y-1.5`) and border‑color transition to emerald (`#10B981`).
- No changes to hero, header, footer, admin or owner components.
- Updated `landinPage.php` accordingly.

- Added a new responsive section after the hero/trust indicators, before the featured properties grid.
- Section includes title, subtitle, and four category cards (Apartments, Villas, Houses, Studios) with links to `index.php?type=<Category>`.
- Used Tailwind CSS utilities for layout, white background, green accents, rounded borders, subtle hover shadow and image scaling.
- Placeholder images point to existing `property-1.jpg`‑`property-3.jpg` assets to avoid missing files.
- No changes to hero, header, footer, or admin/owner components.
- Updated `landinPage.php` accordingly.

- Added global overflow‑hidden rules (`html, body { width:100%; max-width:100vw; overflow-x:hidden; }`) to both login and register pages.
- Wrapped login page in `.loginBody` and register page in `.registerBody` with full‑height flex layout, ensuring the header stays at the top and the main content centers.
- Ensured the same header (`includes/header.php`) is included on all secondary pages, providing identical logo, navigation links, and mobile drawer.
- Added responsive CSS for the header inside the body‑specific scopes to keep the hamburger button aligned with the logo across viewports.
- Updated the register page with a matching CSS block (mirroring the login page) for consistent styling.
- Commented the header file to indicate it is shared across pages.
# 6.4 Hero Section Proportional UI Scale-Up & Tangier Focus
- **Dynamic Navigation Active Indicator**:
  - In [includes/header.php](file:///c:/xampp/htdocs/project_PFE/includes/header.php), replaced static `active` class assignment with dynamic URL route detection (`$current_page = basename($_SERVER['PHP_SELF'] ?? '')`).
  - `Home` (`landinPage.php`), `Properties` (`index.php`, `detailsProperty.php`, `houses.php`), and `Contact` (`contact.php`) now automatically receive the active underline and highlighted color when opened.
- **Mobile Drawer Auto-Reset on Viewport Resize**:
  - In [includes/header.php](file:///c:/xampp/htdocs/project_PFE/includes/header.php), added a `window.addEventListener('resize', ...)` listener that checks `window.innerWidth >= 1024`.
  - Automatically invokes `closeDrawer()`, removing `.active` from the drawer and backdrop overlay and restoring `document.body.style.overflow = ''`.
  - Prevents the mobile drawer from staying open, stuck, or conflicting when resizing back to desktop screens.
- **Login / Auth Page Layout & Header Harmonization (`login.php`)**:
  - **Zero Horizontal Overflow**: Enforced `width: 100%`, `max-width: 100vw`, and `overflow-x: hidden` across `html`, `body`, and the `.login-main-section` flex container, completely preventing rightward clipping on mobile and tablet.
  - **Centered Card Alignment**: The login card container is centered with responsive padding (`40px 20px` down to `20px 12px` on small screens), with clean vertical column stacking under 860px.
  - **Header & Navbar Harmonization**: Inherits the exact same polished responsive Navbar with the custom emerald SVG logo, dynamic route active highlighting, and the slide-out mobile drawer menu. Styled with a crisp solid white background on this secondary page to guarantee optimal contrast.
- **Mobile / Tablet Clean Header Bar & Drawer Architecture (< 1024px)**:
  - **Main Header Bar**: On screens under 1024px, both the `+ List Property` button and the `Log In` / `Sign Up` buttons are hidden from the top bar. Only the refined Rentora SVG logo (left) and the hamburger menu icon (right) are displayed.
  - **Stacked Drawer Menu**:
    - **1. Navigation Links**: Home, Properties, About, and Contact.
    - **2. Primary Action Button**: List Property full-width green CTA (`drawer-btn-add`).
    - **3. Authentication Controls**: Clean full-width Log In and Sign Up buttons (or My Account and Sign Out when authenticated).
- **Tablet Responsive Layout (768px – 1024px)**:
  - **Header & Navbar**:
    - Desktop nav links (`Home`, `Properties`, `About`, `Contact`) hidden under 1024px (`@media (max-width: 1023px)`).
    - Converted into a smooth slide-out mobile/tablet drawer with a semi-transparent dark backdrop overlay and clean close button.
    - Preserved visibility for **Logo**, **List Property** action CTA, **Sign Up** / **My Account**, and the **Hamburger Menu button** on tablet viewports.
  - **Hero Search Bar**:
    - Re-architected grid with `grid-cols-1 md:grid-cols-2 lg:grid-cols-12` creating a clean, balanced 2x2 grid on tablet viewports (768px to 1024px).
    - Prevents overlapping and element wrapping across fields (`Location`, `Property Type`, `Rent Period`, `Max Price`, and `Search Button`).
- **Navbar Brand Logo Replacement**:
  - Embedded exact shield-and-house SVG mark:
    - Linear gradient `#34D399` to `#059669` stroke with translucent emerald fill (`fill="#10B981"` `fill-opacity="0.14"`).
    - Pitched roof in `#FFFFFF`, house frame in `#34D399`, and centered arched doorway in `#FFFFFF`.
    - Modern wordmark in `Plus Jakarta Sans`, 22px, font-weight: 700, letter-spacing: -0.025em in crisp white (`#FFFFFF`) with 11px gap.
- **Copy Updates**:
  - Top pill badge: *"Tangier’s Premier Rental Platform"*.
  - Subtitle: *"Discover verified apartments, villas, and long-term rentals across Tangier’s most sought-after neighborhoods—directly from trusted owners."*.
- **Bottom Transition**:
  - Removed decorative white gradient bottom wave so the dark architectural forest background image extends seamlessly and cleanly to the bottom edge without white gaps or fades.
- **Search Bar Layout & Input Width**:
  - Transitioned the desktop search form grid to a 12-column layout (`col-span-3`, `col-span-3`, `col-span-2`, `col-span-4`) allowing the price and submit section ample width.
  - Price column input given dedicated container with `flex: 1`, `min-width: 170px`, `width: 100%`, and balanced `padding: 0 14px`, completely preventing number clipping for 4-to-5 digit values like `3000` or `10000`.
- **UI Proportions**:
  - Header: `min-height: 90px`, `padding: 0 5%`, `24px` logo, `16px` navigation links and action buttons.
  - Hero `h1`: `5.2rem` (`84px`) with `line-height: 1.08`.
  - Search Bar: `max-width: 1240px`, `56px` height inputs/selects, `56px` x `38px` green button with `17px` bold text.
  - Trust Badges: `16px` font size, `20px` icons, `40px` spacing.
- **Verification**: `php -l landinPage.php` and `php -l includes/header.php` passed with 0 errors; HTTP GET returned `HTTP 200 OK` across all public pages.







