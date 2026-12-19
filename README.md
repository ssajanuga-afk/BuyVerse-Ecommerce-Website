# BuyVerse.lk — Electronics & Computer Accessories E-Commerce Platform

BuyVerse.lk is a full-stack PHP 8+ and MySQL (PDO) electronics e-commerce web application built with Bootstrap 5, JavaScript, and AJAX. Designed for electronics and computer accessories retail in Sri Lanka, it includes a dynamic public storefront, persistent MySQL shopping cart, multi-method checkout, role-based unified authentication, customer account dashboard, and a dedicated Admin Panel.

---

## Key Features

### Public Storefront (`buyverse/`)
- **Dynamic Homepage (`index.php`)**: Hero carousel, quick search bar, 6 electronics categories (`Laptops`, `Adapters`, `Gaming Mouse`, `Speakers`, `Monitors`, `Wireless Joysticks`), featured products, special offers, latest arrivals, best-selling gear, verified customer reviews, and AJAX newsletter subscription.
- **Shop & Catalog (`shop.php`, `shop-single.php`)**: Keyword search, category filter, quick filters (Featured, Best Sellers, Special Offers, In Stock), price & name sorting, pagination, image galleries, specifications, stock availability, related products, and customer review submission.
- **About & Contact (`about.php`, `contact.php`)**: Trusted Global Brands carousel (HP, Dell, Lenovo, ASUS, Acer, Apple, Samsung, Logitech), interactive Colombo Leaflet map, and validated contact form stored in MySQL.

### Customer Functionalities
- **Unified Authentication (`login.php`, `register.php`, `forgot-password.php`, `reset-password.php`, `logout.php`)**:
  - Role-based login at `/login.php` redirecting customers to `/customer/dashboard.php` and administrators to `/admin/dashboard.php`.
  - Secure `password_hash()` / `password_verify()`, duplicate email prevention, token-based Remember Me cookie (`selector:validator`), and `session_regenerate_id(true)`.
  - Matching frontend JS and backend PHP validation for names, emails, Sri Lankan `07XXXXXXXX` phone numbers, strong passwords, and addresses.
- **Shopping Cart & Checkout (`cart.php`, `checkout.php`, `order-success.php`)**:
  - Persistent MySQL cart (`cart` & `cart_items`) with automatic guest-to-customer cart merging upon login.
  - Server-side price, delivery fee, and stock verification inside MySQL `FOR UPDATE` transactions with duplicate-submission nonce protection.
  - **Payment Methods**:
    - **Cash on Delivery (COD)**: Active out-of-the-box.
    - **Bank Transfer**: Displays bank account details, requires transfer reference number and validated receipt upload (`JPG/JPEG/PNG/WEBP/PDF`, max 2MB) served securely via `receipt.php`.
    - **Visa Card & MasterCard (PayHere)**: Pre-integrated hosted checkout (`config/payment.php`, `payment-gateway.php`, `api/payhere-notify.php`, `payment-return.php`, `payment-cancel.php`) that activates automatically once real PayHere merchant credentials are added to `config/env.php`. Never collects or stores card numbers or CVVs.
- **Customer Dashboard (`customer/`)**:
  - `dashboard.php`: Order statistics and recent orders.
  - `orders.php` & `order-details.php`: Order tracking, payment status, and receipt downloads (strictly scoped to the owning customer).
  - `profile.php` & `change-password.php`: Profile and password updates.

### Admin Functionalities (`buyverse/admin/`)
- **Role-Protected Access**: Customers cannot access any `/admin/` route; public admin registration is disabled.
- **Admin Dashboard (`admin/dashboard.php`)**: Total customers, products, orders, pending orders, revenue, recent orders, recent customers, and low-stock product alerts.
- **Product & Category Management (`products.php`, `add-product.php`, `edit-product.php`, `categories.php`)**: Full CRUD with validated image uploads (`JPG/JPEG/PNG/WEBP`, max 2MB).
- **Order, Payment & Customer Management (`orders.php`, `order-details.php`, `payments.php`, `customers.php`)**: Update order/payment statuses (with automatic stock restoration on cancellation), filter payments by method/status, inspect uploaded Bank Transfer receipts, search customers, and toggle account status.
- **Reviews, Messages & Settings (`reviews.php`, `messages.php`, `settings.php`)**: Moderate reviews, manage contact messages, and configure store/shipping/bank settings.

---

## Technologies Used
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript (ES6+), AJAX (`fetch`), FontAwesome, Leaflet
- **Backend**: PHP 8+, PDO (prepared statements, `ATTR_EMULATE_PREPARES => false`)
- **Database**: MySQL / MariaDB (InnoDB, `utf8mb4_unicode_ci`)
- **Tooling**: VS Code, XAMPP (Apache & MySQL), phpMyAdmin, Git & GitHub

---

## Project Structure

```text
Buyverse-main/
├── .gitignore
├── README.md
└── buyverse/
    ├── index.php
    ├── about.php
    ├── contact.php
    ├── shop.php
    ├── shop-single.php
    ├── login.php
    ├── register.php
    ├── forgot-password.php
    ├── reset-password.php
    ├── logout.php
    ├── cart.php
    ├── checkout.php
    ├── order-success.php
    ├── payment-gateway.php
    ├── payment-return.php
    ├── payment-cancel.php
    ├── receipt.php
    ├── setup.php
    ├── admin/
    │   ├── dashboard.php
    │   ├── products.php
    │   ├── add-product.php
    │   ├── edit-product.php
    │   ├── categories.php
    │   ├── orders.php
    │   ├── order-details.php
    │   ├── customers.php
    │   ├── payments.php
    │   ├── messages.php
    │   ├── reviews.php
    │   ├── settings.php
    │   ├── login.php
    │   └── logout.php
    ├── customer/
    │   ├── dashboard.php
    │   ├── profile.php
    │   ├── orders.php
    │   ├── order-details.php
    │   └── change-password.php
    ├── api/
    │   ├── cart.php
    │   ├── newsletter.php
    │   └── payhere-notify.php
    ├── config/
    │   ├── db.php
    │   ├── env.example.php
    │   └── payment.php
    ├── database/
    │   └── database.sql
    ├── includes/
    ├── scripts/
    │   └── create_admin.php
    ├── assets/
    ├── uploads/
    └── tests/
```

---

## Installation Instructions (XAMPP)

1. **Clone the Repository**:
   ```bash
   git clone https://github.com/ssajanuga-afk/BuyVerse-Ecommerce-Website.git
   ```
2. **Place Project in XAMPP Web Root**:
   Copy `buyverse/` to `C:\xampp\htdocs\buyverse\` (or point an Apache VirtualHost to `buyverse/`).
3. **Start Apache & MySQL**:
   Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
4. **Create Local Environment Config**:
   Copy `buyverse/config/env.example.php` to `buyverse/config/env.php` (`config/env.php` is excluded via `.gitignore`):
   ```php
   return [
       'DB_HOST' => '127.0.0.1',
       'DB_PORT' => '3306',
       'DB_NAME' => 'buyverse_db',
       'DB_USER' => 'root',
       'DB_PASS' => '',
       'APP_ENV' => 'development',
       'PAYHERE_MERCHANT_ID'     => '', // Optional: PayHere Sandbox/Live Merchant ID
       'PAYHERE_MERCHANT_SECRET' => '', // Optional: PayHere Sandbox/Live Merchant Secret
       'PAYHERE_SANDBOX'         => true,
   ];
   ```

---

## Database & Initial Admin Setup

1. **Import Database Schema & Sample Catalog**:
   - **Option A (phpMyAdmin)**: Open `http://localhost/phpmyadmin`, import `buyverse/database/database.sql` to create `buyverse_db` with all tables, 6 electronics categories, 12 sample products, and default store settings (no passwords or personal user data included).
   - **Option B (Guided Setup)**: Open `http://localhost/buyverse/setup.php` in your browser and click **Import Database Schema & Sample Products**.
2. **Create Initial Administrator Account**:
   - **Option A (CLI — Recommended)**:
     ```bash
     php buyverse/scripts/create_admin.php --email="admin@buyverse.lk" --password="YourStrongPassword1!"
     ```
   - **Option B (Browser)**: Complete Step 2 in `http://localhost/buyverse/setup.php`.
   - Once an admin account exists, duplicate admin creation is automatically locked.
3. **Sign In**:
   Visit `http://localhost/buyverse/login.php`. Administrators are redirected to `/admin/dashboard.php`; customers are redirected to `/customer/dashboard.php`.

---

## Automated Testing

Run the included CLI verification suites against a local PHP + MySQL server:
```bash
php buyverse/tests/verify_app.php
php buyverse/tests/integration_test.php http://127.0.0.1:8089
php buyverse/tests/payment_methods_test.php http://127.0.0.1:8089 http://127.0.0.1:8090
```

---

## Screenshots

| Section | Preview |
|---|---|
| Homepage & Categories | _Add `docs/screenshots/homepage.png`_ |
| Shop Catalog & Filters | _Add `docs/screenshots/shop.png`_ |
| Checkout (COD & Bank Transfer) | _Add `docs/screenshots/checkout.png`_ |
| Customer Dashboard | _Add `docs/screenshots/customer-dashboard.png`_ |
| Admin Dashboard | _Add `docs/screenshots/admin-dashboard.png`_ |
