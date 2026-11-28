CREATE DATABASE IF NOT EXISTS litratolumina CHARACTER SET utf8mb4;
USE litratolumina;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,              -- password_hash()
  role ENUM('photographer','student') NOT NULL
);

CREATE TABLE albums (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,                 -- event name
  event_date DATE NOT NULL,
  photographer_id INT NOT NULL,
  FOREIGN KEY (photographer_id) REFERENCES users(id)
);

CREATE TABLE photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  album_id INT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  caption VARCHAR(255) DEFAULT '',
  uploaded_by INT NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

CREATE TABLE tags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  photo_id INT NOT NULL,
  student_id INT NOT NULL,
  removal_requested ENUM('yes','no') NOT NULL DEFAULT 'no',
  UNIQUE KEY one_tag_per_student (photo_id, student_id),
  FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);
