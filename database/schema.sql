CREATE DATABASE IF NOT EXISTS takror CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE takror;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS throttle;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS media;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS exercise_items;
DROP TABLE IF EXISTS exercises;
DROP TABLE IF EXISTS words;
DROP TABLE IF EXISTS decks;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
    id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(20) NOT NULL,
    name VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_id TINYINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    daily_goal SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role_id),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_users_goal CHECK (daily_goal BETWEEN 5 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE decks (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    language CHAR(2) NOT NULL,
    level ENUM('A1','A2','B1','B2','C1','C2') NOT NULL DEFAULT 'A1',
    description TEXT NULL,
    visibility ENUM('public','private') NOT NULL DEFAULT 'private',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_decks_owner_title (owner_id, title),
    KEY idx_decks_language (language),
    KEY idx_decks_visibility (visibility),
    CONSTRAINT fk_decks_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE words (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    deck_id INT UNSIGNED NOT NULL,
    term VARCHAR(120) NOT NULL,
    translation VARCHAR(200) NOT NULL,
    transcription VARCHAR(120) NULL,
    part_of_speech ENUM('noun','verb','adjective','adverb','phrase','other') NOT NULL DEFAULT 'noun',
    example VARCHAR(500) NULL,
    example_translation VARCHAR(500) NULL,
    created_by INT UNSIGNED NOT NULL,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_words_deck_term (deck_id, term),
    KEY idx_words_term (term),
    KEY idx_words_translation (translation),
    KEY idx_words_archived (archived_at),
    CONSTRAINT fk_words_deck FOREIGN KEY (deck_id) REFERENCES decks (id) ON DELETE RESTRICT,
    CONSTRAINT fk_words_author FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exercises (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    deck_id INT UNSIGNED NULL,
    mode ENUM('cards','typing') NOT NULL DEFAULT 'cards',
    status ENUM('active','finished','abandoned') NOT NULL DEFAULT 'active',
    total_items TINYINT UNSIGNED NOT NULL,
    answered_items TINYINT UNSIGNED NOT NULL DEFAULT 0,
    correct_items TINYINT UNSIGNED NOT NULL DEFAULT 0,
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_exercises_user_status (user_id, status),
    CONSTRAINT fk_exercises_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_exercises_deck FOREIGN KEY (deck_id) REFERENCES decks (id) ON DELETE SET NULL,
    CONSTRAINT chk_exercises_counts CHECK (answered_items <= total_items AND correct_items <= answered_items)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exercise_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    exercise_id INT UNSIGNED NOT NULL,
    word_id INT UNSIGNED NOT NULL,
    position TINYINT UNSIGNED NOT NULL,
    given_answer VARCHAR(200) NULL,
    quality TINYINT UNSIGNED NULL,
    is_correct TINYINT(1) NULL,
    next_due DATE NULL,
    answered_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_items_exercise_word (exercise_id, word_id),
    UNIQUE KEY uq_items_exercise_position (exercise_id, position),
    KEY idx_items_word (word_id),
    CONSTRAINT fk_items_exercise FOREIGN KEY (exercise_id) REFERENCES exercises (id) ON DELETE CASCADE,
    CONSTRAINT fk_items_word FOREIGN KEY (word_id) REFERENCES words (id) ON DELETE RESTRICT,
    CONSTRAINT chk_items_quality CHECK (quality IS NULL OR quality BETWEEN 0 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    word_id INT UNSIGNED NOT NULL,
    repetitions SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    interval_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    ease_factor DECIMAL(3,2) NOT NULL DEFAULT 2.50,
    lapses SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    total_reviews SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    last_quality TINYINT UNSIGNED NULL,
    stage ENUM('learning','reviewing','mastered') NOT NULL DEFAULT 'learning',
    due_date DATE NOT NULL,
    last_reviewed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_user_word (user_id, word_id),
    KEY idx_reviews_due (user_id, due_date),
    KEY idx_reviews_word (word_id),
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_word FOREIGN KEY (word_id) REFERENCES words (id) ON DELETE RESTRICT,
    CONSTRAINT chk_reviews_ease CHECK (ease_factor BETWEEN 1.30 AND 5.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE media (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    deck_id INT UNSIGNED NOT NULL,
    owner_id INT UNSIGNED NOT NULL,
    kind ENUM('image','pdf','video') NOT NULL,
    title VARCHAR(150) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(40) NOT NULL,
    mime VARCHAR(100) NOT NULL,
    size INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_media_stored (stored_name),
    KEY idx_media_deck (deck_id),
    KEY idx_media_title (title),
    CONSTRAINT fk_media_deck FOREIGN KEY (deck_id) REFERENCES decks (id) ON DELETE RESTRICT,
    CONSTRAINT fk_media_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    ip VARCHAR(45) NOT NULL,
    mail_status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
    mail_error VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_created (created_at),
    CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE throttle (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    throttle_key VARCHAR(190) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_throttle_key (throttle_key, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
