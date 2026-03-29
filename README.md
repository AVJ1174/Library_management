# Library Management System — Setup Guide

## Quick Start

### 1. Database Setup
```bash
mysql -u root -p < setup.sql
```
This creates `library_db`, all tables, views, stored procedures, and seeds sample data.

### 2. Configure DB Password
Open `db.php` and replace:
```php
define('DB_PASS', 'YOUR_MYSQL_PASSWORD');
```
with your actual MySQL root password.

### 3. Run the PHP server
```bash
php -S localhost:8000
```
Then open: **http://localhost:8000**

---

## Default Login

| Role      | Field      | Value       |
|-----------|------------|-------------|
| Librarian | Username   | `admin`     |
| Librarian | Password   | `admin123`  |
| Student   | Student ID | `230101001` |

---

## File Structure

```
library_system/
├── db.php                    ← Database connection
├── setup.sql                 ← Run once to setup DB
├── shared.css                ← Shared stylesheet
│
├── index.php                 ← Login page (entry point)
├── login.php                 ← Login POST handler
├── logout.php                ← Session destroy + redirect
│
├── sidebar_librarian.php     ← Shared sidebar (included in librarian pages)
│
├── librarian_dashboard.php   ← Librarian home (stats + recent transactions)
├── add_book.php              ← Add a new book
├── view_books.php            ← View/Edit/Delete books
├── issue_book.php            ← Issue book (CALL issue_book)
├── return_book.php           ← Return book (CALL return_book)
├── view_issued.php           ← View all issued books
├── view_available.php        ← View available books
├── view_student_books.php    ← Lookup student's books (CALL get_student_books)
│
└── student_dashboard.php     ← Student home (CALL get_student_books)
```

---

## Navigation Flow

```
index.php (Login)
├── [Librarian] → librarian_dashboard.php
│   ├── add_book.php
│   ├── view_books.php        (edit + delete inline)
│   ├── issue_book.php        (CALL issue_book)
│   ├── return_book.php       (CALL return_book)
│   ├── view_issued.php
│   ├── view_available.php
│   └── view_student_books.php (CALL get_student_books)
│
└── [Student] → student_dashboard.php
                (CALL get_student_books)
```

---

## Stored Procedures Used

| Procedure            | Called From            | Purpose                       |
|----------------------|------------------------|-------------------------------|
| `issue_book(sid,bid)`| `issue_book.php`       | Insert transaction, decrement copies |
| `return_book(tid)`   | `return_book.php`      | Mark returned, increment copies |
| `get_student_books(sid)` | `student_dashboard.php`, `view_student_books.php` | Fetch all transactions for student |

---

## Security Notes
- All DB inputs use **prepared statements** with `mysqli`
- Sessions restrict page access — no direct URL access without login
- Student login is ID-only (no password), validated against `students` table
- For production: use `password_hash()` / `password_verify()` for librarian passwords
