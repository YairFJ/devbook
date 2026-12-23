# DevBook

Aplicación web tipo red social desarrollada con Laravel. Es un proyecto personal e individual para practicar el desarrollo de una aplicación con autenticación, base de datos relacional y envío de correos.

**Estado:** proyecto de aprendizaje, no terminado. Funciona en entorno local.

## Funcionalidades

- Registro, inicio de sesión y recuperación de contraseña por correo.
- Publicaciones, comentarios y likes.
- Solicitudes de amistad por correo electrónico: enviar, aceptar y rechazar.
- Eliminación y reactivación de amistades.
- Foto de perfil.

La autenticación parte de Laravel Breeze.

## Tecnologías

- PHP 8.2 y Laravel 11
- MySQL
- Blade, Tailwind CSS y Bootstrap
- Vite

## Instalación

Requisitos: PHP 8.2 o superior, Composer, Node.js y MySQL.

1. Clonar el repositorio e instalar las dependencias:

   ```bash
   git clone https://github.com/YairFJ/devbook.git
   cd devbook
   composer install
   npm install
   ```

2. Crear el archivo de configuración (en CMD de Windows, usar `copy` en lugar de `cp`):

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Crear una base de datos vacía llamada `devbook` y revisar las variables `DB_*` en `.env`.

4. Preparar la aplicación y ejecutarla:

   ```bash
   php artisan migrate
   php artisan storage:link
   npm run build
   php artisan serve
   ```

La aplicación queda disponible en `http://127.0.0.1:8000`.

## Correos

Por defecto (`MAIL_MAILER=log`) los correos no se envían: quedan en `storage/logs/laravel.log`, donde se puede copiar el enlace. Para enviarlos de verdad hay que configurar un servidor SMTP en las variables `MAIL_*`.