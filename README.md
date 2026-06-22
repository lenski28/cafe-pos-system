# Cafe POS System (PHP + MySQL + Bootstrap 5)

A complete database-driven POS system for a cafe/restaurant capstone project.

## Features

- Dashboard with live daily totals
- Starting cash, cash-on-hand, and end-of-day reconciliation
- Category CRUD
- Menu CRUD with stock, status, image upload, search, and category filtering
- AJAX POS cart, discounts, split-capable payment records, stock deduction
- Cash, GCash, Maya, card, and bank transfer validation
- Printable 58mm/80mm thermal receipt with reprint history
- Daily, weekly, monthly, payment-method, category, item, discount, and revenue reports
- Admin/Cashier roles
- Audit logs, receipt QR payload, barcode text, PDF/Excel-friendly report export links

## Setup

1. Create a MySQL database named `cafe_pos`.
2. Import `database/schema.sql`.
3. Update database credentials in `config/config.php`.
4. Point Apache/Nginx document root to `public/`, or open:
   `http://localhost/pos-system/public`

## Demo Users

- Admin: `admin@example.com` / `admin123`
- Cashier: `cashier@example.com` / `cashier123`

## Notes

- Requires PHP 8+ with PDO MySQL enabled.
- Menu images are stored in `public/uploads/menu/`.
- Receipts are saved in the database and can be reprinted.
