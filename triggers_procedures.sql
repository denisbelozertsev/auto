-- ==============================================================
-- Триггеры, хранимые процедуры и VIEW для АИС «Управление автосервисом»
-- ==============================================================

USE autoservice;

-- ==============================================================
-- VIEW (представления)
-- ==============================================================

-- VIEW №1: Выполненные заказы
CREATE VIEW completed_orders_view AS
SELECT o.order_id, c.client_name, w.worker_name, o.order_summ, o.order_issue_date
FROM `Order` o
JOIN Client c ON o.client_id = c.client_id
JOIN Worker w ON o.worker_snils = w.worker_snils
WHERE o.order_status = 'Выполнен';

-- VIEW №2: Эффективность сотрудников
CREATE VIEW worker_performance_view AS
SELECT w.worker_name, w.worker_position, COUNT(o.order_id) AS total_orders, SUM(o.order_summ) AS total_revenue
FROM Worker w
JOIN `Order` o ON w.worker_snils = o.worker_snils
WHERE o.order_status = 'Выполнен'
GROUP BY w.worker_snils, w.worker_name, w.worker_position;

-- ==============================================================
-- ТРИГГЕРЫ
-- ==============================================================

-- Триггер №1: проверка существования автомобиля перед созданием заказа
DELIMITER //
CREATE TRIGGER trg_check_car_exists
BEFORE INSERT ON `Order`
FOR EACH ROW
BEGIN
    DECLARE v_count INT;
    SELECT COUNT(*) INTO v_count FROM Car WHERE car_vin = NEW.car_vin;
    IF v_count = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Автомобиль с указанным VIN не найден в базе данных';
    END IF;
END//
DELIMITER ;

-- Триггер №2: запрет удаления сотрудника с активными заказами
DELIMITER //
CREATE TRIGGER trg_prevent_worker_delete
BEFORE DELETE ON Worker
FOR EACH ROW
BEGIN
    DECLARE v_active INT;
    SELECT COUNT(*) INTO v_active FROM `Order` 
    WHERE worker_snils = OLD.worker_snils AND order_status IN ('Принят', 'В работе');
    IF v_active > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Нельзя удалить сотрудника, у которого есть активные заказы';
    END IF;
END//
DELIMITER ;

-- ==============================================================
-- ХРАНИМАЯ ПРОЦЕДУРА
-- ==============================================================

-- Процедура создания заказа
DELIMITER //
CREATE PROCEDURE create_repair_order(
    IN p_client_id INT,
    IN p_car_vin VARCHAR(50),
    IN p_worker_snils CHAR(11),
    IN p_box_number INT,
    IN p_service_ids VARCHAR(500),
    IN p_order_summ DECIMAL(10,2),
    IN p_appointment_date DATE,
    IN p_appointment_time TIME
)
BEGIN
    DECLARE v_order_id INT;
    DECLARE v_service_id INT;
    DECLARE v_pos INT;
    DECLARE v_services TEXT;
    
    START TRANSACTION;
    
    -- Проверка: свободен ли бокс на выбранное время
    IF EXISTS (SELECT 1 FROM `Order` WHERE box_number = p_box_number AND appointment_date = p_appointment_date AND appointment_time = p_appointment_time) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Бокс занят на это время';
    END IF;
    
    -- Создание заказа
    INSERT INTO `Order` (
        client_id, 
        car_vin, 
        worker_snils, 
        autoservice_id, 
        box_number, 
        order_status, 
        order_summ, 
        order_issue_date, 
        appointment_date, 
        appointment_time
    ) VALUES (
        p_client_id, 
        p_car_vin, 
        p_worker_snils, 
        1, 
        p_box_number, 
        'Принят', 
        p_order_summ, 
        CURDATE(), 
        p_appointment_date, 
        p_appointment_time
    );
    
    SET v_order_id = LAST_INSERT_ID();
    SET v_services = p_service_ids;
    
    -- Добавление услуг в заказ
    WHILE LENGTH(v_services) > 0 DO
        SET v_pos = LOCATE(',', v_services);
        IF v_pos = 0 THEN
            SET v_service_id = v_services;
            SET v_services = '';
        ELSE
            SET v_service_id = SUBSTRING(v_services, 1, v_pos - 1);
            SET v_services = SUBSTRING(v_services, v_pos + 1);
        END IF;
        
        INSERT INTO Includes (service_id, order_id) VALUES (v_service_id, v_order_id);
    END WHILE;
    
    COMMIT;
END//
DELIMITER ;

-- ==============================================================
-- Конец файла
-- ==============================================================