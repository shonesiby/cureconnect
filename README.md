# CureConnect — Digital Pharmacy & Care Operations System

CureConnect is a full-stack digital pharmacy management platform built with **PHP (PDO)**, **MySQL**, **HTML5**, **CSS3**, and **JavaScript**. It connects **Customers**, **Pharmacists**, **Couriers**, and **Administrators** across a unified workflow covering medicine browsing, prescription verification, online/COD checkout, courier dispatch, and PDF sales analytics.

## Key Features
- **Multi-Role Authentication**: Single sign-in portal for Admin, Pharmacist, Customer, and Courier accounts with bcrypt password hashing and account suspension support.
- **Customer Portal**: Searchable medicine catalog, prescription-gated ordering, shopping cart, COD/Card/UPI checkout, prescription upload & history, order tracking, and profile management.
- **Pharmacist Portal**: Pending prescription review queue with document previews, medicine quantity approval, clinical logging, and customer-filtered review history.
- **Courier Portal**: Assigned delivery queue, recipient address & payment visibility, live status updates, and completed delivery history.
- **Admin Portal**: Inventory CRUD, order management, pharmacist/customer/courier administration, live delivery tracker, Chart.js analytics, and TCPDF sales report export.

## Tech Stack
- **Backend**: PHP 8+ (PDO)
- **Database**: MySQL 8.0
- **Frontend**: HTML5, CSS3, Vanilla JavaScript, Chart.js
- **Libraries**: PHPMailer, TCPDF

## Local Setup
1. **Clone the repository**:
   ```bash
   git clone https://github.com/shonesiby/cureconnect.git
   cd cureconnect
   ```
2. **Import the database**:
   - Open MySQL Workbench or CLI and run `database/pharmacy_pos.sql` to create the `pharmacy_pos` database and demo seed accounts.
3. **Configure local credentials**:
   - Copy `includes/secrets.example.php` to `includes/secrets.php` and fill in your MySQL and SMTP details (`includes/secrets.php` is gitignored).
4. **Run the application**:
   - Serve the project via XAMPP/Apache or PHP's built-in server:
     ```bash
     php -S localhost:8000
     ```
   - Open `http://localhost:8000/index.php` in your browser.
