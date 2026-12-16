-- Aditiva. No se modifican hosts ni logs del esquema heredado.
CREATE TABLE IF NOT EXISTS servicios (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 clientes_id BIGINT NOT NULL,
 hosts_id BIGINT NOT NULL,
 nombre VARCHAR(100) NOT NULL,
 tipo ENUM('HTTP','HTTPS','TCP','ICMP','TLS') NOT NULL,
 puerto SMALLINT UNSIGNED NULL,
 ruta VARCHAR(512) NULL,
 esperado SMALLINT UNSIGNED NULL,
 umbral INT UNSIGNED NOT NULL,
 vigencia INT UNSIGNED NOT NULL DEFAULT 15,
 activo TINYINT NOT NULL DEFAULT 1,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 baja DATETIME NULL,
 UNIQUE KEY empresa_servicio (clientes_id,id),
 KEY dispositivo (clientes_id,hosts_id,baja),
 CHECK (activo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS servicio_lecturas (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 clientes_id BIGINT NOT NULL,
 servicio_id BIGINT UNSIGNED NOT NULL,
 revision INT UNSIGNED NOT NULL,
 destino VARCHAR(255) NOT NULL,
 fecha DATETIME NOT NULL,
 correcto TINYINT NOT NULL,
 valor DECIMAL(14,2) NULL,
 motivo VARCHAR(150) NOT NULL,
 KEY ultima (clientes_id,servicio_id,revision,fecha,id),
 FOREIGN KEY (clientes_id,servicio_id) REFERENCES servicios(clientes_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
