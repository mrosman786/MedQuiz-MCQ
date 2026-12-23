# MedQuiz — FCPS-I MCQ Practice App

A modern, mobile-first MCQ web app for FCPS-I aspirants. Built in PHP + MySQL.
Drop it on any cPanel host (or run locally with XAMPP / WAMP / Laragon).

## Features

- **Sign up / sign in** with bcrypt-hashed passwords + CSRF protection.
- **Forgot password** flow that verifies email + date of birth, then lets the student set a new password (no SMTP required).
- **Orthogonal practice filters** — pick any combination of:
  - Speciality (10 specialities) or *Any*
  - Subject (Anatomy / Physiology / Pathology / Pharmacology / Community Medicine / Behavioural Sciences / etc., parsed from the `q_com_no` prefix) or *Any*
  - Paper (1 / 2 / Any)
  Selecting a speciality automatically narrows the subject dropdown to just the subjects available within it.
- Student picks the **quiz length** (10 / 25 / 50 / 100).
- One-question-at-a-time **quiz runner** with a two-pass skip flow:
  - **Pass 1** — answer or **Skip for now**. Once an answer is submitted, it locks (no going back).
  - **Pass 2** — the skipped questions are re-presented in their original order. Answer them or **Leave unattempted**.
- **Result screen** with animated score ring, breakdown, time taken.
- **Per-attempt review** showing correct / your-answer / skipped highlighting on every question.
- **History** page with paginated past attempts.
- **Profile** — update name + DOB, change password.
- **Admin dashboard** (separate `/admin` area, gated by `is_admin` flag):
  - Overview: total students, completed attempts, question bank size, weekly active students, 14-day attempt sparkline, top specialities, recent attempts.
  - Students: searchable, paginated list with per-student attempt count and accuracy. Promote/demote admins inline.
  - Per-student detail: stats, performance by speciality, last 30 attempts.
  - Attempts: site-wide attempt feed with filters by page.
- **Mobile bottom tab bar** + desktop top nav. Custom design system (Fraunces serif headings + Inter body).

## Folder structure

```
MCQ_APP/
├── index.php              redirect → login or dashboard
├── login.php / signup.php / forgot.php / logout.php
├── dashboard.php          home (stats + recent attempts)
├── start.php              quiz configurator
├── quiz.php               quiz runner (single question per page)
├── submit.php             finalises an in-progress attempt
├── result.php             score screen
├── history.php            past attempts list
├── attempt.php            per-attempt question-by-question review
├── profile.php            account settings
├── includes/
│   ├── config.php         DB credentials + app config
│   ├── db.php             PDO + helpers
│   ├── auth.php           session, CSRF, helpers
│   ├── header.php         shared layout top
│   └── footer.php         shared layout bottom
├── assets/
│   ├── css/app.css        full custom design system
│   └── js/app.js          chip-group + quiz interactions + score-ring animation
├── admin/
│   ├── index.php          overview dashboard
│   ├── users.php          searchable student list
│   ├── user.php           per-student detail
│   └── attempts.php       site-wide attempt feed
├── tools/
│   ├── schema.sql         DB schema
│   ├── import_csv.php     CSV → MySQL importer
│   ├── migrate_subject.php  add subject column + back-fill on existing DBs
│   └── make_admin.php     promote a user to admin (CLI or browser)
├── backup_mcq_questions_paper.csv   the question bank (~72k rows)
└── README.md
```

## Setup — local (XAMPP / WAMP / Laragon)

1. Place this folder under your web root, e.g. `C:\xampp\htdocs\mcq`.
2. In phpMyAdmin, create a database, e.g. `mcq_app` (utf8mb4_unicode_ci).
3. Import `tools/schema.sql` (or run it in the SQL tab).
4. Configure DB credentials. Easiest path: copy `.env.example` to `.env` (in the project root, next to `index.php`) and fill in the values. The app loads it automatically. Alternatively, edit the defaults in `includes/config.php` directly.
5. Import the question bank (one-time):

   ```bash
   # CLI
   php tools/import_csv.php
   ```

   Or, on shared hosting where PHP CLI is not exposed, visit:

   ```
   http://localhost/mcq/tools/import_csv.php?confirm=yes
   ```

   Either path takes ~30 seconds for 72k rows.

6. Open `http://localhost/mcq/` and create your first account.

7. **Promote yourself to admin** — once your account exists, run:

   ```bash
   # CLI
   php tools/make_admin.php you@example.com
   ```

   Or visit `http://localhost/mcq/tools/make_admin.php?email=you@example.com&confirm=yes`.

   The admin link will then appear in the top nav and mobile tab bar.

## Setup — cPanel / shared hosting

1. Upload the entire folder via File Manager / FTP into `public_html` (or a subfolder).
2. Create the MySQL database + user via cPanel → MySQL Databases.
3. In phpMyAdmin, run `tools/schema.sql`.
4. Copy `.env.example` to `.env` and fill in the DB credentials cPanel gave you (host is usually `localhost`). The bundled `.htaccess` blocks `.env` from being served over the web.
5. Visit `https://yourdomain.tld/tools/import_csv.php?confirm=yes` once to load the questions.
6. **(Recommended)** Delete `tools/import_csv.php` and the CSV file from the server after import — they are no longer needed.

PHP **8.0+** is required (uses `match` expressions). Most cPanel hosts default to PHP 8.1 / 8.2 — you can pick the version via *MultiPHP Manager*.

## Notes on the question bank

- The CSV ships with two flavours of three speciality names (`MEDICINE & ALLIED` vs `MEDICINE AND ALLIED`, etc.). The importer canonicalises them to the `&` form so the dropdown shows one entry per speciality.
- Final speciality list (10): `ANAESTHESIOLOGY · COMMUNITY MEDICINE · DENTISTRY · DIAGNOSTIC RADIOLOGY · E.N.T. · MEDICINE & ALLIED · OBSTETRICS & GYNAECOLOGY · OPHTHALMOLOGY · PATHOLOGY · PSYCHIATRY · SURGERY & ALLIED`.
- Subject is parsed from the alphabetic prefix of `q_com_no` (e.g. `ANA00292` → `ANA`). Subject codes seen in the bank: `ANA · PAT · PHY · PHA · COM · BSE · BHS · DMT · PHS · BPH · NEW`.
- Empty or invalid rows are skipped during import.

### Updating an existing database

If you imported the questions before the subject feature was added, run the idempotent migration once:

```bash
php tools/migrate_subject.php
# or visit /tools/migrate_subject.php?confirm=yes
```

It adds the new column, indexes, and back-fills the subject from `source_code`.

If you ran the app before the two-pass skip flow was added, run:

```bash
php tools/migrate_skip.php
# or visit /tools/migrate_skip.php?confirm=yes
```

It adds the `skipped` column to `attempt_answers`. Existing in-progress attempts continue to work — unanswered questions are treated as never-visited (pass 1).

## Security

- Passwords are bcrypt (`password_hash` / `password_verify`).
- Every form uses a per-session CSRF token (`_csrf`).
- Session cookie is `HttpOnly` + `SameSite=Lax`. Run the app over HTTPS in production and set `secure` on the cookie params in `includes/auth.php` if you want to harden further.
- All DB access is via prepared statements (PDO).

## Deleting the legacy demo files

You can safely remove `app1.php` and the root-level `config.php` — the new app does not use them.
