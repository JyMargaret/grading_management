# Grading Management System (Laravel + Bootstrap 5)

A Laravel + Bootstrap 5 web application with a **Red Crimson** theme and **Poppins** typography, featuring an **Excel-style multi-student grading sheet** and **Excel (.xls) export** using a **60% (3.00)** passing grade scale.

## Roles & Demo Credentials

| Role | Username | Password | Capabilities |
| :--- | :--- | :--- | :--- |
| Administrator | `admin` | `admin123` | Manage users, academic periods, course assignments, audit logs |
| Dean | `dean` | `dean1234` | Approve/reject submitted grade sheets, resolve appeals, view analytics |
| Faculty | `faculty` | `faculty123` | Enroll students, enter grades in the Excel-style grid, export `.xls`, submit to Dean |
| Student | `student` | `student123` | View approved grades & GPA, print unofficial transcript, submit inquiries/corrections |

## Grade Computation

- **Term Grade:** Exam `40%` + Quizzes `15%` + Lab/Project `40%` + Assignments/Attendance `5%`
- **Final Rating:** `(Midterm × 40%) + (Final Term × 60%)`
- **Passing Grade:** `60.00%` (`3.00` GP)

## Running Locally (WSL + Kali Linux Database)

1. Configure your database connection in `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
2. Ensure `database/schema.sql` is imported on your database server.
3. Start the Laravel development server:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
   Open `http://127.0.0.1:8000/` in your browser.
