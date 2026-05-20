
# Junior High School Learner Management System

Modern PHP + MySQL Learner Management System for Grade 7–10 with Admin and Teacher Adviser portals.

## Features
- Secure login with bcrypt password hashing
- Admin and Teacher Adviser role-based dashboards
- Learner, Teacher, Section, and Document management
- PDF-only uploads for SF9, SF10, and Live Birth
- Dashboard charts using Chart.js
- Responsive modern UI
- CSV export for learner reports
- Dark mode toggle
- PDF preview/download support

## Default Accounts
- **Admin**
  - Email: `admin@school.local`
  - Password: `password`
- **Teacher Adviser**
  - Email: `teacher1@school.local`
  - Password: `password`

## XAMPP Setup
1. Copy the project folder to `htdocs`, for example:
   `C:\xampp\htdocs\jhs_lms`
2. Start **Apache** and **MySQL** in XAMPP.
3. Create a database named `jhs_lms`.
4. Import `database/jhs_lms.sql` into phpMyAdmin.
5. Update database credentials in `config/database.php` if needed.
6. Open:
   `http://localhost/jhs_lms/`

## Upload Folders
Make sure these folders are writable:
- `uploads/sf9/`
- `uploads/sf10/`
- `uploads/birth/`

## Notes
- Built with PDO prepared statements.
- Designed for PHP 8+ and MySQL/MariaDB.
- Easy to extend with more reports, school-year controls, and district filtering.
