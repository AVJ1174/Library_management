-- ============================================================
-- setup.sql
-- Run this ONCE to create the database, tables, views,
-- stored procedures, and seed data.
-- Usage: mysql -u root -p < setup.sql
-- ============================================================

-- CREATE DATABASE IF NOT EXISTS library_db
  --  DEFAULT CHARACTER SET utf8mb4
  -- DEFAULT COLLATE utf8mb4_unicode_ci;

-- USE library_db;

-- ── TABLES ──────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS users (
    user_id   INT            NOT NULL AUTO_INCREMENT,
    username  VARCHAR(50)    NOT NULL,
    password  VARCHAR(255)   NOT NULL,
    role      ENUM('LIBRARIAN') NOT NULL DEFAULT 'LIBRARIAN',
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
    student_id  CHAR(9)      NOT NULL,
    name        VARCHAR(100) NOT NULL,
    department  VARCHAR(100),
    email       VARCHAR(100),
    phone       VARCHAR(20),
    PRIMARY KEY (student_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS books (
    book_id          INT            NOT NULL AUTO_INCREMENT,
    title            VARCHAR(200)   NOT NULL,
    author           VARCHAR(150)   NOT NULL,
    publisher        VARCHAR(150),
    year_published   YEAR,
    isbn             VARCHAR(20),
    total_copies     INT            NOT NULL DEFAULT 1,
    available_copies INT            NOT NULL DEFAULT 1,
    PRIMARY KEY (book_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
    transaction_id  INT  NOT NULL AUTO_INCREMENT,
    student_id      CHAR(9)  NOT NULL,
    book_id         INT      NOT NULL,
    issue_date      DATE     NOT NULL,
    return_date     DATE     DEFAULT NULL,
    status          ENUM('ISSUED','RETURNED') NOT NULL DEFAULT 'ISSUED',
    PRIMARY KEY (transaction_id),
    KEY fk_txn_student (student_id),
    KEY fk_txn_book    (book_id),
    CONSTRAINT fk_txn_student FOREIGN KEY (student_id) REFERENCES students(student_id),
    CONSTRAINT fk_txn_book    FOREIGN KEY (book_id)    REFERENCES books(book_id)
) ENGINE=InnoDB;

-- ── VIEWS ───────────────────────────────────────────────────

CREATE OR REPLACE VIEW issued_books AS
    SELECT t.transaction_id,
           s.student_id, s.name AS student_name, s.department,
           b.book_id, b.title, b.author,
           t.issue_date
    FROM transactions t
    JOIN students s ON t.student_id = s.student_id
    JOIN books    b ON t.book_id    = b.book_id
    WHERE t.status = 'ISSUED';

CREATE OR REPLACE VIEW available_books AS
    SELECT book_id, title, author, publisher,
           year_published, isbn, total_copies, available_copies
    FROM books
    WHERE available_copies > 0;

CREATE OR REPLACE VIEW student_books AS
    SELECT t.transaction_id,
           t.student_id, s.name AS student_name,
           t.book_id, b.title, b.author,
           t.issue_date, t.return_date, t.status
    FROM transactions t
    JOIN students s ON t.student_id = s.student_id
    JOIN books    b ON t.book_id    = b.book_id;

-- ── STORED PROCEDURES ───────────────────────────────────────

DROP PROCEDURE IF EXISTS issue_book;
DELIMITER //
CREATE PROCEDURE issue_book(IN p_student_id CHAR(9), IN p_book_id INT)
BEGIN
    DECLARE v_avail INT DEFAULT 0;

    -- Check available copies
    SELECT available_copies INTO v_avail
    FROM books WHERE book_id = p_book_id FOR UPDATE;

    IF v_avail < 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No available copies of this book.';
    ELSE
        -- Insert transaction
        INSERT INTO transactions (student_id, book_id, issue_date, status)
        VALUES (p_student_id, p_book_id, CURDATE(), 'ISSUED');

        -- Decrement available copies
        UPDATE books
        SET available_copies = available_copies - 1
        WHERE book_id = p_book_id;
    END IF;
END //
DELIMITER ;

DROP PROCEDURE IF EXISTS return_book;
DELIMITER //
CREATE PROCEDURE return_book(IN p_transaction_id INT)
BEGIN
    DECLARE v_book_id INT;
    DECLARE v_status  VARCHAR(10);

    -- Get current status and book ID
    SELECT book_id, status INTO v_book_id, v_status
    FROM transactions WHERE transaction_id = p_transaction_id FOR UPDATE;

    IF v_status = 'RETURNED' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'This book has already been returned.';
    ELSE
        -- Mark transaction as returned
        UPDATE transactions
        SET status = 'RETURNED', return_date = CURDATE()
        WHERE transaction_id = p_transaction_id;

        -- Increment available copies
        UPDATE books
        SET available_copies = available_copies + 1
        WHERE book_id = v_book_id;
    END IF;
END //
DELIMITER ;

DROP PROCEDURE IF EXISTS get_student_books;
DELIMITER //
CREATE PROCEDURE get_student_books(IN p_student_id CHAR(9))
BEGIN
    SELECT t.transaction_id,
           t.book_id,
           b.title,
           b.author,
           t.issue_date,
           t.return_date,
           t.status
    FROM transactions t
    JOIN books b ON t.book_id = b.book_id
    WHERE t.student_id = p_student_id
    ORDER BY t.transaction_id DESC;
END //
DELIMITER ;

-- ── SEED DATA ───────────────────────────────────────────────

-- Default librarian: admin / admin123
-- Replace 'admin123' with your preferred password (plain text for now)
INSERT IGNORE INTO users (username, password, role)
VALUES ('admin', 'admin123', 'LIBRARIAN');

-- Sample students
INSERT IGNORE INTO students (student_id, name, department, email, phone) VALUES
('230101001', 'Arjun Sharma',   'Computer Science', 'arjun.s@college.edu',   '9876543210'),
('230101002', 'Priya Nair',     'Electronics',       'priya.n@college.edu',   '9876543211'),
('230101003', 'Rahul Verma',    'Mechanical',        'rahul.v@college.edu',   '9876543212'),
('230101004', 'Sneha Pillai',   'Civil',             'sneha.p@college.edu',   '9876543213'),
('230101005', 'Amit Kulkarni',  'Information Tech',  'amit.k@college.edu',    '9876543214');

-- Sample books
INSERT IGNORE INTO books (title, author, publisher, year_published, isbn, total_copies, available_copies) VALUES
('Introduction to Algorithms',         'Cormen, Leiserson, Rivest', 'MIT Press',       2009, '9780262033848', 5, 5),
('Clean Code',                         'Robert C. Martin',          'Prentice Hall',   2008, '9780132350884', 3, 3),
('Database System Concepts',           'Silberschatz, Galvin',      'McGraw Hill',     2019, '9780078022159', 4, 4),
('The Pragmatic Programmer',           'Hunt, Thomas',              'Addison-Wesley',  2019, '9780135957059', 2, 2),
('Computer Networks',                  'Andrew Tanenbaum',          'Pearson',         2010, '9780132126953', 3, 3),
('Operating System Concepts',          'Silberschatz, Baer Galvin', 'Wiley',           2018, '9781119320913', 4, 4),
('Design Patterns',                    'Gang of Four',              'Addison-Wesley',  1994, '9780201633610', 2, 2),
('Artificial Intelligence: A Modern Approach', 'Russell, Norvig',  'Pearson',         2020, '9780134610993', 3, 3);

-- ── Done ────────────────────────────────────────────────────
SELECT 'Setup complete. Login with username: admin | password: admin123' AS Message;
