# Contexto del Proyecto: GastroHub

## 1. ¿Qué es GastroHub?
**GastroHub** (*«La operación de tu restaurante, conectada en tiempo real»*) es una **aplicación web multiempresa (SaaS)** diseñada para digitalizar y unificar en una sola plataforma toda la operativa diaria de pymes de restauración (pizzerías, hamburgueserías, bares, cafeterías y cocinas de reparto o *dark kitchens*).

**Problema que resuelve:** los pequeños restaurantes suelen trabajar con comandas en papel, llamadas telefónicas, hojas de cálculo y plataformas de reparto externas que cobran comisiones muy altas (25 %–35 %). GastroHub centraliza todo en un flujo único sin exigir hardware propietario: funciona desde cualquier móvil, tablet o PC con navegador.

**Contexto académico y equipo:**
- **Proyecto Intermodular de 2.º DAW (Andalucía)** — IES Isidro de Arcenegui y Carmona (Marchena, Sevilla), curso 2026/2027, tutor: Javier Atoche.
- **Autores (Grupo 01):**
  - **Fernando Rodríguez Lobato:** Backend (PHP/Laravel), Base de Datos (MySQL 8.0 + phpMyAdmin) y Despliegue (Apache 2.4 + Docker en Linux Mint).
  - **Darío García Gallego:** Frontend (plantillas Laravel Blade, HTML5, CSS3 táctil, JavaScript nativo), Diseño UI/UX (Figma) y Pruebas.
- **Modelo de explotación:** 2 trabajadores autónomos en Andalucía (sin gastos de constitución de S.L., hosting compartido PHP/MySQL tipo Dinahosting Básico a 5,45 €/mes + dominio `.es`, presupuesto total estimado de 3.677,40 € incluyendo mano de obra propia; desembolso real de 77,40 €/año).

---

## 2. Los 5 roles y las 4 vistas principales
La plataforma es **multiempresa (multi-tenant)**: varios restaurantes comparten la misma aplicación pero sus datos están estrictamente aislados mediante `business_id`. Tras iniciar sesión en `/login` eligiendo establecimiento y tipo de cuenta (*Personal del local* o *Cliente*), cada rol accede automáticamente a su vista:

1. **Cliente — Vista 1: Carta Digital QR Pública (`/carta/{slug?}`) y Pedir Online (`/pedir`)**
   - **`/carta/{slug?}` (Carta Digital QR pública de solo lectura):** accesible sin iniciar sesión escaneando el código QR del local o de la mesa; muestra precios, ingredientes, **cálculo automático de kilocalorías** (datos BEDCA) y **filtro interactivo de los 14 alérgenos oficiales** (Reglamento UE 1169/2011) que oculta al instante los platos incompatibles.
   - **`/pedir` (Portal autenticado de pedido online):** permite tramitar pedidos **A domicilio** o **Para recoger**, aplicar cupones de descuento (ej. `BIENVENIDA10`), pagar online con **Stripe (modo test)**, seguir en vivo los estados del pedido y enviar una valoración final tras la entrega.

2. **Camarero — Vista 2: Panel Táctil de Sala (`/sala`)**
   - Interfaz táctil pensada para hora punta: botones grandes de mesas diferenciados por color (*Libre* en verde, *Ocupada* en naranja) exclusivamente para comandas de sala (`dine_in`).
   - Gestión de pedidos activos en sala con botones de un toque (`+ Ronda` para añadir rondas a una mesa ocupada y `COBRAR MESA` para registrar el pago y liberar la mesa).
   - Teclado táctil de **Añadir Ronda / Comanda** con selector de categoría, platos y envío directo a las estaciones de cocina KDS.

3. **Cocinero — Vista 3: Pantalla de Cocina KDS (`/cocina`)**
   - Interfaz en **modo oscuro de alto contraste** para tablets de cocina, filtrada automáticamente por la estación del cocinero (*Horno de Piedra*, *Plancha y Cocina*, *Barra y Bebidas*).
   - Tipografía grande, notas especiales resaltadas en amarillo (ej. `⚠ MUY CRUJIENTE`), semáforo de tiempo (`< 10 min` verde, `10–14 min` amarillo, `> 14 min` rojo) y un único botón gigante (`▶ EMPEZAR` / `✓ MARCAR LISTO`) que actualiza MySQL sin recargar la página mediante `fetch()`.

4. **Repartidor — Vista 4: Panel de Reparto y Ruta Optimizada (`/reparto`)**
   - Vista móvil para seleccionar hasta **6 pedidos listos a domicilio** por salida.
   - Mapa interactivo con **Leaflet + OpenStreetMap** y cálculo de ruta óptima mediante **OpenRouteService (VROOM)**.
   - Control automático de distancia total y **comisión por kilómetro** (ej. `0,65 €/km`), botón `▶ SALIR A REPARTO` y confirmación por parada (`✓ ENTREGADO`).

5. **Administrador — Panel de Gestión (`/admin`)**
   - Configuración del establecimiento, empleados, estaciones, mesas con generación de QR (**SimpleQrCode**), carta, promociones y acceso global a todas las vistas.

---

## 3. Cómo está hecha (Arquitectura y Stack Tecnológico)
Se ha optado deliberadamente por una arquitectura **MVC clásica, sencilla y fácil de explicar y desplegar** (sin Node.js, sin React, sin compiladores frontend):

- **Backend y Vistas:** **PHP 8.3** + **Laravel 13** con motor de plantillas **Blade** (`*.blade.php`).
- **Frontend:** **HTML5**, hoja de estilos táctil propia (`public/css/gastrohub.css`) y **JavaScript nativo** (`public/js/gastrohub.js`) usando la API estándar `fetch()`.
- **Autenticación y Seguridad:** Sesiones nativas de Laravel (`session('gh_user')`), regeneración de ID de sesión (`$request->session()->regenerate()`), contraseñas cifradas con **BCrypt** (`Hash::check()`), protección CSRF (`@csrf`) y middleware propio `EnsureRole.php` que valida sesión y rol permitido en cada ruta.
- **Base de Datos:** **MySQL 8.0 (InnoDB, utf8mb4)** en **3.ª Forma Normal (3FN)** con **19 tablas**, administrada visualmente con **phpMyAdmin 5.2**.
  - Tablas principales: `business`, `station`, `employee`, `customer`, `dining_table`, `category`, `product`, `ingredient`, `allergen`, `product_ingredient`, `ingredient_allergen`, `promotion`, `gift_card`, `customer_order`, `order_line`, `payment`, `delivery_route`, `route_stop` y `review`.
  - Integridad estricta con claves foráneas (`FK`), restricciones `UNIQUE`/`CHECK` y soporte transaccional ACID.
- **Bibliotecas y APIs externas:** `simplesoftwareio/simple-qrcode`, `stripe/stripe-php` (modo test), **Leaflet + OpenStreetMap** y **OpenRouteService API (VROOM)**.
- **Servidor web y despliegue:** **Docker Compose** sobre **Linux Mint 22** con 3 contenedores:
  1. `gastrohub_apache` (`php:8.3-apache` con `mod_rewrite` y `pdo_mysql`) en `http://localhost:8080`.
  2. `gastrohub_db` (`mysql:8.0`) en el puerto `3306`, con carga automática de `01_gastrohub_schema.sql` y `02_gastrohub_seed.sql`.
  3. `gastrohub_phpmyadmin` (`phpmyadmin:5.2`) en `http://localhost:8081`.

---

## 4. Estructura del código (`codigo/`)
- `codigo/app_web/app/Models/`: Modelos Eloquent (`Business`, `Employee`, `Customer`, `Product`, `CustomerOrder`, `OrderLine`, etc.).
- `codigo/app_web/app/Http/Controllers/`:
  - `AuthController.php`: login multirol con aislamiento `business_id`, validación BCrypt, control de cuenta inactiva (`is_active`), creación de sesión y logout.
  - `GastroHubController.php`: carga de datos reales de MySQL para las 4 vistas principales + panel admin y endpoint `POST /cocina/linea/{lineId}` para actualizar estados KDS en vivo.
- `codigo/app_web/app/Http/Middleware/EnsureRole.php`: control de acceso por rol.
- `codigo/app_web/routes/web.php`: rutas web (`/login`, `/carta/{slug?}`, `/pedir`, `/sala`, `/cocina`, `/reparto`, `/admin`).
- `codigo/app_web/resources/views/`: layout base (`layouts/app.blade.php`) y plantillas Blade de cada vista.
- `codigo/app_web/public/`: `css/gastrohub.css`, `js/gastrohub.js` y `img/logo-gastrohub.png`.
- `codigo/database/`: `01_gastrohub_schema.sql` (esquema físico 19 tablas) y `02_gastrohub_seed.sql` (2 negocios de prueba, 14 alérgenos UE, ingredientes BEDCA, menú y cuentas de los 5 roles + 1 cuenta inactiva).
- `codigo/docker/` y `codigo/docker-compose.yml`: configuración de Apache, PHP 8.3, MySQL 8.0 y phpMyAdmin.

---

## 5. Credenciales de prueba precargadas (`02_gastrohub_seed.sql`)
Establecimiento de prueba: **Pizzeria & Burger La Plaza** (`slug: la-plaza`)

| Rol | Correo | Contraseña | Ruta inicial |
| :--- | :--- | :--- | :--- |
| Administrador | `admin@laplaza.gastrohub.test` | `Admin2627!` | `/admin` |
| Camarero | `camarero@laplaza.gastrohub.test` | `Camarero2627!` | `/sala` |
| Cocinero (Horno) | `cocinero@laplaza.gastrohub.test` | `Cocinero2627!` | `/cocina` |
| Repartidor | `repartidor@laplaza.gastrohub.test` | `Repartidor2627!` | `/reparto` |
| Cliente | `cliente@laplaza.gastrohub.test` | `Cliente2627!` | `/pedir` |
| Cuenta inactiva (test bloqueo) | `baja@laplaza.gastrohub.test` | `Camarero2627!` | Bloqueada |

---

## 6. Estado actual del desarrollo
- **Completado (Revisión 1):** Análisis de requisitos, MER, Esquema Lógico 3FN (19 tablas), scripts SQL físicos y seed validados en MySQL 8.0, autenticación multirol extremo a extremo contra MySQL con sesiones y BCrypt, las 4 vistas principales táctiles + panel admin cargando datos reales desde la base de datos, cambio de estado en vivo en cocina KDS vía `fetch()`, y despliegue dockerizado con Apache + phpMyAdmin.
- **Pendiente para siguientes revisiones (Rev. 2 y Rev. 3):** Conectar a MySQL el resto de mutaciones de negocio (crear pedidos desde `/carta`, aceptar/cobrar desde `/sala`, cerrar entregas desde `/reparto`), ejecutar los 5 tipos de pruebas (PHPUnit, Playwright, carga y Lighthouse) y documentar el despliegue final en la máquina virtual Linux Mint.
