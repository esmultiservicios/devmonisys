-- Solo para monisys_qa. Contraseña ficticia común: monisys-fixture-local.
START TRANSACTION;
INSERT INTO clientes (clientes_id, empresa, telefono, rtn)
VALUES (101, 'Empresa QA Norte', '00000001', 'QA-NORTE'),
       (202, 'Empresa QA Sur', '00000002', 'QA-SUR');

SET @qa_hash = '$2y$12$JhsCWI99GzPVLXBax5PcbujJx.fmgobZoEJFVL63zYUexU4FZAxsm';
INSERT INTO usuarios (usuarios_id, clientes_id, nombre, email, pass, rols_id)
VALUES (1101, 101, 'Superadmin Norte', 'super.norte@example.test', @qa_hash, 1),
       (1102, 101, 'Admin Norte', 'admin.norte@example.test', @qa_hash, 2),
       (1103, 101, 'Reseller Norte', 'reseller.norte@example.test', @qa_hash, 3),
       (1104, 101, 'Usuario Norte', 'user.norte@example.test', @qa_hash, 4),
       (2201, 202, 'Superadmin Sur', 'super.sur@example.test', @qa_hash, 1),
       (2202, 202, 'Admin Sur', 'admin.sur@example.test', @qa_hash, 2),
       (2203, 202, 'Reseller Sur', 'reseller.sur@example.test', @qa_hash, 3),
       (2204, 202, 'Usuario Sur', 'user.sur@example.test', @qa_hash, 4);

INSERT INTO tipos (tipos_id, nombre) VALUES (10, 'Equipos QA compartidos');

INSERT INTO hosts (hosts_id, clientes_id, host, port, nombre, ubicacion, estado, tipos_id, activo)
VALUES (1001, 101, '192.0.2.10', '', 'HOST-NORTE-HISTORIAL', 'QA Norte', 1, 10, 1),
       (1002, 101, '192.0.2.11', '443', 'HOST-NORTE-EDITABLE', 'QA Norte', 0, 10, 1),
       (2001, 202, '192.0.2.10', '', 'HOST-SUR-HISTORIAL', 'QA Sur', 0, 10, 1),
       (2002, 202, '192.0.2.12', '443', 'HOST-SUR-EDITABLE', 'QA Sur', 1, 10, 1);

INSERT INTO logs (clientes_id, hosts_id, fecha, mensaje)
VALUES (101, 1001, '2026-12-14 08:00:00', 'EVENTO-QA-NORTE'),
       (202, 2001, '2026-12-14 08:00:00', 'EVENTO-QA-SUR');

INSERT INTO clientes_correo (clientes_id, email)
VALUES (101, 'aviso.norte@example.test'), (202, 'aviso.sur@example.test');
COMMIT;
