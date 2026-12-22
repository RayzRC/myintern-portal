-- Module 7: Supervisor Review & Feedback
USE myintern_project;

CREATE TABLE IF NOT EXISTS supervisor_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  supervisor_id INT NOT NULL,
  student_id INT NOT NULL,
  assigned_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  UNIQUE KEY one_supervisor_per_student (student_id),
  FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supervisor_feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  supervisor_id INT NOT NULL,
  student_id INT NOT NULL,
  category ENUM('general','eligibility','company','placement','logbook') NOT NULL DEFAULT 'general',
  logbook_id INT DEFAULT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (logbook_id) REFERENCES logbooks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo data: assign current students to the demo supervisor
INSERT IGNORE INTO supervisor_assignments (supervisor_id, student_id)
SELECT s.id, u.id FROM users s JOIN users u ON u.role = 'student'
WHERE s.email = 'supervisor@example.com';