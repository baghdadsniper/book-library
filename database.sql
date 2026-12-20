-- ============================================================
--  Book Library Management System
--  Student: Anas Ahmed Hassan  |  ID: 2505024
--  Database: book_library  |  Engine: InnoDB  |  Charset: utf8mb4
--
--  Import this file once before opening the application:
--      mysql -u root -p < database.sql
--  (or import it in phpMyAdmin)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `book_library`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `book_library`;

-- ------------------------------------------------------------
--  Remove old tables (notes first because of the foreign key)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `notes`;
DROP TABLE IF EXISTS `books`;

-- ------------------------------------------------------------
--  Table: books
--  One row per book in the library.
-- ------------------------------------------------------------
CREATE TABLE `books` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title`        VARCHAR(255) NOT NULL,
    `author`       VARCHAR(255) NOT NULL,
    `total_pages`  INT UNSIGNED NOT NULL,
    `current_page` INT UNSIGNED NOT NULL DEFAULT 0,
    `start_date`   DATE DEFAULT NULL,
    `status`       ENUM('not_started', 'reading', 'completed', 'on_hold')
                   NOT NULL DEFAULT 'not_started',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                   ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_books_status` (`status`),
    INDEX `idx_books_updated_at` (`updated_at`),
    INDEX `idx_books_title` (`title`),
    CONSTRAINT `chk_books_total_pages` CHECK (`total_pages` > 0),
    CONSTRAINT `chk_books_current_page` CHECK (`current_page` <= `total_pages`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Table: notes
--  Many notes belong to one book. Deleting a book deletes its
--  notes automatically (ON DELETE CASCADE).
-- ------------------------------------------------------------
CREATE TABLE `notes` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `book_id`    INT UNSIGNED NOT NULL,
    `note_text`  TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_notes_book_id` (`book_id`),
    INDEX `idx_notes_created_at` (`created_at`),
    CONSTRAINT `fk_notes_book`
        FOREIGN KEY (`book_id`) REFERENCES `books` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  Sample data (8 books, 8 notes)
-- ------------------------------------------------------------
INSERT INTO `books`
    (`id`, `title`, `author`, `total_pages`, `current_page`, `start_date`, `status`, `created_at`, `updated_at`)
VALUES
    (1, 'Deep Work', 'Cal Newport', 296, 154, '2026-10-28', 'reading',
        NOW() - INTERVAL 45 DAY, NOW() - INTERVAL 2 HOUR),
    (2, 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 498, 312, '2026-10-15', 'reading',
        NOW() - INTERVAL 60 DAY, NOW() - INTERVAL 1 DAY),
    (3, 'The Midnight Library', 'Matt Haig', 304, 0, NULL, 'not_started',
        NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 2 DAY),
    (4, 'Clean Code', 'Robert C. Martin', 464, 96, '2026-09-20', 'on_hold',
        NOW() - INTERVAL 70 DAY, NOW() - INTERVAL 3 DAY),
    (5, 'The Pragmatic Programmer', 'Andrew Hunt & David Thomas', 352, 42, '2026-11-02', 'reading',
        NOW() - INTERVAL 35 DAY, NOW() - INTERVAL 5 DAY),
    (6, 'Atomic Habits', 'James Clear', 320, 320, '2026-09-01', 'completed',
        NOW() - INTERVAL 80 DAY, NOW() - INTERVAL 8 DAY),
    (7, 'The Alchemist', 'Paulo Coelho', 208, 208, '2026-10-05', 'completed',
        NOW() - INTERVAL 50 DAY, NOW() - INTERVAL 12 DAY),
    (8, 'The Old Man and the Sea', 'Ernest Hemingway', 127, 0, NULL, 'not_started',
        NOW() - INTERVAL 25 DAY, NOW() - INTERVAL 20 DAY);

INSERT INTO `notes` (`book_id`, `note_text`, `created_at`)
VALUES
    (1, 'Deep work is the ability to focus without distraction on a demanding task. It is becoming rarer and therefore more valuable; treat it as a skill to train, not a mood to wait for.',
        NOW() - INTERVAL 6 HOUR),
    (1, 'Practical rule: protect one long, uninterrupted block every morning, then batch email and messages into a single afternoon window.',
        NOW() - INTERVAL 2 DAY),
    (2, 'The Cognitive Revolution gave Homo sapiens the ability to speak about things that do not exist. Shared fictions - money, nations, laws - are what let strangers cooperate at scale.',
        NOW() - INTERVAL 1 DAY),
    (2, 'The Agricultural Revolution increased the sum of food available, but it did not necessarily make individual lives better. Progress is easier to measure for societies than for people.',
        NOW() - INTERVAL 16 DAY),
    (4, 'A function should do one thing, do it well, and do it only. If a comment is needed to explain a block, extract that block into a well-named function.',
        NOW() - INTERVAL 4 DAY),
    (5, 'Tip 14: good design is easier to change than bad design. Keep code DRY, aim for orthogonality between modules, and leave no broken windows.',
        NOW() - INTERVAL 5 DAY),
    (6, 'You do not rise to the level of your goals; you fall to the level of your systems. Make each habit obvious, attractive, easy, and satisfying.',
        NOW() - INTERVAL 9 DAY),
    (7, 'When you want something, all the universe conspires in helping you to achieve it. The treasure was at home all along - the journey was the point.',
        NOW() - INTERVAL 14 DAY);

-- Keep future inserts after the sample rows.
ALTER TABLE `books` AUTO_INCREMENT = 9;
