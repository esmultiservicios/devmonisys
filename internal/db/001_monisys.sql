-- Esquema base para una base vacía. Seleccionar la base antes de importar.
CREATE TABLE rols (
    rols_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(32) NOT NULL,
    PRIMARY KEY (rols_id),
    UNIQUE KEY uq_rols_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- El registro público usa el ID 2 para admin.
INSERT INTO rols (rols_id, nombre)
VALUES (1, 'superadmin'), (2, 'admin'), (3, 'reseller'), (4, 'user');

CREATE TABLE clientes (
    clientes_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa VARCHAR(255) NOT NULL,
    telefono VARCHAR(64) NOT NULL DEFAULT '',
    rtn VARCHAR(32) NOT NULL,
    image VARCHAR(255) NOT NULL DEFAULT '',
    estado TINYINT UNSIGNED NOT NULL DEFAULT 1,
    date_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usuarios_id INT UNSIGNED NULL,
    PRIMARY KEY (clientes_id),
    UNIQUE KEY uq_clientes_rtn (rtn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
    usuarios_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    clientes_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    email VARCHAR(254) NOT NULL,
    pass VARCHAR(255) NOT NULL,
    rols_id INT UNSIGNED NOT NULL,
    estado TINYINT UNSIGNED NOT NULL DEFAULT 1,
    has_expiration TINYINT UNSIGNED NOT NULL DEFAULT 2,
    expiration_date DATE NULL,
    date_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (usuarios_id),
    UNIQUE KEY uq_usuarios_email (email),
    KEY ix_usuarios_empresa (clientes_id),
    KEY ix_usuarios_rol (rols_id),
    CONSTRAINT fk_usuarios_empresa FOREIGN KEY (clientes_id) REFERENCES clientes (clientes_id),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (rols_id) REFERENCES rols (rols_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipos (
    tipos_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(128) NOT NULL,
    date_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (tipos_id),
    UNIQUE KEY uq_tipos_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hosts (
    hosts_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    clientes_id INT UNSIGNED NOT NULL,
    host VARCHAR(253) NOT NULL,
    port VARCHAR(5) CHARACTER SET ascii NOT NULL DEFAULT '',
    nombre VARCHAR(255) NOT NULL,
    ubicacion VARCHAR(255) NOT NULL DEFAULT '',
    estado TINYINT UNSIGNED NOT NULL DEFAULT 1,
    tipos_id INT UNSIGNED NOT NULL,
    activo TINYINT UNSIGNED NOT NULL DEFAULT 1,
    date_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (hosts_id),
    UNIQUE KEY uq_hosts_empresa_id (clientes_id, hosts_id),
    UNIQUE KEY uq_hosts_empresa_direccion (clientes_id, host, port),
    KEY ix_hosts_empresa_activo (clientes_id, activo),
    KEY ix_hosts_tipo (tipos_id),
    CONSTRAINT fk_hosts_empresa FOREIGN KEY (clientes_id) REFERENCES clientes (clientes_id),
    CONSTRAINT fk_hosts_tipo FOREIGN KEY (tipos_id) REFERENCES tipos (tipos_id),
    CONSTRAINT ck_hosts_estado CHECK (estado IN (0, 1)),
    CONSTRAINT ck_hosts_activo CHECK (activo IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clientes_id INT UNSIGNED NOT NULL,
    hosts_id INT UNSIGNED NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    mensaje TEXT NOT NULL,
    PRIMARY KEY (id),
    KEY ix_logs_empresa_fecha (clientes_id, fecha),
    KEY ix_logs_empresa_equipo (clientes_id, hosts_id),
    CONSTRAINT fk_logs_equipo_empresa FOREIGN KEY (clientes_id, hosts_id)
        REFERENCES hosts (clientes_id, hosts_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE clientes_correo (
    clientes_correo_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    clientes_id INT UNSIGNED NOT NULL,
    email VARCHAR(254) NOT NULL,
    date_create DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (clientes_correo_id),
    UNIQUE KEY uq_clientes_correo (clientes_id, email),
    CONSTRAINT fk_clientes_correo_empresa FOREIGN KEY (clientes_id) REFERENCES clientes (clientes_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
