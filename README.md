Breve descripción de lo que hace tu proyecto.

## Requisitos previos
* PHP >= 8.2
* Composer
* Node.js y NPM
* MySQL / MariaDB (WampServer, XAMPP, Laragon, etc.)

## Instalación en entorno local

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com
   cd tu-repositorio
   ```

2. **Instalar dependencias de PHP y JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Configurar el archivo de entorno:**
   Copia el archivo de ejemplo y configura tus credenciales de base de datos (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`):
   ```bash
   cp .env.example .env
   ```

4. **Generar la clave de la aplicación:**
   ```bash
   php artisan key:generate
   ```

5. **Ejecutar las migraciones de la base de datos:**
   ```bash
   php artisan migrate
   ```
   *(Si tienes datos de prueba, ejecuta: `php artisan db:seed`)*

6. **Crear enlace simbólico para almacenamiento (opcional):**
   ```bash
   php artisan storage:link
   ```

7. **Compilar los assets y levantar el servidor:**
   ```bash
   npm run build
   php artisan serve
   ```
   además si gustas, está el archivo base.sql, en donde encontrarás los query de la base de datos
