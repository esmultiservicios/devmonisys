CREATE TABLE IF NOT EXISTS alerta_reglas (
 clientes_id BIGINT NOT NULL,
 servicio_id BIGINT UNSIGNED NOT NULL,
 causa VARCHAR(12) NOT NULL,
 umbral INT NOT NULL,
 apertura INT NOT NULL,
 cierre INT NOT NULL,
 frecuencia INT NOT NULL,
 activa TINYINT NOT NULL,
 cursor_id BIGINT UNSIGNED NOT NULL,
 ultima DATETIME NOT NULL,
 racha INT NOT NULL DEFAULT 0,
 revision INT NOT NULL,
 PRIMARY KEY(clientes_id,servicio_id,causa),
 FOREIGN KEY(clientes_id,servicio_id) REFERENCES servicios(clientes_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS incidentes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 clientes_id BIGINT NOT NULL,
 servicio_id BIGINT UNSIGNED NOT NULL,
 causa VARCHAR(12) NOT NULL,
 inicio DATETIME NOT NULL,
 reconocimiento DATETIME,
 usuario BIGINT,
 fin DATETIME,
 umbral INT NOT NULL,
 revision INT NOT NULL,
 abierto TINYINT GENERATED ALWAYS AS (IF(fin IS NULL,1,NULL)) STORED,
 UNIQUE KEY unico(clientes_id,servicio_id,causa,abierto),
 FOREIGN KEY(clientes_id,servicio_id,causa) REFERENCES alerta_reglas(clientes_id,servicio_id,causa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
