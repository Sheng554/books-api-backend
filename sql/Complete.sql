-- 1. 强制锁定 Aiven 官方指定数据库
USE defaultdb;

-- ==========================================
-- 第一阶段：打地基 (生出 users 和 books 表)
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(100) NOT NULL,
    year INT NOT NULL,
    genre VARCHAR(50) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ==========================================
-- 第二阶段：灌入你发给我的初始 Demo 数据
-- ==========================================

INSERT INTO users (name, email, password_hash, role) VALUES
 ('Demo Admin', 'admin@books.test', '$2y$10$7QVu21iYzcGZVRMIDUOVZObXsPh/MKyqNr7Zj3pM0N9XbuejQW8sC', 'admin'),
 ('Demo Member', 'member@books.test', '$2y$10$7QVu21iYzcGZVRMIDUOVZObXsPh/MKyqNr7Zj3pM0N9XbuejQW8sC', 'member');

-- 先顺手插3本书，否则你底下的 UPDATE 语句找不到 id=1,2,3 的书会报错
INSERT INTO books (title, author, year, genre) VALUES
 ('To Kill a Mockingbird', 'Harper Lee', 1960, 'Fiction'),
 ('1984', 'George Orwell', 1949, 'Dystopian'),
 ('The Great Gatsby', 'F. Scott Fitzgerald', 1925, 'Classic');


-- ==========================================
-- 第三阶段：执行你发给我的二期表结构改造
-- ==========================================

ALTER TABLE books 
  ADD COLUMN created_by INT NULL AFTER genre,
  ADD CONSTRAINT fk_books_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;

UPDATE books SET created_by = 1 WHERE id IN (1, 3);
UPDATE books SET created_by = 2 WHERE id = 2;


-- ==========================================
-- 第四阶段：执行你发给我的日志表创建
-- ==========================================

CREATE TABLE IF NOT EXISTS audit_log (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 actor_id INT NULL,
 action VARCHAR(50) NOT NULL,
 target VARCHAR(80) NULL,
 ip_address VARCHAR(45) NULL,
 detail VARCHAR(500) NULL,
 INDEX idx_action (action),
 INDEX idx_actor (actor_id)
) ENGINE=InnoDB;