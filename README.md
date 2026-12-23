# MyIntern - Student Industrial Training Portal

KK34703 Web Engineering | Group Project (Modules 1-8)
Group Members:

| Name                             | Matrix Number |
|----------------------------------|---------------|
| Rayzell Ryven Chau (Leader)	   | BI24110272    |
| Emmanuel Andreas William	       | BI24110189    |
| Grace Ho Li Jing	               | BI24110357    |
| Rachel Iva Mojilli	           | BI24110284    |
| Nur Aaina Ruhana Binti Razame	   | BI24110328    |

## Overview

MyIntern is a mobile-first web application that helps students prepare for
industrial training: register, check eligibility, browse companies, and
submit a placement with an offer letter.

## Tech stack

- **Frontend:** Vue 3 (local file in `vendor/`), custom CSS (light and dark mode)
- **Backend:** PHP 8 REST API (PDO)
- **Database:** MySQL (`myintern_project`)
- **Server:** XAMPP (Apache + MySQL)

## Setup

1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\myIntern`.
3. In phpMyAdmin, import `database/database.sql` (this creates `myintern_project`).
4. Check `api/config.php` (defaults: user `root`, empty password).
5. Open **http://localhost/myIntern/** (do not use Live Server; it cannot run PHP).

## Demo accounts

| Role                  | Email                  | Password   | ID         |
| --------------------- | ---------------------- | ---------- | ---------- |
| Student               | demo@example.com       | Demo12345  | BI24110099 |
| Academic Supervisor   | supervisor@example.com | Staff12345 | STAFF001   |
| Industrial Supervisor | industrial@example.com | Staff12345 | STAFF002   |
| Coordinator           | coordinator@example.com| Staff12345 | STAFF003   |

The academic supervisor reviews assigned students and marks their company as
Recommended or Not Recommended. The coordinator can view all students and approve or reject
recommended placements. The industrial supervisor has a login only. Students
cannot register as staff (new accounts are always students).
## Modules

| #   | Module                   | What it does                                                    |
| --- | ------------------------ | --------------------------------------------------------------- |
| 1   | User and Student Profile | Register, login (email or matric), logout, edit profile         |
| 2   | Eligibility              | Course checklist, credit hours, PDF transcript upload           |
| 3   | Company Directory        | Browse and search training companies                            |
| 4   | Placement                | Choose company, position and dates, upload offer letter, submit |

The Dashboard page summarises eligibility, transcript, placement and offer letter status.

### Eligibility rule

A student is eligible when **all** of these are true:

- every course in the checklist is ticked (31 faculty-core and programme-core
  courses of the Software Engineering structure, Semesters 1-7),
- credit hours passed are at least **110** (constant `MIN_CREDIT_HOURS` in
  `api/api.php`, following the BLI-2 form and the Lab 0 workflow),
- an academic transcript (PDF) is uploaded.

The checklist is grouped into Year 1 to Year 4 cards. Each card shows its own
progress and expands to show the courses.

A placement can only be submitted when the student is eligible and has
uploaded an offer letter. Each student has one placement. An approved
placement cannot be changed.

## API endpoints

| Method         | Endpoint                     | Purpose                                     |
| -------------- | ---------------------------- | ------------------------------------------- |
| POST           | /api/auth/register           | Create account                              |
| POST           | /api/auth/login              | Log in                                      |
| GET            | /api/auth/me                 | Current user                                |
| POST           | /api/auth/logout             | Log out                                     |
| GET, PUT       | /api/profile                 | View / update profile                       |
| GET            | /api/companies?search=       | List / search companies                     |
| GET, PUT       | /api/eligibility             | Checklist, credit hours, eligibility result |
| POST           | /api/documents/transcript    | Upload transcript (PDF)                     |
| POST           | /api/documents/offer_letter  | Upload offer letter (PDF)                   |
| GET            | /api/documents/{id}/download | Download own document                       |
| GET, POST, PUT | /api/placement               | View / submit / update placement            |
| GET            | /api/approval/placements     | Coordinator: all student placements         |
| PUT            | /api/approval/placements/{id}/status | Supervisor: recommend. Coordinator: approve |

All responses are JSON: `{ "success": true/false, "message": "...", "data": ... }`

## Database tables

`users`, `courses`, `student_courses`, `documents`, `companies`, `placements`

## Security features

- Passwords hashed with `password_hash()` / `password_verify()`
- PDO prepared statements for all queries (SQL injection)
- Vue `{{ }}` output escaping (XSS)
- Session login, `session_regenerate_id()` on login, HttpOnly cookie
- User id always taken from the session, never from the request (ownership checks)
- PDF upload validation: extension, real MIME type, `%PDF-` signature, 2 MB limit
- Random stored file names; files are not in a public URL and are served
  only through the API after an ownership check (`uploads/.htaccess` denies direct access)
- Server errors are logged and shown to the user as a generic message

## Project structure

```
myIntern/
├── index.html        Vue app shell and views
├── app.js            Vue logic and API calls
├── styles.css        Custom styles (light/dark mode)
├── test.http         API tests (VS Code REST Client)
├── img/logo.svg      MyIntern logo
├── vendor/           Local copy of Vue 3
├── api/
│   ├── api.php       Front controller (router) and helpers
│   ├── config.php    Database connection
│   └── routes/       auth, profile, companies, eligibility, documents, placement,
│                     logbook, review, dashboard, approval
├── uploads/          Uploaded PDFs (access denied by .htaccess)
└── database/database.sql
```
## How to add a page (group project)

1. Add your page key to `studentNav` and `studentViews` (student pages) or
   `staffNav` and `staffViews` (supervisor pages) in `app.js`.
2. Add a `<section v-else-if="view==='your_page' && user">` in `index.html`.
3. In `go()` in `app.js`, load your data when the page opens.
4. Add your route file in `api/routes/` and a `require` line in `api/api.php`.
5. Use `requireLogin()` for student routes and
   `requireRole('academic_supervisor')` (or another role) for staff routes.
   
## Customisation

- Own system name, logo and colour palette
- Light and dark mode, saved in the browser
- Course checklist grouped by year, with a progress card for each year
- Custom dashboard, forms and layouts; no ready-made template used

## Notes and limitations

- Course list and company list are sample data; in a full system the
  coordinator would manage them (group project scope).
- Academic supervisor, industrial supervisor and coordinator roles, logbook
  and document modules (5-8) are part of the group project.
- The course checklist follows the Software Engineering programme only.
  Students from other programmes can register, but their courses are not in the list.

## AI usage

Claude (Anthropic), a generative AI assistant, was used as a coding helper. It
assisted with planning the modules, drafting parts of the PHP API, Vue pages and
CSS, explaining errors, and reviewing the report. The structure of the project
follows Labs 1 to 6. Each module was run and tested, including invalid inputs,
wrong file types and access control, and the code was adjusted for this project.
