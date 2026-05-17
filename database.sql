-- ══════════════════════════════════════════════
-- FinanceAI — MySQL Database Schema
-- ══════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS financeai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE financeai;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(80)  NOT NULL UNIQUE,
    email      VARCHAR(180) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,          -- bcrypt hash
    currency   VARCHAR(10)  NOT NULL DEFAULT 'INR',
    theme      VARCHAR(10)  NOT NULL DEFAULT 'dark',
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    type       ENUM('income','expense') NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount     DECIMAL(12,2) NOT NULL,
    category   VARCHAR(80)  NOT NULL,
    tx_date    DATE         NOT NULL,
    note       TEXT,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, tx_date),
    INDEX idx_user_type (user_id, type)
);

-- Budget settings per user
CREATE TABLE IF NOT EXISTS budgets (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT          NOT NULL UNIQUE,
    total             DECIMAL(12,2) NOT NULL DEFAULT 50000,
    savings_target    DECIMAL(12,2) NOT NULL DEFAULT 10000,
    food              DECIMAL(12,2) NOT NULL DEFAULT 8000,
    transport         DECIMAL(12,2) NOT NULL DEFAULT 3000,
    shopping          DECIMAL(12,2) NOT NULL DEFAULT 5000,
    entertainment     DECIMAL(12,2) NOT NULL DEFAULT 2000,
    updated_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Goals / Savings goals
CREATE TABLE IF NOT EXISTS goals (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    name        VARCHAR(180) NOT NULL,
    target      DECIMAL(12,2) NOT NULL,
    saved       DECIMAL(12,2) NOT NULL DEFAULT 0,
    deadline    DATE,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
