# SIGEL - Proyecto 2

Sistema de gestión de equipos y préstamos desarrollado
en Laravel mediante la arquitectura MVC.

## Requisitos

Para instalar y ejecutar el proyecto de forma local se necesita:

- PHP.
- Composer.
- MariaDB.
- Node.js y npm.
- Git.
- Extensiones de PHP requeridas por Laravel, incluyendo PDO MySQL.

El proyecto fue desarrollado y probado con las siguientes versiones:

| Herramienta | Versión |
|-------------|---------|
| PHP         |  8.5.13 |
| Laravel     | 13.43.0 |
| Composer    |  2.11.3 |
| MariaDB     | 10.4.32 |
| Node.js     | 22.22.2 |
| npm         |  10.9.7 |

Para la gestión de la base de datos se utilizó XAMPP, aunque no es obligatorio utilizar este entorno.

Las dependencias de Laravel y del frontend se instalan mediante Composer y npm, respectivamente.

## Instalación

1. Clonar el repositorio:
 
   - bash: git clone https://github.com/KazamXD/Proyecto_2


2. Ingresar al directorio del proyecto:

   - bash: cd Proyecto_2

3. Instalar las dependencias de PHP:

   - bash: composer install

4. Instalar las dependencias del frontend:

   - bash: npm install

5. Crear el archivo de configuración `.env` a partir del archivo `.env.example`:

   - bash: cp .env.example .env

6. Generar la clave de la aplicación:

   - bash: php artisan key:generate

7. Compilar los recursos del frontend:
 
  - bash: npm run build

## Configuración de la base de datos

1. Iniciar el servicio de MySQL.

2. Crear una base de datos:
    CREATE DATABASE equipo_computo
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;
    
3. Configurar la conexion en el archivo .env
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=equipo_computo
    DB_USERNAME=root
    DB_PASSWORD=
Los datos anteriores deben completarse según la configuracion local de MySQL o MariaDB.

4. Limpiar caché:
    php artisan config:clear

5. Ejecutar la migracion y los seeders:
    php artisan migrate --seed
Este comando crea las tablas e ingresa datos de prueba con sus usuarios, contraseñas hasheadas y roles.

## Despliegue local

## Credenciales de prueba

## Tarea programada

## Cola de trabajos