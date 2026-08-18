# Toilet Cleanliness Monitoring System

A college-wide PHP + MySQL system for tracking toilet check-in / check-out
visits with photo evidence, comments, and full accountability history.

Built and tested with **PHP 8.3** and **MariaDB 10.11** (any MySQL 5.7+ /
MariaDB 10.3+ should work fine).

---

## 1. What's included

```
toilet-monitor/
├── admin/                  Admin-only pages (users, toilets, assignments, history)
├── user/                   Student/user pages (dashboard, check-in, check-out, history)
├── config/db.php           Database connection settings  <-- EDIT THIS
├── includes/               Shared auth, helper functions, header/footer
├── css/style.css           All styling
├── database/schema.sql     Full database schema + seed data
├── uploads/                Where check-in/check-out photos are stored (must be writable)
├── index.php               Login page
├── logout.php
└── change_password.php     Used by every account to set/change their password
```

## 2. Installation

1. **Create the database.** Import the schema:
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   This creates the `toilet_monitor` database, all tables, a default admin
   account, and 3 sample toilets (T01–T03) you can edit or delete later.

2. **Create a dedicated DB user** (recommended instead of using root):
   ```sql
   CREATE USER 'toilet_app'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
   GRANT ALL PRIVILEGES ON toilet_monitor.* TO 'toilet_app'@'localhost';
   FLUSH PRIVILEGES;
   ```

3. **Edit `config/db.php`** and set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
   to match. If the app lives in a subfolder on your server (e.g.
   `https://college.edu/toilet-monitor`), set `BASE_URL` to `/toilet-monitor`
   (no trailing slash). Leave it as `''` if it's served from the domain root.

4. **Upload the whole folder** to your web server (Apache/Nginx + PHP-FPM,
   or any standard LAMP/WAMP/XAMPP stack).

5. **Make `uploads/` writable** by the web server user, e.g.:
   ```bash
   chmod -R 755 uploads
   chown -R www-data:www-data uploads   # adjust user to your web server
   ```
   Photos are organized automatically as `uploads/session_<id>/checkin/...`
   and `uploads/session_<id>/checkout/...`.

6. **Log in** at `index.php` with the default admin account:
   - Username: `admin`
   - Password: `Admin@123`

   **Change this password immediately** via "Change Password" in the top
   menu — this account has full control over the system.

### Requirements
- PHP 8.0+ with `pdo_mysql` and `gd` extensions enabled
- MySQL 5.7+ or MariaDB 10.3+
- `file_uploads` enabled in `php.ini`, with `upload_max_filesize` and
  `post_max_size` large enough for multiple photos (10–20MB recommended)

---

## 3. How it works

### Admin
- **Users** (`admin/users.php`) — create student accounts (username +
  optional starting password, auto-generated if left blank), edit details,
  reset a forgotten password, or remove a user. Removing a user disables
  their login and clears their toilet assignments, but **never deletes
  their past check-in/check-out history** — that stays visible under
  History for accountability.
- **Toilets** (`admin/toilets.php`) — add/edit/remove toilet names or
  numbers (e.g. `T01`, "Block A – Level 1 Male Toilet"). Same
  non-destructive removal behavior as users; a toilet with an active
  check-in in progress can't be removed until that session is resolved.
- **Assign Toilets** — from the Users list, click "Assign Toilets" next to
  any student to tick which toilet(s) they're responsible for. One student
  can have many toilets, and one toilet can have many students.
- **History** (`admin/history.php`) — every check-in/check-out record
  across the whole college, filterable by toilet, user, status, and date
  range. Click "View Details" on any row for the full record: both sets of
  photos, both comments, and both timestamps.

### Student / User
- Logs in with the username the admin created, sets their own password on
  first login (forced), and can change it any time afterwards.
- Sees only the toilet(s) assigned to them. If only one toilet is assigned,
  it opens automatically; with several, they pick which one they're using.
- **Check In**: uploads one or more "before" photos, adds an optional
  comment, and submits — the date/time is stamped automatically.
- **Check Out**: only available once they have an active check-in for that
  specific toilet. Uploads "after" photos, adds a comment, and submits —
  again timestamped automatically. The original check-in record is never
  altered by this step; check-out just fills in its own fields.
- Sees the shared history for any toilet they're assigned to, so everyone
  on rotation for that toilet can see what the last few visits looked like.

### Business rules enforced server-side (not just in the UI)
- A user cannot check out unless they currently hold an active check-in for
  that toilet — re-verified from the database on every submit, using a
  row lock, so it can't be bypassed by refreshing, resubmitting, or editing
  form fields.
- A user cannot check in to a second toilet while still checked in
  somewhere else — they must check out first.
- Once a session is checked out, its check-in fields (time, photos,
  comment) are permanent; check-out only ever writes its own columns, once.
- Removing a user or toilet never deletes historical session records.

---

## 4. Security notes

- Passwords are hashed with PHP's `password_hash()` (bcrypt).
- All forms are protected against CSRF with a per-session token.
- Uploaded files are validated (extension + real image content check via
  `getimagesize()`), renamed to random filenames, and the `uploads/`
  folder has a `.htaccess` blocking script execution as defense in depth.
- All database queries use prepared statements (PDO), so there's no SQL
  injection surface from user input.
- Every admin/user page checks the logged-in role server-side before
  rendering — a student cannot reach `/admin/*` pages, and cannot open a
  toilet they aren't assigned to, even by guessing the URL.

If you deploy over the public internet, also put the site behind HTTPS,
since login credentials and session cookies are otherwise sent in the
clear.

## 5. Customizing

- **Colors / branding**: edit the CSS variables at the top of `css/style.css`.
- **Max photo size / allowed types**: `MAX_PHOTO_SIZE` and
  `ALLOWED_PHOTO_EXT` in `config/db.php`.
- **Require a comment**, not just photos, on check-in/out: edit the
  validation blocks in `user/checkin.php` / `user/checkout.php`.
