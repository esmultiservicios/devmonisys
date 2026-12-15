CREATE TABLE password_recovery_limits (
    bucket BINARY(32) NOT NULL PRIMARY KEY,
    period BIGINT UNSIGNED NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL,
    KEY ix_recovery_period (period)
) ENGINE=InnoDB;

CREATE TABLE password_recovery_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE password_recovery_tokens (
    token_hash BINARY(32) NOT NULL PRIMARY KEY,
    usuarios_id INT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    KEY ix_recovery_usuario (usuarios_id),
    KEY ix_recovery_expires (expires_at),
    CONSTRAINT fk_recovery_usuario FOREIGN KEY (usuarios_id) REFERENCES usuarios (usuarios_id) ON DELETE CASCADE
) ENGINE=InnoDB;
