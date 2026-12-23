-- Mini-ERP | MySQL 8.0.18 o superior. Ejecutar una vez en una instalación nueva.
-- El último bloque crea la cuenta local y devuelve su contraseña aleatoria.
SET NAMES utf8mb4;
CREATE DATABASE inventario_db CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE inventario_db;

CREATE TABLE categorias (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    CHECK (CHAR_LENGTH(TRIM(nombre)) > 0)
) ENGINE=InnoDB;

CREATE TABLE productos (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria_id INT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL,
    CHECK (CHAR_LENGTH(TRIM(nombre)) > 0),
    CHECK (precio >= 0),
    CHECK (stock >= 0),
    CONSTRAINT fk_producto_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE bitacora_inventario (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    accion ENUM('ALTA', 'CAMBIO', 'BAJA') NOT NULL,
    producto_id INT NULL,
    producto_origen INT NOT NULL,
    antes JSON NULL,
    despues JSON NULL,
    CONSTRAINT fk_bitacora_producto FOREIGN KEY (producto_id)
        REFERENCES productos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

DELIMITER $$

CREATE TRIGGER trg_after_insert_producto
AFTER INSERT ON productos FOR EACH ROW
BEGIN
    INSERT INTO bitacora_inventario (accion, producto_id, producto_origen, antes, despues)
    VALUES ('ALTA', NEW.id, NEW.id, NULL, JSON_OBJECT('nombre', NEW.nombre, 'categoria_id', NEW.categoria_id,
                    'precio', NEW.precio, 'stock', NEW.stock));
END$$

CREATE TRIGGER trg_after_update_producto
AFTER UPDATE ON productos FOR EACH ROW
BEGIN
    INSERT INTO bitacora_inventario (accion, producto_id, producto_origen, antes, despues)
    VALUES ('CAMBIO', NEW.id, NEW.id, JSON_OBJECT('nombre', OLD.nombre, 'categoria_id', OLD.categoria_id,
                    'precio', OLD.precio, 'stock', OLD.stock), JSON_OBJECT('nombre', NEW.nombre, 'categoria_id', NEW.categoria_id,
                    'precio', NEW.precio, 'stock', NEW.stock));
END$$

CREATE TRIGGER trg_after_delete_producto
AFTER DELETE ON productos FOR EACH ROW
BEGIN
    INSERT INTO bitacora_inventario (accion, producto_id, producto_origen, antes, despues)
    VALUES ('BAJA', NULL, OLD.id, JSON_OBJECT('nombre', OLD.nombre, 'categoria_id', OLD.categoria_id,
                    'precio', OLD.precio, 'stock', OLD.stock), NULL);
END$$

CREATE PROCEDURE sp_listar_categorias()
SQL SECURITY DEFINER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION READ ONLY;
    SELECT id, nombre FROM categorias ORDER BY nombre, id;
    COMMIT;
END$$

CREATE PROCEDURE sp_obtener_categoria(IN p_id INT)
SQL SECURITY DEFINER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION READ ONLY;
    SELECT id, nombre FROM categorias WHERE id = p_id;
    COMMIT;
END$$

CREATE PROCEDURE sp_crear_categoria(IN p_nombre TEXT)
SQL SECURITY DEFINER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION;
    IF p_nombre IS NULL OR CHAR_LENGTH(TRIM(p_nombre)) NOT BETWEEN 1 AND 100 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30001, MESSAGE_TEXT = 'Nombre inválido';
    END IF;
    INSERT INTO categorias (nombre) VALUES (TRIM(p_nombre));
    COMMIT;
END$$

CREATE PROCEDURE sp_editar_categoria(IN p_id INT, IN p_nombre TEXT)
SQL SECURITY DEFINER
BEGIN
    DECLARE v_id INT DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION;
    IF p_nombre IS NULL OR CHAR_LENGTH(TRIM(p_nombre)) NOT BETWEEN 1 AND 100 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30001, MESSAGE_TEXT = 'Nombre inválido';
    END IF;
    SELECT id INTO v_id FROM categorias WHERE id = p_id FOR UPDATE;
    IF v_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30002, MESSAGE_TEXT = 'Registro inexistente';
    END IF;
    UPDATE categorias SET nombre = TRIM(p_nombre) WHERE id = p_id;
    COMMIT;
END$$

CREATE PROCEDURE sp_eliminar_categoria(IN p_id INT)
SQL SECURITY DEFINER
BEGIN
    DECLARE v_id INT DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION;
    SELECT id INTO v_id FROM categorias WHERE id = p_id FOR UPDATE;
    IF v_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30002, MESSAGE_TEXT = 'Registro inexistente';
    END IF;
    -- La acción de la FK no dispara triggers en MySQL. Este cambio explícito sí.
    UPDATE productos SET categoria_id = NULL WHERE categoria_id = p_id;
    DELETE FROM categorias WHERE id = p_id;
    COMMIT;
END$$

CREATE PROCEDURE sp_listar_productos()
SQL SECURITY DEFINER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION READ ONLY;
    SELECT p.id, p.nombre, p.categoria_id, c.nombre AS categoria, p.precio, p.stock
    FROM productos AS p
    LEFT JOIN categorias AS c ON c.id = p.categoria_id
    ORDER BY p.nombre, p.id;
    COMMIT;
END$$

CREATE PROCEDURE sp_obtener_producto(IN p_id INT)
SQL SECURITY DEFINER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION READ ONLY;
    SELECT id, nombre, categoria_id, precio, stock FROM productos WHERE id = p_id;
    COMMIT;
END$$

CREATE PROCEDURE sp_crear_producto(IN p_nombre TEXT, IN p_categoria INT, IN p_precio TEXT, IN p_stock BIGINT)
SQL SECURITY DEFINER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION;
    IF p_nombre IS NULL OR CHAR_LENGTH(TRIM(p_nombre)) NOT BETWEEN 1 AND 100 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30001, MESSAGE_TEXT = 'Nombre inválido';
    END IF;
    IF p_stock IS NULL OR p_stock NOT BETWEEN 0 AND 2147483647
       OR p_precio IS NULL OR NOT REGEXP_LIKE(p_precio, '^[0-9]{1,8}([.][0-9]{1,2})?$') THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30001, MESSAGE_TEXT = 'Precio o stock inválido';
    END IF;
    INSERT INTO productos (nombre, categoria_id, precio, stock)
    VALUES (TRIM(p_nombre), p_categoria, CAST(p_precio AS DECIMAL(10,2)), p_stock);
    COMMIT;
END$$

CREATE PROCEDURE sp_editar_producto(IN p_id INT, IN p_nombre TEXT, IN p_categoria INT, IN p_precio TEXT, IN p_stock BIGINT)
SQL SECURITY DEFINER
BEGIN
    DECLARE v_id INT DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION;
    IF p_nombre IS NULL OR CHAR_LENGTH(TRIM(p_nombre)) NOT BETWEEN 1 AND 100 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30001, MESSAGE_TEXT = 'Nombre inválido';
    END IF;
    IF p_stock IS NULL OR p_stock NOT BETWEEN 0 AND 2147483647
       OR p_precio IS NULL OR NOT REGEXP_LIKE(p_precio, '^[0-9]{1,8}([.][0-9]{1,2})?$') THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30001, MESSAGE_TEXT = 'Precio o stock inválido';
    END IF;
    SELECT id INTO v_id FROM productos WHERE id = p_id FOR UPDATE;
    IF v_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30002, MESSAGE_TEXT = 'Registro inexistente';
    END IF;
    UPDATE productos SET nombre = TRIM(p_nombre), categoria_id = p_categoria,
        precio = CAST(p_precio AS DECIMAL(10,2)), stock = p_stock
    WHERE id = p_id;
    COMMIT;
END$$

CREATE PROCEDURE sp_eliminar_producto(IN p_id INT)
SQL SECURITY DEFINER
BEGIN
    DECLARE v_id INT DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION;
    SELECT id INTO v_id FROM productos WHERE id = p_id FOR UPDATE;
    IF v_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30002, MESSAGE_TEXT = 'Registro inexistente';
    END IF;
    DELETE FROM productos WHERE id = p_id;
    COMMIT;
END$$

CREATE PROCEDURE sp_reporte_por_categoria(IN p_min_productos INT)
SQL SECURITY DEFINER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION READ ONLY;
    IF p_min_productos IS NULL OR p_min_productos < 0 THEN
        SIGNAL SQLSTATE '45000' SET MYSQL_ERRNO = 30001, MESSAGE_TEXT = 'Mínimo inválido';
    END IF;
    SELECT grupos.id, grupos.nombre AS categoria, COUNT(p.id) AS productos,
           COALESCE(SUM(p.stock), 0) AS unidades,
           COALESCE(SUM(p.precio * p.stock), 0.00) AS valor
    FROM (
        SELECT id, nombre FROM categorias
        UNION ALL
        SELECT NULL, 'Sin categoría'
    ) AS grupos
    LEFT JOIN productos AS p ON p.categoria_id <=> grupos.id
    GROUP BY grupos.id, grupos.nombre
    HAVING COUNT(p.id) >= p_min_productos
    ORDER BY grupos.id IS NULL, grupos.nombre, grupos.id;
    COMMIT;
END$$

CREATE PROCEDURE sp_consultar_bitacora()
SQL SECURITY DEFINER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;
    START TRANSACTION READ ONLY;
    SELECT id, fecha, accion, producto_id, producto_origen, antes, despues
    FROM bitacora_inventario ORDER BY fecha DESC, id DESC;
    COMMIT;
END$$

DELIMITER ;

CREATE USER 'inventario_app'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
GRANT EXECUTE ON PROCEDURE inventario_db.sp_listar_categorias TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_obtener_categoria TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_crear_categoria TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_editar_categoria TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_eliminar_categoria TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_listar_productos TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_obtener_producto TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_crear_producto TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_editar_producto TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_eliminar_producto TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_reporte_por_categoria TO 'inventario_app'@'localhost';
GRANT EXECUTE ON PROCEDURE inventario_db.sp_consultar_bitacora TO 'inventario_app'@'localhost';
