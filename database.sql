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
  cover_image VARCHAR(255) NOT NULL DEFAULT 'assets/courses/web-programming.jpg',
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

INSERT INTO courses (id, lecturer_id, code, title, cover_image) VALUES
(1, 1, 'CSE101', 'Web Programming', 'assets/courses/web-programming.jpg'),
(2, 1, 'DES120', 'Visual Interface Design', 'assets/courses/interface-design.jpg'),
(3, 1, 'DSA210', 'Data Storytelling', 'assets/courses/data-storytelling.jpg');

INSERT INTO assignments (id, course_id, title, due_date) VALUES (1, 1, 'Personal Portfolio Website', '2027-01-31');
INSERT INTO assignments (id, course_id, title, due_date) VALUES
(2, 1, 'Responsive Campus Landing Page', '2027-02-14'),
(3, 2, 'Mobile App Prototype', '2027-01-18'),
(4, 2, 'Accessibility Audit and Refresh', '2027-02-06'),
(5, 3, 'Student Wellbeing Data Story', '2027-02-20'),
(6, 3, 'Interactive Data Story Dashboard', '2027-03-05');

INSERT INTO brief_versions (assignment_id, version_no, instructions, change_summary) VALUES
(1, 1, 'Build a three-page portfolio website using HTML and CSS.\nSubmit a zip file.', 'First publication');

INSERT INTO brief_versions (assignment_id, version_no, instructions, change_summary) VALUES
(1, 2, 'Build a responsive three-page portfolio using semantic HTML and CSS. Include an accessible navigation menu, a project gallery, and a short about page. Submit a zip file with a README.', 'Added mobile and accessibility requirements'),
(2, 1, 'Design and build a welcoming landing page for a campus club. Include a clear call to action, an events section, and responsive layouts for mobile and desktop. Submit your source files and a short design note.', 'First publication'),
(3, 1, 'Create a clickable prototype for a student study-planner app. Show the onboarding flow, weekly schedule, and assignment detail screen. Include a short explanation of your design choices.', 'First publication'),
(4, 1, 'Review the supplied interface for accessibility barriers. Document at least five findings, prioritize them by impact, and present an improved screen for the two highest-priority issues.', 'First publication'),
(5, 1, 'Use the provided sample survey to tell one clear story about student wellbeing. Include three visualizations, cite your data source, and explain one limitation in a concise report.', 'First publication'),
(6, 1, 'Build an interactive dashboard that lets a reader explore the student wellbeing survey by year and topic. Keep the visual hierarchy clear and include a plain-language summary of your findings.', 'First publication');

INSERT INTO acknowledgements (student_id, version_id)
SELECT 2, id FROM brief_versions WHERE assignment_id = 1 AND version_no = 1
UNION ALL
SELECT 3, id FROM brief_versions WHERE assignment_id = 1 AND version_no = 2
UNION ALL
SELECT 2, id FROM brief_versions WHERE assignment_id = 2 AND version_no = 1
UNION ALL
SELECT 3, id FROM brief_versions WHERE assignment_id = 3 AND version_no = 1
UNION ALL
SELECT 2, id FROM brief_versions WHERE assignment_id = 5 AND version_no = 1;
