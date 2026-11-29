CREATE DATABASE IF NOT EXISTS golos_yakutsk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE golos_yakutsk;

CREATE TABLE districts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE polls (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE poll_options (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  poll_id INT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  CONSTRAINT fk_options_poll FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE votes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  poll_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  phone VARCHAR(20) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_vote_phone_poll (poll_id, phone),
  CONSTRAINT fk_votes_poll FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE,
  CONSTRAINT fk_votes_option FOREIGN KEY (option_id) REFERENCES poll_options(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE initiatives (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  district_id INT UNSIGNED NOT NULL,
  phone VARCHAR(20) NOT NULL,
  title VARCHAR(140) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('pending','published','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_initiative_district FOREIGN KEY (district_id) REFERENCES districts(id)
) ENGINE=InnoDB;

INSERT INTO districts (name) VALUES
('Автодорожный округ'),('Губинский округ'),('Октябрьский округ'),
('Промышленный округ'),('Сайсарский округ'),('Строительный округ'),
('Центральный округ'),('Пригород');

INSERT INTO polls (title) VALUES
('Какой объект благоустройства важнее всего для вашего района?');

INSERT INTO poll_options (poll_id,title) VALUES
(1,'Детская и спортивная площадка'),
(1,'Освещение улиц и дворов'),
(1,'Ремонт тротуаров и дорог'),
(1,'Озеленение и общественные пространства'),
(1,'Места отдыха и скверы');
