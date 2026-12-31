# MobiGear — Mobile Accessories Shopping Portal

A clean, responsive **Mobile Accessories Shopping Portal** built as a basic college **IWT (Internet & Web Technology) mini project** using **HTML5, CSS3, JavaScript, PHP, and MySQL**.

---

## Features Included

- **Modern Responsive Storefront** (`index.php`) — Mobile-first grid layout, hero banner, product cards with locally stored studio product images, discount badges, ratings, and live sort options.
- **Prices in Indian Rupees (₹ INR)** — Custom Indian digit grouping helper (`format_inr()`, e.g., `₹1,299`, `₹1,29,999`) with 18% GST breakdown.
- **Search & Category Filters** — Live keyword search across names/descriptions/specs and quick filter chips (Cases & Covers, Chargers & Cables, Audio, Power Banks, Accessories).
- **Product Details Page** (`product.php`) — Full description, parsed spec pills (`explode()`), SKU code, stock status, quantity stepper, and related accessories.
- **User Authentication** (`register.php`, `login.php`, `logout.php`) — Secure `password_hash()` & `password_verify()`, session management, input sanitization, and auto-seeded demo account.
- **Shopping Cart** (`cart.php`, `cart_action.php`) — AJAX Add-to-Cart with toast notifications and live navbar badge (falls back cleanly to standard POST), update quantities, remove/clear items, free shipping tracker (above ₹999), and promo codes (`SAVE10`, `MOBILE200`, `FIRST50`).
- **Checkout & Simulated Payment** (`checkout.php`, `order_success.php`) — MySQL transaction that validates stock, creates the order, deducts inventory, saves a `.txt` invoice receipt, and supports COD / UPI / Card (demo).
- **Order History & Invoice Download** (`orders.php`, `download_invoice.php`) — Displays past orders, line items, status badges, and downloadable `.txt` receipts.

---

## Project Folder Structure

```text
mobigear/
├── index.php                 # Storefront homepage (search, filter, sort, product grid)
├── product.php               # Single product details & related items
├── cart.php                  # Shopping cart & coupon code form
├── cart_action.php           # Add / update / remove / clear / coupon handler (AJAX + POST)
├── checkout.php              # Checkout form & transactional order placement
├── order_success.php         # Order confirmation & receipt preview
├── orders.php                # Logged-in user's order history
├── download_invoice.php      # Safe order receipt download
├── login.php                 # User login (seeds demo account on first load)
├── register.php              # User registration
├── logout.php                # Session logout
├── config/
│   └── db.php                # MySQLi connection, session init, constants
├── includes/
│   ├── functions.php         # Formatting, receipt, auth & cart helpers
│   ├── header.php            # Common HTML head & responsive navbar
│   └── footer.php            # Common footer & JS include
├── assets/
│   ├── css/style.css         # Responsive modern stylesheet
│   ├── js/main.js            # Mobile menu, AJAX cart, steppers, validation
│   └── images/products/      # 10 local product photos (.jpg)
├── database/
│   └── setup.sql             # MySQL schema + 5 categories + 10 sample products
├── storage/
│   ├── activity_log.txt      # Timestamped app activity log
│   └── invoices/             # Generated order receipts (.txt)
└── README.md                 # This setup guide
```

---

## XAMPP Installation & Setup Instructions (Windows)

### Step 1: Install XAMPP
1. Download **XAMPP for Windows** (PHP 8.0 or newer recommended) from https://www.apachefriends.org/
2. Run the installer and keep default components checked (**Apache**, **MySQL**, **PHP**, **phpMyAdmin**).
3. Install to the default folder: `C:\xampp`.

### Step 2: Copy the Project to `htdocs`
1. Copy this entire project folder into:
   ```text
   C:\xampp\htdocs\mobigear
   ```
   *(Make sure `index.php` is directly inside `C:\xampp\htdocs\mobigear\index.php`.)*

### Step 3: Start Apache & MySQL
1. Open **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.
4. Both modules should turn **green**.

### Step 4: Import the Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click the **Import** tab at the top.
3. Click **Choose File** and select:
   ```text
   C:\xampp\htdocs\mobigear\database\setup.sql
   ```
4. Scroll down and click **Import** (or **Go**).
5. You should see the new database **`mobigear_db`** with 5 tables (`users`, `categories`, `products`, `orders`, `order_items`), 5 categories, and 10 sample products.

### Step 5: Run the Portal
Open your browser and visit:
```text
http://localhost/mobigear/
```

---

## Demo Login & Coupon Codes

### Demo Customer Account
*(Automatically created using PHP's `password_hash()` on the first visit to `login.php`, along with one sample completed order `MG-2026-0001`.)*

- **Email:** `prateek@example.com`
- **Password:** `Demo@123`

*(You can also click the **Auto-Fill Demo Credentials** button on the Login page, or register a brand-new account!)*

### Sample Promo Codes (in Cart)
| Code | Discount | Rule |
| :--- | :--- | :--- |
| `SAVE10` | 10% off subtotal | Minimum order ₹500 |
| `MOBILE200` | Flat ₹200 off | Minimum order ₹1,000 |
| `FIRST50` | Flat ₹50 off | Any order |

---

## How to Test the Complete Shopping Flow

1. Open `http://localhost/mobigear/` — verify all 10 product cards load with images and ₹ INR prices.
2. Search for `GaN` and filter by **Chargers & Cables**, then sort by **Price: Low to High**.
3. Open **65W GaN Fast Wall Charger** (`product.php?id=3`), change quantity to `2`, and click **Add to Cart**.
4. Go to **Shopping Cart** (`cart.php`), apply coupon `SAVE10`, verify subtotal, 10% discount, FREE delivery (above ₹999), GST breakdown, and grand total.
5. Click **Proceed to Checkout** — log in with `prateek@example.com` / `Demo@123` (or register a new account).
6. Enter delivery address, choose **UPI** or **COD**, and click **Place Order**.
7. Verify the **Order Confirmation** page shows your new order code (`MG-2026-0002`) and live preview of `storage/invoices/invoice_MG-2026-0002.txt`.
8. Click **Download .TXT Invoice** to download the receipt.
9. Open **Order History** (`orders.php`) to confirm the order and line items appear.

---

## Deploy on Railway (Cloud Hosting)

This project includes `Dockerfile`, `docker-entrypoint.sh`, and `database/init.php` so it deploys cleanly on **Railway** and automatically creates tables + sample products on first startup.

1. Push this project folder to a **GitHub** repository.
2. Go to https://railway.app/ → **New Project** → **Deploy from GitHub repo** and pick your repo.
3. Click **+ New** → **Database** → **Add MySQL** in the same Railway project.
4. Click your web service → **Variables** tab → add these reference variables:
   - `MYSQLHOST` = `${{MySQL.MYSQLHOST}}`
   - `MYSQLPORT` = `${{MySQL.MYSQLPORT}}`
   - `MYSQLUSER` = `${{MySQL.MYSQLUSER}}`
   - `MYSQLPASSWORD` = `${{MySQL.MYSQLPASSWORD}}`
   - `MYSQLDATABASE` = `${{MySQL.MYSQLDATABASE}}`
   *(Tip: or use `MYSQL_URL` = `${{MySQL.MYSQL_URL}}` — `config/db.php` supports both!)*
5. Go to **Settings** → **Networking** → **Generate Domain** to get your live HTTPS link.

---

## Troubleshooting

- **Database Connection Failed:** Make sure MySQL is started in XAMPP and `database/setup.sql` has been imported. Default config in `config/db.php` uses host `localhost`, user `root`, empty password `""`, database `mobigear_db`.
- **Port 80 or 3306 already in use:** In XAMPP Control Panel, click **Config** to change Apache/MySQL ports if Skype, IIS, or another MySQL service occupies them.
- **Cannot write invoice or feedback files:** Ensure the `storage/` and `storage/invoices/` folders have write permissions for Apache/PHP (default on Windows XAMPP).
