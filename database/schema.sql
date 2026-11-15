-- PostgreSQL schema. Run as myuser against myappdb:
--   psql -h 192.168.56.101 -U myuser -d myappdb -f database/schema.sql

CREATE TABLE IF NOT EXISTS students (
  id SERIAL PRIMARY KEY,
  student_id VARCHAR(30) NOT NULL UNIQUE,
  first_name VARCHAR(60) NOT NULL,
  last_name VARCHAR(60) NOT NULL,
  course VARCHAR(50) NOT NULL,
  year_level VARCHAR(20) NOT NULL
);

CREATE TABLE IF NOT EXISTS users (
  id SERIAL PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role VARCHAR(10) NOT NULL CHECK (role IN ('admin','dean','faculty','student')),
  department VARCHAR(80),
  student_fk INT REFERENCES students(id) ON DELETE SET NULL,
  is_active SMALLINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS academic_periods (
  id SERIAL PRIMARY KEY,
  school_year VARCHAR(9) NOT NULL,
  semester VARCHAR(6) NOT NULL CHECK (semester IN ('1st','2nd','Summer')),
  is_current SMALLINT NOT NULL DEFAULT 0,
  UNIQUE (school_year, semester)
);

CREATE TABLE IF NOT EXISTS course_assignments (
  id SERIAL PRIMARY KEY,
  faculty_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  subject_code VARCHAR(20) NOT NULL,
  subject_title VARCHAR(100) NOT NULL,
  period_id INT NOT NULL REFERENCES academic_periods(id) ON DELETE CASCADE,
  UNIQUE (faculty_id, subject_code, period_id)
);

CREATE TABLE IF NOT EXISTS grade_components (
  id SERIAL PRIMARY KEY,
  assignment_id INT NOT NULL REFERENCES course_assignments(id) ON DELETE CASCADE,
  name VARCHAR(60) NOT NULL,
  weight NUMERIC(5,2) NOT NULL
);

CREATE TABLE IF NOT EXISTS grades (
  id SERIAL PRIMARY KEY,
  student_id INT NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  faculty_id INT REFERENCES users(id) ON DELETE SET NULL,
  period_id INT REFERENCES academic_periods(id) ON DELETE SET NULL,
  subject_code VARCHAR(20) NOT NULL,
  subject_title VARCHAR(100) NOT NULL,
  mt_exam NUMERIC(5,2), mt_lab_project NUMERIC(5,2), mt_assign_att NUMERIC(5,2), mt_grade NUMERIC(5,2),
  ft_exam NUMERIC(5,2), ft_lab_project NUMERIC(5,2), ft_assign_att NUMERIC(5,2), ft_grade NUMERIC(5,2),
  final_rating NUMERIC(5,2), grade_point NUMERIC(3,2), remarks VARCHAR(10),
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','submitted','approved','rejected')),
  reviewed_by INT, reviewed_at TIMESTAMP, review_note VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS grade_quizzes (
  id SERIAL PRIMARY KEY,
  grade_id INT NOT NULL REFERENCES grades(id) ON DELETE CASCADE,
  term CHAR(2) NOT NULL,
  quiz_name VARCHAR(100), score NUMERIC(7,2), total NUMERIC(7,2)
);

CREATE TABLE IF NOT EXISTS grade_assignments (
  id SERIAL PRIMARY KEY,
  grade_id INT NOT NULL REFERENCES grades(id) ON DELETE CASCADE,
  term CHAR(2) NOT NULL,
  item_name VARCHAR(100), score NUMERIC(5,2)
);

CREATE TABLE IF NOT EXISTS grade_requests (
  id SERIAL PRIMARY KEY,
  grade_id INT NOT NULL REFERENCES grades(id) ON DELETE CASCADE,
  student_id INT NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  type VARCHAR(10) NOT NULL CHECK (type IN ('inquiry','correction')),
  message TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected')),
  response VARCHAR(255),
  resolved_by INT, resolved_at TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_logs (
  id SERIAL PRIMARY KEY,
  user_id INT,
  action VARCHAR(50) NOT NULL,
  details VARCHAR(255),
  ip VARCHAR(45),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ===== Seed data =====
INSERT INTO academic_periods (school_year, semester, is_current) VALUES ('2025-2026','1st',1)
  ON CONFLICT DO NOTHING;
INSERT INTO students (student_id, first_name, last_name, course, year_level)
  VALUES ('2024-00101','Maria','Santos','BSCS','3rd Year') ON CONFLICT DO NOTHING;

-- Demo logins (change these passwords!):
--   admin / admin123   dean / dean1234   faculty / faculty123   student / student123
INSERT INTO users (username, password_hash, full_name, role, department, student_fk) VALUES
 ('admin',   '$2y$10$p1S72ByU.2l2JXeGICMGZ.G1DuDViU9.N6abDVX8WL/k0.8uqF/FW', 'Administrator', 'admin',   NULL, NULL),
 ('dean',    '$2y$10$MIRAkM9ZgEg7AmttboC.n.c0ptMw2SM1/TgXCQyDje9FmoExvn.7S', 'Dean Reyes',    'dean',    'College of Computing', NULL),
 ('faculty', '$2y$10$XVYwDXHbo8KWonEUHTlZdO21sIC/rUw9KfWwcJuIGsiwc/XmCba/C', 'Prof. Cruz',    'faculty', 'College of Computing', NULL),
 ('student', '$2y$10$V63FlDNl3wBPtefcI/jg0uugXa2P2TUn0TxelEZOP1fXjrqN7u5GW', 'Maria Santos',  'student', NULL, (SELECT id FROM students WHERE student_id='2024-00101'))
ON CONFLICT DO NOTHING;

INSERT INTO course_assignments (faculty_id, subject_code, subject_title, period_id)
  SELECT u.id, 'CS 311', 'Database Systems', p.id FROM users u, academic_periods p
  WHERE u.username='faculty' AND p.is_current=1
ON CONFLICT DO NOTHING;