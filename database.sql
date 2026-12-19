-- RustPanel - Esquema MySQL/MariaDB (importable por phpMyAdmin)
-- Equivalente a la migración app/Database/Migrations/2026-12-16-000001_CreateCoreTables.php

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(128) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  note VARCHAR(255) NOT NULL DEFAULT '',
  status TINYINT NOT NULL DEFAULT 1,
  is_admin TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(45) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS address_books (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  guid CHAR(32) NOT NULL UNIQUE,
  name VARCHAR(64) NOT NULL DEFAULT 'My address book',
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_ab_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS peers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  ab_guid CHAR(32) NOT NULL,
  peer_id VARCHAR(64) NOT NULL,
  hash VARCHAR(255) NOT NULL DEFAULT '',
  username VARCHAR(128) NOT NULL DEFAULT '',
  hostname VARCHAR(190) NOT NULL DEFAULT '',
  platform VARCHAR(64) NOT NULL DEFAULT '',
  alias VARCHAR(190) NOT NULL DEFAULT '',
  tags TEXT NULL,
  note TEXT NULL,
  login_name VARCHAR(128) NOT NULL DEFAULT '',
  device_group_name VARCHAR(128) NOT NULL DEFAULT '',
  force_always_relay TINYINT NOT NULL DEFAULT 0,
  rdp_port VARCHAR(16) NOT NULL DEFAULT '',
  rdp_username VARCHAR(128) NOT NULL DEFAULT '',
  raw LONGTEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_peer_user (user_id, peer_id),
  KEY idx_peer_guid (ab_guid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tags (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(64) NOT NULL,
  color BIGINT UNSIGNED NOT NULL DEFAULT 4280391411,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_tag_user (user_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS devices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rustdesk_id VARCHAR(64) NOT NULL DEFAULT '',
  uuid VARCHAR(128) NOT NULL,
  user_id INT UNSIGNED NULL,
  alias VARCHAR(190) NOT NULL DEFAULT '',
  client_name VARCHAR(190) NOT NULL DEFAULT '',
  notes TEXT NULL,
  hostname VARCHAR(190) NOT NULL DEFAULT '',
  username VARCHAR(128) NOT NULL DEFAULT '',
  os VARCHAR(190) NOT NULL DEFAULT '',
  cpu VARCHAR(190) NOT NULL DEFAULT '',
  memory BIGINT UNSIGNED NULL,
  version VARCHAR(32) NOT NULL DEFAULT '',
  last_ip VARCHAR(45) NOT NULL DEFAULT '',
  raw LONGTEXT NULL,
  first_seen_at DATETIME NULL,
  last_seen_at DATETIME NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_device_uuid (uuid),
  KEY idx_device_rid (rustdesk_id),
  KEY idx_device_seen (last_seen_at),
  KEY idx_device_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  my_id VARCHAR(64) NOT NULL DEFAULT '',
  uuid VARCHAR(128) NOT NULL DEFAULT '',
  platform VARCHAR(64) NOT NULL DEFAULT '',
  expires_at DATETIME NULL,
  revoked TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NULL, last_used_at DATETIME NULL,
  KEY idx_tok_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  username VARCHAR(64) NOT NULL DEFAULT '',
  success TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NULL,
  KEY idx_att_ip (ip, created_at), KEY idx_att_user (username, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_conns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  rustdesk_id VARCHAR(64) NOT NULL DEFAULT '',
  action VARCHAR(32) NOT NULL DEFAULT '',
  conn_id BIGINT NULL,
  session_id VARCHAR(64) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  uuid VARCHAR(128) NOT NULL DEFAULT '',
  raw LONGTEXT NULL,
  created_at DATETIME NULL,
  KEY idx_ac_time (created_at), KEY idx_ac_rid (rustdesk_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  rustdesk_id VARCHAR(64) NOT NULL DEFAULT '',
  action VARCHAR(64) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  uuid VARCHAR(128) NOT NULL DEFAULT '',
  raw LONGTEXT NULL,
  created_at DATETIME NULL,
  KEY idx_aa_time (created_at), KEY idx_aa_rid (rustdesk_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(64) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS device_credentials (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  label VARCHAR(128) NOT NULL,
  secret_enc TEXT NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  KEY idx_cred_device (device_id),
  KEY idx_cred_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS device_groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NULL, updated_at DATETIME NULL,
  UNIQUE KEY uk_group_owner_name (owner_id, name),
  KEY idx_group_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS device_group_peers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  peer_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY uk_group_peer (group_id, peer_id),
  KEY idx_gp_peer (peer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS device_group_shares (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  rule TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NULL,
  UNIQUE KEY uk_group_share (group_id, user_id),
  KEY idx_gs_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value, updated_at) VALUES
  ('site_name', 'RustPanel', UTC_TIMESTAMP()),
  ('public_url', '', UTC_TIMESTAMP()),
  ('online_threshold_seconds', '240', UTC_TIMESTAMP()),
  ('audit_retention_days', '180', UTC_TIMESTAMP()),
  ('sysinfo_version', '1', UTC_TIMESTAMP()),
  ('theme_default', 'dark', UTC_TIMESTAMP()),
  ('default_language', 'es', UTC_TIMESTAMP());
