CREATE DATABASE IF NOT EXISTS brieflock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE brieflock;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('lecturer','student') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lecturer_id INT NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  title VARCHAR(150) NOT NULL,
  FOREIGN KEY (lecturer_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  due_date DATE NOT NULL,
  FOREIGN KEY (course_id) REFERENCES courses(id)
) ENGINE=InnoDB;

CREATE TABLE brief_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  version_no INT NOT NULL,
  instructions TEXT NOT NULL,
  change_summary VARCHAR(500) NOT NULL,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (assignment_id, version_no),
  FOREIGN KEY (assignment_id) REFERENCES assignments(id)
) ENGINE=InnoDB;

CREATE TABLE acknowledgements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  version_id INT NOT NULL,
  acknowledged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (student_id, version_id),
  FOREIGN KEY (student_id) REFERENCES users(id),
  FOREIGN KEY (version_id) REFERENCES brief_versions(id)
) ENGINE=InnoDB;

-- Demo accounts (for local testing only)
INSERT INTO users (id, name, email, password_hash, role) VALUES
(1, 'Demo Lecturer', 'lecturer@example.com', '$2y$10$o0VZJ1uFZLHTYkq7gUvkM..94wUf238Ko7YP2PBRNSNveANu4Xvla', 'lecturer'),
(2, 'Demo Student', 'student@example.com', '$2y$10$GroYwWQt9xXYeuElFrA2heOIqXYym2w8bswv9OTL9xtTw5aAjxU1y', 'student'),
(3, 'Second Student', 'student2@example.com', '$2y$10$GroYwWQt9xXYeuElFrA2heOIqXYym2w8bswv9OTL9xtTw5aAjxU1y', 'student');

INSERT INTO courses (id, lecturer_id, code, title) VALUES (1, 1, 'CSE101', 'Web Programming');
INSERT INTO assignments (id, course_id, title, due_date) VALUES (1, 1, 'Personal Portfolio Website', '2027-01-31');
INSERT INTO brief_versions (assignment_id, version_no, instructions, change_summary) VALUES
(1, 1, 'Build a three-page portfolio website using HTML and CSS.\nSubmit a zip file.', 'First publication');
