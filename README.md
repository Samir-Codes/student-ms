# Student Management System

A beginner-friendly **Student Management System** built with plain **PHP 8**, **MySQL (PDO)**, **Tailwind CSS (via CDN)**, and **Font Awesome 6 (via CDN)**—with no PHP frameworks, Composer, or npm build step.

---

## Features

### Student Portal
- **Student Login (`/`)**: Visitors land directly on Student Login (`student/login.php`) and sign in using their registered phone number and password.
- **Student Registration (`student/register.php`)**: Register with Full Name, unique 11-digit Phone Number, optional Email, Gender, Department, and Password.
- **Student Profile (`student/profile.php`)**: View all registered details and upload/view your profile picture.
- **Edit Profile (`student/edit.php`)**: Update name, phone, email, gender, department, optionally change password, and upload or remove a profile photo (JPEG, PNG, or WebP up to 1 MB, stored in MySQL and served via `image.php`).

### Admin Panel
- **Manual-URL Admin Login (`/admin`)**: No Admin Login button is shown in the public UI; admins navigate directly to `/admin`.
- **Student List & Management (`admin/index.php`)**:
  - Live search across name, phone, email, and department with highlighted matches
  - Department dropdown filter combined with search and pagination (`5` students per page)
  - Add (`students/create.php`), Edit (`students/edit.php`), Delete with confirmation (`students/delete.php`)
  - Set/reset a student's password or remove a student's profile photo from Edit Student
- **Department Management (`departments/`)**: Add, rename (syncs enrolled students in a transaction), and delete unused departments (`Computer`, `Electrical`, `Civil`, `Architecture`, `Power` seeded by default).

### Security Practices Used
- **PDO prepared statements** (`ATTR_EMULATE_PREPARES => false`) to prevent SQL injection
- **`htmlspecialchars()` (`e()`)** on output to prevent XSS (including inside highlighted search matches)
- **`password_hash()` & `password_verify()`** for both admin and student passwords
- **CSRF tokens** (`csrfField()` / `requireValidCsrf()`) on every `POST` form
- **Session hardening** (`httponly`, `samesite=Lax`, `session_regenerate_id(true)` on login)
- **Server-side validation** and `finfo` byte-level MIME checks for uploaded photos stored in MySQL `MEDIUMBLOB` and served securely by `image.php`

---

## Folder Structure

```text
student-ms/
├── admin/
│   └── index.php             # Manual /admin entry point (Admin Login & Dashboard)
├── config/
│   └── db.php                # PDO connection using getenv() with XAMPP fallbacks
├── database/
│   ├── migration_profile_picture.sql # Adds profile_picture columns to existing DB
│   └── schema.sql            # Tables & seed data (no CREATE DATABASE / USE)
├── departments/
│   ├── index.php             # List & add departments
│   ├── edit.php              # Rename department (transactional)
│   └── delete.php            # Delete department (POST-only, blocks if students enrolled)
├── includes/
│   ├── admin_dashboard.php   # Admin student list, search, filter, pagination
│   ├── admin_login.php       # Admin login & first-time admin setup
│   ├── auth.php              # Admin & student session helpers
│   ├── footer.php            # Shared footer & delete confirmation script
│   ├── functions.php         # Validation, escaping, CSRF, BASE_URL detection, photo helpers
│   ├── header.php            # Shared head (Tailwind + Font Awesome CDNs) & navbar
│   ├── profile_photo_widget.php # Shared circle + quick-upload widget
│   └── student_form.php      # Shared student form fields
├── student/
│   ├── login.php             # Student login page
│   ├── register.php          # Student registration page
│   ├── profile.php           # Student profile page
│   └── edit.php              # Student edit profile & photo upload page
├── students/
│   ├── create.php            # Admin: add student
│   ├── edit.php              # Admin: edit student, reset password, remove photo
│   └── delete.php            # Admin: delete student (POST-only)
├── .gitignore
├── database.sql              # Full local schema (includes CREATE DATABASE student_ms)
├── image.php                 # Streams profile pictures from MySQL (or default SVG avatar)
├── index.php                 # Root router (Student Login / Profile / Admin)
├── logout.php                # POST-only logout for students and admins
└── README.md
```

---

## Run Locally on XAMPP

1. **Place the project folder** inside XAMPP's `htdocs`:
   ```text
   c:\xampp\htdocs\student-ms
   ```
2. **Start Apache and MySQL** in the XAMPP Control Panel.
3. **Import the database** in phpMyAdmin (`http://localhost/phpmyadmin`):
   - Create a database named `student_ms` (with `utf8mb4_unicode_ci`) and import `database/schema.sql` into it, **or**
   - Import `database.sql` directly (it creates `student_ms` and all tables automatically).
4. **Database credentials:** `config/db.php` automatically falls back to XAMPP's defaults (`localhost`, port `3306`, database `student_ms`, user `root`, empty password) when no environment variables are set.
5. **Open in your browser:**
   - Student Login (home): `http://localhost/student-ms/`
   - Student Registration: `http://localhost/student-ms/student/register.php`
   - Admin Login / Dashboard (manual URL): `http://localhost/student-ms/admin`

---

## Deploy on Wasmer Edge from GitHub

1. **Push to GitHub:** Make sure `c:\xampp\htdocs\student-ms` is the repository root (`index.php` and `admin/` at the top level) and push your code to GitHub (`.gitignore` excludes `.env`, logs, and IDE files).
2. **Import `database/schema.sql` with HeidiSQL (or run `database/migration_profile_picture.sql` on an existing DB):**
   - Connect HeidiSQL to your hosted MySQL database.
   - Select your existing database and run/import `database/schema.sql` (it contains no `CREATE DATABASE` or `USE` lines).
3. **Configure Environment Variables in Wasmer Edge:**
   Set these variables in your Wasmer Edge app settings (do not commit a `.env` file):
   - `DB_HOST` — your MySQL host
   - `DB_PORT` — your MySQL port (typically `3306`)
   - `DB_NAME` — your database name
   - `DB_USERNAME` — your database username
   - `DB_PASSWORD` — your database password
   - *(Optional)* `BASE_URL` — leave unset or set to `""` when served from the domain root (`includes/functions.php` detects root hosting automatically)
4. **Access your deployed app:**
   - Student Login: `https://your-app.wasmer.app/`
   - Admin Login (manual URL): `https://your-app.wasmer.app/admin`

> **Uploaded photos persistence:** Profile pictures are stored directly in MySQL (`profile_picture MEDIUMBLOB` and `profile_picture_type`) and served via `image.php`, so they persist across Wasmer Edge restarts and deployments.

---

## Create the First Admin Account

No default admin password is stored or seeded in the database.

1. After importing the schema, visit `/admin` manually (`http://localhost/student-ms/admin` locally or `https://your-app.wasmer.app/admin` in production).
2. Because the `admins` table is empty, the page automatically displays **First-Time Setup: Create Admin Account**.
3. Choose a username and password (at least 6 characters). PHP hashes your password using `password_hash($password, PASSWORD_DEFAULT)` before storing it in `admins.password_hash`.
4. Once an admin account exists, the setup screen automatically disappears and `/admin` switches to the standard **Admin Login** form (verified with `password_verify()`).
