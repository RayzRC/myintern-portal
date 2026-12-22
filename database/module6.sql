USE myintern_project;

CREATE TABLE logbooks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  week_no TINYINT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  activities TEXT NOT NULL,
  learning_outcomes TEXT NOT NULL,
  challenges TEXT,
  status ENUM('Draft','Submitted','Reviewed','Approved') NOT NULL DEFAULT 'Draft',
  submitted_at DATETIME DEFAULT NULL,
  UNIQUE KEY one_week_per_student (user_id, week_no),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;