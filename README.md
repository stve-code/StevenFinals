# ESTI - College Grading Management System
**Educational Systems Technological Institute**

## Tech Stack
- **Frontend:** HTML5, CSS3, JavaScript (Chart.js for graphs)
- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+

## Setup Instructions

### 1. Requirements
- XAMPP / WAMP / LAMP or any PHP + MySQL server
- PHP 7.4 or higher
- MySQL 5.7 or higher

### 2. Installation

1. **Copy project files** to your web server root:
   - For XAMPP: `C:/xampp/htdocs/esti/`
   - For WAMP: `C:/wamp64/www/esti/`
   - For Linux: `/var/www/html/esti/`

2. **Create the database:**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Click "Import" and select `database.sql`
   - OR run: `mysql -u root -p < database.sql`

3. **Configure database connection:**
   - Open `includes/config.php`
   - Update `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` as needed

4. **Access the system:**
   - URL: `http://localhost/esti/`
   - **Username:** `admin`
   - **Password:** `password`

### 3. File Structure
```
esti/
├── index.php              # Login page
├── logout.php
├── database.sql           # DB setup
├── css/
│   └── style.css          # Main stylesheet
├── js/
│   └── modal.js           # Modal helpers
├── includes/
│   ├── config.php         # DB connection
│   ├── auth.php           # Session / login helpers
│   ├── sidebar.php        # Sidebar component
│   └── topbar.php         # Topbar component
├── pages/
│   ├── dashboard.php      # Dashboard with charts
│   ├── students.php       # Student management (CRUD)
│   ├── subjects.php       # Subject management (CRUD)
│   ├── classes.php        # Class & Section management (CRUD)
│   ├── departments.php    # Department management (CRUD)
│   └── faculty.php        # Faculty management (CRUD)
└── assets/
    └── (logo.png, school-bg.jpg — add your own)
```

### 4. Features
- ✅ Admin login with session management
- ✅ Dashboard with live stats, Chart.js enrollment graph, grade donut chart
- ✅ Student Management — Add, Edit, View, Delete, Search, Filter, Pagination
- ✅ Subject Management — Add, Edit, Delete, Search
- ✅ Class & Section Management — Add, Edit, Delete, Search
- ✅ Department Management — Add, Edit, Delete
- ✅ Faculty Management — Add, Edit, View, Delete, Search
- ✅ Activity Log
- ✅ Responsive sidebar + modals
- ✅ Input sanitization & SQL injection prevention

### 5. Default Login
| Field | Value |
|-------|-------|
| Username | admin |
| Password | password |

> ⚠️ Change the default password after first login by updating the `admins` table with a new `password_hash()` value.

### 6. Optional Assets
Place these in the `assets/` folder:
- `logo.png` — ESTI circular logo (shown in sidebar & login)
- `school-bg.jpg` — School background photo for the login page
