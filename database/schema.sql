-- HealthAI MySQL şeması (raporun 6. bölümündeki users ve conversations tabloları,
-- kaynak gösterimi ve yanıt süresi ölçümü için genişletilmiştir).

CREATE DATABASE IF NOT EXISTS healthai
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE healthai;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  question TEXT NOT NULL,
  answer TEXT NOT NULL,
  sources JSON NULL COMMENT '[{"title":"...","url":"..."}]',
  mode VARCHAR(20) NOT NULL DEFAULT 'local' COMMENT 'local | api',
  response_time_ms INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_conversations_user_created (user_id, created_at),
  CONSTRAINT fk_conversations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akademik değerlendirme puanları (raporun 11. bölümü: 1–5 puan)
CREATE TABLE IF NOT EXISTS evaluations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category VARCHAR(60) NOT NULL DEFAULT 'Genel',
  question TEXT NOT NULL,
  answer TEXT NOT NULL,
  accuracy TINYINT UNSIGNED NOT NULL DEFAULT 0,
  relevance TINYINT UNSIGNED NOT NULL DEFAULT 0,
  clarity TINYINT UNSIGNED NOT NULL DEFAULT 0,
  source_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
  response_time_ms INT UNSIGNED NOT NULL DEFAULT 0,
  comment TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_evaluations_user_created (user_id, created_at),
  CONSTRAINT fk_evaluations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
