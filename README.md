# WOW Inasal Kiosk Ordering, Queue Management, and Inventory System

A self-service kiosk ordering and queue management system for Eve's Food House - WOW Inasal. Customers order on a touchscreen kiosk, the cashier confirms payment, the kitchen prepares the order, and customers track their queue number on a public monitor.

## Features

- **Customer Self-Ordering Kiosk:** Dine-In or Take-Out selection, category tabs, search, cart management, and order confirmation with automatic queue number assignment.
- **Landing Page (`landing.php`):** Welcome page with an Order Now button that opens the kiosk. The kiosk automatically returns to the landing page after 30 seconds of inactivity when the cart is empty.
- **Cashier Counter:** Pending order queue with Cancel and Payment confirmation (Cash or E-Wallet), plus daily, weekly, and monthly sales summary and a paid transaction log.
- **E-Wallet / GCash Settings:** Owner account details and QR code image uploaded by the admin. The QR code is displayed on the cashier screen when E-Wallet payment is selected.
- **Kitchen Display System:** Paid orders appear on the board with Prepare, Cooking, and Ready & Ring columns, plus a bell with audio chime.
- **Public Queue Monitor:** Real-time display of orders being prepared and orders ready for pickup.
- **Admin Dashboard:** Sales overview, menu management (add, edit, delete, and image upload), and read-only ingredient stock monitoring.
- **Low Stock Alarm:** The Low Stock Alerts card blinks and a popup lists the ingredients at or below their minimum threshold. The check runs on page load and refreshes every 60 seconds.
- **Role-Based Access Control (RBAC):** Separate access for Admin, Cashier, and Kitchen staff, with bcrypt password hashing and session-based login.

## Technologies Used

- HTML, CSS, JavaScript
- PHP
- MySQL / MariaDB
- XAMPP (Apache and MySQL Server)
- Visual Studio Code

## Project Structure

```
WOW-INASAR/
├── admin/
├── api/
├── assets/
├── cashier/
├── config/
├── database/
├── includes/
├── kitchen/
├── uploads/
├── index.php
├── landing.php
├── login.php
├── queue.php
├── README.md
└── ROADMAP.md
```

## Requirements

- XAMPP (or any Apache, PHP 8+, and MySQL/MariaDB environment)
- A web browser (Google Chrome recommended)

## Installation and Setup
1. Copy the `WOW-INASAR` folder into the `htdocs` folder of XAMPP.
   - Windows: `C:\xampp\htdocs\WOW-INASAR`
   - macOS: `/Applications/XAMPP/xamppfiles/htdocs/WOW-INASAR`
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Check the database settings in `config/database.php`:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'wow_inasal_kiosk');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
   Change `DB_PASS` if your MySQL root account has a password.
4. Open the system in your browser. The database and tables are created automatically on the first visit, using `database/schema.sql`. You can also import `database/schema.sql` manually in phpMyAdmin.

## Running the System

| Page | Local Link |
|---|---|
| Landing Page | http://localhost/WOW-INASAR/landing.php |
| Customer Kiosk | http://localhost/WOW-INASAR/ |
| Staff Login | http://localhost/WOW-INASAR/login.php |
| Cashier Counter | http://localhost/WOW-INASAR/cashier/ |
| Kitchen Display | http://localhost/WOW-INASAR/kitchen/ |
| Admin Dashboard | http://localhost/WOW-INASAR/admin/ |
| Public Queue Monitor | http://localhost/WOW-INASAR/queue.php |

Staff pages are protected by login. Share the Customer Kiosk link only with customers.

For other devices on the same Wi-Fi network (tablet, cashier PC, or kitchen screen), replace mo lang ang `localhost` with the computer's local IP address, for example:

```
http://192.168.1.25/WOW-INASAR/
```

## Default Accounts

| Role | Username | Password | Full Name |
|---|---|---|---|
| Admin | `admin` | `[Admin@WowInasal2026]` | System Administrator |
| Cashier | `cashier1` | `[Cashier@WowInasal2026]` | Front Counter Cashier |
| Kitchen | `kitchen1` | `[Kitchen@WowInasal2026]` | Kitchen Grill Staff |

> **Note:** Change these default passwords before using the system in production.

## Order Flow

1. Customer selects items at the kiosk and places the order.
2. The order appears in the cashier queue as **pending payment**.
3. The cashier confirms payment (Cash or E-Wallet).
4. The paid order moves to the kitchen board as **prepare**, then **cooking**, then **ready**.
5. The kitchen rings the bell, and the queue number is shown on the public monitor.
6. Once the customer claims the order, it is marked **claimed**.

## Development Status

The system is currently at the **50%** (Phase 1 completed). Completed features include the database and RBAC, customer kiosk, landing page, cashier counter, kitchen display, public queue monitor, admin dashboard with menu management, E-Wallet settings with QR code, and the low-stock alarm.

Planned features for the final 100% release (Phase 2) include automatic ingredient deduction with recipe mapping, out-of-stock handling on the kiosk, staff account management and activity logs, printable and exportable reports, kiosk add-ons and customization, dynamic waiting time estimates, and thermal printer calibration. See [ROADMAP.md](ROADMAP.md) for details.

## Troubleshooting

- **Connection failed or Access denied:** Make sure MySQL is running in XAMPP and `DB_PASS` in `config/database.php` matches your MySQL root password.
- **HTTP 500 or blank page:** Check the Apache error log in the XAMPP control panel.
- **Menu not loading on the kiosk:** Open `http://localhost/WOW-INASAR/api/menu.php` in the browser. It should return JSON with `"ok":true`.
- **Images or QR code not uploading:** Make sure the `uploads/menu` and `uploads/qr` folders are writable.
- **E-Wallet QR code not showing on the cashier screen:** Upload the QR image again in Admin > E-Wallet / GCash Settings and save. Confirm the file exists in `uploads/qr`.
- **Kiosk goes back to the landing page by itself:** This is normal. It happens after 30 seconds without any touch, click, or scroll when the cart is empty. To change the time, edit `IDLE_MS` in the script at the bottom of `index.php`.

## Author

Developed by **Pepito, Albert, and Recto** for Eve's Food House - WOW Inasal.