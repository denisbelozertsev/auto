-- Используем базу данных
USE autoservice;

-- Таблица автосервисов
CREATE TABLE IF NOT EXISTS Autoservice (
    autoservice_id INT AUTO_INCREMENT PRIMARY KEY,
    autoservice_name VARCHAR(100) NOT NULL,
    autoservice_address VARCHAR(1000) NOT NULL,
    autoservice_phone CHAR(11) NOT NULL
);

-- Таблица сотрудников
CREATE TABLE IF NOT EXISTS Worker (
    worker_snils CHAR(11) PRIMARY KEY,
    worker_name VARCHAR(100) NOT NULL,
    worker_position VARCHAR(50) NOT NULL,
    worker_specialization VARCHAR(100) NOT NULL
);

-- Таблица клиентов
CREATE TABLE IF NOT EXISTS Client (
    client_id INT AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(100) NOT NULL,
    client_phone CHAR(11) NOT NULL,
    client_email VARCHAR(100)
);

-- Таблица автомобилей
CREATE TABLE IF NOT EXISTS Car (
    car_vin VARCHAR(50) PRIMARY KEY,
    car_brand VARCHAR(50) NOT NULL,
    car_model VARCHAR(100) NOT NULL,
    car_year INT NOT NULL,
    client_id INT NOT NULL,
    FOREIGN KEY (client_id) REFERENCES Client(client_id) ON DELETE RESTRICT
);

-- Таблица боксов
CREATE TABLE IF NOT EXISTS Box (
    autoservice_id INT NOT NULL,
    box_number INT NOT NULL,
    box_coefficient DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (autoservice_id, box_number),
    FOREIGN KEY (autoservice_id) REFERENCES Autoservice(autoservice_id)
);

-- Таблица услуг
CREATE TABLE IF NOT EXISTS Service (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    service_description TEXT,
    service_cost DECIMAL(10,2) NOT NULL
);

-- Таблица заказов
CREATE TABLE IF NOT EXISTS `Order` (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    car_vin VARCHAR(50) NOT NULL,
    worker_snils CHAR(11) NOT NULL,
    autoservice_id INT NOT NULL,
    box_number INT NOT NULL,
    order_status ENUM('Принят', 'В работе', 'Выполнен', 'Отменен') DEFAULT 'Принят',
    order_summ DECIMAL(10,2) NOT NULL,
    order_issue_date DATE NOT NULL,
    FOREIGN KEY (client_id) REFERENCES Client(client_id),
    FOREIGN KEY (car_vin) REFERENCES Car(car_vin),
    FOREIGN KEY (worker_snils) REFERENCES Worker(worker_snils),
    FOREIGN KEY (autoservice_id, box_number) REFERENCES Box(autoservice_id, box_number)
);

-- Таблица связи заказов и услуг
CREATE TABLE IF NOT EXISTS Includes (
    service_id INT NOT NULL,
    order_id INT NOT NULL,
    PRIMARY KEY (service_id, order_id),
    FOREIGN KEY (service_id) REFERENCES Service(service_id),
    FOREIGN KEY (order_id) REFERENCES `Order`(order_id)
);

-- Таблица отзывов
CREATE TABLE IF NOT EXISTS Feedback (
    feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    feedback_issue_date DATE NOT NULL,
    feedback_mark INT CHECK (feedback_mark BETWEEN 1 AND 5),
    feedback_characteristic TEXT,
    FOREIGN KEY (order_id) REFERENCES `Order`(order_id)
);