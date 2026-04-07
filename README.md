# SecureDesk DAM

Aplicación web de gestión de tickets desarrollada en PHP y SQLite para entorno local, creada durante mis prácticas de desarrollo.

## Tecnologías utilizadas
- PHP
- SQLite
- HTML / CSS
- XAMPP

## Funcionalidades principales
- Sistema de autenticación con login seguro
- Gestión de sesiones y cierre de sesión
- Control de acceso por roles:
  - Admin → gestión completa
  - Técnico → gestión de tickets
  - Lector → solo visualización
- CRUD completo de tickets
- Comentarios asociados a tickets
- Subida y descarga de archivos adjuntos
- Registro de auditoría de acciones (cambios, comentarios, etc.)
- Protección básica mediante tokens CSRF

## Estructura del proyecto
- `public/` → punto de entrada de la aplicación
- `app/` → lógica de negocio (configuración, autenticación, seguridad…)
- `views/` → interfaz de usuario
- `db/` → scripts de base de datos, migraciones y seeds

## Ejecución en entorno local
1. Copiar el proyecto en:
   `C:\xampp\htdocs\securedesk-dam`
2. Iniciar Apache desde XAMPP
3. Ejecutar los scripts de base de datos (`db_init.php` y migraciones si procede)
4. Acceder en el navegador:
   http://localhost/securedesk-dam/public/

## Objetivo del proyecto
Desarrollar una aplicación web funcional desde cero, aplicando conceptos como autenticación, control de acceso por roles, gestión de datos con SQLite y organización estructurada del código.

## Aprendizajes clave
- Organización de proyectos PHP sin framework
- Gestión de usuarios y roles
- Seguridad básica en aplicaciones web (CSRF, sesiones)
- Uso de SQLite como base de datos ligera
- Implementación de sistemas de auditoría

## Posibles mejoras
- Dashboard con estadísticas
- Sistema de notificaciones
- Mejora de la interfaz (UI/UX)
- API REST
- Control más avanzado de permisos
