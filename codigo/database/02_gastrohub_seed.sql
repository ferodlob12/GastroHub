-- database/02_gastrohub_seed.sql
-- Datos iniciales de prueba de GastroHub (MySQL 8.0)
-- Incluye 2 negocios (aislamiento multi-tenant), 14 alergenos UE 1169/2011, ingredientes BEDCA,
-- 5 usuarios de prueba (Admin, Camarero, Cocinero, Repartidor y Cliente), carta, pedidos y ruta.

USE gastrohub;
SET NAMES utf8mb4;

-- 1. Negocios suscritos (SaaS multiempresa)
INSERT INTO business (id, name, slug, tax_id, address, phone, latitude, longitude, subscription_plan, is_active) VALUES
(1, 'Pizzeria & Burger La Plaza', 'la-plaza', 'B91827364', 'Calle San Pedro 18, 41620 Marchena (Sevilla)', '955842100', 37.3292000, -5.4161000, 'pro', 1),
(2, 'Taberna El Olivo Andaluz', 'el-olivo', 'B41902345', 'Avenida de la Constitucion 24, 41004 Sevilla', '954218900', 37.3861000, -5.9926000, 'starter', 1);

-- 2. Los 14 alergenos de declaracion obligatoria (Reglamento UE 1169/2011)
INSERT INTO allergen (id, code, name, icon_name) VALUES
(1, 'gluten', 'Cereales con gluten', 'wheat'),
(2, 'crustaceans', 'Crustaceos', 'shrimp'),
(3, 'eggs', 'Huevos', 'egg'),
(4, 'fish', 'Pescado', 'fish'),
(5, 'peanuts', 'Cacahuetes', 'nut'),
(6, 'soybeans', 'Soja', 'bean'),
(7, 'milk', 'Leche y lacteos (lactosa)', 'milk'),
(8, 'nuts', 'Frutos de cascara', 'almond'),
(9, 'celery', 'Apio', 'leaf'),
(10, 'mustard', 'Mostaza', 'droplet'),
(11, 'sesame', 'Granos de sesamo', 'seed'),
(12, 'sulphites', 'Dioxido de azufre y sulfitos', 'flask'),
(13, 'lupin', 'Altramuces', 'flower'),
(14, 'molluscs', 'Moluscos', 'shell');

-- 3. Estaciones de preparacion del Negocio 1
INSERT INTO station (id, business_id, name, target_prep_minutes, is_active) VALUES
(1, 1, 'Horno de Piedra', 14, 1),
(2, 1, 'Plancha y Cocina', 12, 1),
(3, 1, 'Barra y Bebidas', 5, 1),
(4, 2, 'Cocina Central', 15, 1);

-- 4. Empleados de prueba (contrasenas cifradas con BCrypt coste 10)
-- admin@laplaza.gastrohub.test      -> Admin2627!
-- camarero@laplaza.gastrohub.test   -> Camarero2627!
-- cocinero@laplaza.gastrohub.test   -> Cocinero2627!
-- repartidor@laplaza.gastrohub.test -> Repartidor2627!
-- baja@laplaza.gastrohub.test       -> Camarero2627! (cuenta desactivada para pruebas de error)
INSERT INTO employee (id, business_id, station_id, full_name, email, password_hash, role, commission_per_km, is_active) VALUES
(1, 1, NULL, 'Elena Morales (Administradora)', 'admin@laplaza.gastrohub.test', '$2y$10$Le7PH5bRNXvyRELP2Dy1m.R0tZesmc1wetunx4yZO3SGQouD62a.C', 'admin', 0.00, 1),
(2, 1, NULL, 'Carlos Ruiz (Camarero Sala)', 'camarero@laplaza.gastrohub.test', '$2y$10$DOv1WT6Ifc/Tpzm8AMn99OcpikiPZ9KW1KDPIfQ34Ax9f2KtWCoRm', 'waiter', 0.00, 1),
(3, 1, 1, 'Marta Jimenez (Cocinera Horno)', 'cocinero@laplaza.gastrohub.test', '$2y$10$H561vZx.JXDGpgXDQ7xOIeC7k5wfsxIut3nkhaqBTYf9qt4X1u6si', 'cook', 0.00, 1),
(4, 1, 2, 'Javier Ortega (Cocinero Plancha)', 'plancha@laplaza.gastrohub.test', '$2y$10$H561vZx.JXDGpgXDQ7xOIeC7k5wfsxIut3nkhaqBTYf9qt4X1u6si', 'cook', 0.00, 1),
(5, 1, NULL, 'Pablo Navarro (Repartidor)', 'repartidor@laplaza.gastrohub.test', '$2y$10$1YhqMIh59e2.GvWmsQq.Y.kOjaISvtthEXyrIV1H7l1nDQIf8JC8G', 'driver', 0.65, 1),
(6, 1, NULL, 'Empleado Inactivo Demo', 'baja@laplaza.gastrohub.test', '$2y$10$DOv1WT6Ifc/Tpzm8AMn99OcpikiPZ9KW1KDPIfQ34Ax9f2KtWCoRm', 'waiter', 0.00, 0),
(7, 2, NULL, 'Admin Taberna El Olivo', 'admin@elolivo.gastrohub.test', '$2y$10$Le7PH5bRNXvyRELP2Dy1m.R0tZesmc1wetunx4yZO3SGQouD62a.C', 'admin', 0.00, 1);

-- 5. Clientes registrados (cliente@laplaza.gastrohub.test -> Cliente2627!)
INSERT INTO customer (id, business_id, full_name, email, password_hash, phone, delivery_address, latitude, longitude, is_active) VALUES
(1, 1, 'Lucia Fernandez', 'cliente@laplaza.gastrohub.test', '$2y$10$EvxL.19PCq3k4LlF6XmOLO45H3y7mRKLRHxPx83Cqrw0/36p8y9Ha', '654321987', 'Calle Santa Clara 42, 41620 Marchena', 37.3315000, -5.4189000, 1),
(2, 1, 'Antonio Sanchez', 'antonio@cliente.test', '$2y$10$EvxL.19PCq3k4LlF6XmOLO45H3y7mRKLRHxPx83Cqrw0/36p8y9Ha', '612890345', 'Avenida Maestro Santos Ruano 15, 41620 Marchena', 37.3264000, -5.4122000, 1),
(3, 1, 'Carmen Dominguez', 'carmen@cliente.test', '$2y$10$EvxL.19PCq3k4LlF6XmOLO45H3y7mRKLRHxPx83Cqrw0/36p8y9Ha', '678441209', 'Calle Madre Carmen 8, 41620 Marchena', 37.3331000, -5.4140000, 1);

-- 6. Mesas fisicas con token QR unico
INSERT INTO dining_table (id, business_id, table_number, capacity, qr_token, is_active) VALUES
(1, 1, 1, 4, 'gh_qr_laplaza_mesa01_9f8a7b6c', 1),
(2, 1, 2, 2, 'gh_qr_laplaza_mesa02_3d4e5f6a', 1),
(3, 1, 3, 6, 'gh_qr_laplaza_mesa03_7c8b9a1d', 1),
(4, 1, 4, 4, 'gh_qr_laplaza_mesa04_2e3f4a5b', 1);

-- 7. Categorias asociadas a estaciones
INSERT INTO category (id, business_id, station_id, name, display_order, is_active) VALUES
(1, 1, 1, 'Pizzas Artesanas', 1, 1),
(2, 1, 2, 'Smash Burgers & Entrantes', 2, 1),
(3, 1, 3, 'Bebidas y Postres', 3, 1);

-- 8. Ingredientes con valores energeticos BEDCA (kcal por 100 g)
INSERT INTO ingredient (id, business_id, name, kcal_per_100g) VALUES
(1, 1, 'Masa artesana de trigo fermentada', 266.00),
(2, 1, 'Salsa de tomate natural San Marzano', 32.00),
(3, 1, 'Mozzarella fresca fior di latte', 280.00),
(4, 1, 'Jamon iberico de bellota', 335.00),
(5, 1, 'Aceite de oliva virgen extra', 884.00),
(6, 1, 'Carne vacuno madurada picada', 250.00),
(7, 1, 'Pan brioche artesano con sesamo', 310.00),
(8, 1, 'Queso cheddar curado', 402.00),
(9, 1, 'Salsa burger especial mostaza y huevo', 390.00),
(10, 1, 'Pechuga de pollo marinada', 165.00),
(11, 1, 'Mezcla de brotes verdes y tomate cherry', 24.00),
(12, 1, 'Queso crema mascarpone', 429.00),
(13, 1, 'Bizcocho savoiardi con huevo', 368.00),
(14, 1, 'Refresco cola sin azucar', 0.40);

-- 9. Relacion Ingrediente <-> Alergeno (Reglamento UE 1169/2011)
INSERT INTO ingredient_allergen (ingredient_id, allergen_id) VALUES
(1, 1),          -- Masa trigo -> Gluten
(3, 7),          -- Mozzarella -> Leche/lactosa
(7, 1), (7, 3), (7, 7), (7, 11), -- Brioche -> Gluten, Huevos, Leche, Sesamo
(8, 7),          -- Cheddar -> Leche
(9, 3), (9, 10), -- Salsa burger -> Huevos, Mostaza
(12, 7),         -- Mascarpone -> Leche
(13, 1), (13, 3);-- Bizcocho -> Gluten, Huevos

-- 10. Productos de la carta digital (vinculados al negocio mediante su categoria en 3FN)
INSERT INTO product (id, category_id, name, description, price, image_url, is_available) VALUES
(1, 1, 'Pizza Iberica de Bellota', 'Masa fermentada 48h, tomate San Marzano, mozzarella fior di latte, jamon iberico y AOVE.', 13.50, '/assets/pizza-iberica.jpg', 1),
(2, 1, 'Pizza Margherita Classica', 'Receta napolitana con tomate San Marzano, mozzarella fresca y aceite de oliva virgen extra.', 10.50, '/assets/pizza-margherita.jpg', 1),
(3, 2, 'Double Smash Burger Trufada', 'Doble disco de vacuno madurado, cheddar fundido, salsa especial en pan brioche con sesamo.', 12.90, '/assets/smash-burger.jpg', 1),
(4, 2, 'Ensalada Mediterranea de Pollo', 'Pechuga de pollo a la plancha sobre brotes tiernos, tomate cherry y AOVE (sin gluten ni lactosa).', 9.80, '/assets/ensalada-pollo.jpg', 1),
(5, 3, 'Tiramisu Casero della Nonna', 'Cremoso de mascarpone con bizcocho savoiardi empapado en espresso.', 5.50, '/assets/tiramisu.jpg', 1),
(6, 3, 'Refresco Cola Zero 33cl', 'Lata fria de refresco cero calorias.', 2.40, '/assets/cola-zero.jpg', 1);

-- 11. Composicion en gramos por producto (calculo automatico de kcal)
INSERT INTO product_ingredient (product_id, ingredient_id, quantity_grams) VALUES
(1, 1, 180.00), (1, 2, 70.00), (1, 3, 110.00), (1, 4, 45.00), (1, 5, 8.00),
(2, 1, 180.00), (2, 2, 80.00), (2, 3, 120.00), (2, 5, 8.00),
(3, 6, 180.00), (3, 7, 85.00), (3, 8, 40.00), (3, 9, 25.00),
(4, 10, 160.00), (4, 11, 150.00), (4, 5, 12.00),
(5, 12, 90.00), (5, 13, 50.00),
(6, 14, 330.00);

-- 12. Promociones y Tarjetas Regalo
INSERT INTO promotion (id, business_id, name, coupon_code, discount_type, discount_value, starts_at, ends_at, max_uses, current_uses, is_active) VALUES
(1, 1, 'Bienvenida Web 10%', 'BIENVENIDA10', 'percentage', 10.00, '2026-09-01 00:00:00', '2027-06-30 23:59:59', 200, 14, 1);

INSERT INTO gift_card (id, business_id, code, initial_balance, current_balance, expires_at, is_active) VALUES
(1, 1, 'GH-GIFT-2026-ABCD', 50.00, 34.50, '2027-12-31', 1);

-- 13. Pedidos activos y entregados en distintos estados del flujo
INSERT INTO customer_order (id, business_id, customer_id, employee_id, dining_table_id, promotion_id, source_channel, delivery_type, status, delivery_address, delivery_lat, delivery_lng, subtotal, discount_amount, total_amount, notes) VALUES
(1, 1, 1, NULL, NULL, 1, 'web', 'delivery', 'ready', 'Calle Santa Clara 42, Marchena', 37.3315000, -5.4189000, 26.40, 2.64, 23.76, 'Llamar al telefonillo 2B'),
(2, 1, 2, NULL, NULL, NULL, 'web', 'delivery', 'ready', 'Av. Maestro Santos Ruano 15, Marchena', 37.3264000, -5.4122000, 23.40, 0.00, 23.40, 'Sin cebolla'),
(3, 1, 3, 2, NULL, NULL, 'phone', 'delivery', 'ready', 'Calle Madre Carmen 8, Marchena', 37.3331000, -5.4140000, 19.00, 0.00, 19.00, 'Pago con datáfono al entregar'),
(4, 1, NULL, 2, 1, NULL, 'waiter', 'dine_in', 'preparing', NULL, NULL, NULL, 28.80, 0.00, 28.80, 'Mesa 1 terraza'),
(5, 1, NULL, NULL, 3, NULL, 'qr', 'dine_in', 'pending', NULL, NULL, NULL, 22.70, 0.00, 22.70, 'Pedido escaneado en Mesa 3'),
(6, 1, 1, NULL, NULL, NULL, 'web', 'delivery', 'delivered', 'Calle Santa Clara 42, Marchena', 37.3315000, -5.4189000, 15.90, 0.00, 15.90, NULL);

-- 14. Lineas de pedido por estacion (KDS)
INSERT INTO order_line (id, order_id, product_id, quantity, unit_price, prep_status, notes, started_at, ready_at) VALUES
(1, 1, 1, 1, 13.50, 'ready', NULL, NOW() - INTERVAL 18 MINUTE, NOW() - INTERVAL 4 MINUTE),
(2, 1, 3, 1, 12.90, 'ready', 'Punto medio', NOW() - INTERVAL 17 MINUTE, NOW() - INTERVAL 3 MINUTE),
(3, 2, 2, 1, 10.50, 'ready', NULL, NOW() - INTERVAL 15 MINUTE, NOW() - INTERVAL 2 MINUTE),
(4, 2, 3, 1, 12.90, 'ready', 'Sin cebolla', NOW() - INTERVAL 15 MINUTE, NOW() - INTERVAL 2 MINUTE),
(5, 3, 1, 1, 13.50, 'ready', NULL, NOW() - INTERVAL 14 MINUTE, NOW() - INTERVAL 1 MINUTE),
(6, 3, 5, 1, 5.50, 'ready', NULL, NOW() - INTERVAL 14 MINUTE, NOW() - INTERVAL 5 MINUTE),
(7, 4, 1, 1, 13.50, 'preparing', 'Muy crujiente', NOW() - INTERVAL 9 MINUTE, NULL),
(8, 4, 2, 1, 10.50, 'queued', NULL, NULL, NULL),
(9, 4, 6, 2, 2.40, 'ready', 'Con hielo y limon', NOW() - INTERVAL 9 MINUTE, NOW() - INTERVAL 7 MINUTE),
(10, 5, 3, 1, 12.90, 'queued', NULL, NULL, NULL),
(11, 5, 4, 1, 9.80, 'queued', 'Alino aparte', NULL, NULL),
(12, 6, 1, 1, 13.50, 'ready', NULL, NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 110 MINUTE),
(13, 6, 6, 1, 2.40, 'ready', NULL, NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 115 MINUTE);

-- 15. Pagos registrados
INSERT INTO payment (id, order_id, gift_card_id, payment_method, amount, payment_status, external_reference, paid_at) VALUES
(1, 1, NULL, 'stripe_online', 23.76, 'confirmed', 'pi_3QTestGastroHub0001', NOW() - INTERVAL 20 MINUTE),
(2, 2, 1, 'gift_card', 15.50, 'confirmed', 'GH-GIFT-2026-ABCD', NOW() - INTERVAL 18 MINUTE),
(3, 2, NULL, 'stripe_online', 7.90, 'confirmed', 'pi_3QTestGastroHub0002', NOW() - INTERVAL 18 MINUTE),
(4, 6, NULL, 'stripe_online', 15.90, 'confirmed', 'pi_3QTestGastroHub0000', NOW() - INTERVAL 2 HOUR);

-- 16. Ruta de reparto optimizada activa y sus paradas (max. 6)
INSERT INTO delivery_route (id, driver_employee_id, route_status, total_km, started_at) VALUES
(1, 5, 'planned', 4.80, NOW() - INTERVAL 2 MINUTE);

INSERT INTO route_stop (id, route_id, order_id, stop_order, estimated_km, estimated_arrival) VALUES
(1, 1, 1, 1, 1.40, NOW() + INTERVAL 6 MINUTE),
(2, 1, 3, 2, 1.50, NOW() + INTERVAL 12 MINUTE),
(3, 1, 2, 3, 1.90, NOW() + INTERVAL 19 MINUTE);

-- 17. Valoracion sobre pedido entregado
INSERT INTO review (id, order_id, rating, comment) VALUES
(1, 6, 5, 'La pizza iberica llego calentisima y pudimos seguir todo el estado desde el movil. Genial poder filtrar alergenos.');
