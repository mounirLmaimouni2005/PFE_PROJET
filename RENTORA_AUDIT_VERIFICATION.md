# RENTORA — Phase 0.1: Audit Verification & Architecture Validation Report
**Phase:** 0.1 Independent Audit Verification  
**Evaluation Target:** `RENTORA_ARCHITECTURE_AUDIT.md` vs. Active Codebase & MySQL Database (`rentora-db`)  
**Date:** 2026-11-22  
**Status:** Complete &bull; Read-Only Analysis &bull; Zero Source Code or Schema Mutations Executed  

---

## 1. Executive Summary

This document constitutes an independent, rigorous architectural verification of the findings, specifications, and assessments documented in `RENTORA_ARCHITECTURE_AUDIT.md`.

Every listed file, public view, owner/admin dashboard module, database table, column, index, foreign key, session mechanism, business rule, and security vulnerability was tested directly against the live project source code and the active MySQL instance (`rentora-db`).

### Key Verification Highlights
1. **Source Code Structure**: 100% of the 44 PHP application files, 4 custom stylesheets, 5 client-side JavaScript scripts, and 3 SQL migration scripts are verified to exist and match the documented locations.
2. **Database Row Counts**: Verified to be **100% current live counts**, not historical snapshots:
   - `cities`: 1 &bull; `countries`: 1 &bull; `images`: 53 &bull; `messages`: 9 &bull; `notifications`: 0 &bull; `properties`: 19 &bull; `saved_properties`: 0 &bull; `users`: 10.
3. **Major Database Discrepancy Discovered**:
   - While the historical DDL file (`databaseMPD/databaseMpd.sql`) specified `FOREIGN KEY ... ON DELETE CASCADE` across all tables, the **active live database** enforces actual foreign key constraints **only on the `saved_properties` table**.
   - Tables `properties`, `images`, `cities`, and `notifications` possess ordinary B-Tree indexes named `KEY fk_...` but **lack database-level foreign key constraints**. Consequently, database-level cascading deletes do not occur automatically for properties or images; cascading must be explicitly managed by application code.
4. **Security Gaps Verified**:
   - The absence of role authorization checks in `admin/validateProperty.php` and `admin/rejectedProperty.php` was confirmed.
   - Pervasive use of unauthenticated/unprotected HTTP GET requests for state-altering operations was confirmed across 11 distinct admin and owner endpoints.
   - IDOR vulnerability in `owner/viewPropertyOwner.php` was confirmed.
5. **New Gaps Identified**:
   - In `detailsProperty.php` and `admin/viewProperty.php`, the WhatsApp contact URL generates a link to `viewProperty.php?id=...`, which does not exist in the root directory (broken link).
   - Session variable mismatch between `$_SESSION['user_role']` and `$_SESSION['role']` in `add.php`.
   - Broken redirect paths in `admin/unblockUser.php` (`header("Location: login.php")`) and `owner/viewPropertyOwner.php` (`header("Location: managementProperties.php")`).

---

## 2. Verification Classification Framework

Each audited finding is categorized using the following evaluation taxonomy:
- **`[VERIFIED]`**: Confirmed exactly as stated against source code and active database.
- **`[INCORRECT]`**: Stated incorrectly in the original audit; requires explicit factual correction.
- **`[PARTIALLY VERIFIED]`**: Accurate in core intent, but inaccurate or incomplete in specific technical details.
- **`[NOT VERIFIED]`**: Cannot be confirmed or substantiated by existing code or database structures.
- **`[MISSING FROM ORIGINAL AUDIT]`**: Existing feature, bug, vulnerability, or behavior that was omitted from the initial report.

---

## 3. Comprehensive Verification Matrix

| Area | Finding / Specification | Status | Supporting File / Object & Line | Notes / Evidence |
| :--- | :--- | :--- | :--- | :--- |
| **Files** | 44 PHP application files in root, `admin/`, `owner/`, `classes/`, `content/`, `includes/`, `properties/` | `VERIFIED` | Project Root | Verified via recursive filesystem probe; 44 of 44 PHP files confirmed. |
| **Files** | Static asset images & upload directories | `VERIFIED` | `assets/images/`, `uploads/properties/` | Verified 53 images in `uploads/properties/` and 49 assets in `assets/images/`. |
| **DB** | Live database table count = 8 tables | `VERIFIED` | `rentora-db` (MySQL) | `cities, countries, images, messages, notifications, properties, saved_properties, users`. |
| **DB** | Table row counts match live database exactly | `VERIFIED` | `rentora-db` | Queried live: cities(1), countries(1), images(53), messages(9), notifications(0), properties(19), saved_properties(0), users(10). |
| **DB** | Foreign key constraints and cascading deletes | `PARTIALLY VERIFIED` | `SHOW CREATE TABLE properties`, `images`, `cities` | **Correction Needed**: Only `saved_properties` has active FK constraints. `properties`, `images`, and `cities` have only indexes (`KEY fk_...`). |
| **DB** | Legacy column misspelling: `properties.discription` | `VERIFIED` | `properties` table schema | Confirmed `discription text NOT NULL`. |
| **DB** | Column name in `users`: `whatsapp` vs `watssap` | `PARTIALLY VERIFIED` | `users` table schema | Live table uses `whatsapp varchar(20)`. The typo `watssap` exists only in historical `databaseMpd.sql`. |
| **DB** | Composite index `idx_properties_search_composite` | `VERIFIED` | `properties` table schema | `KEY idx_properties_search_composite (status, type, rent_type, price)`. |
| **Auth** | Password hashing with Bcrypt | `VERIFIED` | `register.php`: line 109 &bull; `classes/users.php`: line 69 | Uses `password_hash($password, PASSWORD_BCRYPT)` and `password_verify()`. |
| **Auth** | Inactivity session timeout (30 minutes) | `VERIFIED` | `config.php`: lines 28-40 | Configured with `$timeout_duration = 1800;` resetting on `$_SESSION['LAST_ACTIVITY']`. |
| **Auth** | Session regeneration on login & register | `VERIFIED` | `login.php`: line 75 &bull; `register.php`: line 123 | `session_regenerate_id(true)` executed upon successful authentication. |
| **Auth** | User account status (`blocked` vs `active`) unchecked on login | `VERIFIED` | `classes/users.php`: line 58 | `SELECT id_user, name, password, role FROM users WHERE email = ?` does not check `status`. |
| **Auth** | Session key mismatch between `user_role` and `role` | `MISSING FROM ORIGINAL AUDIT` | `add.php`: line 209 vs `login.php`: line 80 | `login.php` sets `$_SESSION['user_role']`, but `add.php` reads `$_SESSION['role'] ?? 'tenant'`. |
| **Public** | Landing Page dynamic Moroccan cities filter | `VERIFIED` | `landinPage.php`: lines 11-12 | Queries `SELECT id_city, city_name FROM cities ORDER BY city_name ASC`. |
| **Public** | Search Page multi-view (Grid, List, Map) | `VERIFIED` | `properties/search.php`: lines 20-23, 697-720 | Supports `grid`, `list`, `map` without page reloads. |
| **Public** | Search Leaflet Map with Esri Hybrid overlay | `VERIFIED` | `properties/search.php`: lines 2220-2260 | Configured with `labelsPane` (`zIndex: 450`, `pointerEvents: 'none'`) and Esri Reference layers. |
| **Public** | Search Favorites persistence in `localStorage` | `VERIFIED` | `properties/search.php`: lines 2082, 2614 | Syncs to `localStorage.getItem('rentora_favorites')` instead of `saved_properties` table. |
| **Public** | WhatsApp click-to-chat inquiry link broken URL | `MISSING FROM ORIGINAL AUDIT` | `detailsProperty.php`: line 53 &bull; `admin/viewProperty.php`: line 66 | Link points to `viewProperty.php?id={base64}` which does not exist in root (broken link). |
| **Owner** | Role guard: redirects non-owners to login | `VERIFIED` | `owner/includes/header.php`: lines 8-11 | `if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'owner')`. |
| **Owner** | My Properties listing filtered by logged-in user | `VERIFIED` | `owner/myPropertiy.php`: line 8 &bull; `classes/Property.php`: 177 | Queries `p.id_user = :owner_id`. |
| **Owner** | Property edit ownership check & transaction | `VERIFIED` | `owner/editeProperties.php`: lines 83-105 | Enforces `WHERE id_property = ? AND id_user = ?` inside a PDO transaction. |
| **Owner** | Property edit does not revert status to pending | `VERIFIED` | `owner/editeProperties.php`: line 86 | Update query omits `status`, leaving approved properties approved after modification. |
| **Owner** | IDOR vulnerability on Property View | `VERIFIED` | `owner/viewPropertyOwner.php`: line 17 | Calls `getPropertyDetailsForAdmin($id)` with no owner verification. |
| **Owner** | Broken redirect path on missing ID | `MISSING FROM ORIGINAL AUDIT` | `owner/viewPropertyOwner.php`: line 15 | Redirects to `managementProperties.php` which does not exist in `/owner/` (causes 404). |
| **Owner** | Property deletion via HTTP GET without CSRF | `VERIFIED` | `owner/deletePrpOwner.php`: line 11 | Destructive operation executed on GET request. |
| **Admin** | Admin Dashboard analytics KPI calculations | `VERIFIED` | `classes/CalssadminDashboard.php`: lines 17-130 | Aggregates users, blocked users, approved, pending, rejected, and message counts. |
| **Admin** | Missing authorization on Property Approval & Rejection | `VERIFIED` | `admin/validateProperty.php`: line 4 &bull; `admin/rejectedProperty.php`: line 5 | Files lack admin role guards; accessible unauthenticated. |
| **Admin** | Admin cannot block another admin | `VERIFIED` | `admin/blockUser.php`: lines 18-19 | `if ($user && $user['role'] === 'admin') { ... "You cannot block an administrator." }`. |
| **Admin** | Admin cannot delete own account | `VERIFIED` | `admin/deleteUser.php`: lines 20-24 | `if ($id === $_SESSION['user_id']) { ... "You cannot delete your own account." }`. |
| **Admin** | User promotion only allows promotion to Admin | `VERIFIED` | `admin/setRole.php`: lines 22-29 | `UPDATE users SET role = 'admin' WHERE id_user = :id`. No demotion mechanism exists. |
| **Admin** | Broken redirect in unblock user script | `MISSING FROM ORIGINAL AUDIT` | `admin/unblockUser.php`: line 6 | On failure redirects to `login.php` (relative path `admin/login.php` -> 404). |
| **Admin** | Malformed log path in message deletion | `MISSING FROM ORIGINAL AUDIT` | `admin/deleteMessages.php`: line 24 | `$errorPath = __DIR__ . '../erreurs/erreurs.log';` (missing `/` separator). |
| **Rules** | Tenant automatically promoted to Owner on property listing | `VERIFIED` | `classes/Property.php`: lines 91-98 &bull; `add.php`: lines 215-224 | `UPDATE users SET role = 'owner' WHERE id_user = ?` on successful listing. |
| **Rules** | Image upload limits: min 2, max 10, max 5MB, MIME validated | `VERIFIED` | `add.php`: lines 128-164 | Validates count (2-10), size (<= 5MB), and MIME types (`finfo_file`). |
| **Rules** | Property approval status lifecycle: `pending` -> `approved` / `rejected` | `VERIFIED` | `properties` schema &bull; `admin/validateProperty.php` &bull; `admin/rejectedProperty.php` | Default `'pending'`, only `'approved'` displayed on public landing and search. |
| **Security** | Scraped Google Maps tiles in legacy views | `VERIFIED` | `js/add-property.js`: 15 &bull; `js/admin.js`: 18 &bull; `js/owner.js`: 24 | Scrapes `mt1.google.com/vt/lyrs=y...` without API key. |
| **Security** | Hardcoded database credentials | `VERIFIED` | `classes/Database.php`: lines 5-8 | Plaintext credentials stored directly in version-controlled PHP class. |
| **Security** | Plain HTTP IP-API external geolocation call | `MISSING FROM ORIGINAL AUDIT` | `js/add-property.js`: line 88 | Calls unencrypted `http://ip-api.com/json/` as GPS fallback. |

---

## 4. Verification of Public Website Pages & Workflows

### 4.1 `landinPage.php`
- **Classification**: `[VERIFIED]`
- **Findings**:
  - The page serves as the primary modern landing page.
  - Generates Moroccan cities dropdown from the database: `SELECT id_city, city_name FROM cities ORDER BY city_name ASC` (`cities` table currently contains 1 row: Tangier).
  - Queries approved properties: `SELECT p.*, c.city_name, i.image_path FROM properties p ... WHERE p.status = 'approved' ... LIMIT 9`.
  - Integrates `includes/header.php` (transparent hero variant) and `includes/footer.php`.

### 4.2 `properties/search.php`
- **Classification**: `[VERIFIED]`
- **Findings**:
  - Contains advanced multi-faceted search query builder with parameterized inputs for `location`, `type`, `min_price`, `max_price`, `rent_period`, and `sort`.
  - Computes dynamic price bounds via `SELECT MIN(price), MAX(price) FROM properties WHERE status = 'approved'`.
  - View toggling between Grid, List, and Map operates entirely client-side without page reloads.
  - Leaflet Map implements:
    - Custom HTML pin markers (`.rentora-map-pin`) with formatted MAD prices.
    - Custom Leaflet pane `labelsPane` (`zIndex: 450`, `pointerEvents: 'none'`) overlaying Esri Transportation and Boundaries over Esri World Imagery.
    - Native Browser Fullscreen API and HTML5 Geolocation API with blue accuracy ring.
  - Favorites/Bookmarks are saved in `localStorage.getItem('rentora_favorites')` and do not communicate with the backend `saved_properties` table.

### 4.3 `detailsProperty.php`
- **Classification**: `[PARTIALLY VERIFIED]` / `[MISSING FROM ORIGINAL AUDIT]`
- **Findings**:
  - Verified image gallery, specification grid, owner profile card, and Leaflet location coordinates display.
  - **Discrepancy Discovered**: Line 53 computes:
    ```php
    $encodedId = base64_encode($property['id_property']);
    $propertyUrl = "http://localhost/project_pfe/viewProperty.php?id=" . $encodedId;
    ```
    The generated WhatsApp inquiry message links to `http://localhost/project_pfe/viewProperty.php`, which **does not exist in the root directory**. Clicking this link results in a 404 error. The actual public view is `detailsProperty.php`. This must be corrected during migration to `/properties/{id}`.

### 4.4 `contact.php`
- **Classification**: `[VERIFIED]`
- **Findings**:
  - Validates CSRF token: `$_POST['csrf_token'] === $_SESSION['csrf_token']`.
  - Sanitizes and validates name (>= 3 chars), email (`FILTER_VALIDATE_EMAIL`), subject (non-empty), and message (>= 10 chars).
  - Uses `ContactManager` class to insert records into `messages` table with default status `'unread'`.

### 4.5 `login.php` & `register.php`
- **Classification**: `[VERIFIED]`
- **Findings**:
  - `login.php`: Rate-limits login attempts (maximum 5 attempts per 60 seconds per session). Regenerates session ID on success. Sets `$_SESSION['user_id']`, `$_SESSION['user_name']`, and `$_SESSION['user_role']`.
  - `register.php`: Restricts selectable roles to `['tenant', 'owner']`. Enforces complex password validation regex. Hashes password via `PASSWORD_BCRYPT`. Logs user in immediately and sets session.

### 4.6 `tanentProfile.php`
- **Classification**: `[VERIFIED]`
- **Findings**:
  - Simple profile viewer checking `if (!isset($_SESSION['user_id']))`. Displays name, email, and phone.

---

## 5. Verification of Owner Dashboard Features & Security Guards

### 5.1 Access Guard
- **Classification**: `[VERIFIED]`
- **Code Reference**: `owner/includes/header.php` lines 8-11 and `owner/includes/sidebar.php` lines 3-5:
  ```php
  if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'owner') {
      header('Location: ../login.php');
      exit();
  }
  ```
  Strict role checking confirmed. An admin or tenant attempting to access `/owner/*` is redirected to `login.php`.

### 5.2 Property Listing & Editing
- **Classification**: `[VERIFIED]`
- **Code Reference**: `owner/myPropertiy.php` calls `Property::getPropertiesByOwner($_SESSION['user_id'])`.
- **Code Reference**: `owner/editeProperties.php` handles AJAX `POST` requests, validates input parameters, manages image deletions/additions, and updates `properties` strictly where `id_property = ? AND id_user = ?`.
- **Confirmed Business Rule**: Editing a property updates specifications but leaves `status` untouched.

### 5.3 Owner Security Vulnerabilities Verified
1. **IDOR on Property Inspection (`owner/viewPropertyOwner.php`)**:
   - **Classification**: `[VERIFIED]`
   - Code calls `Property::getPropertyDetailsForAdmin($_GET['id'])` with **no check against `$_SESSION['user_id']`**. Any owner can view private details of any property.
2. **Broken Redirect Path**:
   - **Classification**: `[MISSING FROM ORIGINAL AUDIT]`
   - Line 15: `if (!$id) { header('Location: managementProperties.php'); exit; }`. `managementProperties.php` does not exist in `/owner/` (returns 404).
3. **CSRF on Deletion (`owner/deletePrpOwner.php`)**:
   - **Classification**: `[VERIFIED]`
   - Destructive property deletion is executed on an unauthenticated/unprotected HTTP `GET` request (`?id=X`).

---

## 6. Verification of Admin Dashboard Features & Security Guards

### 6.1 Platform Analytics (`admin/admin-dashboard.php`)
- **Classification**: `[VERIFIED]`
- Computes aggregates via `classes/CalssadminDashboard.php`:
  - `getTotalUsers()`: `SELECT COUNT(*) FROM users` (10 users).
  - `blockedUsers()`: `SELECT COUNT(*) FROM users WHERE status = 'blocked'` (0 blocked).
  - `getTotalProperties()`: `SELECT COUNT(*) FROM properties` (19 properties).
  - `getApprovedProperties()`: `SELECT COUNT(*) FROM properties WHERE status = 'approved'` (17 approved).
  - `getPendingProperties()`: `SELECT COUNT(*) FROM properties WHERE status = 'pending'` (1 pending).
  - `getRejectedProperties()`: `SELECT COUNT(*) FROM properties WHERE status = 'rejected'` (1 rejected).
  - `getTotaleMessages()`: `SELECT COUNT(*) FROM messages` (9 messages).
  - `getUnreadMessagesCount()`: `SELECT COUNT(*) FROM messages WHERE status = 'unread'` (7 unread).

### 6.2 Property Approval Pipeline
- **Classification**: `[VERIFIED]`
- Approving (`admin/validateProperty.php`): Executes `UPDATE properties SET status = 'approved' WHERE id_property = ?`.
- Rejecting (`admin/rejectedProperty.php`): Executes `UPDATE properties SET status = 'rejected' WHERE id_property = ?`.
- Deleting (`admin/deleteProperty.php`): Unlinks images from `uploads/properties/` and deletes records from `images` and `properties`.

### 6.3 Critical Admin Authorization Flaw Verified
- **Classification**: `[VERIFIED]`
- **Code Evidence**: Neither `admin/validateProperty.php` nor `admin/rejectedProperty.php` checks `$_SESSION['user_role'] === 'admin'`. Anyone can approve or reject properties by requesting these URLs directly.

### 6.4 User Account Restrictions Verified
- **Classification**: `[VERIFIED]`
- **Admin Cannot Be Blocked**: `admin/blockUser.php` line 18 explicitly checks `if ($user && $user['role'] === 'admin')` and halts.
- **Admin Cannot Delete Own Account**: `admin/deleteUser.php` line 20 explicitly checks `if ($id === $_SESSION['user_id'])` and halts.
- **Role Promotion**: `admin/setRole.php` updates `users.role = 'admin'` if user is not already admin. No demotion feature exists.

---

## 7. Verification of Business Logic & Workflows

### 7.1 Automatic Tenant-to-Owner Role Escalation
- **Classification**: `[VERIFIED]`
- **Code Evidence**:
  - `classes/Property.php` lines 91-98:
    ```php
    if ($user_role === 'tenant' && $images_uploaded_successfully) {
        $update_user = $this->db->prepare("UPDATE users SET role = 'owner' WHERE id_user = ?");
        $update_user->execute([$user_id]);
        $upgrade_role = true;
    }
    ```
  - `add.php` lines 215-224:
    ```php
    if ($result['upgrade_role'] === true) {
        $_SESSION['user_role'] = 'owner';
        $_SESSION['role'] = 'owner';
    }
    ```
- **Confirmed Requirement**: When a tenant lists a property, the system automatically and permanently upgrades their account to `owner` in both database and session.

### 7.2 Session Key Inconsistency Discovered
- **Classification**: `[MISSING FROM ORIGINAL AUDIT]`
- **Code Evidence**:
  - `login.php` (line 80) and `register.php` (line 128) store: `$_SESSION['user_role'] = $userData['role']`.
  - `add.php` (line 209) attempts to read: `$current_role = $_SESSION['role'] ?? 'tenant'`.
  - Because `$_SESSION['role']` was not set during standard login, an existing owner submitting a property through `add.php` is evaluated as `'tenant'` by `$current_role`, re-triggering the update query redundantly.
  - In Laravel, this must be unified under standard model role attributes (`$user->role`).

### 7.3 Image Upload Restrictions
- **Classification**: `[VERIFIED]`
- Minimum 2 images, maximum 10 images (`add.php` line 128).
- Maximum 5MB per image.
- Permitted extensions: `jpg`, `jpeg`, `png`, `webp`.
- Verified binary MIME inspection via `finfo_open(FILEINFO_MIME_TYPE)`.
- File naming pattern: `prop_{property_id}_{uniqid()}.{ext}` in `uploads/properties/`.

---

## 8. Verification of Database Schema vs. Live MySQL State

Direct execution of `SHOW CREATE TABLE` on the active MySQL database revealed significant architectural insights regarding foreign keys:

### 8.1 Active Schema DDL vs. Audited Assumptions

| Table | Audited Description | Live Database Reality | Classification |
| :--- | :--- | :--- | :--- |
| **`users`** | PK `id_user`, UK `email`, bcrypt `password`, `whatsapp` | Matches live schema: `whatsapp varchar(20)`. | `[VERIFIED]` |
| **`properties`** | PK `id_property`, FK to users, cities, countries with ON DELETE CASCADE | **Has indexes (`KEY fk_property_user`) but NO active `CONSTRAINT FOREIGN KEY` definition.** | `[INCORRECT in Audit]` |
| **`images`** | PK `id_image`, FK to properties with ON DELETE CASCADE | **Has index (`KEY fk_image_property`) but NO active `CONSTRAINT FOREIGN KEY` definition.** | `[INCORRECT in Audit]` |
| **`cities`** | PK `id_city`, FK to countries with ON DELETE CASCADE | **Has index (`KEY fk_city_country`) but NO active `CONSTRAINT FOREIGN KEY` definition.** | `[INCORRECT in Audit]` |
| **`countries`** | PK `id_country`, `country_name` | Matches live schema. | `[VERIFIED]` |
| **`messages`** | PK `id_message`, `status enum('unread', 'read')` | Matches live schema. | `[VERIFIED]` |
| **`notifications`** | PK `id_notification`, FK to users with ON DELETE CASCADE | **Has index (`KEY fk_notification_user`) but NO active `CONSTRAINT FOREIGN KEY` definition.** | `[INCORRECT in Audit]` |
| **`saved_properties`** | PK `id`, FK to users, FK to properties with ON DELETE CASCADE | **Enforces active `CONSTRAINT fk_saved_properties_property` and `CONSTRAINT fk_saved_properties_user`.** | `[VERIFIED]` |

### 8.2 Database Cascade Analysis
Because foreign key constraints were omitted from `properties` and `images` during initial table creation, the MySQL database engine **does not perform automatic cascading deletes**.
This explains why:
- `owner/deletePrpOwner.php` and `admin/deleteProperty.php` contain explicit PHP code to delete images:
  ```php
  $stmt = $pdo->prepare("DELETE FROM images WHERE id_property = ?");
  $stmt->execute([$id]);
  $stmt = $pdo->prepare("DELETE FROM properties WHERE id_property = ?");
  $stmt->execute([$id]);
  ```
- In Laravel migrations (Phase 1), **real foreign key constraints** with `->onDelete('cascade')` must be defined.

---

## 9. Newly Discovered Gaps & Anomalies (Missing from Original Audit)

1. **Dead WhatsApp URL in `detailsProperty.php` & `admin/viewProperty.php`**:
   - Both files generate a WhatsApp inquiry URL containing:
     `$propertyUrl = "http://localhost/project_pfe/viewProperty.php?id=" . $encodedId;`
   - `viewProperty.php` does not exist in the root folder. The actual public property view is `detailsProperty.php`.
2. **Broken Relative Redirects in Admin / Owner Subdirectories**:
   - `admin/unblockUser.php` line 6: `header("Location: login.php");` redirects to `admin/login.php` (404). Should be `../login.php`.
   - `admin/setRole.php` line 6: `header("Location: login.php");` redirects to `admin/login.php` (404).
   - `admin/deleteUser.php` line 8: `header("Location: login.php");` redirects to `admin/login.php` (404).
   - `admin/deleteMessages.php` line 6: `header("Location: login.php");` redirects to `admin/login.php` (404).
   - `owner/viewPropertyOwner.php` line 15: `header('Location: managementProperties.php');` redirects to a non-existent file in `/owner/`.
3. **Typo in Path Concatenation in `admin/deleteMessages.php`**:
   - Line 24: `$errorPath = __DIR__ . '../erreurs/erreurs.log';` lacks a `/` between `__DIR__` and `..`. Evaluates to `admin../erreurs/erreurs.log`.
4. **Unencrypted HTTP Geolocation Call**:
   - `js/add-property.js` line 88 calls `http://ip-api.com/json/` over unencrypted HTTP, which is blocked by modern browsers under HTTPS (Mixed Content error).

---

## 10. Required Corrections in `RENTORA_ARCHITECTURE_AUDIT.md`

The following items in the original audit report require factual correction:
1. **Section 9 (Database Schema Analysis)**:
   - *Correction*: Clarify that while foreign keys were intended in `databaseMpd.sql`, the **active live database** only has formal foreign key constraints enforced on `saved_properties`. Tables `properties`, `images`, `cities`, and `notifications` possess ordinary B-Tree indexes named `KEY fk_...`.
2. **Section 9.2 (Table users)**:
   - *Correction*: Note that the live table column is named `whatsapp` VARCHAR(20), not `watssap`. The typo `watssap` exists only in historical SQL scripts.
3. **Section 12.2 (Security Findings)**:
   - *Correction*: Add the broken root WhatsApp target URL (`viewProperty.php` 404), broken admin redirect paths (`admin/login.php`), and the unencrypted HTTP call to `ip-api.com`.

---

## 11. Final Confirmed Requirements for Phase 1 Migration

The following 12 core requirements are confirmed from actual code and must be strictly preserved during the Laravel + React migration:

1. **Three Independent Layouts**: Public Website, Owner Dashboard, and Admin Dashboard must remain distinct and independent in visual presentation, navigation, and component structure.
2. **Role Hierarchy**: Exactly three user roles: `tenant`, `owner`, `admin`.
3. **Tenant-to-Owner Auto-Promotion**: A user with role `tenant` who successfully lists a property must be automatically and immediately upgraded to role `owner`.
4. **Property Approval Lifecycle**: New properties start with status `'pending'`. Only properties with status `'approved'` appear in public search and landing page results. Admins can approve or reject properties.
5. **Image Upload Rules**: Minimum 2 images, maximum 10 images, maximum 5MB per file, format restricted to JPG, JPEG, PNG, WEBP.
6. **Property Editing Behavior**: Editing a property updates specifications and images but does not reset approval status back to pending.
7. **Strict Ownership Enforcement**: Owners may view, edit, and delete only their own properties (`id_user === auth()->id()`).
8. **Admin Immunity & Constraints**: Admins cannot be blocked, and admins cannot delete their own account.
9. **Interactive Map Feature Set**: Multi-view Search must support Grid, List, and Map views with price pins, interactive popups, fullscreen, geolocation, and dual Standard (OSM) / Satellite Hybrid (Esri) tile layers.
10. **Discovery Swipe Mode**: The Tinder-style card discovery modal with Like, Skip, Surprise Pick, Save, and Share interactions must be fully ported.
11. **Direct WhatsApp Inquiry**: Property detail views must generate pre-formatted WhatsApp inquiry messages with localized phone formatting (`212...`).
12. **Bcrypt Password Compatibility**: User passwords stored with Bcrypt must authenticate seamlessly in Laravel without requiring password resets.

---

## 12. Verification Sign-Off

- **Verification Date**: 2026-11-22
- **Verification Result**: **APPROVED WITH CORRECTIONS NOTED**.
- **Workspace State**: 100% untouched. No project code, configurations, or database structures were altered.
- **Next Phase**: Ready to proceed to **Phase 1: Architecture Planning & Migration Execution** upon user instruction.
