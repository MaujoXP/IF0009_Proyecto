-- ============================================================================
-- Sistema de Gestión de Gimnasios (IF0009 - Desarrollo de Software IV)
-- Base de Datos MySQL: Tablas, Restricciones, Vistas, Funciones, Triggers,
-- Procedimientos Almacenados y Datos Iniciales (Seeders)
-- ============================================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

CREATE DATABASE IF NOT EXISTS gestion_gimnasio
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gestion_gimnasio;

-- ============================================================================
-- 1. TABLAS Y RESTRICCIONES
-- ============================================================================

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    descripcion VARCHAR(150) NULL,
    CONSTRAINT uq_roles_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    tkRef VARCHAR(512) NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_username UNIQUE (username),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id)
        REFERENCES roles(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    cedula VARCHAR(20) NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    email VARCHAR(120) NULL,
    telefono VARCHAR(20) NULL,
    fecha_nacimiento DATE NOT NULL,
    codigo_qr VARCHAR(64) NOT NULL,
    fecha_registro DATE NOT NULL DEFAULT (CURRENT_DATE),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_clientes_usuario UNIQUE (usuario_id),
    CONSTRAINT uq_clientes_cedula UNIQUE (cedula),
    CONSTRAINT uq_clientes_email UNIQUE (email),
    CONSTRAINT uq_clientes_codigo_qr UNIQUE (codigo_qr),
    CONSTRAINT fk_clientes_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_clientes_nombre (nombre_completo),
    INDEX idx_clientes_fecha_registro (fecha_registro)
) ENGINE=InnoDB;

CREATE TABLE planes_membresia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    descripcion VARCHAR(255) NULL,
    duracion_dias INT NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_planes_nombre UNIQUE (nombre),
    CONSTRAINT chk_planes_duracion CHECK (duracion_dias > 0),
    CONSTRAINT chk_planes_precio CHECK (precio >= 0)
) ENGINE=InnoDB;

CREATE TABLE membresias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    plan_id INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('Activa', 'Vencida', 'Cancelada', 'Pendiente') NOT NULL DEFAULT 'Activa',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_membresias_fechas CHECK (fecha_fin >= fecha_inicio),
    CONSTRAINT fk_membresias_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_membresias_plan FOREIGN KEY (plan_id)
        REFERENCES planes_membresia(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_membresias_cliente_estado (cliente_id, estado),
    INDEX idx_membresias_fecha_fin (fecha_fin)
) ENGINE=InnoDB;

CREATE TABLE pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    membresia_id INT NOT NULL,
    cliente_id INT NOT NULL,
    registrado_por INT NULL,
    monto DECIMAL(10, 2) NOT NULL,
    metodo_pago ENUM('Efectivo', 'Tarjeta', 'Transferencia', 'SINPE Móvil') NOT NULL DEFAULT 'Efectivo',
    referencia VARCHAR(100) NULL,
    fecha_pago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('Completado', 'Anulado') NOT NULL DEFAULT 'Completado',
    notas VARCHAR(255) NULL,
    CONSTRAINT chk_pagos_monto CHECK (monto > 0),
    CONSTRAINT fk_pagos_membresia FOREIGN KEY (membresia_id)
        REFERENCES membresias(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pagos_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pagos_usuario FOREIGN KEY (registrado_por)
        REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_pagos_fecha (fecha_pago),
    INDEX idx_pagos_cliente (cliente_id),
    INDEX idx_pagos_membresia (membresia_id)
) ENGINE=InnoDB;

CREATE TABLE clases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) NULL,
    instructor VARCHAR(150) NOT NULL,
    dia_semana ENUM('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo') NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    cupo_maximo INT NOT NULL DEFAULT 20,
    activa BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT chk_clases_cupo CHECK (cupo_maximo > 0),
    CONSTRAINT chk_clases_horario CHECK (hora_fin > hora_inicio),
    INDEX idx_clases_dia (dia_semana, activa)
) ENGINE=InnoDB;

CREATE TABLE reservas_clases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clase_id INT NOT NULL,
    cliente_id INT NOT NULL,
    fecha_clase DATE NOT NULL,
    estado ENUM('Reservada', 'Asistió', 'Cancelada') NOT NULL DEFAULT 'Reservada',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_reserva_cliente_fecha UNIQUE (clase_id, cliente_id, fecha_clase),
    CONSTRAINT fk_reservas_clase FOREIGN KEY (clase_id)
        REFERENCES clases(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reservas_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE asistencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    membresia_id INT NULL,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    acceso_permitido BOOLEAN NOT NULL,
    observacion VARCHAR(150) NULL,
    CONSTRAINT fk_asistencias_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_asistencias_membresia FOREIGN KEY (membresia_id)
        REFERENCES membresias(id) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_asistencias_cliente_fecha (cliente_id, fecha_hora)
) ENGINE=InnoDB;

-- ============================================================================
-- 2. FUNCIONES ALMACENADAS
-- ============================================================================

DELIMITER //

CREATE FUNCTION fn_dias_restantes_membresia(p_cliente_id INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_dias INT;

    SELECT DATEDIFF(m.fecha_fin, CURDATE())
      INTO v_dias
      FROM membresias m
     WHERE m.cliente_id = p_cliente_id
       AND m.estado = 'Activa'
       AND m.fecha_inicio <= CURDATE()
     ORDER BY m.fecha_fin DESC
     LIMIT 1;

    RETURN COALESCE(v_dias, -1);
END //

CREATE FUNCTION fn_cliente_tiene_membresia_activa(p_cliente_id INT)
RETURNS TINYINT(1)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_count INT DEFAULT 0;

    SELECT COUNT(*)
      INTO v_count
      FROM membresias m
     WHERE m.cliente_id = p_cliente_id
       AND m.estado = 'Activa'
       AND CURDATE() BETWEEN m.fecha_inicio AND m.fecha_fin;

    RETURN IF(v_count > 0, 1, 0);
END //

CREATE FUNCTION fn_ingresos_periodo(p_fecha_inicio DATE, p_fecha_fin DATE)
RETURNS DECIMAL(12, 2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12, 2) DEFAULT 0.00;

    SELECT COALESCE(SUM(p.monto), 0.00)
      INTO v_total
      FROM pagos p
     WHERE p.estado = 'Completado'
       AND DATE(p.fecha_pago) BETWEEN p_fecha_inicio AND p_fecha_fin;

    RETURN v_total;
END //

-- ============================================================================
-- 3. TRIGGERS
-- ============================================================================

CREATE TRIGGER trg_clientes_before_insert
BEFORE INSERT ON clientes
FOR EACH ROW
BEGIN
    IF NEW.codigo_qr IS NULL OR TRIM(NEW.codigo_qr) = '' THEN
        SET NEW.codigo_qr = CONCAT('GYM-', UPPER(SUBSTRING(REPLACE(UUID(), '-', ''), 1, 12)));
    END IF;
    IF NEW.fecha_registro IS NULL THEN
        SET NEW.fecha_registro = CURDATE();
    END IF;
END //

CREATE TRIGGER trg_pagos_after_insert
AFTER INSERT ON pagos
FOR EACH ROW
BEGIN
    IF NEW.estado = 'Completado' THEN
        UPDATE membresias
           SET estado = 'Activa'
         WHERE id = NEW.membresia_id
           AND estado = 'Pendiente';
    END IF;
END //

-- ============================================================================
-- 4. VISTAS
-- ============================================================================

CREATE VIEW vw_clientes_estado_membresia AS
SELECT
    c.id AS cliente_id,
    c.usuario_id,
    c.cedula,
    c.nombre_completo,
    c.email,
    c.telefono,
    c.codigo_qr,
    c.fecha_registro,
    c.activo AS cliente_activo,
    m.id AS membresia_id,
    pm.nombre AS plan_nombre,
    pm.precio AS plan_precio,
    m.fecha_inicio,
    m.fecha_fin,
    CASE
        WHEN m.id IS NULL THEN 'Sin Membresía'
        WHEN m.estado = 'Activa' AND m.fecha_fin < CURDATE() THEN 'Vencida'
        ELSE m.estado
    END AS estado_membresia,
    fn_dias_restantes_membresia(c.id) AS dias_restantes
FROM clientes c
LEFT JOIN membresias m
    ON m.id = (
        SELECT m2.id
        FROM membresias m2
        WHERE m2.cliente_id = c.id
        ORDER BY m2.fecha_fin DESC, m2.id DESC
        LIMIT 1
    )
LEFT JOIN planes_membresia pm ON pm.id = m.plan_id;
//

CREATE VIEW vw_ingresos_mensuales AS
SELECT
    DATE_FORMAT(p.fecha_pago, '%Y-%m') AS periodo,
    YEAR(p.fecha_pago) AS anio,
    MONTH(p.fecha_pago) AS mes,
    COUNT(p.id) AS cantidad_pagos,
    SUM(p.monto) AS total_ingresos
FROM pagos p
WHERE p.estado = 'Completado'
GROUP BY DATE_FORMAT(p.fecha_pago, '%Y-%m'), YEAR(p.fecha_pago), MONTH(p.fecha_pago)
ORDER BY periodo DESC;
//

-- ============================================================================
-- 5. PROCEDIMIENTOS ALMACENADOS
-- ============================================================================

CREATE PROCEDURE sp_actualizar_membresias_vencidas()
BEGIN
    UPDATE membresias
       SET estado = 'Vencida'
     WHERE estado = 'Activa'
       AND fecha_fin < CURDATE();

    SELECT ROW_COUNT() AS actualizadas;
END //

CREATE PROCEDURE sp_asignar_membresia_y_pago(
    IN p_cliente_id INT,
    IN p_plan_id INT,
    IN p_fecha_inicio DATE,
    IN p_metodo_pago VARCHAR(20),
    IN p_referencia VARCHAR(100),
    IN p_registrado_por INT,
    OUT p_membresia_id INT,
    OUT p_resultado VARCHAR(150)
)
BEGIN
    DECLARE v_cliente_activo BOOLEAN DEFAULT NULL;
    DECLARE v_plan_activo BOOLEAN DEFAULT NULL;
    DECLARE v_duracion INT DEFAULT 0;
    DECLARE v_precio DECIMAL(10, 2) DEFAULT 0.00;
    DECLARE v_fecha_fin DATE;
    DECLARE v_solapadas INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_membresia_id = NULL;
        SET p_resultado = 'Error: No se pudo registrar la membresía y el pago.';
    END;

    SET p_membresia_id = NULL;

    SELECT activo INTO v_cliente_activo FROM clientes WHERE id = p_cliente_id;
    SELECT activo, duracion_dias, precio
      INTO v_plan_activo, v_duracion, v_precio
      FROM planes_membresia
     WHERE id = p_plan_id;

    IF v_cliente_activo IS NULL THEN
        SET p_resultado = 'Error: El cliente no existe.';
    ELSEIF v_cliente_activo = 0 THEN
        SET p_resultado = 'Error: El cliente está inactivo.';
    ELSEIF v_plan_activo IS NULL THEN
        SET p_resultado = 'Error: El plan de membresía no existe.';
    ELSEIF v_plan_activo = 0 THEN
        SET p_resultado = 'Error: El plan de membresía está inactivo.';
    ELSE
        SET v_fecha_fin = DATE_ADD(p_fecha_inicio, INTERVAL v_duracion DAY);

        SELECT COUNT(*)
          INTO v_solapadas
          FROM membresias
         WHERE cliente_id = p_cliente_id
           AND estado = 'Activa'
           AND fecha_fin >= p_fecha_inicio;

        IF v_solapadas > 0 THEN
            SET p_resultado = 'Error: El cliente ya tiene una membresía activa vigente en esa fecha.';
        ELSE
            START TRANSACTION;

            UPDATE membresias
               SET estado = 'Vencida'
             WHERE cliente_id = p_cliente_id
               AND estado = 'Activa'
               AND fecha_fin < CURDATE();

            INSERT INTO membresias (cliente_id, plan_id, fecha_inicio, fecha_fin, estado)
            VALUES (p_cliente_id, p_plan_id, p_fecha_inicio, v_fecha_fin, 'Activa');

            SET p_membresia_id = LAST_INSERT_ID();

            INSERT INTO pagos (membresia_id, cliente_id, registrado_por, monto, metodo_pago, referencia, estado, notas)
            VALUES (
                p_membresia_id,
                p_cliente_id,
                p_registrado_por,
                v_precio,
                p_metodo_pago,
                p_referencia,
                'Completado',
                'Pago inicial de membresía'
            );

            COMMIT;
            SET p_resultado = 'Membresía asignada y pago registrado exitosamente.';
        END IF;
    END IF;
END //

CREATE PROCEDURE sp_registrar_pago(
    IN p_membresia_id INT,
    IN p_monto DECIMAL(10, 2),
    IN p_metodo_pago VARCHAR(20),
    IN p_referencia VARCHAR(100),
    IN p_registrado_por INT,
    IN p_notas VARCHAR(255),
    OUT p_pago_id INT,
    OUT p_resultado VARCHAR(150)
)
BEGIN
    DECLARE v_cliente_id INT DEFAULT NULL;
    DECLARE v_estado_membresia VARCHAR(20) DEFAULT NULL;

    SET p_pago_id = NULL;

    SELECT cliente_id, estado
      INTO v_cliente_id, v_estado_membresia
      FROM membresias
     WHERE id = p_membresia_id;

    IF v_cliente_id IS NULL THEN
        SET p_resultado = 'Error: La membresía no existe.';
    ELSEIF v_estado_membresia = 'Cancelada' THEN
        SET p_resultado = 'Error: No se puede registrar pago sobre una membresía cancelada.';
    ELSEIF p_monto <= 0 THEN
        SET p_resultado = 'Error: El monto del pago debe ser mayor a cero.';
    ELSE
        INSERT INTO pagos (membresia_id, cliente_id, registrado_por, monto, metodo_pago, referencia, estado, notas)
        VALUES (p_membresia_id, v_cliente_id, p_registrado_por, p_monto, p_metodo_pago, p_referencia, 'Completado', p_notas);

        SET p_pago_id = LAST_INSERT_ID();
        SET p_resultado = 'Pago registrado exitosamente.';
    END IF;
END //

CREATE PROCEDURE sp_validar_acceso_qr(
    IN p_codigo_qr VARCHAR(64),
    OUT p_acceso TINYINT(1),
    OUT p_mensaje VARCHAR(150)
)
BEGIN
    DECLARE v_cliente_id INT DEFAULT NULL;
    DECLARE v_cliente_activo BOOLEAN DEFAULT FALSE;
    DECLARE v_membresia_id INT DEFAULT NULL;
    DECLARE v_fecha_fin DATE DEFAULT NULL;

    SET p_acceso = 0;

    SELECT id, activo
      INTO v_cliente_id, v_cliente_activo
      FROM clientes
     WHERE codigo_qr = p_codigo_qr
     LIMIT 1;

    IF v_cliente_id IS NULL THEN
        SET p_mensaje = 'Código QR no encontrado.';
    ELSEIF v_cliente_activo = 0 THEN
        INSERT INTO asistencias (cliente_id, membresia_id, acceso_permitido, observacion)
        VALUES (v_cliente_id, NULL, FALSE, 'Cliente inactivo');
        SET p_mensaje = 'Acceso denegado: el cliente está inactivo.';
    ELSE
        UPDATE membresias
           SET estado = 'Vencida'
         WHERE cliente_id = v_cliente_id
           AND estado = 'Activa'
           AND fecha_fin < CURDATE();

        SELECT id, fecha_fin
          INTO v_membresia_id, v_fecha_fin
          FROM membresias
         WHERE cliente_id = v_cliente_id
           AND estado = 'Activa'
           AND CURDATE() BETWEEN fecha_inicio AND fecha_fin
         ORDER BY fecha_fin DESC
         LIMIT 1;

        IF v_membresia_id IS NOT NULL THEN
            SET p_acceso = 1;
            SET p_mensaje = CONCAT('Acceso permitido. Válida hasta ', DATE_FORMAT(v_fecha_fin, '%Y-%m-%d'), '.');
            INSERT INTO asistencias (cliente_id, membresia_id, acceso_permitido, observacion)
            VALUES (v_cliente_id, v_membresia_id, TRUE, 'Check-in QR exitoso');
        ELSE
            SET p_mensaje = 'Acceso denegado: sin membresía activa vigente.';
            INSERT INTO asistencias (cliente_id, membresia_id, acceso_permitido, observacion)
            VALUES (v_cliente_id, NULL, FALSE, 'Membresía vencida o inexistente');
        END IF;

        SELECT
            c.id AS cliente_id,
            c.cedula,
            c.nombre_completo,
            c.codigo_qr,
            pm.nombre AS plan_nombre,
            m.fecha_inicio,
            m.fecha_fin,
            m.estado AS estado_membresia,
            fn_dias_restantes_membresia(c.id) AS dias_restantes
        FROM clientes c
        LEFT JOIN membresias m ON m.id = v_membresia_id
        LEFT JOIN planes_membresia pm ON pm.id = m.plan_id
        WHERE c.id = v_cliente_id;
    END IF;
END //

CREATE PROCEDURE sp_reservar_clase(
    IN p_clase_id INT,
    IN p_cliente_id INT,
    IN p_fecha_clase DATE,
    OUT p_resultado VARCHAR(150)
)
BEGIN
    DECLARE v_activa BOOLEAN DEFAULT NULL;
    DECLARE v_cupo INT DEFAULT 0;
    DECLARE v_ocupados INT DEFAULT 0;
    DECLARE v_ya_reservada INT DEFAULT 0;

    SELECT activa, cupo_maximo INTO v_activa, v_cupo FROM clases WHERE id = p_clase_id;

    IF v_activa IS NULL OR v_activa = 0 THEN
        SET p_resultado = 'Error: La clase no existe o está inactiva.';
    ELSEIF fn_cliente_tiene_membresia_activa(p_cliente_id) = 0 THEN
        SET p_resultado = 'Error: El cliente no cuenta con una membresía activa vigente.';
    ELSE
        SELECT COUNT(*) INTO v_ya_reservada
          FROM reservas_clases
         WHERE clase_id = p_clase_id
           AND cliente_id = p_cliente_id
           AND fecha_clase = p_fecha_clase
           AND estado <> 'Cancelada';

        IF v_ya_reservada > 0 THEN
            SET p_resultado = 'Error: El cliente ya tiene una reserva para esta clase en esa fecha.';
        ELSE
            SELECT COUNT(*) INTO v_ocupados
              FROM reservas_clases
             WHERE clase_id = p_clase_id
               AND fecha_clase = p_fecha_clase
               AND estado <> 'Cancelada';

            IF v_ocupados >= v_cupo THEN
                SET p_resultado = 'Error: No hay cupos disponibles para esta clase.';
            ELSE
                INSERT INTO reservas_clases (clase_id, cliente_id, fecha_clase, estado)
                VALUES (p_clase_id, p_cliente_id, p_fecha_clase, 'Reservada');
                SET p_resultado = 'Reserva realizada exitosamente.';
            END IF;
        END IF;
    END IF;
END //

-- ============================================================================
-- 6. PROCEDIMIENTOS DE REPORTES (4 REPORTES REQUERIDOS + DASHBOARD)
-- ============================================================================

CREATE PROCEDURE sp_reporte_membresias_activas()
BEGIN
    UPDATE membresias
       SET estado = 'Vencida'
     WHERE estado = 'Activa'
       AND fecha_fin < CURDATE();

    SELECT
        m.id AS membresia_id,
        c.id AS cliente_id,
        c.cedula,
        c.nombre_completo AS cliente,
        c.telefono,
        c.codigo_qr,
        pm.nombre AS plan,
        pm.precio,
        m.fecha_inicio,
        m.fecha_fin,
        DATEDIFF(m.fecha_fin, CURDATE()) AS dias_restantes
    FROM membresias m
    INNER JOIN clientes c ON c.id = m.cliente_id
    INNER JOIN planes_membresia pm ON pm.id = m.plan_id
    WHERE m.estado = 'Activa'
      AND CURDATE() BETWEEN m.fecha_inicio AND m.fecha_fin
    ORDER BY m.fecha_fin ASC;
END //

CREATE PROCEDURE sp_reporte_ingresos_periodo(
    IN p_fecha_inicio DATE,
    IN p_fecha_fin DATE
)
BEGIN
    SELECT
        p.id AS pago_id,
        DATE(p.fecha_pago) AS fecha,
        p.fecha_pago,
        c.cedula,
        c.nombre_completo AS cliente,
        pm.nombre AS plan,
        p.metodo_pago,
        p.referencia,
        p.monto
    FROM pagos p
    INNER JOIN clientes c ON c.id = p.cliente_id
    INNER JOIN membresias m ON m.id = p.membresia_id
    INNER JOIN planes_membresia pm ON pm.id = m.plan_id
    WHERE p.estado = 'Completado'
      AND DATE(p.fecha_pago) BETWEEN p_fecha_inicio AND p_fecha_fin
    ORDER BY p.fecha_pago DESC;
END //

CREATE PROCEDURE sp_reporte_clientes_nuevos_mes(
    IN p_anio INT
)
BEGIN
    SELECT
        YEAR(c.fecha_registro) AS anio,
        MONTH(c.fecha_registro) AS mes,
        DATE_FORMAT(c.fecha_registro, '%Y-%m') AS periodo,
        COUNT(c.id) AS total_clientes_nuevos
    FROM clientes c
    WHERE YEAR(c.fecha_registro) = p_anio
    GROUP BY YEAR(c.fecha_registro), MONTH(c.fecha_registro), DATE_FORMAT(c.fecha_registro, '%Y-%m')
    ORDER BY mes ASC;
END //

CREATE PROCEDURE sp_reporte_clientes_membresia_vencida()
BEGIN
    UPDATE membresias
       SET estado = 'Vencida'
     WHERE estado = 'Activa'
       AND fecha_fin < CURDATE();

    SELECT
        c.id AS cliente_id,
        c.cedula,
        c.nombre_completo AS cliente,
        c.email,
        c.telefono,
        m.id AS ultima_membresia_id,
        pm.nombre AS ultimo_plan,
        m.fecha_inicio,
        m.fecha_fin,
        DATEDIFF(CURDATE(), m.fecha_fin) AS dias_vencida
    FROM clientes c
    INNER JOIN membresias m
        ON m.id = (
            SELECT m2.id
            FROM membresias m2
            WHERE m2.cliente_id = c.id
            ORDER BY m2.fecha_fin DESC, m2.id DESC
            LIMIT 1
        )
    INNER JOIN planes_membresia pm ON pm.id = m.plan_id
    WHERE m.estado = 'Vencida'
      AND fn_cliente_tiene_membresia_activa(c.id) = 0
    ORDER BY m.fecha_fin DESC;
END //

CREATE PROCEDURE sp_resumen_dashboard()
BEGIN
    UPDATE membresias
       SET estado = 'Vencida'
     WHERE estado = 'Activa'
       AND fecha_fin < CURDATE();

    SELECT
        (SELECT COUNT(*) FROM clientes WHERE activo = TRUE) AS total_clientes_activos,
        (SELECT COUNT(*) FROM membresias WHERE estado = 'Activa' AND CURDATE() BETWEEN fecha_inicio AND fecha_fin) AS membresias_activas,
        (SELECT COUNT(*) FROM membresias WHERE estado = 'Vencida') AS membresias_vencidas,
        (SELECT COUNT(*) FROM clientes WHERE YEAR(fecha_registro) = YEAR(CURDATE()) AND MONTH(fecha_registro) = MONTH(CURDATE())) AS clientes_nuevos_mes,
        fn_ingresos_periodo(DATE_FORMAT(CURDATE(), '%Y-%m-01'), LAST_DAY(CURDATE())) AS ingresos_mes_actual,
        (SELECT COUNT(*) FROM asistencias WHERE DATE(fecha_hora) = CURDATE() AND acceso_permitido = TRUE) AS asistencias_hoy,
        (SELECT COUNT(*) FROM clases WHERE activa = TRUE) AS clases_activas;
END //

DELIMITER ;

-- ============================================================================
-- 7. DATOS INICIALES (SEEDERS)
-- ============================================================================

INSERT INTO roles (id, nombre, descripcion) VALUES
(1, 'Administrador', 'Gestión completa del gimnasio, usuarios, membresías, pagos y reportes'),
(2, 'Entrenador', 'Consulta de clientes, clases y control de acceso por QR'),
(3, 'Cliente', 'Consulta de membresía, código QR personal y reserva de clases');

-- Contraseñas de prueba iniciales (bcrypt de 'password'):
--   admin       (Rol 1: Administrador)
--   coach1      (Rol 2: Entrenador)
--   cliente1..5 (Rol 3: Cliente)
INSERT INTO usuarios (id, username, password, rol_id, activo) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, TRUE),
(2, 'coach1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, TRUE),
(3, 'cliente1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, TRUE),
(4, 'cliente2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, TRUE),
(5, 'cliente3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, TRUE),
(6, 'cliente4', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, TRUE),
(7, 'cliente5', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, TRUE);

INSERT INTO clientes (id, usuario_id, cedula, nombre_completo, email, telefono, fecha_nacimiento, codigo_qr, fecha_registro, activo) VALUES
(1, 3, '112340567', 'Carlos Andrés Méndez', 'carlos.mendez@correo.cr', '8811-2233', '1995-04-12', 'GYM-CLI-0001', DATE_SUB(CURDATE(), INTERVAL 120 DAY), TRUE),
(2, 4, '204560789', 'Sofía Elena Vargas', 'sofia.vargas@correo.cr', '8722-3344', '1998-09-21', 'GYM-CLI-0002', DATE_SUB(CURDATE(), INTERVAL 75 DAY), TRUE),
(3, 5, '309870654', 'Mateo José Rojas', 'mateo.rojas@correo.cr', '8633-4455', '1992-01-30', 'GYM-CLI-0003', DATE_SUB(CURDATE(), INTERVAL 40 DAY), TRUE),
(4, 6, '402340567', 'Valeria María Solís', 'valeria.solis@correo.cr', '8544-5566', '2000-07-08', 'GYM-CLI-0004', DATE_SUB(CURDATE(), INTERVAL 15 DAY), TRUE),
(5, 7, '501230456', 'Diego Esteban Castro', 'diego.castro@correo.cr', '8455-6677', '1990-11-19', 'GYM-CLI-0005', CURDATE(), TRUE);

INSERT INTO planes_membresia (id, nombre, descripcion, duracion_dias, precio, activo) VALUES
(1, 'Pase Diario', 'Acceso completo por un día a área de pesas y cardio', 1, 3500.00, TRUE),
(2, 'Mensual Básico', 'Acceso ilimitado a máquinas y pesas por 30 días', 30, 22000.00, TRUE),
(3, 'Trimestral Plus', 'Acceso ilimitado + clases grupales durante 90 días', 90, 58000.00, TRUE),
(4, 'Semestral Pro', 'Acceso total + valoración física cada 2 meses por 180 días', 180, 105000.00, TRUE),
(5, 'Anual VIP', 'Acceso total + clases + invitado los fines de semana por 365 días', 365, 195000.00, TRUE);

INSERT INTO membresias (id, cliente_id, plan_id, fecha_inicio, fecha_fin, estado) VALUES
(1, 1, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 70 DAY), 'Activa'),
(2, 2, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'Activa'),
(3, 3, 2, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'Vencida'),
(4, 4, 4, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 165 DAY), 'Activa'),
(5, 5, 2, DATE_SUB(CURDATE(), INTERVAL 65 DAY), DATE_SUB(CURDATE(), INTERVAL 35 DAY), 'Vencida');

INSERT INTO pagos (id, membresia_id, cliente_id, registrado_por, monto, metodo_pago, referencia, fecha_pago, estado, notas) VALUES
(1, 1, 1, 1, 58000.00, 'Tarjeta', 'POS-100231', DATE_SUB(NOW(), INTERVAL 20 DAY), 'Completado', 'Plan Trimestral Plus'),
(2, 2, 2, 1, 22000.00, 'SINPE Móvil', 'SINPE-889120', DATE_SUB(NOW(), INTERVAL 10 DAY), 'Completado', 'Plan Mensual Básico'),
(3, 3, 3, 1, 22000.00, 'Efectivo', NULL, DATE_SUB(NOW(), INTERVAL 45 DAY), 'Completado', 'Mensualidad anterior'),
(4, 4, 4, 1, 105000.00, 'Transferencia', 'TRF-774512', DATE_SUB(NOW(), INTERVAL 15 DAY), 'Completado', 'Plan Semestral Pro'),
(5, 5, 5, 1, 22000.00, 'Efectivo', NULL, DATE_SUB(NOW(), INTERVAL 65 DAY), 'Completado', 'Primer mes');

INSERT INTO clases (id, nombre, descripcion, instructor, dia_semana, hora_inicio, hora_fin, cupo_maximo, activa) VALUES
(1, 'Spinning Matutino', 'Cardio de alta intensidad en bicicleta estacionaria', 'Luis Fernando Mora', 'Lunes', '06:30:00', '07:30:00', 20, TRUE),
(2, 'CrossFit Funcional', 'Entrenamiento funcional por intervalos y fuerza', 'Andrea Quirós', 'Martes', '18:00:00', '19:00:00', 16, TRUE),
(3, 'Yoga y Movilidad', 'Estiramiento profundo, respiración y flexibilidad', 'Camila Jiménez', 'Miércoles', '19:00:00', '20:00:00', 18, TRUE),
(4, 'Zumba Fitness', 'Baile aeróbico rítmico para quema calórica', 'Andrea Quirós', 'Jueves', '18:00:00', '19:00:00', 25, TRUE),
(5, 'Boxeo Recreativo', 'Técnica de golpeo, saco y acondicionamiento físico', 'Luis Fernando Mora', 'Viernes', '17:30:00', '18:30:00', 15, TRUE);

INSERT INTO reservas_clases (clase_id, cliente_id, fecha_clase, estado) VALUES
(1, 1, CURDATE(), 'Reservada'),
(2, 2, CURDATE(), 'Reservada'),
(3, 4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Reservada');

INSERT INTO asistencias (cliente_id, membresia_id, fecha_hora, acceso_permitido, observacion) VALUES
(1, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), TRUE, 'Check-in QR exitoso'),
(2, 2, DATE_SUB(NOW(), INTERVAL 1 DAY), TRUE, 'Check-in QR exitoso'),
(3, 3, DATE_SUB(NOW(), INTERVAL 1 DAY), FALSE, 'Membresía vencida o inexistente'),
(4, 4, NOW(), TRUE, 'Check-in QR exitoso');
