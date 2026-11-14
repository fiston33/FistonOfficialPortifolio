<?php
/** Database tables for MySQL and SQLite. Used by install.php (MySQL copy also in database.sql). */
function schema_sql(string $driver): array {
    $pk   = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $fk   = $driver === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
    $tail = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    return [
"CREATE TABLE IF NOT EXISTS users (
  id $pk,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(40) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'client',
  created_at DATETIME NOT NULL,
  last_seen DATETIME NULL
)$tail",
"CREATE TABLE IF NOT EXISTS posts (
  id $pk,
  type VARCHAR(10) NOT NULL,
  kind VARCHAR(10) NULL,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(60) NULL,
  body TEXT NULL,
  video_path VARCHAR(255) NULL,
  video_url VARCHAR(500) NULL,
  created_at DATETIME NOT NULL
)$tail",
"CREATE TABLE IF NOT EXISTS reactions (
  id $pk,
  post_id $fk NOT NULL,
  user_id $fk NOT NULL,
  emoji VARCHAR(16) NOT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE (post_id, user_id),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)$tail",
"CREATE TABLE IF NOT EXISTS comments (
  id $pk,
  post_id $fk NOT NULL,
  user_id $fk NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)$tail",
"CREATE TABLE IF NOT EXISTS messages (
  id $pk,
  client_id $fk NOT NULL,
  sender_id $fk NOT NULL,
  body TEXT NOT NULL,
  reaction VARCHAR(16) NULL,
  created_at DATETIME NOT NULL,
  read_at DATETIME NULL,
  FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
)$tail",
"CREATE INDEX idx_msg_client ON messages (client_id, id)",
"CREATE INDEX idx_comments_post ON comments (post_id, id)",
"CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(60) PRIMARY KEY,
  v TEXT NULL
)$tail",
    ];
}
