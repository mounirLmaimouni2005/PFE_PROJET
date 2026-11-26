# RENTORA — Complete Architecture Audit & Migration Readiness Report
**Phase 0: Technical Architecture Audit**  
**Document Version:** 1.0.0  
**Generated On:** 2026-11-22  
**Target Migration Stack:** Laravel 11+ (REST API) &bull; React 18+ (SPA with TypeScript & Vite) &bull; MySQL / PostgreSQL  
**Audit Status:** Complete &bull; Read-Only Analysis &bull; Zero Production Code/Schema Modifications Made

---

## 1. Executive Summary

Rentora is a specialized Moroccan real estate rental web platform connecting tenants directly with verified property owners in Tangier and other Moroccan cities. The platform provides long-term residencies, monthly rentals, and seasonal holiday accommodations.

Currently, Rentora is built as a **traditional multi-page monolithic application** using native procedural and semi-object-oriented PHP 8.x with direct PDO database connections to MySQL (`rentora-db`), server-side HTML/PHP rendering, and vanilla JavaScript for client-side interactions.

### Key Architectural Characteristics
- **Multi-Role Monolith**: Three distinct user roles (`tenant`, `owner`, `admin`) operating across three completely independent layouts (Public Website, Owner Dashboard, Admin Dashboard).
- **Hybrid Data Flow**: Most pages execute full server-side page rendering upon GET/POST navigation, with isolated AJAX endpoints for property creation (`add.php`), property edits (`owner/editeProperties.php`), and client-side map browsing (`properties/search.php`).
- **Core Strengths**: Strong password hashing using `bcrypt`, parameterization across key SQL queries, well-defined custom styling with modern Tailwind CSS on newer pages, advanced interactive Leaflet map exploration with dual Standard and Satellite Hybrid layers, and established image upload pipelines.
- **Architectural Gaps & Technical Debt**: Inconsistent session-based authorization checks across admin/owner action scripts, pervasive use of HTTP GET for state-changing operations without CSRF protection, legacy naming inconsistencies in database schemas (e.g., `discription`, `watssap`), lack of a formal MVC or API layer, and tight coupling of business logic within view files.

This audit provides the foundational blueprint required to migrate Rentora to a decoupled **Laravel REST API + React SPA** architecture while guaranteeing 100% preservation of all existing business rules, workflows, permissions, and visual behaviors.

---

## 2. Current Technology Stack

| Layer | Technology | Details |
| :--- | :--- | :--- |
| **Server & Runtime** | PHP 8.2+ running on Apache (XAMPP on Windows) | Session-based state management, `ext-pdo_mysql`, `ext-fileinfo` |
| **Database** | MySQL 10.4+ / MariaDB (`rentora-db`) | InnoDB storage engine, `utf8mb4_general_ci` / `utf8mb4_unicode_ci` |
| **Backend Architecture** | Native PHP Monolith (Procedural + Class Helpers) | Direct PDO instances, procedural entry scripts, custom helper classes in `classes/` |
| **Frontend Rendering** | Server-Side PHP Templating + Vanilla JS | Semantic HTML5, Blade-less PHP views with partial includes |
| **CSS & Design System** | Tailwind CSS (CDN) + Custom Vanilla CSS | `css/main.css` (73 KB), `css/admin.css` (25 KB), `css/owner.css` (15 KB), `css/landing.css` (27 KB) |
| **Mapping & GIS** | Leaflet 1.9.4 | OpenStreetMap standard tiles + Esri World Imagery + Esri World Transportation & Boundaries (Hybrid) |
| **Typography & Icons** | Google Fonts + Font Awesome 6.4.0 (CDN) | *Plus Jakarta Sans*, *Playfair Display*, *Inter* |
| **External Integrations** | WhatsApp Web API (`https://wa.me/`) &bull; IP-API (`ip-api.com`) | Direct click-to-chat messaging with pre-formatted rental inquiry templates |

---

## 3. Complete Project Structure

```
c:\xampp\htdocs\project_PFE\
├── .gitignore                      # Git ignore file
├── config.php                      # Global bootstrap: session security, CSRF token, DB init, check_auth()
├── index.php                       # Legacy/compact property catalog & quick search
├── landinPage.php                  # Primary modern luxury landing page (Hero, categories, curated listings)
├── detailsProperty.php             # Public property details view with image gallery & WhatsApp CTA
├── contact.php                     # Contact Us page with message form & rate limiting
├── login.php                       # Authentication portal: login form with rate limiting & redirect support
├── register.php                    # User registration portal with role assignment (tenant / owner)
├── logout.php                      # Session destruction & cookie purging
├── add.php                         # AJAX-driven property submission form with Leaflet map pin picker
├── tanentProfile.php               # Tenant account dashboard / profile overview
├── phpinfo.php                     # Local diagnostic environment probe
├── DESIGN_NOTES.md                 # Design token documentation & brand specifications
├── PROJECT_MEMORY.md               # Historical architecture notes and session log
│
├── admin/                          # ADMIN DASHBOARD AREA (Protected: role === 'admin')
│   ├── admin-dashboard.php         # Admin analytics dashboard with platform metrics
│   ├── managmentProperties.php     # Global property inventory management table
│   ├── viewProperty.php            # Admin property inspector & review view
│   ├── validateProperty.php        # Action: Approve property (Sets status = 'approved')
│   ├── rejectedProperty.php        # Action: Reject property (Sets status = 'rejected')
│   ├── deleteProperty.php          # Action: Delete property & unlink image files
│   ├── managmentUsers.php          # User management table (List, block, promote, delete)
│   ├── blockUser.php               # Action: Block user account (Sets status = 'blocked')
│   ├── unblockUser.php             # Action: Unblock user account (Sets status = 'active')
│   ├── setRole.php                 # Action: Promote user to 'admin'
│   ├── deleteUser.php              # Action: Delete user account (Cascades to properties)
│   ├── managmentMessages.php       # Contact message inbox management
│   ├── setReadMessages.php         # Action: Mark support message as 'read'
│   ├── setUnreadMessages.php       # Action: Mark support message as 'unread'
│   ├── deleteMessages.php          # Action: Permanently delete support message
│   └── includes/                   # Admin Layout Partials
│       ├── header.php              # Admin header with role guard & RTL support
│       ├── sidebar.php             # Admin sidebar navigation
│       └── footer.php              # Admin footer scripts
│
├── owner/                          # OWNER DASHBOARD AREA (Protected: role === 'owner')
│   ├── myPropertiy.php             # Owner property listing overview table
│   ├── viewPropertyOwner.php       # Owner property inspection view
│   ├── editeProperties.php         # Owner AJAX property edit form & image manager
│   ├── deletePrpOwner.php          # Action: Delete property owned by logged-in user
│   └── includes/                   # Owner Layout Partials
│       ├── header.php              # Owner header with role guard (`$_SESSION['user_role'] === 'owner'`)
│       └── sidebar.php             # Owner sidebar navigation
│
├── properties/                     # PUBLIC PROPERTIES EXPLORATION AREA
│   └── search.php                  # Advanced property search, multi-view (Grid, List, Map), Discovery mode
│
├── classes/                        # BACKEND SERVICE & REPOSITORY CLASSES
│   ├── Database.php                # Database connection factory (PDO singleton pattern)
│   ├── users.php                   # User repository: login, registration, email checks, user listing
│   ├── Property.php                # Property service: CRUD, file uploads, role auto-promotion
│   ├── CalssadminDashboard.php     # Admin analytical aggregates & metrics computation
│   └── ContactManager.php          # Contact inquiry storage & error logging
│
├── content/                        # CONTENT DATA REPOSITORIES
│   └── home.php                    # Structured content array for landing page editorial sections
│
├── css/                            # STYLESHEET REPOSITORIES
│   ├── main.css                    # Shared & secondary page stylesheet (73 KB)
│   ├── landing.css                 # Legacy landing page stylesheet (27 KB)
│   ├── admin.css                   # Admin dashboard styles (25 KB)
│   └── owner.css                   # Owner dashboard styles (15 KB)
│
├── js/                             # CLIENT-SIDE JAVASCRIPT SCRIPTS
│   ├── main.js                     # Root client script (empty placeholder)
│   ├── landing.js                  # Landing page animations & mobile drawer
│   ├── admin.js                    # Admin map coordinate previewer & auto-dismiss alerts
│   ├── owner.js                    # Owner AJAX form submission & image upload previewer
│   └── add-property.js             # Add property map picker, coordinates updater & geolocation
│
├── uploads/                        # PERSISTENT USER-UPLOADED CONTENT
│   └── properties/                 # Property image store (`prop_{id}_{uniqid}.{ext}`)
│
├── databaseMPD/                    # DATABASE SCHEMAS & MIGRATIONS
│   ├── databaseMpd.sql             # Full DDL schema creation script
│   ├── migration_saved_properties.sql # DDL for `saved_properties` table
│   └── migration_search_indexes.sql   # DDL for search query composite index
│
└── erreurs/                        # SERVER LOG STORAGE
    ├── .htaccess                   # Access denial for log files
    ├── erreurs.log                 # Primary application runtime error log
    └── errors.log                  # Secondary database connection failure log
```

---

## 4. Public Website Audit

The public web experience comprises 7 main entry pages that serve prospective tenants, visitors, and property searchers.

### 4.1 Landing Page (`landinPage.php`)
- **Purpose**: High-conversion luxury showcase for Rentora featuring curated properties, editorial branding, category navigation, and service highlights.
- **Key Components**:
  - Transparent Hero Header with Rentora Shield SVG logo, navigation, and auth buttons.
  - Asymmetric Hero Collage with dual CTA ("Explore Properties", "Learn About Us").
  - Quick Search Bar filtering by Location (Moroccan cities dropdown), Property Type, Max Price, and Rent Period.
  - Property Type Categories Grid (Apartments, Villas, Houses, Studios) with image overlays.
  - Featured Properties Grid displaying approved properties with dynamic image resolution and pricing.
  - "About Rentora" narrative section and "Our Services" grid.
  - Curated Tangier highlights and customer reassurance trust badges.
- **Backend & DB Dependencies**: Calls `config.php`, queries `cities` table for the dropdown, queries `properties` with status `'approved'` joined with `images` and `cities`.
- **Routing**: Root entry point (`landinPage.php` or `/`).

### 4.2 Property Search & Exploration (`properties/search.php`)
- **Purpose**: Advanced search and discovery engine for properties with multiple viewing paradigms.
- **Key Components**:
  - Top Search Bar with location, property type, price limits, and period filters.
  - Filter Sidebar: Dynamic price range dual-slider, city checkboxes, property type radio buttons, rent duration selectors, and room counters.
  - Multi-View Switcher: Grid View (responsive 3-column cards), List View (horizontal detailed cards), and Map View.
  - Interactive Leaflet Map: Custom price markers, popup cards, fullscreen mode, geolocation button, custom zoom controls, and OSM Standard vs. Esri Satellite Hybrid layer switcher.
  - "Discover" Swipe Mode: Interactive modal offering Tinder-like card discovery (Like, Skip, Surprise Pick, Save, Share).
  - Favorites Toggle: Heart icon interactions synced to `localStorage`.
- **Backend & DB Dependencies**: Dynamic parameterized queries against `properties`, `cities`, `images`. Calculates bounds via `MIN(price)` and `MAX(price)`.
- **Routing**: `properties/search.php?location=...&type=...&min_price=...&view=map`.

### 4.3 Property Details (`detailsProperty.php`)
- **Purpose**: In-depth property presentation for prospective tenants.
- **Key Components**:
  - Image Gallery: Main featured image with clickable thumbnail selector.
  - Property Specification Grid: Price per duration, property type, room count, bathroom count, location, and full description.
  - Owner Profile Card: Landlord name and phone number.
  - WhatsApp Direct Inquiry Button: Computes internationalized Moroccan phone numbers (`212...`) and formats an automated French inquiry message containing property title, price, city, and platform URL.
  - Interactive Location Map: Leaflet display pinning property coordinates.
- **Backend & DB Dependencies**: Calls `Property::getPropertyDetailsForAdmin($id)` and `Property::getImagesByProperty($id)`.
- **Routing**: `detailsProperty.php?id={id_property}`.

### 4.4 Contact Us (`contact.php`)
- **Purpose**: Public communication and customer inquiry portal.
- **Key Components**: Name, email, subject, and message input fields; CSRF token validation; server-side error validation displays; success flash messages.
- **Backend & DB Dependencies**: Calls `ContactManager::sendMessage()` saving directly into the `messages` table.
- **Routing**: `contact.php`.

### 4.5 User Authentication (`login.php` & `register.php`)
- **Login (`login.php`)**: Authenticates users against `users` table via `password_verify()`. Features 60-second rate-limiting (max 5 attempts), CSRF validation, session regeneration, and role-based redirect routing.
- **Register (`register.php`)**: Creates new accounts with role restricted to `'tenant'` or `'owner'`. Enforces strict regex validation (name, email, complex password, phone, WhatsApp). Hashes passwords with `PASSWORD_BCRYPT`. Automatically logs user in and creates session upon creation.
- **Logout (`logout.php`)**: Unsets session data, destroys session cookie with expired timestamp, and calls `session_destroy()`.

### 4.6 Tenant Account Profile (`tanentProfile.php`)
- **Purpose**: Account overview for registered users with role `'tenant'`.
- **Key Components**: Welcome header, personal details display (Full Name, Email, Phone), Logout button.
- **Backend & DB Dependencies**: Reads user record from `users` table using `$_SESSION['user_id']`.

---

## 5. Owner Dashboard Audit

The Owner Dashboard is an isolated operational environment located in `/owner/` designed for landlords and property managers.

### 5.1 Architecture & Access Control
- **Layout**: Self-contained layout with dedicated CSS (`css/owner.css`), RTL orientation (`dir="rtl"`), and dedicated header/sidebar includes.
- **Guard**: `owner/includes/header.php` enforces:
  ```php
  if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'owner') {
      header('Location: ../login.php');
      exit();
  }
  ```

### 5.2 Available Features & Workflows
1. **My Properties Table (`owner/myPropertiy.php`)**:
   - Lists all properties belonging to the logged-in owner (`id_user = $_SESSION['user_id']`).
   - Displays primary thumbnail, price in MAD, property title, type/rooms/baths, city name, truncated description, approval status badge (`pending`, `approved`, `rejected`), and action buttons (View, Edit, Delete).
2. **View Property (`owner/viewPropertyOwner.php`)**:
   - Detailed inspection view showing full description, images gallery, address, and coordinates.
   - Note: Lacks ownership validation check on `$id`, creating an Insecure Direct Object Reference (IDOR) vulnerability.
3. **Edit Property (`owner/editeProperties.php`)**:
   - AJAX-powered modification form allowing updates to title, price, country, city, type, rent period, address, description, coordinates, rooms, and bathrooms.
   - Image manager: Allows selective deletion of existing images and uploading of new images.
   - Enforces a minimum of 2 images per property.
   - Wrapped in a database transaction (`beginTransaction`, `commit`, `rollBack`).
   - Important: Editing an approved property does NOT reset its status back to `pending`.
4. **Delete Property (`owner/deletePrpOwner.php`)**:
   - Deletes images from `uploads/properties/` disk storage using `unlink()`.
   - Deletes image records and property records from the database using parameterized queries enforcing ownership: `WHERE id_property = ? AND id_user = ?`.
   - Executed via HTTP GET without CSRF protection.

---

## 6. Admin Dashboard Audit

The Admin Dashboard is an isolated operational center located in `/admin/` designed for platform administrators.

### 6.1 Architecture & Access Control
- **Layout**: Self-contained layout using `css/admin.css`, RTL orientation, and dedicated header/sidebar includes.
- **Guard**: `admin/includes/header.php` enforces:
  ```php
  if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
      header('Location: ../login.php');
      exit();
  }
  ```

### 6.2 Available Features & Workflows
1. **Platform Analytics (`admin/admin-dashboard.php`)**:
   - Computes live aggregate metrics via `AdminDashboard` class (`classes/CalssadminDashboard.php`).
   - Metrics cards: Total Registered Users, Blocked Users, Total Properties, Approved Properties, Rejected Houses, Pending Review Properties, Total Messages, Unread Messages Count.
   - Displays recent unread messages table and latest 5 registered users.
2. **Property Inventory Management (`admin/managmentProperties.php`)**:
   - Global view of all properties submitted across the entire platform.
   - Displays property ID, thumbnail, title, price, room specs, owner name & email, city/country, coordinates, status badge.
   - Action controls: View (`viewProperty.php`), Validate/Approve (`validateProperty.php`), Reject (`rejectedProperty.php`), Delete (`deleteProperty.php`).
3. **Property Approval & Rejection**:
   - **Approve (`validateProperty.php`)**: Updates `properties.status = 'approved'`. Makes listing publicly visible in search and landing page.
   - **Reject (`rejectedProperty.php`)**: Updates `properties.status = 'rejected'`. Hides listing from public searches.
   - **Delete (`deleteProperty.php`)**: Unlinks image files from `uploads/properties/` and deletes records from `images` and `properties`.
4. **User Management (`admin/managmentUsers.php`)**:
   - Table of all platform users showing ID, Name, Email, Phone, WhatsApp, Role, Status (`active` or `blocked`), and Registration date.
   - **Block User (`blockUser.php`)**: Sets `users.status = 'blocked'`. Contains business rule preventing blocking fellow administrators.
   - **Unblock User (`unblockUser.php`)**: Sets `users.status = 'active'`.
   - **Promote Role (`setRole.php`)**: Promotes user role to `'admin'`.
   - **Delete User (`deleteUser.php`)**: Deletes user record; contains business rule preventing admin from deleting their own account (`$id !== $_SESSION['user_id']`). Deletion automatically cascades to properties and images via database foreign keys.
5. **Support Center (`admin/managmentMessages.php`)**:
   - Lists all inquiries submitted via public contact form.
   - Displays Sender, Email, Subject, Message body, Date, and Status (`read` or `unread`).
   - Actions: Mark as Read (`setReadMessages.php`), Mark as Unread (`setUnreadMessages.php`), Delete Message (`deleteMessages.php`).

---

## 7. Authentication & Authorization Analysis

### 7.1 Session Management
- **Configuration** (`config.php`):
  ```php
  session_set_cookie_params([
      'lifetime' => 0,               // Expires on browser close
      'path'     => '/',
      'secure'   => isset($_SERVER['HTTPS']),
      'httponly' => true,            // Mitigates cookie theft via XSS
      'samesite' => 'Strict'         // CSRF protection on first-party navigation
  ]);
  ```
- **Inactivity Timeout**: Configured for 1,800 seconds (30 minutes). After 30 minutes of inactivity, `$_SESSION['LAST_ACTIVITY']` triggers `session_unset()` and `session_destroy()`.
- **Session Regeneration**: Calls `session_regenerate_id(true)` upon successful login and registration to mitigate session fixation attacks.

### 7.2 Password Handling
- Stored using `password_hash($password, PASSWORD_BCRYPT)` in `register.php`.
- Verified using `password_verify($password, $user['password'])` in `classes/users.php`.
- Password complexity requirements enforced on registration: minimum 8 characters, at least one uppercase letter, at least one lowercase letter, at least one digit, and at least one special character (`preg_match('/[\W]/', $password)`).

### 7.3 Role Hierarchy & Access Mapping

| Role | Default Landing | Accessible Areas | Forbidden Areas |
| :--- | :--- | :--- | :--- |
| **Guest / Anonymous** | `landinPage.php` | Landing, Search, Details, Contact, Login, Register | Owner Dashboard, Admin Dashboard, Add Property, Tenant Profile |
| **`tenant`** | `tanentProfile.php` | Public Pages, Tenant Profile, Add Property (`add.php`) | Owner Dashboard (`/owner/*`), Admin Dashboard (`/admin/*`) |
| **`owner`** | `owner/myPropertiy.php` | Public Pages, Owner Dashboard (`/owner/*`), Add Property | Admin Dashboard (`/admin/*`) |
| **`admin`** | `admin/admin-dashboard.php` | Public Pages, Admin Dashboard (`/admin/*`) | Cannot access `/owner/*` due to strict equality check |

### 7.4 Authorization Implementation Flaws
- In `admin/validateProperty.php` and `admin/rejectedProperty.php`, the file executes directly without verifying `$_SESSION['user_role'] === 'admin'`.
- Several actions rely on `$_SERVER['HTTP_REFERER']` for redirects, which can be spoofed or stripped by browsers.
- Account status (`active` vs. `blocked`) is not checked during the login query in `classes/users.php`, allowing blocked users to authenticate unless checked downstream.

---

## 8. Business Logic Documentation

### 8.1 Property Submission & Auto-Role Escalation
- Any authenticated user (`tenant`, `owner`, or `admin`) can access `add.php` to list a property.
- When a user with the role **`tenant`** successfully uploads a property and uploads valid images, the system automatically executes:
  ```php
  // classes/Property.php, line 91
  if ($user_role === 'tenant' && $images_uploaded_successfully) {
      $update_user = $this->db->prepare("UPDATE users SET role = 'owner' WHERE id_user = ?");
      $update_user->execute([$user_id]);
      $_SESSION['user_role'] = 'owner';
  }
  ```
  **Business Rule**: A tenant is immediately and permanently upgraded to an `owner` upon listing their first property.

### 8.2 Property Approval Lifecycle
```mermaid
stateDiagram-v2
    [*] --> Pending: Owner submits property (add.php)
    Pending --> Approved: Admin validates (validateProperty.php)
    Pending --> Rejected: Admin rejects (rejectedProperty.php)
    Rejected --> Approved: Admin re-validates
    Approved --> Rejected: Admin revokes
    Approved --> [*]: Deleted by Owner / Admin
    Rejected --> [*]: Deleted by Owner / Admin
```
- Initial status upon creation is strictly `'pending'`.
- Only properties with status `'approved'` appear on the Public Landing Page (`landinPage.php`) and Search Engine (`properties/search.php`).
- If an owner edits an existing property via `owner/editeProperties.php`, the status remains unchanged (it is not reverted to pending).

### 8.3 Property Image Management Rules
- Minimum required images per property: **2 images**.
- Maximum allowed images per property: **10 images**.
- Maximum file size per image: **5 MB**.
- Allowed extensions: `jpg`, `jpeg`, `png`, `webp`.
- MIME type verification: Performed using `finfo_file(FILEINFO_MIME_TYPE)` against `image/jpeg`, `image/png`, `image/webp`.
- Storage directory: `uploads/properties/` with naming pattern `prop_{id_property}_{uniqid()}.{ext}`.
- Deletion cascade: Deleting a property unlinks all associated images from the filesystem.

### 8.4 User Account Restrictions
- An administrator cannot block another administrator (`admin/blockUser.php`).
- An administrator cannot delete their own account (`admin/deleteUser.php`).
- Deleting a user cascades via foreign keys to permanently delete all associated properties, images, notifications, and saved properties.

### 8.5 WhatsApp Inquiry Formatting
In `detailsProperty.php`, the owner's WhatsApp number is normalized:
- Any leading zero (`06...` or `07...`) is replaced with the Moroccan country code `212`.
- A formatted message template is generated with property title, price in MAD, city, and platform URL, then launched via `https://wa.me/{cleanPhone}?text={encodedMsg}`.

---

## 9. Database Schema Analysis

The database `rentora-db` consists of **8 tables** managed under MySQL / MariaDB.

### 9.1 Entity Relationship Diagram

```mermaid
erDiagram
    COUNTRIES ||--o{ CITIES : contains
    COUNTRIES ||--o{ PROPERTIES : "located in"
    CITIES ||--o{ PROPERTIES : "located in"
    USERS ||--o{ PROPERTIES : owns
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ SAVED_PROPERTIES : saves
    PROPERTIES ||--o{ IMAGES : has
    PROPERTIES ||--o{ SAVED_PROPERTIES : "bookmarked in"

    USERS {
        int id_user PK
        varchar name
        varchar email UK
        varchar password
        varchar phone
        varchar whatsapp
        enum role
        enum status
        timestamp created_at
    }

    PROPERTIES {
        int id_property PK
        varchar title
        text discription
        decimal price
        int rooms
        int bathrooms
        varchar type
        enum rent_type
        text address
        decimal latitude
        decimal longitude
        enum status
        timestamp created_at
        int id_user FK
        int id_country FK
        int id_city FK
    }

    IMAGES {
        int id_image PK
        varchar image_path
        timestamp created_at
        int id_property FK
    }

    CITIES {
        int id_city PK
        varchar city_name
        timestamp created_at
        int id_country FK
    }

    COUNTRIES {
        int id_country PK
        varchar country_name
        timestamp created_at
    }

    MESSAGES {
        int id_message PK
        varchar name
        varchar email
        varchar subject
        text message
        enum status
        timestamp created_at
    }

    NOTIFICATIONS {
        int id_notification PK
        varchar title
        text message
        tinyint is_read
        timestamp created_at
        int id_user FK
    }

    SAVED_PROPERTIES {
        int id PK
        int user_id FK
        int property_id FK
        timestamp created_at
    }
```

### 9.2 Comprehensive Table Specifications

#### 1. `users` (Current Rows: 10)
- `id_user` INT(11) AUTO_INCREMENT &bull; **PRIMARY KEY**
- `name` VARCHAR(150) NOT NULL
- `email` VARCHAR(150) NOT NULL &bull; **UNIQUE KEY**
- `password` VARCHAR(255) NOT NULL (Bcrypt hashed)
- `phone` VARCHAR(30) NOT NULL
- `whatsapp` VARCHAR(20) NULL (Schema in DDL specifies `watssap VARCHAR(30)`)
- `role` ENUM('tenant', 'owner', 'admin') DEFAULT 'tenant'
- `status` ENUM('active', 'blocked') DEFAULT 'active'
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

#### 2. `properties` (Current Rows: 19)
- `id_property` INT(11) AUTO_INCREMENT &bull; **PRIMARY KEY**
- `title` VARCHAR(255) NOT NULL
- `discription` TEXT NOT NULL *(Note legacy typo: `discription` instead of `description`)*
- `price` DECIMAL(12,2) NOT NULL
- `rooms` INT(11) NOT NULL
- `bathrooms` INT(11) NOT NULL
- `type` VARCHAR(100) NOT NULL ('Apartment', 'Villa', 'Studio', 'Commercial', 'House')
- `rent_type` ENUM('daily', 'weekly', 'monthly') DEFAULT 'monthly'
- `address` TEXT NOT NULL
- `latitude` DECIMAL(10,8) NULL
- `longitude` DECIMAL(11,8) NULL
- `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending' &bull; **INDEX** (`idx_properties_status`)
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `id_user` INT(11) NOT NULL &bull; **FOREIGN KEY** -> `users(id_user)` ON DELETE CASCADE
- `id_country` INT(11) NOT NULL &bull; **FOREIGN KEY** -> `countries(id_country)` ON DELETE CASCADE
- `id_city` INT(11) NOT NULL &bull; **FOREIGN KEY** -> `cities(id_city)` ON DELETE CASCADE
- **Composite Index**: `idx_properties_search_composite (status, type, rent_type, price)`

#### 3. `images` (Current Rows: 53)
- `id_image` INT(11) AUTO_INCREMENT &bull; **PRIMARY KEY**
- `image_path` VARCHAR(255) NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `id_property` INT(11) NOT NULL &bull; **FOREIGN KEY** -> `properties(id_property)` ON DELETE CASCADE

#### 4. `cities` (Current Rows: 1)
- `id_city` INT(11) AUTO_INCREMENT &bull; **PRIMARY KEY**
- `city_name` VARCHAR(100) NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `id_country` INT(11) NOT NULL &bull; **FOREIGN KEY** -> `countries(id_country)` ON DELETE CASCADE

#### 5. `countries` (Current Rows: 1)
- `id_country` INT(11) AUTO_INCREMENT &bull; **PRIMARY KEY**
- `country_name` VARCHAR(100) NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

#### 6. `messages` (Current Rows: 9)
- `id_message` INT(11) AUTO_INCREMENT &bull; **PRIMARY KEY**
- `name` VARCHAR(150) NOT NULL
- `email` VARCHAR(150) NOT NULL
- `subject` VARCHAR(255) NOT NULL
- `message` TEXT NOT NULL
- `status` ENUM('unread', 'read') DEFAULT 'unread'
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

#### 7. `notifications` (Current Rows: 0)
- `id_notification` INT(11) AUTO_INCREMENT &bull; **PRIMARY KEY**
- `title` VARCHAR(255) NOT NULL
- `message` TEXT NOT NULL
- `is_read` TINYINT(1) DEFAULT 0
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `id_user` INT(11) NOT NULL &bull; **FOREIGN KEY** -> `users(id_user)` ON DELETE CASCADE

#### 8. `saved_properties` (Current Rows: 0)
- `id` INT(11) AUTO_INCREMENT &bull; **PRIMARY KEY**
- `user_id` INT(11) NOT NULL &bull; **FOREIGN KEY** -> `users(id_user)` ON DELETE CASCADE
- `property_id` INT(11) NOT NULL &bull; **FOREIGN KEY** -> `properties(id_property)` ON DELETE CASCADE
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Constraints**: UNIQUE KEY `uq_saved_properties_user_property (user_id, property_id)`, INDEX `idx_saved_properties_property (property_id)`

---

## 10. Backend Architecture Analysis

### 10.1 Code Structure & Organization
The backend is structured into procedural controller-view hybrids in the root and dashboard subdirectories, supported by 5 classes in `classes/`:
- `classes/Database.php`: Implements PDO connection handling with error logging.
- `classes/users.php`: Handles user email checking, registration, authentication verification, and full user retrieval.
- `classes/Property.php`: Encapsulates property storage (`save()`), detail queries, admin joins, and owner listings.
- `classes/CalssadminDashboard.php`: Compiles quantitative KPI aggregates and recent unread message queues.
- `classes/ContactManager.php`: Handles message insertion into `messages`.

### 10.2 Architectural Coupling & Limitations
1. **View-Controller Conflation**: Pages such as `add.php`, `login.php`, `register.php`, `owner/editeProperties.php`, and `properties/search.php` contain input parsing, validation logic, SQL construction, image handling, and HTML rendering within the same file.
2. **Hardcoded Database Credentials**: `classes/Database.php` stores plaintext credentials directly in source code instead of using environment configuration files (`.env`).
3. **Session Reliance**: Logic relies heavily on PHP superglobals (`$_SESSION`, `$_GET`, `$_POST`, `$_FILES`), preventing native decoupling into stateless API endpoints without refactoring to token-based authentication (such as Laravel Sanctum).
4. **Error Handling Architecture**: Exceptions are written to flat files (`erreurs/erreurs.log`). If a database error occurs, execution terminates via `die()`, returning raw text or unformatted JSON.

---

## 11. Frontend Architecture Analysis

### 11.1 Layout Independence
The application has three completely isolated presentation layers that do not share layout files:
1. **Public Website**:
   - Header: `includes/header.php` (Includes desktop navigation, logo SVG, mobile drawer overlay, and account button).
   - Footer: `includes/footer.php` (Includes brand description, quick links, Instagram social link, and copyright notice).
   - Typography: *Plus Jakarta Sans* and *Playfair Display*.
2. **Owner Dashboard**:
   - Header: `owner/includes/header.php` (Displays "Owner Dashboard", hamburger toggle, and RTL alignment).
   - Sidebar: `owner/includes/sidebar.php` (Logo, "My Properties", "Add Property", "Contact Support", "Visit Site", "Logout").
   - Styling: `css/owner.css`.
3. **Admin Dashboard**:
   - Header: `admin/includes/header.php` (Displays "Admin Dashboard", hamburger toggle, RTL alignment).
   - Sidebar: `admin/includes/sidebar.php` (Logo, "Dashboard", "Manage Properties", "Manage Users", "Support Center", "Visit Site", "Logout").
   - Styling: `css/admin.css`.

### 11.2 JavaScript & Client Interactions
- **Vanilla DOM Manipulation**: Vanilla event listeners manage mobile drawers, image gallery thumbnail switching, and alert auto-dismissal.
- **AJAX Submissions**: `add.php` and `owner/editeProperties.php` submit multipart `FormData` via `fetch()` and parse JSON validation error responses without reloading the page.
- **Leaflet Map Component**:
  - `properties/search.php` features an advanced Leaflet integration with custom DOM pin badges, interactive popup cards, dedicated `labelsPane` (`zIndex: 450`, `pointer-events: none`), and satellite imagery layers.
  - Controls include Geolocation (`navigator.geolocation`), Fullscreen API, custom zoom buttons, and Esri Hybrid layer toggle.
  - Legacy views (`detailsProperty.php`, `admin/viewProperty.php`, `owner/viewPropertyOwner.php`, `add.php`) use `js/add-property.js`, `js/admin.js`, and `js/owner.js`.

---

## 12. Dependencies & Security Audit

### 12.1 Dependency Inventory

| Dependency | Version / Source | Usage |
| :--- | :--- | :--- |
| **Leaflet.js** | 1.9.4 (CDN) | Interactive mapping on search, property details, and listing forms |
| **Leaflet Fullscreen** | 2.4.0 (CDN) | Fullscreen map control plugin in owner/admin views |
| **Tailwind CSS** | CDN (Play runtime) | Utility styling on `landinPage.php` and `properties/search.php` |
| **Font Awesome** | 6.4.0 (cdnjs) | UI vector iconography across all three layouts |
| **Google Fonts** | Google Web Fonts CDN | *Plus Jakarta Sans*, *Playfair Display*, *Inter* |
| **Esri ArcGIS Tiles** | Esri Public REST CDN | Aerial satellite imagery, transportation, and boundaries overlays |
| **OpenStreetMap** | OpenStreetMap Foundation | Standard map tiles |
| **IP-API** | `ip-api.com` (HTTP) | Fallback geolocation resolver in `js/add-property.js` |

### 12.2 Security Findings & Vulnerability Assessment

#### [CRITICAL] 1. Missing Authorization Guards on Admin Action Endpoints
- **Files**: `admin/validateProperty.php`, `admin/rejectedProperty.php`
- **Impact**: Neither file verifies `$_SESSION['user_role'] === 'admin'`. Any unauthenticated user or tenant who visits `admin/validateProperty.php?id=X` can approve or reject properties.
- **Remediation in Laravel**: Secure all admin mutation endpoints behind `auth:sanctum` and role-checking authorization middleware (e.g., `can:manage-properties` or `RoleMiddleware:admin`).

#### [HIGH] 2. State-Changing Operations via HTTP GET (CSRF Vulnerability)
- **Files**: `admin/deleteProperty.php`, `admin/validateProperty.php`, `admin/rejectedProperty.php`, `admin/blockUser.php`, `admin/unblockUser.php`, `admin/setRole.php`, `admin/deleteUser.php`, `admin/setReadMessages.php`, `admin/setUnreadMessages.php`, `admin/deleteMessages.php`, `owner/deletePrpOwner.php`
- **Impact**: Destructive operations (deleting users, deleting properties, granting admin privileges) are triggered via simple GET requests with URL query parameters without CSRF tokens. An attacker can trick an authenticated admin into clicking a link or loading an image tag (`<img src="...">`) that deletes properties or promotes accounts.
- **Remediation in Laravel**: Convert all state-altering operations into explicit `POST`, `PUT`, `PATCH`, or `DELETE` API routes protected by CSRF tokens or Sanctum bearer tokens.

#### [HIGH] 3. Insecure Direct Object Reference (IDOR) in Owner Dashboard
- **File**: `owner/viewPropertyOwner.php`
- **Impact**: Queries `Property::getPropertyDetailsForAdmin($id)` without verifying that `p.id_user === $_SESSION['user_id']`. Any registered owner can view the private property details of other owners.
- **Remediation in Laravel**: Enforce ownership via Laravel Eloquent Policies: `$this->authorize('view', $property)`.

#### [MEDIUM] 4. Plaintext Database Credentials in Version Control
- **File**: `classes/Database.php`
- **Impact**: Database connection details (host, database name, username, password) are hardcoded directly in the PHP file.
- **Remediation in Laravel**: Store all environment credentials strictly in `.env`, using `config/database.php` with `.env.example` committed to version control.

#### [MEDIUM] 5. Unauthorized Scraped Google Maps Tile Usage
- **Files**: `js/add-property.js`, `js/admin.js`, `js/owner.js`
- **Impact**: Directly requests tiles from `https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}` without an API key. This violates Google Maps Platform Terms of Service and risks IP-based blacklisting or broken imagery.
- **Remediation**: Migrate all legacy views to the compliant Esri World Imagery + OpenStreetMap provider architecture already implemented in `properties/search.php`.

#### [LOW] 6. Lack of Account Status Check on Authentication
- **File**: `classes/users.php` (line 58)
- **Impact**: The query checks email and password but does not verify whether `status === 'active'`. A user marked as `'blocked'` by an admin can still authenticate.

---

## 13. Technical Debt & Code Quality Assessment

1. **Database Schema Typographical Inconsistencies**:
   - Column `properties.discription` is misspelled throughout the database and queries instead of `description`.
   - Column `users.watssap` is defined in DDL, while application code references both `whatsapp` and `watssap`.
2. **Missing Backend Synchronization for Favorites**:
   - The database contains a complete `saved_properties` table with foreign key constraints, but the frontend currently persists bookmarks only in browser `localStorage`.
3. **Repeated Direct SQL Queries**:
   - Cities and properties are repeatedly queried using raw SQL queries with varying column aliases across `landinPage.php`, `index.php`, `properties/search.php`, and `classes/Property.php`.
4. **Duplicate Classes & File Naming Conventions**:
   - `classes/CalssadminDashboard.php` contains a typographical error in the filename (`Calss...`).
   - Case sensitivity mismatch in includes: `require_once '../classes/property.php'` vs. `classes/Property.php` (can cause fatal errors when deployed to case-sensitive Linux server environments).

---

## 14. Migration Readiness Assessment

### 14.1 Feasibility Score: High
The Rentora platform has a well-defined domain model, clean separation between user roles, and established database relationships. Its monolithic design can be migrated to a modern decoupled stack without functional degradation.

### 14.2 Component Classification Matrix

```mermaid
quadrantChart
    title Migration Effort vs. Architectural Risk
    x-axis Low Technical Risk --> High Technical Risk
    y-axis Low Migration Effort --> High Migration Effort
    quadrant-1 Complex Rework Needed
    quadrant-2 Refactoring Required
    quadrant-3 Direct Migration
    quadrant-4 Architectural Adaptation
    "Database Schema": [0.2, 0.2]
    "Authentication (Sanctum)": [0.35, 0.3]
    "Contact & Messages API": [0.25, 0.25]
    "Admin Dashboard Metrics": [0.3, 0.4]
    "Owner Property CRUD": [0.45, 0.55]
    "Search & Filter Engine": [0.75, 0.65]
    "Interactive Leaflet Hybrid Map": [0.8, 0.75]
    "Multi-Image Upload Pipeline": [0.65, 0.5]
    "Auto-Role Promotion Logic": [0.5, 0.4]
```

#### A. Direct Migration (Low Effort, Low Risk)
- **Database Schema**: Tables (`users`, `properties`, `images`, `cities`, `countries`, `messages`, `notifications`, `saved_properties`) map directly to Laravel Eloquent Models and Migrations.
- **Authentication**: Bcrypt password hashes are natively compatible with Laravel's `Hash::make()` and `Hash::check()`. Existing user accounts can be migrated with zero password resets required.
- **Support Messages**: The `ContactManager` maps cleanly to an API controller with Form Request validation and notifications.

#### B. Architectural Adaptation (Moderate Effort, Managed Risk)
- **Session to Token Authentication**: Transition from PHP session cookies to Laravel Sanctum bearer tokens or SPA cookie-based session tokens.
- **Role Guards to Gates & Policies**: Replace procedural `if ($_SESSION['user_role'] !== 'admin')` checks with Laravel Gates, Policies, and Route Middleware (`EnsureUserIsAdmin`, `EnsureUserIsOwner`).
- **File Storage**: Migrate `uploads/properties/` to Laravel's `Storage::disk('public')` disk driver, preserving file paths or generating structured storage URLs.

#### C. Complex Rework & High Attention Areas (High Effort, High Value)
- **Leaflet Map Integration in React**: Port the dual-layer Leaflet + Esri Hybrid mapping engine from vanilla JS into React (`react-leaflet` or vanilla Leaflet container ref) while maintaining smooth zooming, custom pin badges, popup cards, fullscreen, and geolocation.
- **Search & Filter Parameter State**: Synchronize URL query parameters (`location`, `type`, `min_price`, `max_price`, `rent_period`, `sort`, `view`) with React Router and React Query/Zustand state management.
- **Property Auto-Promotion Pipeline**: Ensure the exact business rule where a `tenant` is promoted to an `owner` upon property creation is preserved inside a database transaction in the Laravel Property Store service.

---

## 15. Migration Roadmap & Recommendations for Phase 1

### 15.1 Target Architecture Topology

```mermaid
graph TD
    subgraph Frontend ["React SPA (Vite + TypeScript)"]
        PublicApp["Public Website Routes\n(/, /search, /property/:id, /contact)"]
        OwnerApp["Owner Dashboard Routes\n(/owner/properties, /owner/property/add)"]
        AdminApp["Admin Dashboard Routes\n(/admin/overview, /admin/properties, /admin/users)"]
        AuthContext["Auth State & Role Management\n(Zustand / Context API)"]
    end

    subgraph Backend ["Laravel 11 REST API"]
        Sanctum["Laravel Sanctum\nToken / Cookie Auth"]
        Middleware["Role & Status Middleware\n(Admin, Owner, ActiveOnly)"]
        
        subgraph API_Controllers ["API Controllers (/api/v1)"]
            AuthController["AuthController"]
            PropertyController["PropertyController"]
            SearchController["SearchController"]
            OwnerController["OwnerPropertyController"]
            AdminPropController["AdminPropertyController"]
            AdminUserController["AdminUserController"]
            ContactController["ContactController"]
            SavedController["SavedPropertyController"]
        end
        
        StorageDriver["Storage Disk\n(public/properties)"]
        Eloquent["Eloquent ORM\n(Models & Relationships)"]
    end

    subgraph Database ["Relational Database"]
        MySQL[(MySQL / MariaDB / PostgreSQL)]
    end

    PublicApp -->|REST / JSON| API_Controllers
    OwnerApp -->|Bearer Auth| Sanctum
    AdminApp -->|Bearer Auth| Sanctum
    Sanctum --> Middleware
    Middleware --> API_Controllers
    API_Controllers --> Eloquent
    API_Controllers --> StorageDriver
    Eloquent --> MySQL
```

### 15.2 Step-by-Step Recommendations for Phase 1

#### 1. Backend API (Laravel 11)
- **Database Migrations**: Generate standard Laravel migration files matching the existing schema types. Correct legacy column naming gracefully using Eloquent accessors/mutators (e.g., alias `description` to `discription` to maintain legacy schema compatibility if desired, or run a clean migration rename).
- **Authentication**: Implement Laravel Sanctum for SPA cookie authentication or API tokens. Implement endpoints:
  - `POST /api/v1/auth/login` (Includes check for `status === 'active'`)
  - `POST /api/v1/auth/register` (Role restricted to tenant/owner)
  - `POST /api/v1/auth/logout`
  - `GET /api/v1/auth/me`
- **Resource Controllers & Route Groups**:
  - Public Routes: Properties catalog, search with multi-filters, property details, city listings, contact submission.
  - Owner Routes (`auth:sanctum`, `role:owner`): Index owned properties, store new property, show owned property, update owned property, delete owned property.
  - Admin Routes (`auth:sanctum`, `role:admin`): Platform stats KPI endpoint, list all properties, approve/reject property, list users, block/unblock user, promote user, list/read/delete support messages.
  - User Favorites Routes (`auth:sanctum`): Connect the existing `saved_properties` table to `POST /api/v1/properties/{id}/save` and `GET /api/v1/saved-properties`.

#### 2. Frontend SPA (React 18+ with TypeScript & Vite)
- **Layout Independence**: Replicate the exact three independent layouts:
  - `PublicLayout`: Public navigation header, content outlet, public footer.
  - `OwnerLayout`: Dedicated RTL owner header, collapsible sidebar, main dashboard canvas.
  - `AdminLayout`: Dedicated RTL admin header, admin navigation sidebar, analytics canvas.
- **Design System Fidelity**: Port the Tailwind configuration tokens (forest green `#0f382c`, champagne gold `#C2A980`, cream `#faf8f5`, slate `#1B2533`) and typography styles directly into `tailwind.config.js`.
- **Component Architecture**:
  - `PropertyCard`: Reusable across Landing, Search Grid, and Favorites.
  - `PropertyMap`: High-performance React Leaflet wrapper with custom DOM price markers, fullscreen toggle, geolocation, and dual Standard/Satellite Hybrid layers.
  - `DiscoveryModal`: Tinder-style interactive swipe card discovery component.
  - `ImageGallery`: Main image viewer with responsive thumbnail selector and full preview.
  - `OwnerPropertyForm`: Multi-image drag-and-drop uploader with image preview, deletion flags, and Leaflet location picker.

---

## 16. Audit Verification & Sign-Off

- **Audit Date**: 2026-11-22
- **Audit Methodology**: Static source code analysis &bull; Schema structure evaluation &bull; Runtime behavior validation via headless browser CDP &bull; Log file review.
- **Workspace State**: 100% untouched. No project files, database tables, or server configurations were modified during this audit.
- **Phase 0 Status**: **COMPLETE**. Proceeding to Phase 1 upon confirmation.
