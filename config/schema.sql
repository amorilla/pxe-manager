-- ─── Base de datos PXE Manager ───────────────────────────────────────────────
CREATE DATABASE IF NOT EXISTS pxe_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pxe_manager;

-- ─── Usuaris ──────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(64) NOT NULL UNIQUE,  -- NIF en majúscules
    email       VARCHAR(128),
    is_admin    TINYINT(1) DEFAULT 0,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login  DATETIME
);

-- ─── Sistemes PXE ─────────────────────────────────────────────────────────────
-- boot_type: 'squashfs' (fitxers squashfs+vmlinuz+initrd) o 'nfs' (carpeta completa)
CREATE TABLE IF NOT EXISTS pxe_systems (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(64) NOT NULL UNIQUE,
    label       VARCHAR(128) NOT NULL,
    distro      VARCHAR(32) NOT NULL,
    boot_type   ENUM('squashfs','nfs') NOT NULL DEFAULT 'squashfs',
    kernel_ver  VARCHAR(64),
    boot_params TEXT,
    created_by  INT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ─── Log d'activitat ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activity_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    username    VARCHAR(64),
    action      VARCHAR(64) NOT NULL,
    details     TEXT,
    ip          VARCHAR(45),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ─── Primer admin (NIF en majúscules) ─────────────────────────────────────────
-- UPDATE users SET is_admin = 1 WHERE username = 'TU_NIF';
