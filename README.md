# BriefLock

Procedural PHP + MySQL. Needs XAMPP with PHP 8.0 or newer. Bootstrap loads from a CDN, so styling needs internet.

## Setup
1. Unzip and copy the `brieflock` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin, choose **Import**, select `database.sql`, click **Import**. Import once, into a server without an existing `brieflock` database.
4. Open http://localhost/brieflock/

If your MySQL has a password or different port, edit `$DB` in `config.php` (for a port, use host `127.0.0.1:3307`).

In VS Code, open `C:\xampp\htdocs\brieflock`. Run it through Apache, not Live Server.

## Demo accounts
| Role | Email | Password |
|---|---|---|
| Lecturer | lecturer@example.com | Lecturer@123 |
| Student | student@example.com | Student@123 |
| Student | student2@example.com | Student@123 |

Change or delete these before any real use.

## Notes
- All students can see all assignments (there is no enrolment).
- New registrations are always students. Add lecturers through the database.
