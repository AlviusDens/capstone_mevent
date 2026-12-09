# Graph Report - capstone_mevent  (2026-12-09)

## Corpus Check
- 134 files · ~71,208 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 20 file(s) not represented in the graph (top: (none) 17, .example 1, .xml 1)

## Summary
- 543 nodes · 746 edges · 105 communities (20 shown, 85 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 5 edges (avg confidence: 0.87)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- KYC Mailers and Ticket QR
- Event Ticket Checkout Models
- Vite and Frontend Build
- User Authentication and Seeding
- Admin KYC and Order Models
- EO Event Management Controller
- Vercel Deployment Configuration
- Web Routes and Payments
- Admin and EO Dashboards
- Admin Payout Processing
- Architecture and Design Docs
- Admin Event Moderation
- Core Users and Jobs Migrations
- Admin and EO Authentication
- Panitia Auth and Dashboard
- EO KYC and OTP Onboarding
- Composer Package Metadata
- Composer Dev Dependencies
- Composer Lifecycle Scripts
- Panitia Staff Management
- Laravel Application Bootstrap
- EO Payout and Refunds Migration
- Composer Plugin Configuration
- Application Service Provider
- Composer Runtime Dependencies
- Feature Application Test
- Public Home Controller
- Panitia Ticket QR Scanner
- Composer PSR-4 Autoloading
- Cache Table Migration
- Ticket Types Table Migration
- Civil Day Event Photo
- Event Categories Migration
- Organizer Profiles Migration
- Events Table Migration
- Orders Table Migration
- Order Items Migration
- E-Tickets Table Migration
- Payouts Table Migration
- Event Inspections Migration
- Payments Table Migration
- Tickets Table Migration
- Unit Example Test
- E-Fest Event Photo
- Checkout Controller Actions
- EO Payout Controller Actions
- Composer Dev PSR-4 Autoloading
- Composer Package Discovery Config
- Main Public Layout Partial
- EO Dashboard Layout Partial
- Admin Dashboard View
- Admin Event Verification List
- Admin Verification Layout Partial
- Admin Event Verification Detail
- Admin KYC List View
- Admin KYC Detail View
- Admin Payout List View
- Admin Payout Detail View
- Ticket Checkout View
- Event Detail View
- EO Dashboard View
- EO Event Create View
- EO Event List View
- EO Event Detail View
- EO Event Edit View
- EO Panitia Index View
- EO Payout Index View
- EO KYC Submission View
- EO OTP Verification View
- EO Pending Approval View
- EO Reports Index View
- EO Sales Report View
- Public Home View
- Admin Layout Sidebar
- Robots Exclusion Policy

## God Nodes (most connected - your core abstractions)
1. `Controller` - 35 edges
2. `EventController` - 12 edges
3. `env` - 12 edges
4. `KycApprovedMail` - 11 edges
5. `KycRejectedMail` - 11 edges
6. `SendTicketEmail` - 10 edges
7. `User` - 10 edges
8. `AdminEventVerificationController` - 9 edges
9. `AdminPayoutController` - 9 edges
10. `require-dev` - 9 edges

## Surprising Connections (you probably didn't know these)
- `M!VENT Design System` --conceptually_related_to--> `Laravel Application Setup Guidelines`  [INFERRED]
  DESIGN.md → CLAUDE.md
- `M!VENT Design System` --conceptually_related_to--> `capstone_mevent (Capstone Project Management Event)`  [INFERRED]
  DESIGN.md → README.md
- `AdminAuthController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Admin/AdminAuthController.php → app/Http/Controllers/Controller.php
- `AdminEventVerificationController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Admin/AdminEventVerificationController.php → app/Http/Controllers/Controller.php
- `AdminKycController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Admin/AdminKycController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **M!VENT Role-Based UI Surfaces Protected by Activity Diagram Guardrails** — design_public_pages_flow, design_eo_dashboard_flow, design_admin_dashboard_flow, design_activity_diagram_guardrails [EXTRACTED 1.00]

## Communities (105 total, 85 thin omitted)

### Community 0 - "KYC Mailers and Ticket QR"
Cohesion: 0.11
Nodes (4): KycApprovedMail, KycRejectedMail, SendTicketEmail, TicketQrService

### Community 1 - "Event Ticket Checkout Models"
Cohesion: 0.07
Nodes (3): Category, Event, TicketType

### Community 2 - "Vite and Frontend Build"
Cohesion: 0.12
Nodes (22): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, @prettier/plugin-php@^0.26.0, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, optionalDependencies (+14 more)

### Community 3 - "User Authentication and Seeding"
Cohesion: 0.13
Nodes (3): User, UserFactory, DatabaseSeeder

### Community 4 - "Admin KYC and Order Models"
Cohesion: 0.16
Nodes (4): AdminKycController, Order, OrganizerProfile, Payment

### Community 6 - "Vercel Deployment Configuration"
Cohesion: 0.11
Nodes (17): runtime, env, APP_CONFIG_CACHE, APP_DEBUG, APP_ENV, APP_EVENTS_CACHE, APP_PACKAGES_CACHE, APP_ROUTES_CACHE (+9 more)

### Community 8 - "Admin and EO Dashboards"
Cohesion: 0.18
Nodes (5): AdminDashboardController, Controller, EODashboardController, EoReportController, LoginController

### Community 10 - "Architecture and Design Docs"
Cohesion: 0.16
Nodes (11): AGENTS.md, Laravel Application Setup Guidelines, Laravel Boost, Administrator KYC & Event Verification Flow, Deterministic Color Token Palette, Event Organizer Dashboard Flow, Liveliness Interactivity Toolkit, M!VENT Design System (+3 more)

### Community 12 - "Core Users and Jobs Migrations"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 16 - "Composer Package Metadata"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 17 - "Composer Dev Dependencies"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, kitloong/laravel-migrations-generator, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 18 - "Composer Lifecycle Scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 20 - "Laravel Application Bootstrap"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 22 - "Composer Plugin Configuration"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 24 - "Composer Runtime Dependencies"
Cohesion: 0.33
Nodes (6): require, endroid/qr-code, laravel/framework, laravel/tinker, midtrans/midtrans-php, php

### Community 28 - "Composer PSR-4 Autoloading"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 32 - "Civil Day Event Photo"
Cohesion: 0.50
Nodes (5): Silhouetted Audience Raised Hands, Live Event Crowd Engagement Visual, Live Concert Performance Photo, Arched Stage Truss and Colored Spotlights, Stage Vocalist Performer

### Community 45 - "E-Fest Event Photo"
Cohesion: 0.67
Nodes (4): Guitarist Holding Electric Guitar Overhead, Live Music Concert Stage Photo, Music Festival Event Promotional Visual, Stage Spotlights, Confetti, and Concert Crowd

### Community 49 - "Composer Dev PSR-4 Autoloading"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 50 - "Composer Package Discovery Config"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

## Knowledge Gaps
- **36 isolated node(s):** `layouts.admin`, `partials.sidebar_admin`, `layouts.admin`, `layouts.admin`, `layouts.admin` (+31 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 270 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **85 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Admin and EO Dashboards` to `Event Ticket Checkout Models`, `Admin KYC and Order Models`, `EO Event Management Controller`, `Web Routes and Payments`, `Admin Payout Processing`, `Admin Event Moderation`, `Admin and EO Authentication`, `Panitia Auth and Dashboard`, `Checkout Controller Actions`, `EO KYC and OTP Onboarding`, `EO Payout Controller Actions`, `Panitia Staff Management`, `EO Payout and Refunds Migration`, `Public Home Controller`, `Panitia Ticket QR Scanner`?**
  _High betweenness centrality (0.082) - this node is a cross-community bridge._
- **What connects `layouts.admin`, `partials.sidebar_admin`, `layouts.admin` to the rest of the system?**
  _36 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `KYC Mailers and Ticket QR` be split into smaller, more focused modules?**
  _Cohesion score 0.10588235294117647 - nodes in this community are weakly interconnected._
- **Why does `SendTicketEmail` connect `KYC Mailers and Ticket QR` to `Event Ticket Checkout Models`, `Web Routes and Payments`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `Event Ticket Checkout Models` be split into smaller, more focused modules?**
  _Cohesion score 0.07196969696969698 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User Authentication and Seeding` to `Admin KYC and Order Models`, `Admin and EO Authentication`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `Vite and Frontend Build` be split into smaller, more focused modules?**
  _Cohesion score 0.11594202898550725 - nodes in this community are weakly interconnected._