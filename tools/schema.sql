-- MCQ App schema
-- Run this once on your MySQL/MariaDB database before importing the CSV.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS attempt_answers;
DROP TABLE IF EXISTS attempts;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(120)  NOT NULL,
    email           VARCHAR(190)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255)  NOT NULL,
    dob             DATE          NOT NULL,
    is_admin        TINYINT(1)    NOT NULL DEFAULT 0,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at   DATETIME      NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE questions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    speciality      VARCHAR(80)   NOT NULL,
    subject         VARCHAR(8)    NULL,
    paper_no        TINYINT       NOT NULL,
    question        TEXT          NOT NULL,
    opt_1           TEXT          NULL,
    opt_2           TEXT          NULL,
    opt_3           TEXT          NULL,
    opt_4           TEXT          NULL,
    opt_5           TEXT          NULL,
    answer          ENUM('A','B','C','D','E') NOT NULL,
    source_code     VARCHAR(40)   NULL,
    KEY idx_spec_paper (speciality, paper_no),
    KEY idx_spec_subject_paper (speciality, subject, paper_no),
    KEY idx_subject (subject)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempts (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT           NOT NULL,
    mode                VARCHAR(20)   NOT NULL,            -- 'random' | 'filtered' (legacy values may exist)
    speciality          VARCHAR(80)   NULL,
    subject             VARCHAR(8)    NULL,
    paper_no            TINYINT       NULL,
    total_questions     INT           NOT NULL,
    correct_count       INT           NOT NULL DEFAULT 0,
    wrong_count         INT           NOT NULL DEFAULT 0,
    unattempted_count   INT           NOT NULL DEFAULT 0,
    status              ENUM('in_progress','completed','abandoned') NOT NULL DEFAULT 'in_progress',
    started_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at        DATETIME      NULL,
    duration_seconds    INT           NULL,
    KEY idx_user (user_id, started_at),
    CONSTRAINT fk_attempt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempt_answers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id      INT           NOT NULL,
    question_id     INT           NOT NULL,
    position        INT           NOT NULL,
    selected        ENUM('A','B','C','D','E') NULL,
    is_correct      TINYINT(1)    NOT NULL DEFAULT 0,
    skipped         TINYINT(1)    NOT NULL DEFAULT 0,    -- 0 = not skipped, 1 = skipped in pass 1 (will be re-asked), 2 = skipped in pass 2 (final, counts as unattempted)
    KEY idx_attempt (attempt_id, position),
    CONSTRAINT fk_aa_attempt FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_aa_question FOREIGN KEY (question_id) REFERENCES questions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
