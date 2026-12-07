# GastroHub — Aplicación Web (Laravel Blade + Apache + MySQL 8 + phpMyAdmin)

**Grupo 01 · 2.º CFGS Desarrollo de Aplicaciones Web (Curso 2026/2027)**  
**Centro:** IES Isidro de Arcenegui y Carmona (Marchena, Sevilla)  
**Autores:** Darío García Gallego y Fernando Rodríguez Lobato  

## Arquitectura simplificada (sin Node.js)

- `app_web/`: Aplicación web completa en **PHP 8.3 + Laravel + plantillas Blade + HTML5 + CSS3 + JavaScript nativo** (sin Node.js ni compiladores externos).
- `database/`: Scripts SQL físicos para **MySQL 8.0** (`01_gastrohub_schema.sql` y `02_gastrohub_seed.sql`).
- `docker/` y `docker-compose.yml`: Contenedores listos con **Apache + PHP 8.3** (`http://localhost:8080`), **MySQL 8.0** (`3306`) y **phpMyAdmin** (`http://localhost:8081`).

## Usuarios de prueba (Establecimiento: Pizzería & Burger La Plaza)

| Rol | Correo | Contraseña | Pantalla inicial |
| --- | --- | --- | --- |
| Camarero | `camarero@laplaza.gastrohub.test` | `Camarero2627!` | `/sala` (TPV Táctil) |
| Cocinero | `cocinero@laplaza.gastrohub.test` | `Cocinero2627!` | `/cocina` (KDS Tablet) |
| Repartidor | `repartidor@laplaza.gastrohub.test` | `Repartidor2627!` | `/reparto` (Ruta Mapa) |
| Cliente | `cliente@laplaza.gastrohub.test` | `Cliente2627!` | `/carta` (Carta QR) |
| Administrador | `admin@laplaza.gastrohub.test` | `Admin2627!` | `/admin` (Panel Admin) |
