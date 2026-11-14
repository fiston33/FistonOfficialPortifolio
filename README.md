# Fiston Byiringiro — Portfolio & Client Portal

> **GitHub description:** Full-stack software engineer portfolio featuring interactive project demos and a self-hosted PHP/MySQL client portal.

A modern portfolio for **Fiston Byiringiro**, a full-stack software engineer. It includes a project showcase with 28 browser-based demos, plus an optional PHP client portal for client accounts, project updates, comments, and chat.

## What is included

- `index.html` — responsive portfolio with projects, skills, experience, services, media, news, and contact sections.
- `demos.html` — 28 interactive booking and business-system demos. They run in the browser with sample data and do not need a database.
- `portal/` — PHP 8 client portal with registration, login, chat, posts, comments, reactions, and an admin dashboard.
- `portal/database.sql` — MySQL/MariaDB schema. The installer can create the same tables automatically.

## Run locally with XAMPP

The portfolio homepage is static and needs no database. The **client portal** uses MySQL; its data is not stored in `index.html`.

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Keep this project at `C:\xampp\htdocs\FistonPort`.
3. Open `http://localhost/phpmyadmin`, create a database named `fiston_portal`, and select `utf8mb4` if phpMyAdmin asks for a collation.
4. Copy `portal/config.example.php` to `portal/config.php`. Its defaults match a typical local XAMPP install: host `localhost`, database `fiston_portal`, user `root`, and an empty password. If your MySQL account has a password, update `db_pass`.
5. Open `http://localhost/FistonPort/portal/install.php` and create the first administrator account. The installer creates the portal tables and an install lock.
6. Visit `http://localhost/FistonPort/` for the portfolio and `http://localhost/FistonPort/portal/` for the portal.

You do **not** need to import `database.sql` when using the installer. To create the tables manually instead, import that file into `fiston_portal` using phpMyAdmin.

Portal records (accounts, posts, comments, messages, and settings) live in MySQL. Uploaded portal videos live in `portal/uploads/`. Back up both the database (phpMyAdmin **Export**) and that uploads folder. The `portal/data/` folder holds the install lock; it is not the MySQL database.

To use SQLite instead of MySQL for local testing, change `db_driver` to `sqlite` in `portal/config.php`. The SQLite database file is created under `portal/data/`.

## Hosting

For cPanel or another PHP host, create a MySQL database and user, grant the user access to the database, then set the real database credentials in `portal/config.php`. Upload the project, enable PHP PDO MySQL, and visit `/portal/install.php` once. Use a dedicated database user rather than the local XAMPP `root` account, and remove or restrict installer access after setup.

For larger video uploads, raise the PHP `upload_max_filesize`, `post_max_size`, and `max_execution_time` settings. Alternatively, add a YouTube or other supported video link in the admin panel.

## Configure

- Portfolio copy, projects, and styling are in `index.html`.
- Demo details and styling are in `demos.html`.
- Portal database connection, site name, timezone, and WhatsApp number are in your local `portal/config.php` (copy `portal/config.example.php` first).
- Portal MySQL tables are defined in `portal/database.sql` and `portal/includes/schema.php`.
