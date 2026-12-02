# WOW Inasal Kiosk Ordering, Queue Management, and Inventory System

## Phase 1: 50% Completed

1. Database and Configuration
   - Normalized MySQL/MariaDB schema (`users`, `categories`, `menu_items`, `ingredients`, `menu_ingredients`, `orders`, `order_items`, `payment_settings`)
   - Auto-bootstrap database setup and initial WOW Inasal menu and staff seeding
2. Role-Based Access Control (RBAC)
   - Session-based authentication with bcrypt password hashing
   - Role isolation for `admin`, `cashier`, and `kitchen` routes and API endpoints
3. Customer Self-Ordering Kiosk (`index.php`)
   - Dine-In and Take-Out selection, category tabs, search, cart management
   - Order confirmation with Back and Order Now actions
   - Automatic receipt generation with thermal-ready print layout and queue number assignment
4. Cashier Counter and Sales Summary (`cashier/index.php`)
   - Pending kiosk order queue with Cancel and Payment confirmation (Cash / E-Wallet)
   - E-Wallet payment screen showing the owner account details and the QR code uploaded by the admin
   - Paid orders forwarded automatically to Kitchen queue
   - Daily, Weekly, and Monthly income summary and paid transaction log
5. Kitchen Display System (`kitchen/index.php`)
   - Paid-only order board with Prepare, Cooking, and Ready & Ring columns
   - Bell ring trigger with audio chime synced to the public Queue Monitor
   - Claimed action to clear completed orders from the Ready & Ring list
6. Public Queue Monitor (`queue.php`)
   - Real-time Preparing/Cooking and Ready for Pickup display
7. Admin Dashboard (`admin/index.php`)
   - Sales overview and low-stock alert card
   - Low-stock alarm: blinking Low Stock Alerts card, blinking status badges on low items, and a popup listing the low ingredients, refreshed every 60 seconds
   - Menu CRUD (Insert, Update, Delete) with admin-only image upload and auto-fit card framing
   - Read-only ingredient stock monitoring table
   - Owner E-Wallet / GCash settings with QR code image upload

---

## Phase 2: estimated of 100% 

1. Automatic Inventory Deduction and Stock Management
   - Recipe mapping UI linking each menu item to `menu_ingredients`
   - Automatic ingredient quantity deduction upon order payment confirmation
   - Stock validation when an order is placed, so orders above the available stock are rejected
   - Kiosk out-of-stock handling: sold-out items are marked and cannot be added, and quantities are capped at the available stock
   - Admin CRUD for adding, restocking, and adjusting ingredients with stock movement logs
2. Staff Account Management and Activity Logs
   - Admin UI for creating, updating, disabling, and resetting passwords of Cashier and Kitchen accounts
   - Audit log tracking menu edits, order cancellations, and stock updates
3. Printable and Exportable Reports
   - Date-range filtering for sales and ingredient consumption reports
   - Export to CSV and printable daily/weekly/monthly summary sheets
4. Kiosk Enhancements and Order Customization
   - Meal add-ons and customization options (extra rice, soup refill, drink choice)
   - Dynamic estimated waiting time calculation on the Queue Monitor
   - Kiosk idle timeout reset to return automatically to the start screen
5. UI Refinement and Hardware Integration Testing
   - Final visual polish across portrait and landscape tablet/mobile/kiosk displays
   - Physical 58mm/80mm thermal printer calibration test in Chrome kiosk mode

---

## GitHub Repository Upload Guide

```bash
git status
git add .
git commit -m "Initial 50% executable system for WOW Inasal"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPO.git
git push -u origin main
```

For subsequent updates:

```bash
git add .
git commit -m "Describe your update"
git push
```