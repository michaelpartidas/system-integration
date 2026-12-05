-- Can be imported more than once with no errors.
-- LOCAL (XAMPP): in phpMyAdmin create an empty database "litratolumina", click it, then Import.
-- SERVER: the import goes into the database DeployHost already created, so there is no
-- CREATE DATABASE / USE line here on purpose.

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,              -- password_hash()
  role ENUM('photographer','student') NOT NULL
);

CREATE TABLE IF NOT EXISTS albums (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,                 -- event name
  event_date DATE NOT NULL,
  photographer_id INT NOT NULL,
  FOREIGN KEY (photographer_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  album_id INT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  caption VARCHAR(255) DEFAULT '',
  uploaded_by INT NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS tags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  photo_id INT NOT NULL,
  student_id INT NOT NULL,
  removal_requested ENUM('yes','no') NOT NULL DEFAULT 'no',
  UNIQUE KEY one_tag_per_student (photo_id, student_id),
  FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Demo accounts (sample data). Re-importing this file resets their passwords, so they always work.
--   photographer@lcc.edu / photo123      student@lcc.edu / student123
INSERT INTO users (name, email, password, role) VALUES
  ('Pat Photographer', 'photographer@lcc.edu', '$6$litratoPhoto1$s86Y/AKm9mG.etlp0hPW8HWExU5FCXczWSq6.nrnzvDQJbncWjsGG7n06.VJOLdqgA/Ys22X/N4spT.vZyp/41', 'photographer'),
  ('Sam Student',      'student@lcc.edu',      '$6$litratoStud01$5v28vadDap1bWjd/q11v9/i/FD4tcUp4wtc2t2A0IUrRpJ3XmE3ZT8AB7cMl9AlbH8TsbZDN862EzBqO8sdYp.', 'student')
ON DUPLICATE KEY UPDATE name = VALUES(name), password = VALUES(password), role = VALUES(role);
