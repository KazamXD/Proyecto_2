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
 
   - bash: 
            git clone https://github.com/KazamXD/Proyecto_2


2. Ingresar al directorio del proyecto:

   - bash: 
            cd Proyecto_2

3. Instalar las dependencias de PHP:

   - bash: 
            composer install

4. Instalar las dependencias del frontend:

   - bash: 
            npm install

5. Crear el archivo de configuración `.env` a partir del archivo `.env.example`:

   - bash: 
            cp .env.example .env

6. Generar la clave de la aplicación:

   - bash: 
            php artisan key:generate

7. Compilar los recursos del frontend:
 
  - bash: 
            npm run build

## Configuración de la base de datos

1. Iniciar el servicio de MySQL.

2. Crear una base de datos:

    - CREATE DATABASE equipo_computo

    - CHARACTER SET utf8mb4

    - COLLATE utf8mb4_general_ci;
    
3. Configurar la conexion en el archivo .env

    - DB_CONNECTION=mysql

    - DB_HOST=127.0.0.1

    - DB_PORT=3306

    - DB_DATABASE=equipo_computo

    - DB_USERNAME=root

    - DB_PASSWORD=
    
Los datos anteriores deben completarse según la configuracion local de MySQL o MariaDB.

4. Limpiar caché:
    php artisan config:clear

5. Ejecutar la migracion y los seeders:
    php artisan migrate --seed
Este comando crea las tablas e ingresa datos de prueba con sus usuarios, contraseñas hasheadas y roles.

## Despliegue local

Una vez instaladas las dependencias y configurada la base de datos, se debe iniciar el servidor de desarrollo de Laravel.
Verificar que el servicio de MariaDB esté en ejecución.
Desde el directorio raíz del proyecto, ejecutar:

php artisan serve

Acceder al sistema desde el navegador mediante la siguiente dirección:

http://127.0.0.1:8000

Iniciar sesión con alguna de las credenciales de prueba indicadas en el siguiente apartado.
El servidor debe permanecer en ejecución mientras se utiliza el sistema. Para detenerlo, presionar Ctrl + C en la terminal.

## Credenciales de prueba

Al ejecutar los seeders se crean las siguientes cuentas de prueba:

|Rol                         |   Usuario  |           | Contraseña |
|----------------------------|------------|-----------|------------|
|Administrador               |   cadmin   |           |   123456   |
|----------------------------|------------|-----------|------------|
|Operador de Préstamos       | aoperadora |           | Prueba123! |
|----------------------------|------------|-----------|------------| 
|Usuario Estándar            |  lempleado |           | Prueba123! |
|----------------------------|------------|-----------|------------| 
|Usuario Estándar            |  minactiva |           | Prueba123! |

Cada usuario tiene acceso a las funcionalidades correspondientes a los permisos de su rol.
La cuenta minactiva permite comprobar que los usuarios desactivados no pueden iniciar sesión en el sistema.
Estas credenciales son únicamente para pruebas en el entorno local.

## Tarea programada

El sistema cuenta con una tarea programada que actualiza cada minuto el estado de los préstamos cuya fecha límite de devolución ha vencido.
Para iniciar la tarea programada, abrir una terminal adicional desde el directorio raíz del proyecto y ejecutar:

   php artisan schedule:work

   Para consultar las tareas programadas:

   php artisan schedule:list

También se puede ejecutar manualmente la actualización de préstamos retrasados:
php artisan prestamos:actualizar-retrasos
Para detener el programador, presionar Ctrl + C.

## Cola de trabajos

El sistema utiliza la base de datos para almacenar los trabajos pendientes de ejecución.
En el archivo .env debe estar configurado:

   QUEUE_CONNECTION=database

Para iniciar el procesador de trabajos, abrir una terminal adicional desde el directorio raíz del proyecto y ejecutar:

   php artisan queue:work

La terminal debe permanecer abierta mientras se utiliza el sistema.
Para consultar los trabajos que hayan fallado:

   php artisan queue:failed

Para detener el procesador de trabajos, presionar Ctrl + C.