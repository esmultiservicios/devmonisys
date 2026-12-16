CREATE TABLE account_totp (
    usuarios_id INT UNSIGNED NOT NULL PRIMARY KEY,
    secret_box VARCHAR(64) CHARACTER SET ascii NULL,
    last_step BIGINT UNSIGNED NOT NULL DEFAULT 0,
    backup_hashes JSON NULL,
    failures TINYINT UNSIGNED NOT NULL DEFAULT 0,
    window_start BIGINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_totp_account FOREIGN KEY (usuarios_id) REFERENCES usuarios(usuarios_id) ON DELETE CASCADE
) ENGINE=InnoDB;
