# Royal Palace – Digital Queue Management System

A modern, responsive **Digital Queue Management System** for hospitality built with **HTML, CSS, JavaScript, PHP, and MySQL** on **XAMPP**.

## Direct Browser Link (Local XAMPP)
- **Customer – Get Token (Home):** `http://localhost/royal-palace/`
- **Admin Dashboard:** `http://localhost/royal-palace/admin.php`
- **Token Display Board:** `http://localhost/royal-palace/display.php`
- **WhatsApp Alert Message:** `http://localhost/royal-palace/whatsapp.php`
- **Admin Login:** `http://localhost/royal-palace/login.php`

## Default Admin Credentials
- **Username:** `admin`
- **Password:** `royalpalace`

*(Stored securely with bcrypt `password_hash` in the `admins` table and protected with PHP sessions + CSRF tokens.)*

## Features Across All 4 Pages
1. **Page 1 – Customer – Get Token (`index.php`)**
   - Displays `Customer – Get Token` and bold `WELCOME TO ROYAL PALACE` heading.
   - Input validation for Name, Service dropdown (loaded from MySQL `services`), and optional mobile number.
   - Sky-blue token box displaying `Your Token: A012`, `Thank You!`, and `Please wait. We will serve you shortly.`
   - Atomically generates unique sequential token numbers (`A001`, `A002`, ...) inside a MySQL transaction.
   - Green `PROCEED` button saves the customer to MySQL and navigates to the Admin Dashboard.

2. **Page 2 – Admin Dashboard (`admin.php`)**
   - Protected by PHP session authentication (`login.php`).
   - Four horizontal summary cards in one row:
     - **Customer Service** (Current Token & Customer Name)
     - **Waiting Customers** (live MySQL count, seeded at `23 Customers`)
     - **Total Served** (live MySQL count, seeded at `45 Customers`)
     - **Call to Next** (button that completes current guest & promotes next waiting guest live)
   - **Queue Overview** table with distinct status badges (`Serving`, `Waiting`, `Completed`), search, status filters, quick `Complete`/`Serve`/`Alert` actions, and green `PROCEED` button to the Display Board.

3. **Page 3 – Token Display Board (`display.php`)**
   - Lobby-ready digital signage display board with live clock, auto-polling every 4 seconds, toggleable chime, and fullscreen mode.
   - Large `NOW SERVING` card showing token number and customer name.
   - Vertical `UP NEXT` list showing active & upcoming guests.
   - Green `NEXT` button navigates to the WhatsApp Alert page.

4. **Page 4 – WhatsApp Alert Message (`whatsapp.php`)**
   - Protected by PHP session authentication.
   - Pre-fills Customer Name, Mobile Number (with country code), Token Number, and live WhatsApp message preview.
   - **WhatsApp Click-to-Chat (`wa.me`)** works immediately with zero API setup and logs notifications in MySQL `whatsapp_logs`.
   - **Optional WhatsApp Business Cloud API** backend (`api/send_whatsapp_api.php`) sends messages automatically via PHP cURL once credentials are configured.

## Optional WhatsApp Business Cloud API Setup
Set these environment variables in Apache/XAMPP (e.g. `httpd.conf` via `SetEnv`):
```apache
SetEnv WHATSAPP_CLOUD_ACCESS_TOKEN "your_meta_permanent_token"
SetEnv WHATSAPP_CLOUD_PHONE_NUMBER_ID "your_phone_number_id"
SetEnv WHATSAPP_CLOUD_API_VERSION "v21.0"
```
(Or update `config/whatsapp.php` locally — never commit live secrets.)

## Manual Setup Notes (if moving to another PC)
1. Copy the `royal-palace` folder to `C:\xampp\htdocs\royal-palace`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Import `database.sql` in phpMyAdmin (`http://localhost/phpmyadmin`) or via CLI:
   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\royal-palace\database.sql
   ```
4. Open `http://localhost/royal-palace/` in your browser.
