CREATE DATABASE IF NOT EXISTS fridge_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fridge_db;

CREATE TABLE IF NOT EXISTS ingredients (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    quantity    VARCHAR(50),
    expiry_date DATE,
    category    VARCHAR(50) DEFAULT '기타',
    added_by    ENUM('image','manual') DEFAULT 'manual',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS recipes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(200) NOT NULL,
    ingredients  JSON,
    description  TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS recipe_videos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id   INT,
    youtube_url VARCHAR(300),
    title       VARCHAR(300),
    thumbnail   VARCHAR(300),
    channel     VARCHAR(200),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS analysis_history (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    image_path      VARCHAR(500),
    detected_items  JSON,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
