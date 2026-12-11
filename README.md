# Passenger Information System (PIS) — Starter Skeleton

BIC21203 Web Development Group Project | 7 members | PHP + MySQL

## Setup (every member, local machine)

1. Install XAMPP (or WAMP).
2. Copy this whole `pis-website` folder into `htdocs/`.
3. Start Apache + MySQL in the XAMPP control panel.
4. Open phpMyAdmin (`http://localhost/phpmyadmin`), create a database, and
   import `database/schema.sql` (this creates all tables + sample data +
   two demo logins: admin `admin` / `Manage@2026` and staff `staff` / `Station@2026`).
5. Visit `http://localhost/pis-website/public/index.php` — you should see
   the home page with sample departures.
6. Visit `http://localhost/pis-website/admin/login.php` (type it in: the
   passenger site has no Staff Login link) and log in with one of the demo
   accounts shown on the login page to reach the staff dashboard.

If your MySQL root user has a password, update `config/db.php` with it.

**Already imported `schema.sql` before the "Forgot password?" feature?**
Run `database/add_password_reset.sql` once in phpMyAdmin (SQL tab) to add
the two new `admin_users` columns. Without them, staff login will fail.
Then run `database/demo_accounts.sql` to set the two demo logins shown on the
login page (it also puts both demo passwords back if they were changed).

**Already imported `schema.sql` before the feedback status was added?**
Run `database/add_feedback_status.sql` once in phpMyAdmin (SQL tab) to add
the `feedback.status` column. Without it, the Dashboard and Feedback pages fail.

## Staff login & passwords

- **Two roles.** Both use the same login page and staff area (Dashboard,
  Trains, Delays & Alerts, Stations, Feedback). Only **admins** also get
  **Staff Accounts**: add / edit / delete accounts, change roles and reset
  forgotten passwords (least privilege: a stolen staff account cannot take
  over other accounts).
- **Already signed in?** Opening the login page goes back to the dashboard.
  Log out first to sign in with another account.
- **Strong passwords only:** at least 8 characters with an uppercase letter,
  a lowercase letter, a number and a symbol, and not containing the username
  (rules in `config/auth.php` → `password_rules()`). Anyone who signs in with
  a weak password must change it before they can open any other page.
- **Change Password** (link on the Dashboard) shows a live strength bar
  (Weak / Medium / Strong) and checklist. Every password box has an eye button
  to show/hide it, and new-password boxes have a **Generate** button that
  makes a random strong password (type or paste it again into Confirm).

## Forgot password (staff / admin)

There is no email, so resets go through an administrator:

1. On the login page, click **Forgot password?** and enter the username.
2. Admins see the request on the Dashboard and in **Staff Accounts**.
   After checking it is really that person, click **Reset Password**, set a
   temporary password (the **Generate** button makes one) and give it to them
   in person.
3. They sign in with it and must choose their own new password straight away.
   (New accounts made by an admin work the same way.)

If the only admin forgets their password, someone at the computer that runs
the site resets it from a Command Prompt in the `pis-website` folder:

```
C:\xampp\php\php.exe tools\reset_password.php admin
```

It prints a temporary password. This script only runs from the command line,
never from a browser.

## Passenger feedback (staff / admin)

Messages sent from the passenger **Contact & Feedback** page
(`public/contact.php`) are listed, newest first, in the staff area under
**Feedback** (`admin/manage_feedback.php`), for staff and admins. The site
never sends email itself (no PHPMailer, no SMTP):

- Each message shows a status badge: **Unread** (every new message),
  **Read** or **Replied**. One click changes it (**Mark as Read**,
  **Mark as Replied**, ...). The Dashboard's Feedback card shows how many are
  unread and how many are not replied yet.
- **Reply via Gmail** opens Gmail's compose page in a new tab, already
  addressed to the passenger with the subject "Re: Your feedback to PIS".
  It needs internet and a Gmail sign-in in that browser, but no email app
  set up on the computer.
- Only **admins** can delete feedback.

## Folder structure

```
pis-website/
├── config/
│   ├── db.php          <- shared PDO database connection (already done)
│   └── auth.php         <- shared login/session helper (already done)
├── includes/
│   ├── header.php        <- shared navbar + <head> (already done)
│   └── footer.php        <- shared footer + scripts (already done)
├── assets/
│   ├── css/style.css     <- shared site-wide styles
│   └── js/script.js       <- shared site-wide JS
├── database/
│   ├── schema.sql         <- run this once in phpMyAdmin
│   ├── add_password_reset.sql <- upgrade for databases imported earlier
│   ├── add_feedback_status.sql <- upgrade for databases imported earlier
│   └── demo_accounts.sql  <- (re)sets the two demo logins
├── tools/
│   ├── reset_password.php <- emergency password reset (command line only)
│   └── .htaccess          <- blocks this folder from the browser
├── public/                <- public-facing pages
│   └── index.php (done, template to copy)
└── admin/                 <- staff-only pages (behind login)
    ├── login.php (done)
    ├── forgot_password.php <- "Forgot password?" reset request
    ├── dashboard.php (done)
    ├── change_password.php <- change your own password
    ├── logout.php (done)
    ├── manage_trains.php (done, template for other CRUD pages)
    ├── manage_alerts.php / manage_stations.php
    ├── manage_feedback.php <- passenger feedback list (staff + admins)
    ├── manage_users.php   <- Staff Accounts (admins only)
    └── set_password.php   <- admin resets someone's password
```

## How to add a new page (copy this pattern)

Every PUBLIC page should look like:

```php
<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'Your Page Title';
// ... fetch any data you need with $pdo here ...
require_once __DIR__ . '/../includes/header.php';
?>

<!-- your page's HTML goes here -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```

Every ADMIN page should look like:

```php
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();  // must be called before ANY HTML output

$page_title = 'Your Page Title';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- your page's HTML goes here -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```

`require_login()` sends anyone not signed in to `login.php`, and anyone
signed in with a weak or temporary password to `change_password.php`.
For an admins-only page, also check
`($_SESSION['admin_role'] ?? '') === 'admin'` (see `manage_users.php`).

**Always use prepared statements** (`$pdo->prepare(...)->execute([...])`) for
any query involving user input — never concatenate variables into SQL
strings. This is what the CRUD Security marks are based on.

## Remaining pages to build (task division — 2 pages per member)

| Owner | Page | File | Status |
|---|---|---|---|
| Member 1 | Home | `public/index.php` | ✅ done |
| Member 1 | About | `public/about.php` | ✅ done |
| Member 2 | Live Departures Board | `public/departures.php` | ✅ done |
| Member 2 | Search Schedule | `public/search.php` | ✅ done |
| Member 3 | Station Information | `public/stations.php` | ✅ done |
| Member 3 | Help / FAQ | `public/faq.php` | ✅ done |
| Member 4 | Alerts (public) | `public/alerts.php` | ✅ done |
| Member 4 | Contact / Feedback | `public/contact.php` | ✅ done|
| Member 5 | Admin Login | `admin/login.php` | ✅ done |
| Member 5 | Admin Dashboard | `admin/dashboard.php` | ✅ done |
| Member 6 | Manage Trains & Schedules | `admin/manage_trains.php` | ✅ done (template) |
| Member 6 | Manage Delays & Alerts | `admin/manage_alerts.php` | ✅ done (copy manage_trains.php pattern) |
| Member 7 | Manage Stations/Platforms | `admin/manage_stations.php` | ✅ done (copy manage_trains.php pattern) |
| Member 7 | Manage Staff Accounts | `admin/manage_users.php` |  ✅ done (copy manage_trains.php pattern) |

Account security pages (added on top of the task division above):

| Page | File | Status |
|---|---|---|
| Change Password | `admin/change_password.php` | ✅ done |
| Forgot Password (reset request) | `admin/forgot_password.php` | ✅ done |
| Reset Staff Password (admins) | `admin/set_password.php` | ✅ done |
| Emergency reset (command line) | `tools/reset_password.php` | ✅ done |

Other staff pages:

| Page | File | Status |
|---|---|---|
| Passenger Feedback | `admin/manage_feedback.php` | ✅ done |

Members 6 & 7: `manage_trains.php` is a full working CRUD example
(Create, Read, Delete all working — Edit linked but not yet built, that's
a good addition). Copy its structure for your own tables.

## Database tables (database/schema.sql)

- `stations` — station_id, station_name, station_code, platform_count
- `trains` — train_id, train_no, line_name, origin_station_id, destination_station_id
- `schedules` — links trains to station stops with times + live status
- `alerts` — announcements/delay messages shown on the public site
- `feedback` — contact form submissions (`status`: unread / read / replied)
- `admin_users` — staff login accounts (bcrypt-hashed passwords; `must_change_password`
  marks a temporary password, `reset_requested_at` a waiting "Forgot password?" request)

## Before final submission

- [ ] Change both demo passwords (`admin` and `staff`), or delete the `staff` demo account
- [ ] Remove the **Demo** box at the top of the login page (`admin/login.php`)
- [ ] Test on a phone-width screen (responsive design marks)
- [ ] Make sure every CRUD page uses prepared statements
- [ ] Take screenshots of each page for Chapter 4 of the report
