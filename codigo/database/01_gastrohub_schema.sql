-- database/01_gastrohub_schema.sql
-- Esquema Fisico Relacional de GastroHub para MySQL 8.0
-- Autores: Dario Garcia Gallego y Fernando Rodriguez Lobato (Grupo 01 - 2 DAW)

CREATE DATABASE IF NOT EXISTS gastrohub
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gastrohub;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS review;
DROP TABLE IF EXISTS route_stop;
DROP TABLE IF EXISTS delivery_route;
DROP TABLE IF EXISTS payment;
DROP TABLE IF EXISTS order_line;
DROP TABLE IF EXISTS customer_order;
DROP TABLE IF EXISTS gift_card;
DROP TABLE IF EXISTS promotion;
DROP TABLE IF EXISTS ingredient_allergen;
DROP TABLE IF EXISTS product_ingredient;
DROP TABLE IF EXISTS ingredient;
DROP TABLE IF EXISTS product;
DROP TABLE IF EXISTS category;
DROP TABLE IF EXISTS dining_table;
DROP TABLE IF EXISTS customer;
DROP TABLE IF EXISTS employee;
DROP TABLE IF EXISTS station;
DROP TABLE IF EXISTS allergen;
DROP TABLE IF EXISTS business;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. NEGOCIO (tenant principal del modelo SaaS multiempresa)
CREATE TABLE business (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(80) NOT NULL,
    tax_id VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    subscription_plan ENUM('starter', 'pro', 'enterprise') NOT NULL DEFAULT 'pro',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_business_slug UNIQUE (slug),
    CONSTRAINT uq_business_tax_id UNIQUE (tax_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. ALERGENO (catalogo comun de los 14 alergenos del Reglamento UE 1169/2011)
CREATE TABLE allergen (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(80) NOT NULL,
    icon_name VARCHAR(40) NOT NULL,
    CONSTRAINT uq_allergen_code UNIQUE (code),
    CONSTRAINT uq_allergen_name UNIQUE (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ESTACION (partidas o puestos de preparacion del negocio: Horno, Plancha, Barra...)
CREATE TABLE station (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL,
    target_prep_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_station_business_name UNIQUE (business_id, name),
    CONSTRAINT chk_station_prep_minutes CHECK (target_prep_minutes > 0),
    CONSTRAINT fk_station_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. EMPLEADO (administrador, camarero, cocinero asignado a estacion o repartidor)
CREATE TABLE employee (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    station_id BIGINT UNSIGNED NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'waiter', 'cook', 'driver') NOT NULL,
    commission_per_km DECIMAL(6, 2) NOT NULL DEFAULT 0.00,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_employee_business_email UNIQUE (business_id, email),
    CONSTRAINT chk_employee_commission CHECK (commission_per_km >= 0),
    CONSTRAINT fk_employee_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_employee_station FOREIGN KEY (station_id)
        REFERENCES station(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. CLIENTE (clientes registrados para pedidos web, QR o telefonicos)
CREATE TABLE customer (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    delivery_address VARCHAR(255) NULL,
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_customer_business_email UNIQUE (business_id, email),
    CONSTRAINT fk_customer_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. MESA (mesas fisicas de sala con token unico para codigo QR)
CREATE TABLE dining_table (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    table_number SMALLINT UNSIGNED NOT NULL,
    capacity TINYINT UNSIGNED NOT NULL DEFAULT 4,
    qr_token VARCHAR(64) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_dining_table_business_num UNIQUE (business_id, table_number),
    CONSTRAINT uq_dining_table_qr_token UNIQUE (qr_token),
    CONSTRAINT chk_dining_table_capacity CHECK (capacity > 0),
    CONSTRAINT fk_dining_table_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. CATEGORIA (agrupacion de productos vinculada a su estacion de preparacion)
CREATE TABLE category (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    station_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_category_business_name UNIQUE (business_id, name),
    CONSTRAINT fk_category_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_category_station FOREIGN KEY (station_id)
        REFERENCES station(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. PRODUCTO (articulos de la carta digital del negocio, vinculados al negocio por su categoria en 3FN)
CREATE TABLE product (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    price DECIMAL(8, 2) NOT NULL,
    image_url VARCHAR(255) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT chk_product_price CHECK (price >= 0),
    CONSTRAINT fk_product_category FOREIGN KEY (category_id)
        REFERENCES category(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. INGREDIENTE (componentes con densidad energetica BEDCA en kcal por 100 g)
CREATE TABLE ingredient (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    kcal_per_100g DECIMAL(7, 2) NOT NULL,
    CONSTRAINT uq_ingredient_business_name UNIQUE (business_id, name),
    CONSTRAINT chk_ingredient_kcal CHECK (kcal_per_100g >= 0),
    CONSTRAINT fk_ingredient_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. PRODUCTO_INGREDIENTE (tabla intermedia N:M con cantidad en gramos)
CREATE TABLE product_ingredient (
    product_id BIGINT UNSIGNED NOT NULL,
    ingredient_id BIGINT UNSIGNED NOT NULL,
    quantity_grams DECIMAL(8, 2) NOT NULL,
    PRIMARY KEY (product_id, ingredient_id),
    CONSTRAINT chk_prod_ing_grams CHECK (quantity_grams > 0),
    CONSTRAINT fk_prod_ing_product FOREIGN KEY (product_id)
        REFERENCES product(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_prod_ing_ingredient FOREIGN KEY (ingredient_id)
        REFERENCES ingredient(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. INGREDIENTE_ALERGENO (tabla intermedia N:M entre ingredientes y los 14 alergenos)
CREATE TABLE ingredient_allergen (
    ingredient_id BIGINT UNSIGNED NOT NULL,
    allergen_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (ingredient_id, allergen_id),
    CONSTRAINT fk_ing_all_ingredient FOREIGN KEY (ingredient_id)
        REFERENCES ingredient(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ing_all_allergen FOREIGN KEY (allergen_id)
        REFERENCES allergen(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. PROMOCION (descuentos automaticos o cupones con codigo y limite de usos)
CREATE TABLE promotion (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    coupon_code VARCHAR(40) NULL,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_value DECIMAL(8, 2) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    max_uses INT UNSIGNED NULL,
    current_uses INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_promotion_business_code UNIQUE (business_id, coupon_code),
    CONSTRAINT chk_promotion_value CHECK (discount_value > 0),
    CONSTRAINT chk_promotion_dates CHECK (ends_at >= starts_at),
    CONSTRAINT fk_promotion_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. TARJETA_REGALO (tarjetas prepago canjeables total o parcialmente)
CREATE TABLE gift_card (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(40) NOT NULL,
    initial_balance DECIMAL(8, 2) NOT NULL,
    current_balance DECIMAL(8, 2) NOT NULL,
    expires_at DATE NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_gift_card_code UNIQUE (code),
    CONSTRAINT chk_gift_card_balance CHECK (initial_balance > 0 AND current_balance >= 0 AND current_balance <= initial_balance),
    CONSTRAINT fk_gift_card_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. PEDIDO (entidad nucleo de la operacion en tiempo real)
CREATE TABLE customer_order (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NULL,
    employee_id BIGINT UNSIGNED NULL,
    dining_table_id BIGINT UNSIGNED NULL,
    promotion_id BIGINT UNSIGNED NULL,
    source_channel ENUM('waiter', 'phone', 'qr', 'web') NOT NULL,
    delivery_type ENUM('dine_in', 'takeaway', 'delivery') NOT NULL,
    status ENUM('pending', 'accepted', 'preparing', 'ready', 'out_for_delivery', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
    delivery_address VARCHAR(255) NULL,
    delivery_lat DECIMAL(10, 7) NULL,
    delivery_lng DECIMAL(10, 7) NULL,
    subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    notes VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_order_amounts CHECK (subtotal >= 0 AND discount_amount >= 0 AND total_amount >= 0),
    CONSTRAINT fk_order_business FOREIGN KEY (business_id)
        REFERENCES business(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_customer FOREIGN KEY (customer_id)
        REFERENCES customer(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_order_employee FOREIGN KEY (employee_id)
        REFERENCES employee(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_order_dining_table FOREIGN KEY (dining_table_id)
        REFERENCES dining_table(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_order_promotion FOREIGN KEY (promotion_id)
        REFERENCES promotion(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_order_business_status (business_id, status),
    INDEX idx_order_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. LINEA_PEDIDO (productos concretos de un pedido con su estado en KDS)
CREATE TABLE order_line (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(8, 2) NOT NULL,
    prep_status ENUM('queued', 'preparing', 'ready') NOT NULL DEFAULT 'queued',
    notes VARCHAR(255) NULL,
    started_at DATETIME NULL,
    ready_at DATETIME NULL,
    CONSTRAINT chk_order_line_qty CHECK (quantity > 0 AND unit_price >= 0),
    CONSTRAINT fk_order_line_order FOREIGN KEY (order_id)
        REFERENCES customer_order(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_line_product FOREIGN KEY (product_id)
        REFERENCES product(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_order_line_status (prep_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. PAGO (cobros totales o mixtos asociados a un pedido)
CREATE TABLE payment (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    gift_card_id BIGINT UNSIGNED NULL,
    payment_method ENUM('cash', 'card_pos', 'stripe_online', 'gift_card') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_status ENUM('pending', 'confirmed', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    external_reference VARCHAR(120) NULL,
    paid_at DATETIME NULL,
    CONSTRAINT chk_payment_amount CHECK (amount > 0),
    CONSTRAINT fk_payment_order FOREIGN KEY (order_id)
        REFERENCES customer_order(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_payment_gift_card FOREIGN KEY (gift_card_id)
        REFERENCES gift_card(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. RUTA (recorrido de reparto conducido por un repartidor, vinculado al negocio por el empleado en 3FN)
CREATE TABLE delivery_route (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_employee_id BIGINT UNSIGNED NOT NULL,
    route_status ENUM('planned', 'in_progress', 'completed') NOT NULL DEFAULT 'planned',
    total_km DECIMAL(7, 2) NOT NULL DEFAULT 0.00,
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    CONSTRAINT chk_route_km CHECK (total_km >= 0),
    CONSTRAINT fk_route_driver FOREIGN KEY (driver_employee_id)
        REFERENCES employee(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. PARADA_RUTA (entregas ordenadas dentro de una ruta, maximo 6 paradas)
CREATE TABLE route_stop (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    route_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    stop_order TINYINT UNSIGNED NOT NULL,
    estimated_km DECIMAL(6, 2) NOT NULL DEFAULT 0.00,
    estimated_arrival DATETIME NULL,
    delivered_at DATETIME NULL,
    CONSTRAINT uq_route_stop_order UNIQUE (route_id, stop_order),
    CONSTRAINT uq_route_stop_customer_order UNIQUE (route_id, order_id),
    CONSTRAINT chk_route_stop_limit CHECK (stop_order BETWEEN 1 AND 6),
    CONSTRAINT fk_route_stop_route FOREIGN KEY (route_id)
        REFERENCES delivery_route(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_route_stop_order FOREIGN KEY (order_id)
        REFERENCES customer_order(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. VALORACION (resena unica 1:1 opcional del cliente sobre un pedido entregado)
CREATE TABLE review (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_review_order UNIQUE (order_id),
    CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_review_order FOREIGN KEY (order_id)
        REFERENCES customer_order(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
