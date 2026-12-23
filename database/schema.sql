CREATE DATABASE IF NOT EXISTS car_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE car_management;

CREATE TABLE IF NOT EXISTS cars (
    car_id     INT UNSIGNED PRIMARY KEY,
    car_type   ENUM('fuel','electric') NOT NULL,
    car_name   VARCHAR(100) NOT NULL,
    car_brand  VARCHAR(100) NOT NULL,
    car_price  VARCHAR(50)  NOT NULL,
    car_color  VARCHAR(50)  NOT NULL DEFAULT '',
    stock      INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fuel_cars (
    car_id            INT UNSIGNED PRIMARY KEY,
    fuel_type         VARCHAR(50)  NOT NULL,
    number_of_seats   INT UNSIGNED NOT NULL,
    mileage           INT UNSIGNED NOT NULL,
    transmission_type VARCHAR(50)  NOT NULL,
    CONSTRAINT fk_fuel_car FOREIGN KEY (car_id) REFERENCES cars(car_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS electric_cars (
    car_id           INT UNSIGNED PRIMARY KEY,
    battery_capacity DECIMAL(5,1)  NOT NULL,
    battery_warranty INT UNSIGNED  NOT NULL,
    car_range        VARCHAR(50)   NOT NULL,
    recharge_time    INT UNSIGNED  NOT NULL,
    CONSTRAINT fk_electric_car FOREIGN KEY (car_id) REFERENCES cars(car_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS purchases (
    purchase_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    car_id           INT UNSIGNED NOT NULL,
    distributor_name VARCHAR(100) NOT NULL,
    quantity         INT UNSIGNED NOT NULL,
    booked_date      DATE NOT NULL,
    purchase_date    DATE NOT NULL,
    CONSTRAINT fk_purchase_car FOREIGN KEY (car_id) REFERENCES cars(car_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales (
    sale_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    car_id        INT UNSIGNED NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    quantity      INT UNSIGNED NOT NULL,
    sale_date     DATE NOT NULL,
    CONSTRAINT fk_sale_car FOREIGN KEY (car_id) REFERENCES cars(car_id)
) ENGINE=InnoDB;
