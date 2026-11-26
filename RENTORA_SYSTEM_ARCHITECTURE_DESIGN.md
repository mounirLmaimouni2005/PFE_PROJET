# RENTORA — Final System Architecture Specification
**Phase:** 1.2 — Final Architecture Approval  
**Prerequisite:** Phase 0 (Audit), Phase 0.1 (Verification), Phase 1.1 (System Architecture Design v2.1.1) — Completed  
**Document Version:** Version 3.0.2 — Final Architecture Candidate  
**Target Stack:** Laravel 13 RESTful JSON API + Sanctum Stateful SPA Authentication, React 19 + TypeScript, Vite, Tailwind CSS, MariaDB 10.4.32 / MySQL  
**Date:** 2026-11-25  
**Status:** Architecture Candidate — Awaiting Project-Owner Approval  

---

## 1. Executive Summary & Governing Principles

This document establishes **Version 3.0.2 — Final Architecture Candidate** for migrating the Rentora real estate platform from its native PHP 8 monolithic architecture to a modern decoupled stack: a **Laravel 13 backend** serving a RESTful JSON API with stateful session-cookie authentication, and a **React 19 + TypeScript SPA** frontend.

Building upon the verified findings of `RENTORA_ARCHITECTURE_AUDIT.md`, `RENTORA_AUDIT_VERIFICATION.md`, and the Phase 1.1 architecture validations, this specification establishes six governing architectural principles:

1. **Strict Behavioral & Role Fidelity** — All existing business rules, workflows, validation constraints, role boundaries, and permissions verified in the legacy codebase must be preserved. Behavioral parity must be demonstrated and verified through testing after migration.
2. **Strict Backend-Enforced Role Isolation** — Public Website, Owner Dashboard, and Admin Dashboard operate as three independent application areas. Admin does not gain access to Owner APIs, and Owner does not gain access to Admin APIs. Authorization is enforced exclusively on the Laravel backend via a standardized 5-step pipeline (React route guards serve solely as UI navigation convenience).
3. **Realistic Filesystem & Database Consistency** — Database transactions do not roll back physical filesystem mutations, and database-level foreign key cascades **do not** trigger Eloquent child model events. Deletion workflows strictly follow a uniform 6-step pattern: pre-collect affected file paths before the database transaction, execute the database deletion inside a transaction, commit successfully, and only then unlink physical files. A scheduled orphan sweeper (with a 2-hour age threshold) provides safety against abnormal process terminations.
4. **Structural Security Remediation** — All 8 documented legacy vulnerabilities (missing admin guards, CSRF via GET, IDOR, plaintext credentials, scraped Google tiles, missing blocked-user check on login, broken WhatsApp target URLs, unencrypted HTTP geolocation calls) are architecturally addressed with remediation mechanisms specified and pending implementation.
5. **Non-Destructive Database Schema Preservation** — Existing table names, original primary key names (`id_user`, `id_property`, etc.), existing column names (`discription`, `whatsapp`), and existing tables (`notifications`) are preserved. Geographic relationships enforce `ON DELETE RESTRICT` to prevent accidental cascading data loss.
6. **Authentication Architecture & Session Distinction** — The backend combines RESTful JSON API communication (structured endpoints, standard HTTP verbs, JSON request/response payloads) with stateful session-cookie authentication via Laravel Sanctum SPA. It is not an entirely stateless API; the browser exchanges session cookies (`laravel_session` and `XSRF-TOKEN`), preserving session security and built-in CSRF defense across same-origin and subdomain deployments.

---

## 2. Architecture Decisions Register

| Decision | Status in Candidate | Scope & Verified Rationale |
| :--- | :--- | :--- |
| **Laravel Version** | **Laravel 13** | Confirmed compatible with host PHP 8.5.12 (`laravel/framework` v13.43.0 requires `php: ^8.3`). |
| **React Version** | **React 19** | Modern SPA runtime; vanilla Leaflet wrapped in `useRef`/`useEffect` avoids legacy DOM wrapper conflicts. |
| **Database Development** | **Existing MariaDB 10.4.32** | Officially supported by Laravel 13 (`MariaDB 10.3+`). Fully compatible for local development without mandatory server upgrade. |
| **City/Country Deletion** | **`ON DELETE RESTRICT`** | Protects active property listings from accidental cascade deletion; zero impact on existing Admin UI workflows. |
| **Authentication** | **Laravel Sanctum SPA** | Stateful session-cookie authentication (`laravel_session` + `XSRF-TOKEN`), explicitly not bearer tokens. |
| **API Architecture** | **RESTful JSON API** | Versioned under `/api/v1` with JSON payloads, Form Request validation, and standard HTTP verbs. |
| **Frontend Architecture** | **React SPA** | Vite + TypeScript + React Router v6 + Tailwind CSS + Zustand. Three isolated layout shells. |
| **Hosting Topology** | **Deferred until Phase 13** | Same-Origin and Subdomain topologies are both architecturally specified; does not block local development. |
| **Business Logic** | **Preserve legacy behavior** | Verified business rules (auto-promotion, status lifecycle, image limits, WhatsApp format) must achieve verified parity. |

### Unresolved Decisions & Blocking Assessment
- **Implementation Blockers**: **None.** Stack versions, schema rules, role boundaries, API contracts, and the 5-step authorization pipeline are fully defined.
- **Deferred Decision (Non-Blocking)**: Production hosting topology (Same-Origin vs. Subdomain) is deferred until Phase 13 (Deployment & Final Cutover). Local development in Phases 2–11 operates on localhost with Vite's proxy and local Sanctum stateful domains.
- **Documentation Directory Note**: The requested destination directory `docs/architecture/` does not currently exist in the repository. In accordance with Phase 1.2 non-modification rules, no directories were created, and this document is maintained at `c:\xampp\htdocs\project_PFE\RENTORA_SYSTEM_ARCHITECTURE_DESIGN.md`. Creating `docs/architecture/` is scheduled for Phase 2 (Backup & Environment Preparation).

---

## 3. Architecture Overview & Topology

```mermaid
graph TB
    subgraph Client ["Tier 1 — React 19 SPA (Browser / Vite + TypeScript)"]
        direction TB
        Router["React Router v6<br/>Client-Side Route Engine"]
        
        subgraph LayoutShells ["Three Independent Application Areas + Minimal"]
            PL["PublicLayout<br/>(Header + Footer)"]
            OL["OwnerLayout<br/>(RTL Header + Owner Sidebar)"]
            AL["AdminLayout<br/>(RTL Header + Admin Sidebar)"]
            ML["MinimalLayout<br/>(Login / Register Card)"]
        end
        
        subgraph ClientStores ["Zustand State Stores"]
            AuthStore["AuthStore<br/>(User, Role, Status)"]
            SearchStore["SearchStore<br/>(URL Query Sync)"]
            FavStore["FavoritesStore<br/>(Saved Properties Sync)"]
            UIStore["UIStore<br/>(Modals, Drawer)"]
        end
        
        subgraph ClientModules ["Feature Modules"]
            LandingPage["Landing Page Showcase"]
            CatalogPage["Properties Catalog (index.php)"]
            SearchModule["Search & Multi-View<br/>(Grid / List / Map / Discover)"]
            DetailsModule["Property Details & WhatsApp CTA"]
            OwnerModule["Owner Dashboard<br/>(My Properties, Edit, Delete)"]
            AddPropModule["Property Submission Form<br/>(Tenant / Owner / Admin)"]
            AdminModule["Admin Dashboard<br/>(KPIs, Properties, Users, Messages)"]
            ProfileModule["User Profile View"]
        end
        
        AxiosClient["Axios API Client<br/>(withCredentials: true, X-XSRF-TOKEN)"]
    end

    subgraph Server ["Tier 2 — Laravel 13 Backend (REST API + Stateful Sanctum)"]
        direction TB
        
        subgraph AuthPipeline ["Standardized 5-Step Authorization Pipeline"]
            Step1["Step 1: Authentication<br/>auth:sanctum (Cookie Session)"]
            Step2["Step 2: Account Status<br/>EnsureUserIsActive (Blocked Check)"]
            Step3["Step 3: Role Authorization<br/>RoleMiddleware (Admin / Owner Guard)"]
            Step4["Step 4: Resource Authorization<br/>Policies (PropertyPolicy / UserPolicy)"]
            Step5["Step 5: Execution<br/>Controllers & Services"]
        end
        
        subgraph Controllers ["API Controllers (/api/v1)"]
            AuthC["AuthController"]
            PublicPropC["PropertyController"]
            SearchC["SearchController"]
            SubmissionC["PropertySubmissionController"]
            OwnerPropC["OwnerPropertyController"]
            AdminDashC["AdminDashboardController"]
            AdminPropC["AdminPropertyController"]
            AdminUserC["AdminUserController"]
            AdminMsgC["AdminMessageController"]
            SavedPropC["SavedPropertyController"]
            ProfileC["UserProfileController"]
            GeoC["CityController & CountryController"]
        end
        
        subgraph DomainServices ["Domain Services & Security Policies"]
            PropService["PropertyService<br/>(Two-Phase Staging & Auto-Promotion)"]
            UserService["UserService<br/>(Immunity & Safe Cascading Deletes)"]
            ImageService["ImageService<br/>(Validation, Staging, Post-Commit Cleanup)"]
            PropPolicy["PropertyPolicy<br/>(Ownership & Status Checks)"]
            UserPolicy["UserPolicy<br/>(Self-Delete & Admin Block Guards)"]
            FormRequests["Form Request Validators<br/>(MIME, File Count, Coordinates)"]
        end
        
        subgraph DataLayer ["Data & Storage Layer"]
            EloquentModels["Eloquent Models<br/>(User, Property, Image, City, Country,<br/>Message, Notification, SavedProperty)"]
            StorageDisk["Storage::disk('public')<br/>(storage/app/public/properties/)"]
        end
    end

    subgraph DatabaseEngine ["Database"]
        MariaDB[("MariaDB 10.4.32 (Dev) / MySQL 8.0+ (Prod)<br/>rentora-db")]
    end

    Router --> LayoutShells
    LayoutShells --> ClientModules
    ClientModules --> AxiosClient
    
    AxiosClient -->|"HTTPS JSON Requests<br/>Cookie: laravel_session + X-XSRF-TOKEN"| Step1
    Step1 --> Step2
    Step2 --> Step3
    Step3 --> Step4
    Step4 --> Step5
    
    Step5 --> Controllers
    Controllers --> FormRequests
    Controllers --> DomainServices
    DomainServices --> EloquentModels
    DomainServices --> StorageDisk
    EloquentModels --> MariaDB
```

---

## 4. Standardized Authorization Pipeline & Role Permissions

### 4.1 The 5-Step Authorization Pipeline

Every incoming request to a protected endpoint must pass through five sequential server-side gates. This pipeline is standardized across all architecture diagrams, middleware definitions, policies, and controllers:

```
[Incoming Request]
       │
       ▼
1. Authentication (auth:sanctum)
   Verifies stateful session cookie (laravel_session) and valid CSRF token (X-XSRF-TOKEN).
   Fails → 401 Unauthorized
       │
       ▼
2. Account Status (EnsureUserIsActive)
   Verifies authenticated user account is active (users.status === 'active').
   Fails (blocked user) → 403 Forbidden ("Account is blocked")
       │
       ▼
3. Role Authorization (RoleMiddleware)
   Verifies user possesses the required role for the route group:
   - /api/v1/owner/* requires role === 'owner'
   - /api/v1/admin/* requires role === 'admin'
   - /api/v1/properties/submit permits 'tenant', 'owner', 'admin'
   Fails → 403 Forbidden ("Access denied for this role")
       │
       ▼
4. Resource Authorization (Policies)
   Verifies fine-grained ownership and domain rules:
   - PropertyPolicy: $property->id_user === $user->id_user
   - UserPolicy: $targetUser->role !== 'admin' (block guard), $targetUser->id_user !== $user->id_user (self-delete guard)
   Fails → 403 Forbidden ("Unauthorized action on resource")
       │
       ▼
5. Controller / Service Execution
   Input validated by Form Requests; business logic executed by Domain Services inside DB transactions.
```

### 4.2 Application Areas & Role Permission Matrix

| Operation / Feature | Legacy Source | Target API Endpoint | HTTP Method | Permitted Roles | Standard Pipeline Gates |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **View Landing Page** | `landinPage.php` | `/api/v1/properties/featured` | `GET` | Guest, Any | Public (`status = 'approved'`) |
| **Properties Catalog** | `index.php` | `/api/v1/properties/catalog` | `GET` | Guest, Any | Public (`status = 'approved'`) |
| **Search & Multi-View** | `properties/search.php` | `/api/v1/properties/search` | `GET` | Guest, Any | Public (`status = 'approved'`) |
| **View Property Details** | `detailsProperty.php` | `/api/v1/properties/{id}` | `GET` | Guest, Any | Public (`status = 'approved'`) |
| **Submit Contact Message** | `contact.php` | `/api/v1/contact` | `POST` | Guest, Any | Public (Rate-limited: 3/min) |
| **User Login** | `login.php` | `/api/v1/auth/login` | `POST` | Guest | Rate-limited (5/min), checks `status = 'active'` |
| **User Register** | `register.php` | `/api/v1/auth/register` | `POST` | Guest | Role restricted to `['tenant', 'owner']` |
| **User Logout** | `logout.php` | `/api/v1/auth/logout` | `POST` | Authenticated | Step 1 (`auth:sanctum`) |
| **Get Current Session** | Session probe | `/api/v1/auth/me` | `GET` | Authenticated | Steps 1, 2 |
| **View User Profile** | `tanentProfile.php` | `/api/v1/profile` | `GET` | Authenticated | Steps 1, 2 |
| **View Saved Properties** | `saved_properties` | `/api/v1/saved-properties` | `GET` | Authenticated | Steps 1, 2 |
| **Save Property** | `saved_properties` | `/api/v1/saved-properties/{id}` | `POST` | Authenticated | Steps 1, 2 |
| **Remove Saved Property** | `saved_properties` | `/api/v1/saved-properties/{id}` | `DELETE` | Authenticated | Steps 1, 2 |
| **Submit New Listing** | `add.php` | `/api/v1/properties/submit` | `POST` | `tenant`, `owner`, `admin` | Steps 1, 2, 3 (`tenant/owner/admin`) *(Auto-promotes `tenant` → `owner`)* |
| **List Owner's Listings** | `owner/myPropertiy.php`| `/api/v1/owner/properties` | `GET` | **`owner` ONLY** | Steps 1, 2, 3 (`owner`), Scoped: `id_user` |
| **Inspect Own Listing** | `owner/viewPropertyOwner.php`| `/api/v1/owner/properties/{id}` | `GET` | **`owner` ONLY** | Steps 1, 2, 3 (`owner`), 4 (`PropertyPolicy::view`) |
| **Update Own Listing** | `owner/editeProperties.php`| `/api/v1/owner/properties/{id}` | `POST`/`PUT` | **`owner` ONLY** | Steps 1, 2, 3 (`owner`), 4 (`PropertyPolicy::update`) |
| **Delete Own Listing** | `owner/deletePrpOwner.php`| `/api/v1/owner/properties/{id}` | `DELETE` | **`owner` ONLY** | Steps 1, 2, 3 (`owner`), 4 (`PropertyPolicy::delete`) |
| **Admin KPI Dashboard** | `admin/admin-dashboard.php`| `/api/v1/admin/dashboard` | `GET` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin List All Listings** | `admin/managmentProperties.php`| `/api/v1/admin/properties` | `GET` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Inspect Listing** | `admin/viewProperty.php` | `/api/v1/admin/properties/{id}` | `GET` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Approve Listing** | `admin/validateProperty.php`| `/api/v1/admin/properties/{id}/approve` | `PATCH` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Reject Listing** | `admin/rejectedProperty.php`| `/api/v1/admin/properties/{id}/reject` | `PATCH` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Delete Listing** | `admin/deleteProperty.php` | `/api/v1/admin/properties/{id}` | `DELETE` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin List All Users** | `admin/managmentUsers.php` | `/api/v1/admin/users` | `GET` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Block User** | `admin/blockUser.php` | `/api/v1/admin/users/{id}/block` | `PATCH` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`), 4 (`UserPolicy::block`) |
| **Admin Unblock User** | `admin/unblockUser.php` | `/api/v1/admin/users/{id}/unblock` | `PATCH` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Promote to Admin** | `admin/setRole.php` | `/api/v1/admin/users/{id}/promote` | `PATCH` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`), 4 (`UserPolicy::promote`) |
| **Admin Delete User** | `admin/deleteUser.php` | `/api/v1/admin/users/{id}` | `DELETE` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`), 4 (`UserPolicy::delete`) |
| **Admin List Messages** | `admin/managmentMessages.php`| `/api/v1/admin/messages` | `GET` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Mark Message Read** | `admin/setReadMessages.php`| `/api/v1/admin/messages/{id}/read` | `PATCH` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Mark Message Unread**| `admin/setUnreadMessages.php`| `/api/v1/admin/messages/{id}/unread` | `PATCH` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |
| **Admin Delete Message** | `admin/deleteMessages.php` | `/api/v1/admin/messages/{id}` | `DELETE` | **`admin` ONLY** | Steps 1, 2, 3 (`admin`) |

---

## 5. Verified Business Logic Preservation Matrix

The following core business rules were inspected and verified in the legacy PHP source code and are specified for exact preservation in the target architecture. Parity will be proven through automated testing in Phase 11.

| Domain | Verified Legacy Rule | Source File & Reference | Target Preservation Mechanism |
| :--- | :--- | :--- | :--- |
| **Auto-Promotion** | A `tenant` who submits a property with valid uploaded images is automatically upgraded to `owner`. Existing `owner` and `admin` roles remain unchanged. | `classes/Property.php:91-98`, `add.php:215-224` | Executed inside `PropertyService` DB transaction reading `$request->user()->role` directly (fixing legacy `$_SESSION['role']` mismatch). |
| **Approval Lifecycle** | New properties default to `'pending'`. Only `'approved'` properties appear in public Landing, Catalog, and Search. Admins can approve or reject. | `properties` schema, `validateProperty.php`, `rejectedProperty.php` | `Property::scopeApproved()` applied to all public queries; `AdminPropertyController` handles `approve` and `reject` via `PATCH`. |
| **Owner Edit Status** | Editing an existing property updates metadata and images but **does NOT reset `status` back to `'pending'`**. | `owner/editeProperties.php:86` | `UpdatePropertyRequest` and `OwnerPropertyController::update()` omit `status` from fillable updates. |
| **Ownership Guard** | Owners may view, edit, and delete only their own properties (`id_user === auth()->id()`). | `owner/myPropertiy.php`, `editeProperties.php`, `deletePrpOwner.php` | Enforced via `PropertyPolicy` (`view`, `update`, `delete`) on every owner endpoint (closing legacy IDOR in `viewPropertyOwner.php`). |
| **Admin Immunity** | Admins cannot block another admin; admins cannot delete their own account; promotion only upgrades to `'admin'` (no demotion). | `admin/blockUser.php:18`, `admin/deleteUser.php:20`, `admin/setRole.php` | Enforced in `UserPolicy` (`block`, `delete`, `promote`) returning `403 Forbidden` on violation. |
| **Account Status** | Blocked users (`status === 'blocked'`) must not be able to authenticate or access protected routes. | `users.status` column | `AuthController::login()` rejects `status !== 'active'`; `EnsureUserIsActive` middleware blocks active sessions if subsequently blocked. |
| **Property Validation** | Title (5–100 chars), description (min 20 chars), address (min 10 chars), rooms & bathrooms (0–50), price (> 0), valid lat/lng regex, allowed `type` and `rent_type`. | `add.php:43-116`, `editeProperties.php:15-31` | Centralized in `StorePropertyRequest` and `UpdatePropertyRequest` Form Request classes. |
| **Image Limits** | Min 2, max 10 images per property; max 5MB per file; extensions `jpg`, `jpeg`, `png`, `webp` verified by real MIME type (`image/jpeg`, `image/png`, `image/webp`). | `add.php:122-166`, `editeProperties.php:43-75` | Enforced in `ImageService` & Form Requests (`mimes:jpg,jpeg,png,webp|max:5120`, array size `min:2|max:10`). On edit, invariant `(existing - deleted + new) >= 2` enforced. |
| **Registration Rules** | Name (3–50 chars), valid email (unique), password (min 8, upper, lower, digit, special char), phone regex, optional WhatsApp, role restricted to `tenant` or `owner`, Bcrypt hashing. | `register.php:45-109` | Enforced in `RegisterRequest`; `Hash::make()` (Bcrypt) ensures seamless compatibility with existing user passwords. |
| **Rate Limiting** | Login and registration rate-limited (max 5 attempts per 60 seconds). | `login.php:27-40`, `register.php:13-24` | Laravel `ThrottleRequests` middleware (`throttle:5,1` on auth, `throttle:3,1` on contact). |
| **Search & Multi-View** | Filters by location, type, min/max price, rent period, sort order; dynamic `MIN(price)`/`MAX(price)` bounds; Grid, List, Map views without reload; Tinder-style Discovery swipe modal. | `properties/search.php` | `SearchController@search` + `SearchPage.tsx` with URL-synced Zustand `SearchStore`, vanilla Leaflet `PropertyMap`, and `DiscoveryModal`. |
| **Compact Catalog** | Legacy catalog with Type, Max Price, Rent Period quick filter linked from header "Properties". | `index.php` | Preserved at `/properties` (`CatalogPage.tsx` -> `GET /api/v1/properties/catalog`). |
| **Map Architecture** | Custom DOM price pins, popup cards, fullscreen API, HTML5 geolocation, OSM Standard + Esri Satellite Hybrid (`labelsPane` zIndex 450). | `properties/search.php:2220-2260` | Ported via vanilla Leaflet `useRef`/`useEffect` hook; legacy scraped `mt1.google.com` and HTTP `ip-api.com` removed. |
| **Saved Properties** | Bookmarking properties; DB table `saved_properties` exists while legacy UI used `localStorage`. | `saved_properties` table, `search.php` | Authenticated users sync with `/api/v1/saved-properties`; guests retain `localStorage` fallback. |
| **WhatsApp Format** | Normalizes leading `0` to `212`, builds French inquiry message with title, price, city, owner name, and property URL. | `detailsProperty.php:47-70` | `formatWhatsAppUrl()` utility in React pointing to valid `/properties/{id}` route (fixing legacy `viewProperty.php` 404). |
| **Contact & Messages**| Public contact submission writes `'unread'` message; admins list, mark read/unread, and delete messages. | `contact.php`, `admin/managmentMessages.php` | `ContactController@store` + `AdminMessageController`. |
| **Notifications** | `notifications` table exists (0 rows); owner header displays static badge. | `notifications` schema | Preserved in initial DB migration; no new notification workflows invented. |

---

## 6. Database Relationships, Deletion Cascades & Image Safety

### 6.1 Non-Destructive Schema Preservation
- **Original Primary Keys Preserved**: `id_user`, `id_property`, `id_image`, `id_city`, `id_country`, `id_message`, `id_notification`, `id` (`saved_properties`), configured via `$primaryKey` on each Eloquent model.
- **Legacy Column Compatibility**: `properties.discription` is preserved in the database schema with an Eloquent `description` accessor/mutator. Live column `users.whatsapp` is preserved.
- **All 8 Tables Preserved**: Including `notifications`.
- **Source Database Baseline**: Historical record counts from prior development audits (e.g., 10 users, 19 properties, 38 images, etc.) are development snapshots, not immutable architectural constants. Phase 2 (Backup & Environment Preparation) will inspect the live source backup directly, record verified baseline table counts in a formal migration manifest, and validate import parity in Phase 4.

### 6.2 Foreign Key Relationship Matrix & Deletion Behavior

Phase 0.1 verified that the live database enforced foreign key constraints **only on `saved_properties`**; `properties`, `images`, `cities`, and `notifications` possessed ordinary B-Tree indexes named `KEY fk_...` without database-level constraints. The target architecture establishes explicit foreign keys:

| Parent Table | Child Table | Foreign Key Column | Proposed `ON DELETE` | Business Behavior & Legacy Impact |
| :--- | :--- | :--- | :--- | :--- |
| **`users`** | **`properties`** | `properties.id_user` | `ON DELETE CASCADE` | Deleting a user deletes their property records in DB. File unlinking is handled by the pre-collection pattern in `AdminUserService`. |
| **`properties`** | **`images`** | `images.id_property` | `ON DELETE CASCADE` | Deleting a property deletes its image rows in DB. Physical files are unlinked post-commit. |
| **`users`** | **`notifications`** | `notifications.id_user` | `ON DELETE CASCADE` | Deleting a user deletes their notification records in DB. |
| **`users`** | **`saved_properties`** | `saved_properties.user_id` | `ON DELETE CASCADE` | Matches active live MySQL constraint. |
| **`properties`** | **`saved_properties`** | `saved_properties.property_id` | `ON DELETE CASCADE` | Matches active live MySQL constraint. |
| **`cities`** | **`properties`** | `properties.id_city` | `ON DELETE RESTRICT` | Prevents accidental property wipes if a city is deleted. **Zero impact on Admin UI** (no city deletion feature exists in Rentora). |
| **`countries`** | **`properties`** | `properties.id_country` | `ON DELETE RESTRICT` | Prevents accidental property wipes. **Zero impact on Admin UI** (no country deletion feature exists in Rentora). |
| **`countries`** | **`cities`** | `cities.id_country` | `ON DELETE RESTRICT` | Prevents deleting a country with existing cities. |

### 6.3 The Uniform Image Deletion Pattern

> [!CRITICAL]
> **No Reliance on Eloquent Child Model Events**: When a database record is deleted via a database-level `ON DELETE CASCADE`, the database engine removes child rows directly. **Eloquent model events on child models (`Property::deleting`, `Image::deleting`) DO NOT fire during database-level cascades.**

To guarantee filesystem and database consistency across all deletion flows, every deletion workflow adheres strictly to the following 6-step pattern:

1. **Pre-Collect Affected Image Paths**: Before opening the database transaction, query and hold in memory all disk paths of images that will be affected:
   - For single property deletion: `$paths = Image::where('id_property', $id)->pluck('image_path')->all();`
   - For user deletion (cascading properties): `$paths = Image::whereHas('property', fn($q) => $q->where('id_user', $user->id_user))->pluck('image_path')->all();`
2. **Execute Database Deletion Inside Transaction**: Open `DB::beginTransaction()`, delete the target record (allowing foreign keys to cascade database rows), and commit.
3. **Commit Transaction Successfully**: `DB::commit()` ensures database state is persisted.
4. **Delete Physical Files Post-Commit**: Only after `commit()` returns successfully, iterate through `$paths` and call `Storage::disk('public')->delete($path)`.
5. **Preserve Existing Files on Failure**: If the database transaction throws an exception or fails, `DB::rollBack()` is executed, and existing physical files are **never unlinked**. On property updates with new images, newly staged files are unlinked while existing files remain untouched.
6. **Safety Sweeper for Abnormal Crashes**: If an abnormal OS-level crash (e.g., SIGKILL, hardware power loss) occurs between file write and commit, the scheduled maintenance command (`php artisan rentora:cleanup-orphaned-images`) detects unindexed files older than a **2-hour safety threshold** and purges them without race conditions against in-flight uploads.

---

## 7. Deployment, Authentication & Environment Compatibility

### 7.1 Technical Compatibility Summary
- **PHP**: Confirmed `8.5.12 (CLI)` with all required extensions (`bcmath, ctype, curl, dom, fileinfo, filter, gd, hash, iconv, json, libxml, mbstring, openssl, pcre, PDO, pdo_mysql, session, SimpleXML, tokenizer, xml, xmlreader, xmlwriter, zip, zlib`). Compatible with **Laravel 13** (`php: ^8.3`) and **Sanctum 4.x** (`^12.0|^13.0`).
- **Database**: Confirmed local **MariaDB 10.4.32**. Officially supported by Laravel 13 (`MariaDB 10.3+`). No local upgrade required for development; MariaDB 10.11 LTS or MySQL 8.0+ recommended for production maintenance.
- **Frontend Toolchain**: Confirmed **Node.js v24.15.0**, **npm 11.12.1**, **Composer 2.10.3**. Compatible with **React 19**, **Vite 6**, and **TypeScript 5**.

### 7.2 Hosting Topologies (Deferred Until Phase 13)
- **Option A — Same-Origin (`rentora.ma` + `/api/v1`)**: `SESSION_DOMAIN=null`, `SANCTUM_STATEFUL_DOMAINS=rentora.ma`, no CORS required, `SameSite=Lax`, `Secure=true`, Axios `baseURL='/api/v1'`, `withCredentials=true`.
- **Option B — Subdomains (`app.rentora.ma` + `api.rentora.ma`)**: `SESSION_DOMAIN=.rentora.ma`, `SANCTUM_STATEFUL_DOMAINS=app.rentora.ma,rentora.ma`, `cors.php` with `allowed_origins=['https://app.rentora.ma']` and `supports_credentials=true`, `SameSite=Lax`, `Secure=true`, Axios `baseURL='https://api.rentora.ma/api/v1'`, `withCredentials=true`.

---

## 8. Proposed Project Structure

The target architecture separates backend, frontend, documentation, and deployment resources cleanly:

```
project-root/
├── rentora-api/                        # LARAVEL 13 REST API BACKEND
│   ├── app/
│   │   ├── Console/Commands/           # CleanupOrphanedImages.php
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/
│   │   │   │   ├── Auth/               # AuthController.php
│   │   │   │   ├── Public/             # PropertyController, SearchController, CityController, CountryController, ContactController
│   │   │   │   ├── User/               # UserProfileController, SavedPropertyController
│   │   │   │   ├── Submission/         # PropertySubmissionController (add.php equivalent)
│   │   │   │   ├── Owner/              # OwnerPropertyController (role:owner ONLY)
│   │   │   │   └── Admin/              # AdminDashboardController, AdminPropertyController, AdminUserController, AdminMessageController (role:admin ONLY)
│   │   │   ├── Middleware/             # EnsureUserIsActive, RoleMiddleware
│   │   │   ├── Requests/               # LoginRequest, RegisterRequest, StorePropertyRequest, UpdatePropertyRequest, StoreContactRequest
│   │   │   └── Resources/              # PropertyResource, UserResource, ImageResource, MessageResource
│   │   ├── Models/                     # User, Property, Image, City, Country, Message, Notification, SavedProperty
│   │   ├── Policies/                   # PropertyPolicy, UserPolicy
│   │   └── Services/                   # PropertyService, ImageService, OwnerPropertyService, AdminPropertyService, AdminUserService
│   ├── bootstrap/                      # Laravel 13 app configuration & middleware registration
│   ├── config/                         # cors.php, sanctum.php, session.php, filesystems.php
│   ├── database/
│   │   ├── migrations/                 # Non-destructive schema migrations preserving PKs & adding FKs
│   │   └── seeders/                    # LegacyDataImportSeeder.php
│   ├── routes/api.php                  # /api/v1 route definitions
│   └── storage/app/public/properties/  # Uploaded property images
│
├── rentora-spa/                        # REACT 19 + TYPESCRIPT + VITE FRONTEND
│   ├── src/
│   │   ├── api/                        # Axios client (withCredentials, CSRF) & typed endpoint modules
│   │   ├── stores/                     # Zustand stores (authStore, searchStore, favoritesStore, uiStore)
│   │   ├── layouts/                    # PublicLayout, OwnerLayout (RTL), AdminLayout (RTL), MinimalLayout
│   │   ├── components/
│   │   │   ├── common/                 # RequireAuth (UI guard), RoleGuard, ErrorBoundary
│   │   │   ├── property/               # PropertyCard, PropertyGrid, PropertyList, PropertyMap (Leaflet), PropertyForm, ImageGallery, DiscoveryModal
│   │   │   ├── search/                 # SearchBar, FilterSidebar, ViewSwitcher, SortDropdown
│   │   │   └── ui/                     # Header, Footer, OwnerSidebar, AdminSidebar, MobileDrawer
│   │   ├── pages/
│   │   │   ├── public/                 # LandingPage, CatalogPage (index.php), SearchPage, PropertyDetailsPage, ContactPage, TenantProfilePage, SubmitPropertyPage
│   │   │   ├── auth/                   # LoginPage, RegisterPage
│   │   │   ├── owner/                  # OwnerPropertiesPage, EditPropertyPage, ViewOwnerPropertyPage
│   │   │   └── admin/                  # AdminDashboardPage, ManagePropertiesPage, ViewAdminPropertyPage, ManageUsersPage, SupportCenterPage
│   │   ├── hooks/                      # useAuth, useSearch, useLeafletMap
│   │   ├── types/                      # TypeScript interfaces matching API Resources
│   │   └── utils/                      # whatsapp.ts (212 formatter), currency.ts
│   ├── tailwind.config.js              # Rentora design tokens (#0f382c, #C2A980, #faf8f5, #1B2533)
│   └── vite.config.ts                  # Build config & dev proxy
│
├── docs/                               # ARCHITECTURE & AUDIT DOCUMENTATION
│   └── architecture/                   # (Directory to be created in Phase 2)
│       ├── RENTORA_ARCHITECTURE_AUDIT.md
│       ├── RENTORA_AUDIT_VERIFICATION.md
│       └── RENTORA_SYSTEM_ARCHITECTURE_DESIGN.md
│
└── deployment/                         # MIGRATION & DEPLOYMENT RESOURCES
    ├── nginx/                          # Reverse proxy configs (Same-Origin & Subdomain templates)
    └── scripts/                        # DB backup, legacy image copy, and cutover verification scripts
```

---

## 9. Migration Roadmap (Phases 0 through 14)

### 9.1 Overall Phase Sequence

```mermaid
flowchart TD
    P0["Phase 0: Architecture Audit"] --> P01["Phase 0.1: Audit Verification"]
    P01 --> P11["Phase 1.1: Architecture Design"]
    P11 --> P12["Phase 1.2: Architecture Approval"]
    P12 --> P2["Phase 2: Backup & Environment Preparation"]
    P2 --> P3["Phase 3: Laravel Backend Foundation"]

    subgraph BackendTrack ["Backend Track"]
        P3 --> P4["Phase 4: Database Migration"]
        P4 --> P5["Phase 5: Auth & Authorization"]
        P5 --> P6["Phase 6: Laravel API Development"]
    end

    subgraph FrontendTrack ["Frontend Track (Parallel)"]
        P3 --> P7["Phase 7: React Frontend Foundation"]
    end

    subgraph FeatureMigration ["UI Feature Migration (Sequential)"]
        P6 --> P8["Phase 8: Public Website"]
        P7 --> P8
        P8 --> P9["Phase 9: Owner Dashboard"]
        P9 --> P10["Phase 10: Admin Dashboard"]
    end

    subgraph ReleaseTrack ["Verification & Release"]
        P10 --> P11_Test["Phase 11: Integration & Testing"]
        P11_Test --> P12_Sec["Phase 12: Security & Performance Audit"]
        P12_Sec --> P13["Phase 13: Deployment & Cutover"]
        P13 --> P14["Phase 14: Documentation & Maintenance"]
    end
```

### 9.2 Implementation Phase Breakdown

| Phase | Name | Objective | Dependencies | Expected Deliverables | Completion Criteria |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Phase 0** | **Architecture Audit** | Complete technical audit of monolithic codebase & schema. | None | `RENTORA_ARCHITECTURE_AUDIT.md`. | Completed & verified. |
| **Phase 0.1** | **Audit Verification** | Independent verification of audit against active code and DB. | Phase 0 | `RENTORA_AUDIT_VERIFICATION.md`. | Completed & verified. |
| **Phase 1.1** | **Architecture Design** | Design target decoupled system architecture (v2.1.1). | Phase 0.1 | Architecture specification draft. | Completed & verified. |
| **Phase 1.2** | **Architecture Approval** | Review, reconcile inconsistencies, consolidate single candidate (v3.0.2). | Phase 1.1 | `RENTORA_SYSTEM_ARCHITECTURE_DESIGN.md` (v3.0.2). | Project-owner approval received. |
| **Phase 2** | **Backup & Environment Preparation** | Snapshot legacy codebase & `rentora-db`; record baseline source row counts; verify PHP 8.5, Node 24, MariaDB 10.4.32; create `docs/architecture/`. | Phase 1.2 Approval | Full SQL dump, `uploads/` archive, baseline record counts manifest, directory structure. | Verified restorable backup; baseline manifest recorded; clean workspace ready. |
| **Phase 3** | **Laravel Backend Foundation** | Scaffold Laravel 13 project, configure `.env`, `filesystems.php`, `cors.php`, and `sanctum.php`. | Phase 2 | Working `rentora-api/` skeleton, health check endpoint. | `php artisan serve` responds `200 OK`; storage symlink created. |
| **Phase 4** | **Database Migration** | Create 8 schema-preserving migrations with FKs (`RESTRICT` on city/country, `CASCADE` on approved relations) + data importer. | Phase 3 | Migrations, 8 Eloquent models, `LegacyDataImportSeeder`. | Source DB table counts verified in Phase 2 imported with zero FK errors. |
| **Phase 5** | **Authentication & Authorization** | Implement Sanctum SPA auth, `AuthController`, `EnsureUserIsActive`, `RoleMiddleware`, `PropertyPolicy`, `UserPolicy`. | Phase 4 | Login/register/logout/me endpoints, rate limiting, 5-step pipeline. | Existing Bcrypt users authenticate; blocked users rejected (`403`); Owner/Admin isolation verified by tests. |
| **Phase 6** | **Laravel API Development** | Build all `/api/v1` public, submission, owner, and admin controllers, Form Requests, Services, and orphan sweeper. | Phase 5 | Complete REST API + `CleanupOrphanedImages` command. | All 35+ endpoints pass automated feature tests including two-phase image safety and tenant auto-promotion. |
| **Phase 7** | **React Frontend Foundation** | Scaffold React 19 + Vite + TypeScript + Tailwind + React Router + Zustand + Axios client. | Phase 3 | `rentora-spa/` scaffold, Axios CSRF interceptor, 3 layout shells + UI route guards. | SPA boots, hydrates auth state via `/api/v1/auth/me`, renders layout shells. |
| **Phase 8** | **Public Website Migration** | Port Landing, Catalog (`/properties`), Search (`/search` Grid/List/Map/Discovery), Details (WhatsApp), Contact, Auth, Profile, Submit Property. | Phases 6, 7 | All public pages, vanilla Leaflet map, DiscoveryModal, Saved Properties sync. | Visual & functional parity with legacy public pages; broken links fixed. |
| **Phase 9** | **Owner Dashboard Migration** | Port RTL `OwnerLayout`, My Properties, Inspect Property, Edit Property (image manager + map), Delete Property. | Phases 6, 8 | Complete `/owner/*` SPA pages connected to `/api/v1/owner/*`. | Owners manage only own listings; edit preserves approval status; zero IDOR. |
| **Phase 10** | **Admin Dashboard Migration** | Port RTL `AdminLayout`, KPI Dashboard, Manage Properties (approve/reject/delete), Manage Users (block/unblock/promote/delete), Support Center. | Phases 6, 9 | Complete `/admin/*` SPA pages connected to `/api/v1/admin/*`. | All admin KPIs and mutations match legacy behavior with strict admin immunity. |
| **Phase 11** | **Integration & Testing** | End-to-end verification of all user journeys across Public, Owner, and Admin roles. | Phases 8, 9, 10 | Automated backend Feature/Unit suite + E2E browser verification checklist. | 100% pass rate on all 12 core business rules and multi-role workflows. |
| **Phase 12** | **Security & Performance Audit** | Verify remediation of all 8 Phase 0 vulnerabilities, N+1 query elimination, and orphan cleanup threshold. | Phase 11 | Security audit sign-off, query profiling report. | Zero critical/high vulnerabilities; CSRF, IDOR, role isolation confirmed. |
| **Phase 13** | **Deployment & Final Cutover** | Finalize hosting topology (Same-Origin vs. Subdomain), configure Nginx/SSL/CORS/Sanctum, migrate production DB & images. | Phase 12 | Production deployment configs, live cutover checklist. | Production smoke tests pass with HTTPS cookies and Leaflet tiles loading. |
| **Phase 14** | **Documentation & Maintenance** | Finalize API docs, runbooks, and schedule `rentora:cleanup-orphaned-images` cron job. | Phase 13 | API reference, operations runbook, cron schedule. | Handover complete; scheduled maintenance active. |

---

## 10. Known Risks, Deferred Decisions & Phase Completion Criteria

### 10.1 Known Risks & Mitigations
1. **React 19 + Leaflet Integration**: Mitigated by wrapping vanilla Leaflet 1.9.4 in `useRef`/`useEffect` outside React's virtual DOM reconciliation loop.
2. **Physical File Orphans on Abrupt Process Crash**: Mitigated by the 6-step uniform deletion pattern, post-commit file deletion, explicit pre-collection on user cascade, and the 2-hour threshold orphan sweeper.
3. **RTL Dashboard Visual Parity**: Mitigated by porting exact RTL styles from `css/owner.css` and `css/admin.css` and verifying side-by-side in Phase 11.
4. **Subdomain Cookie Restrictions on Mobile Browsers**: Mitigated by testing `SameSite=Lax; Secure` early if Option B is chosen in Phase 13.

### 10.2 Deferred Decisions
- **Production Hosting Topology**: Same-Origin vs. Subdomain (deferred to Phase 13; non-blocking for Phases 2–11).

### 10.3 Phase 1.2 Completion Criteria
- Architecture specification updated and consolidated as **Version 3.0.2 — Final Architecture Candidate**.
- All decisions, matrices, structures, uniform deletion rules, and the complete Phase 0 through 14 roadmap documented as a single authoritative source of truth.
- Zero modifications to application source code, packages, database, or directory structure.

---

**Candidate Verdict:** **Version 3.0.2 — Final Architecture Candidate** is consolidated and **AWAITING PROJECT-OWNER APPROVAL** before Phase 2 initiation.
