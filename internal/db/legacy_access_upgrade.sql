-- Run this only against the reviewed legacy MySQL structure, before migrations 002–004.
-- Check for duplicate RTNs/emails and negative user IDs first. Run with writes paused.
ALTER TABLE clientes
    MODIFY clientes_id INT NOT NULL AUTO_INCREMENT,
    MODIFY empresa VARCHAR(255) NOT NULL,
    MODIFY telefono VARCHAR(64) NOT NULL,
    MODIFY rtn VARCHAR(32) NOT NULL,
    ADD UNIQUE KEY uq_clientes_rtn (rtn);

ALTER TABLE usuarios
    MODIFY usuarios_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    MODIFY nombre VARCHAR(255) NOT NULL,
    MODIFY email VARCHAR(254) NOT NULL,
    MODIFY pass VARCHAR(255) NOT NULL,
    ADD UNIQUE KEY uq_usuarios_email (email);
