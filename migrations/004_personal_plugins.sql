CREATE TABLE IF NOT EXISTS personal_collection_folders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(80) NOT NULL,
  UNIQUE KEY uq_collection_folder (user_id, name),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS personal_collection_items (
  folder_id INT NOT NULL,
  thread_id INT NOT NULL,
  PRIMARY KEY (folder_id, thread_id),
  FOREIGN KEY (folder_id) REFERENCES personal_collection_folders(id) ON DELETE CASCADE,
  FOREIGN KEY (thread_id) REFERENCES threads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS personal_calendar_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  starts_at DATETIME NOT NULL,
  remind_minutes INT NOT NULL DEFAULT 10,
  meeting_id VARCHAR(20) NOT NULL DEFAULT '',
  INDEX idx_calendar_user_time (user_id, starts_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS personal_notification_reads (
  user_id INT NOT NULL,
  kind VARCHAR(12) NOT NULL,
  source_id INT NOT NULL,
  read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, kind, source_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
