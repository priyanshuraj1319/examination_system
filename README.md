# 🎓 Online Examination System

A full-featured Online Examination System built with **HTML, CSS, JavaScript, PHP, and MySQL**, designed as a final year academic project.

---

## 📋 Project Overview

This system allows:
- **Admins** to manage students, subjects, questions, and exams, and to review results.
- **Students** to register, log in, take timed MCQ exams, and view their results instantly.

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | PHP (Core, procedural style) |
| Database | MySQL (via XAMPP / phpMyAdmin) |
| Server | Apache (XAMPP) |

---

## 📁 Folder Structure

```
exam_system/
├── admin/                  # Admin-only pages (protected by session)
│   ├── _header.php         # Shared sidebar + topbar
│   ├── _footer.php         # Shared closing markup
│   ├── dashboard.php       # Stats overview
│   ├── students.php        # Manage students
│   ├── subjects.php        # Manage subjects
│   ├── questions.php       # Manage MCQ question bank
│   ├── exams.php           # Create & manage exams
│   ├── get_questions_ajax.php  # AJAX helper for exam creation
│   ├── results.php         # View all student results
│   ├── result-detail.php   # Per-student answer review
│   ├── profile.php         # Admin profile & password change
│   └── logout.php
│
├── student/                 # Student-only pages (protected by session)
│   ├── _header.php
│   ├── _footer.php
│   ├── dashboard.php
│   ├── exams.php            # Active / upcoming / attempted exams
│   ├── instructions.php     # Pre-exam rules page
│   ├── exam-hall.php        # Live exam interface (timer, MCQs)
│   ├── submit_exam.php      # Scoring logic (backend)
│   ├── result-detail.php    # Immediate post-submission result
│   ├── results.php          # Result history
│   ├── profile.php
│   └── logout.php
│
├── config/
│   ├── db.php                # Database connection
│   └── session.php           # Session guards (require_admin_login, require_student_login)
│
├── assets/
│   ├── css/style.css         # All site styling
│   └── js/script.js          # Global JS (double-submit prevention)
│
├── index.php                 # Landing page
├── admin-login.php
├── student-login.php
├── student-register.php
├── 404.php
└── database.sql              # Full DB schema + sample data
```

---

## 🗄️ Database Schema

| Table | Purpose |
|---|---|
| `admins` | Admin login credentials |
| `students` | Student registration & login |
| `subjects` | List of subjects (e.g. Mathematics, Physics) |
| `questions` | MCQ question bank, linked to a subject |
| `exams` | Exam metadata (title, duration, marks, schedule, status) |
| `exam_questions` | Many-to-many: which questions belong to which exam |
| `results` | One row per student-exam attempt (score, pass/fail) |
| `student_answers` | Per-question answer log for each result |

---

## 🔐 Security Features

- **Password hashing** via `password_hash()` / `password_verify()` — no plain-text passwords stored.
- **Prepared statements** (`mysqli` with `bind_param`) on every query — prevents SQL Injection.
- **`htmlspecialchars()`** on all user-supplied output — prevents XSS.
- **Separate sessions** for admin (`$_SESSION['admin_id']`) and student (`$_SESSION['student_id']`) — one role cannot access the other's pages.
- **`require_admin_login()` / `require_student_login()`** guard functions — redirect to login if session is missing.
- **Server-side answer evaluation** — correct answers are never sent to the browser; scoring happens entirely in `submit_exam.php`.

---

## ⚙️ Setup Instructions

1. Install **XAMPP** and start **Apache** + **MySQL**.
2. Copy the `exam_system` folder into `C:\xampp\htdocs\`.
3. Open `http://localhost/phpmyadmin`, go to **Import**, and import `database.sql`.
   This creates the `online_exam_system` database with all 8 tables and sample data.
4. Visit `http://localhost/exam_system/` in your browser.

### Default Login Credentials (after setting password hashes — see below)
- **Admin:** `admin@examportal.com` / `admin123`
- **Student:** `2021CS0042` / `student123`

> Note: If logins fail, run this SQL in phpMyAdmin's SQL tab to set known password hashes:
> ```sql
> UPDATE admins SET password = '$2y$10$fkqnoRUwFwWw/qs0735bTO912fYD37XZWftIc9Rk/utZReRkSoZKy' WHERE email = 'admin@examportal.com';
> UPDATE students SET password = '$2y$10$fkqnoRUwFwWw/qs0735bTO912fYD37XZWftIc9Rk/utZReRkSoZKy' WHERE roll_number = '2021CS0042';
> ```
> Both hashes correspond to the password `admin123` / `student123` respectively.

---

## 🚀 Core Features

### Admin Module
- Dashboard with live stats (total students, active exams, questions, average score)
- Add / edit / delete subjects
- Add / delete MCQ questions, filterable by subject
- Create exams — select questions via checkboxes, auto-calculates total marks
- Change exam status (Upcoming → Active → Ended)
- View all results with exam-wise filter
- Drill into any student's result for a full question-by-question review
- Manage registered students (search, view stats, delete)
- Profile management + password change

### Student Module
- Register / Login with roll number or email
- Dashboard showing available exams and performance stats
- Take exam: live countdown timer, question navigator, answer/clear/navigate
- Auto-submit when time expires
- Tab-switch detection (logged to console as an anti-cheat base)
- Instant result with correct/wrong/skipped breakdown
- Result history across all attempted exams
- Profile management + password change

---

## 🧪 How Scoring Works

1. Student's answers are sent as a JSON object (`{questionId: 'A'}`) via a hidden form on submit.
2. `submit_exam.php` re-fetches the **correct answers from the database** (never trusts the browser).
3. For each question: correct → add marks, wrong → no marks, skipped → no marks.
4. Pass/Fail is determined by comparing `marks_obtained` against the exam's `pass_marks`.
5. The result and every individual answer are saved to `results` and `student_answers`.

---

## 📌 Known Limitations / Future Improvements

- Anti-cheat tab-switch detection is logged to the browser console only; a production version would report it to the server and could auto-submit after repeated violations.
- No email verification on student registration.
- No file upload support for profile pictures.
- No pagination on large tables (fine for academic-scale data, would need it for production).

---

## 👨‍💻 Author

Final Year Computer Science Project — built with PHP, MySQL, and vanilla JS on XAMPP.
