# Student Talent Directory

A PHP + MySQL web application for managing student talent profiles. Every student has a
talent, a set of skill tags and a set of club memberships; an administrator signs in, searches
and filters the directory, and adds, edits or deletes records.

The interface is Bootstrap 5 for layout and components, with Tailwind utilities for the profile
card and the skill tags, and plain JavaScript for validation, live search and the delete
confirmation. The server is PHP 8 with PDO and prepared statements against MySQL.

![The dashboard](docs/screenshots/02-dashboard.png)

## What it does

| Page | What happens there |
| --- | --- |
| Sign in | Email and password, checked against a bcrypt hash. A wrong email and a wrong password give the same message. |
| Dashboard | Stat cards, a search box, three filters (skill, status, talent approval), sortable columns, pagination, and the table of every student. |
| Student profile | The Tailwind card: avatar, GPA, talent and its approval state, skill tags, club memberships, record details, admin actions. |
| Add / edit | One form, used by both pages, with client-side and server-side validation. Skills and clubs are ticked from the master lists. |
| Delete | POST only, behind a confirmation modal that names the student. |
| Skills, clubs | Master lists with a usage count, and a delete that is refused while a row is in use. |

The dashboard search is live: typing reloads the table 400 ms after you stop, and changing a
filter applies it immediately.

## Run it

### Docker (one command)

```bash
git clone https://github.com/2cr7-coder/student-talent-directory.git
cd student-talent-directory
docker compose up
```

Then open <http://localhost:8080/login.php> and sign in with the demo account:

| Field | Value |
| --- | --- |
| Email | `admin@talentdirectory.test` |
| Password | `demo1234` |

The database is created and filled from `sql/schema.sql` the first time the container starts.
`docker compose down -v` throws it away and starts clean.

### XAMPP, or any Apache + PHP + MySQL stack

1. Copy the folder into the web root, for example `C:\xampp\htdocs\student-talent-directory`.
2. Start Apache and MySQL.
3. Import `sql/schema.sql` in phpMyAdmin. The file creates the database, the six tables and the
   demo data itself, and it is safe to run again: it drops and rebuilds the tables.
4. Open <http://localhost/student-talent-directory/login.php>.

PHP 8.0 or newer, MySQL 5.7+ or MariaDB 10.4+. Bootstrap and Tailwind are saved inside
`assets/vendor/`, so the site works with no network.

### Changing the admin password

Only the hash is stored. To set a new one:

```bash
php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT);"
```

Then, in phpMyAdmin:

```sql
UPDATE admins SET password_hash = 'paste-the-hash-here' WHERE email = 'admin@talentdirectory.test';
```

## Database

Six tables. `students`, `skills` and `clubs` hold the records; `student_skills` and
`student_clubs` are join tables, because a student has many skills and a skill belongs to many
students.

```
admins                     students 1 ----- N student_skills N ----- 1 skills
  id                         id                    student_id              id
  full_name                  full_name             skill_id                name
  email (unique)             email (unique)                                category
  password_hash              class_name           student_clubs
  created_at                 talent_title           student_id
                             talent_status          club_id
                             gpa                    joined_on
                             status
                             bio
                             created_at / updated_at   clubs 1 ----- N student_clubs
```

- The join tables have a composite primary key, so the same skill cannot be added twice to one
  student.
- Both foreign keys use `ON DELETE CASCADE`, which is why deleting a student needs one
  statement.
- `students.email`, `skills.name` and `clubs.name` are unique, so duplicates are stopped by the
  database and not only by PHP.
- Indexes on `full_name`, `class_name`, `status` and `talent_status` keep the filters fast.

The demo data is fictional: ten students, twelve skills, eight clubs and one administrator,
and every page says so in a strip under the navbar.

## Security

| Risk | What the app does |
| --- | --- |
| SQL injection | Every query is a prepared statement with named parameters. The only value placed in SQL text is the sort column, checked against a whitelist. |
| Cross-site scripting | Every printed value goes through `e()` (`htmlspecialchars` with `ENT_QUOTES`). |
| Cross-site request forgery | Every POST form carries a hidden token, compared with `hash_equals()`. `delete.php` and `logout.php` refuse requests without it (HTTP 419). |
| Unsafe deletes | `delete.php` answers POST only. Opening the URL in the address bar does nothing. |
| Password theft | Only a bcrypt hash is stored and `password_verify()` compares it; the error message never says which field was wrong. |
| Session hijacking | The session cookie is `HttpOnly` and `SameSite=Lax`, and the session id is regenerated at sign-in. |
| Broken access control | Every page except the sign-in page starts with `require_login()`. |
| Bad data | The same rules run in the browser and on the server: length, format, range, unique email, at least one skill and one club. |

Before putting this on a public server, set `APP_DEBUG` to `false` in `config/db.php` so database
error text is no longer printed, and give the MySQL user a real password.

## Structure

```
config/db.php            connection settings and the shared PDO connection
includes/                session and login, helpers, header and footer, the student form, all student SQL
sql/schema.sql           tables, foreign keys, indexes, demo data
assets/css/style.css     the theme on top of Bootstrap
assets/js/app.js         validation, live search, auto-submitting filters, delete modal, counters
assets/vendor/           Bootstrap 5.3 and Tailwind 3.4, saved locally
docs/screenshots/        pictures of the finished pages
index.php login.php logout.php profile.php
add.php   edit.php  delete.php  skills.php  clubs.php
```

Bootstrap and Tailwind are loaded together: Tailwind's `preflight` is turned off so it does not
strip Bootstrap's button and form styles, and `style.css` re-shows `.app-navbar .navbar-collapse`
because both frameworks define `.collapse`.

## Screenshots

| | |
|---|---|
| ![Sign in](docs/screenshots/01-login.png) | ![Dashboard](docs/screenshots/02-dashboard.png) |
| **Sign in**: one message for a wrong email and a wrong password | **Dashboard**: stat cards, live search, three filters, a sortable table |
| ![Student profile](docs/screenshots/03-student-profile.png) | ![Add student](docs/screenshots/04-add-student.png) |
| **Student profile**: talent, approval state and bio on the Tailwind card | **Add student**: skills and clubs ticked from the master lists |
| ![Validation](docs/screenshots/05-client-side-validation.png) | ![Delete](docs/screenshots/06-delete-confirmation.png) |
| **Validation**: the browser blocks the submit and explains each field | **Delete**: POST only, behind a modal that names the student |
| ![Mobile](docs/screenshots/07-mobile-dashboard.png) | |
| **Mobile (390 px)**: burger menu, stacked cards, no sideways scrolling | |

## What it does not do

- One role only: administrators sign in, students and coaches do not.
- No file uploads; avatars are built from the student's initials.
- No email sending and no password reset flow.

## Licence

MIT. See [LICENSE](LICENSE).
