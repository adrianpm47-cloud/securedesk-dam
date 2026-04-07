# SecureDesk DAM

## Requisitos
- XAMPP instalado
- Apache en ejecución

## Ubicación del proyecto
Colocar la carpeta en:
C:\xampp\htdocs\securedesk-dam

## Arrancar el proyecto
1. Abrir XAMPP Control Panel
2. Iniciar Apache
3. Abrir en el navegador:
   http://localhost/securedesk-dam/

## Estructura
- /public  -> punto de entrada web (index.php)
- /app     -> lógica de la aplicación
- /views   -> vistas/plantillas
- /db      -> base de datos SQLite y scripts
- /docs    -> documentación del proyecto

## Base de datos (SQLite)

La aplicación utiliza una base de datos local SQLite.

Archivo de base de datos:
db/securedesk.sqlite

Configuración:
app/config.php

Conexión:
app/db.php

Para comprobar que la conexión funciona en local:

1. Iniciar Apache desde XAMPP.
2. Abrir en el navegador:

http://localhost/securedesk-dam/public/db-test.php

Si aparece el mensaje "Conexión OK", la base de datos está correctamente configurada.

## Inicialización de la base de datos

Existe un script de inicialización para crear las tablas base del sistema.

Archivo:

db/db_init.php

Para crear las tablas, abrir en el navegador:

http://localhost/securedesk-dam/db/db_init.php

---

## Tablas iniciales

Se crean las siguientes tablas:

### Tabla users
- id
- username
- password_hash
- role
- created_at

### Tabla tickets
- id
- title
- description
- status
- priority
- created_by
- created_at

Estas tablas se usarán como base del sistema SecureDesk y se ampliarán en semanas posteriores.

## Pantalla Home y navegación básica

La aplicación dispone de una pantalla inicial accesible desde el punto de entrada público.

Punto de entrada:

public/index.php

La pantalla principal muestra el título:

SecureDesk DAM

Existe un menú de navegación básico con los siguientes enlaces:

- Home
- Login
- Tickets

Aunque las pantallas de Login y Tickets todavía no están implementadas, la navegación base está preparada para su desarrollo en las siguientes tareas.

http://localhost/securedesk-dam/public/index.php

## Usuarios iniciales y roles

La tabla users se utiliza para la autenticación del sistema.

Roles definidos:

- admin
- tecnico
- lector

Se ha creado un script de inicialización de usuarios:

db/seed_users.php

Este script crea tres usuarios iniciales (uno por cada rol) utilizando contraseñas cifradas con password_hash.

Usuarios creados:

- admin (rol: admin)
- tecnico (rol: tecnico)
- lector (rol: lector)

## Login y validación de usuarios

Se ha implementado un sistema de inicio de sesión utilizando credenciales almacenadas en la base de datos SQLite.

Pantalla de login:

public/index.php?page=login

El formulario solicita usuario y contraseña y valida los datos contra la tabla users.

La verificación de contraseñas se realiza mediante funciones seguras de PHP:

- password_hash (para almacenar contraseñas cifradas)
- password_verify (para comprobar la contraseña introducida)

La lógica de autenticación se encuentra en:

app/auth.php

Si el usuario y la contraseña son correctos, se inicia una sesión y se almacena el usuario autenticado.

Si las credenciales no son válidas, se muestra un mensaje de error en la pantalla de login.

Usuarios de prueba disponibles (creados previamente):

- admin
- tecnico
- lector

Este sistema no guarda contraseñas en texto plano y queda preparado para la gestión de roles en tareas posteriores.

## Implementación de sesión y logout

Se ha implementado un sistema de gestión de sesión que permite mantener al usuario autenticado mientras navega por la aplicación.

Al iniciar sesión correctamente, la información del usuario se almacena en la variable de sesión `$_SESSION['user']`.

Se han protegido las páginas privadas del sistema (por ejemplo, la sección de Tickets), de modo que si un usuario no autenticado intenta acceder a ellas, es redirigido automáticamente a la pantalla de login.

También se ha implementado una acción de logout que:

- Elimina las variables de sesión.
- Destruye la sesión activa.
- Redirige al usuario al login.

Con esta implementación, la aplicación mantiene la sesión activa durante la navegación y garantiza que solo los usuarios autenticados puedan acceder a las zonas privadas.

## Control de acceso por rol (guard/middleware simple)

Se ha implementado un sistema de control de acceso basado en roles para limitar las acciones de cada usuario.

Roles definidos:
- admin
- tecnico
- lector

Se ha creado un guard (middleware simple) que:
- Obliga a iniciar sesión para acceder a páginas privadas.
- Verifica el rol del usuario antes de permitir el acceso a ciertas rutas.

Permisos aplicados:
- Admin: acceso total y acceso a la zona “Usuarios”.
- Técnico: acceso a Tickets con permisos de ver/crear/editar.
- Lector: acceso a Tickets solo en modo lectura (sin crear/editar).

Si un usuario intenta acceder a una ruta sin permisos, el sistema bloquea el acceso con respuesta 403 (Acceso denegado).

## Menú dinámico por rol y página "Mi cuenta"

Se ha mejorado la experiencia de usuario adaptando la navegación según el rol del usuario autenticado.

El menú muestra diferentes opciones en función del perfil:

- Admin:
  - Acceso a Home
  - Tickets
  - Crear ticket
  - Usuarios
  - Mi cuenta
- Técnico:
  - Acceso a Home
  - Tickets
  - Crear ticket
  - Mi cuenta
- Lector:
  - Acceso a Home
  - Tickets
  - Mi cuenta

La visibilidad de cada opción se controla dinámicamente desde el layout en función del rol almacenado en la sesión.

Se ha creado la página "Mi cuenta", accesible únicamente con sesión activa, donde se muestran:

- Nombre de usuario (username)
- Rol del usuario (role)

Además, se ha configurado una redirección automática tras el login:

- Admin → Home (dashboard básico)
- Técnico/Lector → Tickets

Con esta mejora, la navegación se adapta al perfil del usuario, mejorando la usabilidad y coherencia del sistema.

## Modelo definitivo de tickets (tabla tickets)

Se ha actualizado la tabla `tickets` para soportar la gestión real de incidencias.

La tabla incluye los campos:

- id
- title
- description
- category
- status
- priority
- created_by
- assigned_to
- created_at
- updated_at

Se han definido restricciones de valores válidos mediante `CHECK` en SQLite:

- status: nuevo, en_proceso, resuelto
- priority: baja, media, alta, critica

La creación/actualización de la estructura se realiza desde el script:

db/db_init.php

(En entorno local, la tabla `tickets` se recrea para asegurar el modelo definitivo.)

## Listado de tickets con filtros

Se ha implementado la pantalla de listado de tickets en la ruta `/?page=tickets`, protegida por sesión (solo usuarios autenticados).

El listado muestra las columnas:
- Título
- Estado
- Prioridad
- Asignado
- Fecha (created_at)

Se han añadido filtros básicos por:
- Estado (nuevo, en_proceso, resuelto)
- Prioridad (baja, media, alta, critica)

Los resultados se ordenan por fecha de creación en orden descendente (más recientes primero).


## Creación de tickets (solo Admin y Técnico)

Se ha implementado la funcionalidad de creación de tickets mediante un formulario accesible desde la ruta:

/?page=ticket_new

Validaciones aplicadas:
- El título es obligatorio.
- La categoría es obligatoria.
- La prioridad debe ser una de las permitidas: baja, media, alta, critica.

Al crear un ticket:
- El campo `created_by` se asigna automáticamente con el ID del usuario autenticado.
- El estado inicial se establece como `nuevo`.
- Se registra la fecha de creación en `created_at`.

Control de acceso:
- Solo los roles Admin y Técnico pueden crear tickets.
- El rol Lector queda bloqueado mediante control de acceso por rol (403).

Tras la creación correcta, el sistema redirige al listado de tickets mostrando un mensaje de confirmación.


## Detalle de ticket (todos) y edición (Admin/Técnico)

Se ha implementado la pantalla de detalle de ticket accesible desde `/?page=ticket&id=...`, visible para todos los usuarios autenticados (Admin, Técnico y Lector).

En el detalle se muestran los datos principales del ticket (título, categoría, estado, prioridad, asignado, fechas y descripción).

Edición restringida:
- Solo Admin y Técnico pueden acceder a la edición mediante `/?page=ticket_edit&id=...`.
- Se permite modificar: estado, prioridad, descripción y usuario asignado.
- En cada modificación se actualiza el campo `updated_at` con la fecha/hora actual.

El rol Lector puede ver el detalle pero queda bloqueado para edición mediante el control de acceso por rol (403).

## Adjuntos en tickets (listado y descarga con permisos)

Se ha implementado soporte de adjuntos por ticket mediante la tabla `ticket_attachments`, que almacena:
- ticket_id
- nombre original del archivo
- nombre almacenado en disco
- tamaño
- usuario que sube el archivo
- fecha de subida

En el detalle del ticket se listan los adjuntos mostrando: nombre, tamaño, fecha y subido por, incluyendo enlace de descarga.

La descarga está controlada desde PHP y solo se permite a usuarios autenticados.

Permisos por rol:
- Admin/Técnico: pueden ver, descargar y subir adjuntos.
- Lector: puede ver y descargar adjuntos, pero no dispone de opción de subida.

## Asignación de tickets (assigned_to)

Se ha implementado la asignación de tickets mediante el campo `assigned_to`.

- En la pantalla de edición del ticket se muestra un selector “Asignado a”.
- El selector carga usuarios de la base de datos filtrando por rol `tecnico`.
- Al guardar cambios, el valor se almacena en `tickets.assigned_to`.
- La asignación se muestra en el listado de tickets (columna Asignado) y en el detalle del ticket.

Permisos:
- Admin y Técnico pueden asignar/modificar la asignación.
- Lector solo puede ver la asignación, sin editar.

## Tabla ticket_comments

Se ha creado la tabla `ticket_comments` para almacenar comentarios asociados a cada ticket.

Campos:
- id (PK)
- ticket_id (FK → tickets.id)
- user_id (FK → users.id)
- comment (texto del comentario)
- created_at (fecha/hora de creación)

Relaciones:
- ticket_id referencia a tickets con ON DELETE CASCADE.
- user_id referencia a users con ON DELETE CASCADE.

La tabla queda preparada para implementar comentarios visibles dentro del detalle del ticket.

## Comentarios en tickets (Admin/Técnico)

Se ha implementado un sistema de comentarios asociado a cada ticket utilizando la tabla `ticket_comments`.

- En el detalle del ticket se listan los comentarios con autor y fecha.
- Admin y Técnico disponen de un formulario “Añadir comentario”.
- Se valida que el comentario no esté vacío.
- Al guardar se registra `user_id` del usuario logueado y `created_at`.

Permisos:
- Admin/Técnico: pueden crear comentarios.
- Lector: solo puede visualizar comentarios (sin escritura).

## Historial de cambios críticos (t trazabilidad mínima)

Se ha añadido trazabilidad mínima para cambios críticos de un ticket mediante la tabla `ticket_changes`.

Cambios registrados:
- status
- priority
- assigned_to

En cada edición del ticket:
- Se comparan los valores anteriores con los nuevos.
- Por cada cambio detectado se inserta un registro con: quién (user_id), qué campo cambió, valor anterior, valor nuevo y fecha/hora.

En el detalle del ticket se muestra un historial simple con estos cambios, permitiendo revisar la evolución del ticket.

## Tabla audit_logs (auditoría)

Se ha creado la tabla `audit_logs` para registrar acciones relevantes realizadas por usuarios dentro de la aplicación.

Campos:
- id (PK)
- user_id (FK → users.id, nullable, ON DELETE SET NULL)
- action (acción realizada)
- entity (entidad afectada: ticket, comment, attachment, etc.)
- entity_id (id del elemento afectado)
- details (detalles adicionales)
- ip (opcional: origen)
- created_at (fecha/hora del evento)

La tabla queda lista para registrar eventos de auditoría en tareas posteriores.

## Auditoría automática de acciones clave

Se ha implementado registro automático en la tabla `audit_logs` para las siguientes acciones:

- Login
- Logout
- Creación de ticket
- Edición de ticket (cambios críticos)
- Añadir comentario

Cada registro almacena:
- user_id
- action
- entity
- entity_id
- details
- ip
- created_at

La auditoría se genera automáticamente mediante la función `audit_log()` integrada en el controlador principal.

## Panel de auditoría (solo Admin)

Se ha creado una pantalla de auditoría accesible desde `/?page=audit`, restringida únicamente al rol Admin.

La pantalla muestra los registros de `audit_logs` con:
- fecha/hora
- usuario
- acción
- entidad (y entity_id)
- detalle

Incluye filtros básicos:
- por usuario
- por acción

Los resultados se ordenan por fecha (más recientes primero) y se limita la salida a los últimos 200 registros.

## CSRF + validaciones estrictas + sanitización (XSS)

Se ha implementado protección CSRF para formularios críticos:
- login
- crear ticket
- editar ticket
- añadir comentario
- (extra) subida de adjuntos

Se ha añadido el helper `app/csrf.php` con:
- `csrf_token()`, `csrf_field()` y `csrf_validate()`

Validaciones estrictas:
- título obligatorio y con límite de longitud
- categoría obligatoria
- estado y prioridad solo aceptan valores válidos
- comentario obligatorio y con límite de longitud

Sanitización (anti XSS):
- Se mantiene salida escapada con `htmlspecialchars()` en descripción y comentarios.

## Anti fuerza bruta: limitación de intentos de login

Se ha implementado una limitación básica de intentos para proteger el login ante fuerza bruta.

- Se registra intentos fallidos por usuario (username) y por IP.
- Tras 5 fallos, se bloquea durante 5 minutos.
- En login correcto se reinician contadores.
- Se registran eventos en `audit_logs`:
  - lockout: cuando se activa el bloqueo
  - blocked: cuando se intenta loguear estando bloqueado
  - login/logout: inicio y cierre de sesión

  ## Tabla ticket_attachments

Se ha creado la tabla `ticket_attachments` para registrar archivos adjuntos asociados a tickets.

Estructura:

- id (PK)
- ticket_id (FK → tickets.id, ON DELETE CASCADE)
- uploaded_by (FK → users.id, ON DELETE SET NULL)
- file_name (nombre original del archivo)
- file_path (ruta física en servidor)
- mime_type (tipo MIME del archivo)
- size (tamaño en bytes)
- created_at (fecha de subida)

La tabla permite mantener integridad referencial y trazabilidad completa de los adjuntos.

## Sistema de almacenamiento de adjuntos

Se ha implementado una estructura organizada y segura para el almacenamiento de archivos adjuntos:

- Carpeta base: `/uploads`
- Subcarpetas por ticket: `/uploads/ticket_{id}/`
- Renombrado seguro de archivos (random + timestamp)
- Ruta relativa almacenada en BD
- Protección de acceso directo mediante `.htaccess`
- Descarga controlada desde `attachment_download`
- Control de acceso por rol

Este sistema mejora la seguridad, la organización y la escalabilidad del proyecto.

## Subida de adjuntos en tickets

Se ha implementado un sistema de subida de evidencias en el detalle del ticket.

Características:

- Formulario de subida integrado en el ticket
- Solo disponible para roles Admin y Técnico
- Archivos almacenados en `/uploads/ticket_{id}/`
- Renombrado seguro de archivos
- Registro en la tabla `ticket_attachments`
- Descarga controlada mediante la aplicación

Esto permite adjuntar evidencias o documentación relevante a cada incidencia.

## Reglas de seguridad para adjuntos

Se han implementado reglas básicas de seguridad para la subida de evidencias.

Medidas aplicadas:

- Tamaño máximo permitido: 5 MB
- Extensiones permitidas: png, jpg, jpeg, pdf, txt, log, csv
- Validación de tipo MIME real mediante finfo
- Renombrado seguro del archivo
- Organización por ticket en /uploads/ticket_{id}/
- Mensajes claros en caso de error

Estas medidas evitan la subida de archivos peligrosos o demasiado grandes.

## Listado y descarga de adjuntos en tickets

En el detalle del ticket se listan los adjuntos asociados mostrando:
- nombre (file_name)
- tamaño (size)
- fecha (created_at)
- subido por (username)

La descarga se realiza de forma controlada mediante:
- `index.php?page=attachment_download&id=...`

Requisitos y permisos:
- Usuarios logueados pueden descargar.
- Admin/Técnico: pueden ver/descargar y también subir evidencias.
- Lector: solo puede ver y descargar (no puede subir).

## Auditoría de exportaciones

Se ha implementado el registro automático de exportaciones en la tabla `audit_logs`.

Cada vez que un usuario exporta un informe (HTML, CSV o PDF), el sistema registra:

- usuario que realizó la exportación
- tipo de informe exportado
- fecha y hora
- dirección IP

Esto permite mantener trazabilidad de las descargas de información del sistema.

## Exportación de ticket a informe HTML

Se ha implementado una funcionalidad de exportación de tickets a informe HTML accesible desde el detalle del ticket mediante la acción:

- `index.php?page=ticket_report&id={id}`

El informe incluye:

- datos principales del ticket (título, estado, prioridad, asignado, fechas)
- descripción
- comentarios en orden cronológico
- historial de cambios críticos
- listado de adjuntos (sin incrustar archivos)

Características:

- generación en una sola acción desde el detalle del ticket
- formato HTML imprimible
- sanitización de salida con `htmlspecialchars()`
- registro automático de la exportación en `audit_logs`

Auditoría:
- acción: `export`
- entidad: `report`
- detalle: `Exportación informe HTML ticket`

## Cabecera de informe con branding y metadatos

Se ha mejorado el informe HTML del ticket añadiendo una cabecera profesional que identifica el origen del documento.

La cabecera incluye:

- nombre del sistema: **SecureDesk DAM**
- identificador del ticket
- usuario que genera el informe
- fecha y hora de generación

Esta cabecera aparece en la parte superior del informe HTML generado desde:

index.php?page=ticket_report&id={id}

El objetivo es mejorar la presentación del informe y aportar información contextual que permita identificar cuándo y por quién se ha generado el documento.

El informe mantiene además todas las secciones implementadas anteriormente:

- datos del ticket
- descripción
- comentarios
- historial de cambios críticos
- listado de adjuntos

## Exportación CSV del listado de tickets

Se ha implementado una funcionalidad que permite exportar el listado de tickets del sistema en formato CSV.

Desde la vista de listado de tickets se ha añadido un botón **Export CSV**, que genera automáticamente un archivo descargable con los datos principales de todos los tickets almacenados en la base de datos.

El archivo CSV incluye las siguientes columnas:

- id
- title
- status
- priority
- assigned_to
- created_at

Para obtener el nombre del usuario asignado se realiza una consulta con **LEFT JOIN** entre las tablas `tickets` y `users`.

La exportación se realiza mediante PHP utilizando la función `fputcsv()`, que permite generar archivos CSV de forma automática.

Además, cada exportación queda registrada en la tabla `audit_logs` para mantener trazabilidad de las acciones realizadas por los usuarios.

Ruta utilizada para la exportación:

index.php?page=export_csv

## Generación de PDF del informe del ticket

Se ha implementado una solución simple para generar el PDF del informe del ticket a partir del informe HTML ya existente.

El proceso funciona de la siguiente forma:

- desde el detalle del ticket se accede al informe HTML
- el informe incluye un botón **Imprimir / Guardar PDF**
- el usuario utiliza la función de impresión del navegador para guardar el documento como PDF en local

Ventajas de esta solución:

- no requiere librerías externas
- reutiliza el informe HTML ya implementado
- mantiene un formato legible y estructurado
- permite guardar el PDF localmente
- sigue registrando la exportación en `audit_logs`

La vista utilizada es:

`index.php?page=ticket_report&id={id}`

y el PDF se genera desde el navegador mediante la opción **Guardar como PDF**.

## Dashboard con KPIs básicos

Se ha implementado un dashboard en la portada (`home.php`) que muestra métricas rápidas del sistema.

Incluye:

- contador total de tickets
- contador por estado:
  - nuevo
  - en_proceso
  - resuelto
- contador por prioridad:
  - baja
  - media
  - alta
  - critica
- fecha/hora de actualización del panel

Los datos se obtienen directamente desde la tabla `tickets` mediante consultas agrupadas (`GROUP BY`).

## Distribución de tickets en dashboard

Se ha ampliado el dashboard de la portada para mostrar la distribución de tickets mediante tablas simples.

Se incluyen:

- distribución por categoría:
  - phishing
  - malware
  - permisos
  - otros

- distribución por estado:
  - nuevo
  - en_proceso
  - resuelto

La información se obtiene directamente desde la tabla `tickets` mediante consultas SQL agrupadas con `GROUP BY`.

De esta forma el dashboard ofrece una visualización sencilla y rápida del reparto de incidencias del sistema.

## Vistas rápidas en el dashboard

Se han añadido accesos rápidos en el dashboard para visualizar tickets que requieren atención inmediata.

Vistas implementadas:

- **Prioridad crítica**  
  Enlace directo al listado filtrado por `priority = critica`

- **Sin asignar**  
  Enlace directo al listado filtrado por tickets con `assigned_to IS NULL`

Estas vistas se acceden con un clic desde la portada y reutilizan la vista general de tickets con filtros GET.

## Búsqueda simple de tickets

Se ha ampliado la vista de listado de tickets (`views/tickets.php`) para permitir realizar búsquedas por texto.

La búsqueda se realiza mediante un campo `q` en la URL y permite localizar tickets por:

- título (`title`)
- descripción (`description`)

Además, esta búsqueda se puede combinar con los filtros ya existentes:

- estado
- prioridad
- asignación (sin asignar)

Ejemplo de uso:

`index.php?page=tickets&q=impresora&status=en_proceso&priority=alta`

La consulta SQL utiliza `LIKE` sobre los campos `title` y `description`, manteniendo el resto de filtros aplicados mediante condiciones `AND`.

De esta forma el listado de tickets permite localizar incidencias de forma rápida y flexible.

## Auditoría ligera de uso (dashboard y búsquedas)

Se ha implementado un sistema de auditoría ligera para registrar acciones de consulta relevantes.

Se registran los siguientes eventos:

- acceso al dashboard (`view_dashboard`)
- ejecución de búsquedas en tickets (`search`)

Para las búsquedas se almacena el texto introducido por el usuario en el campo `details`.

Ejemplo:
"Búsqueda: impresora"

Los registros se almacenan en la tabla `audit_logs`, incluyendo el usuario que realiza la acción y la fecha.

La auditoría completa sigue estando restringida al rol Admin.

## Verificación de permisos por rol

Se ha comprobado la matriz de permisos del sistema para los tres roles disponibles:

### Admin
Puede acceder a todas las funcionalidades:
- tickets
- creación y edición
- comentarios
- adjuntos
- exportaciones
- auditoría
- usuarios

### Técnico
Puede gestionar tickets pero no funciones administrativas:
- ver, crear y editar tickets
- añadir comentarios
- subir y descargar adjuntos
- exportar informes
- no puede acceder a auditoría ni usuarios

### Lector
Tiene acceso solo de lectura:
- ver tickets
- ver comentarios
- descargar adjuntos
- exportar si está permitido
- no puede crear, editar, comentar ni subir adjuntos
- no puede acceder a auditoría ni usuarios

También se han probado accesos directos a URLs restringidas, verificando que el sistema bloquea correctamente el acceso cuando el rol no tiene permisos.

## Verificación de auditoría

Se ha realizado una comprobación completa del sistema de auditoría (`audit_logs`) para validar que registra correctamente las acciones clave del sistema.

Acciones verificadas:
- login
- logout
- creación de tickets
- edición de tickets
- comentarios
- exportaciones (HTML y CSV)
- subida y descarga de adjuntos (si están registradas en la implementación actual)

Para cada acción se ha comprobado:
- usuario que la realiza
- tipo de acción
- entidad afectada
- detalle descriptivo
- fecha y hora

Las pruebas confirman que la auditoría mantiene trazabilidad coherente de las acciones relevantes del sistema.

## Pruebas de adjuntos ##

Se han realizado pruebas para validar la seguridad del sistema de subida de archivos.

Pruebas realizadas:
Subida de archivos permitidos (pdf, png, txt)
Intento de subida de archivos no permitidos (exe, js)
Prueba de límite de tamaño (máx 5MB)
Resultados:
Archivos válidos → se suben correctamente
Archivos no permitidos → bloqueados
Archivos grandes → bloqueados

El sistema cumple las reglas de seguridad establecidas

## Robustez y manejo de errores

Se ha mejorado la robustez de la aplicación incorporando respuestas claras ante errores comunes.

Mejoras implementadas:

- manejo de ticket no encontrado con página simple de error
- manejo de acceso sin permisos con mensaje claro de “Acceso denegado”
- reducción de errores visibles mediante una vista de error simple reutilizable

Se ha creado la vista:

`views/error.php`

Esto mejora la estabilidad y la experiencia de usuario, evitando caídas visibles o mensajes técnicos innecesarios.

## Mejora extra de seguridad: expiración de sesión

Se ha implementado una expiración automática de sesión por inactividad.

Funcionamiento:
- si el usuario permanece inactivo durante 15 minutos, la sesión se cierra automáticamente
- al intentar acceder de nuevo a la aplicación, el sistema redirige al login
- se muestra un mensaje indicando que la sesión ha expirado por inactividad

Esto reduce el riesgo de accesos no autorizados si un usuario deja la sesión abierta en un equipo compartido.

## Ejecución local del proyecto

### Requisitos
- Windows
- XAMPP con Apache y PHP
- SQLite habilitado en PHP

### Instalación
1. Copiar la carpeta `securedesk-dam` dentro de:
   `C:\xampp\htdocs\`

2. Iniciar Apache desde XAMPP

3. Comprobar que existe:
   - `db/securedesk.sqlite`
   - `uploads/`

4. Abrir en navegador:
   `http://localhost/securedesk-dam/public/`

---

### Estructura mínima necesaria
- `app/`
- `db/`
- `public/`
- `views/`
- `uploads/`
- `docs/`

---

### Base de datos
La base de datos SQLite se encuentra en:

`db/securedesk.sqlite`

Si fuera necesario, puede recrearse mediante:

`db/db_init.php`

---

### Carpetas de adjuntos
Los archivos subidos se almacenan en:

`/uploads/ticket_{id}/`

---

### Estado final
El proyecto queda preparado para ejecutarse en local sin errores.

## Ejecución local del proyecto

### Requisitos
- Windows
- XAMPP con Apache y PHP
- SQLite habilitado en PHP

### Instalación
1. Copiar la carpeta `securedesk-dam` dentro de:
   `C:\xampp\htdocs\`

2. Iniciar Apache desde XAMPP

3. Comprobar que existe:
   - `db/securedesk.sqlite`
   - `uploads/`

4. Abrir en navegador:
   `http://localhost/securedesk-dam/public/`

---

### Estructura mínima necesaria
- `app/`
- `db/`
- `public/`
- `views/`
- `uploads/`
- `docs/`

---

### Base de datos
La base de datos SQLite se encuentra en:

`db/securedesk.sqlite`

Si fuera necesario, puede recrearse mediante:

`db/db_init.php`

---

### Carpetas de adjuntos
Los archivos subidos se almacenan en:

`/uploads/ticket_{id}/`

---

### Estado final
El proyecto queda preparado para ejecutarse en local sin errores.

## Guion de demo

Se ha preparado un guion breve para presentar el funcionamiento del sistema SecureDesk DAM sin improvisar.

Orden de la demo:
1. Login como Admin y mostrar auditoría
2. Login como Técnico y gestionar un ticket
3. Añadir comentario y subir evidencia
4. Exportar informe del ticket
5. Login como Lector y demostrar acceso solo lectura

Este guion permite enseñar las funcionalidades principales del sistema en una presentación breve de 5 a 7 minutos.

## Ensayo completo de la demo

### Descripción
Se ha realizado una prueba completa del sistema SecureDesk DAM simulando una demo real para verificar que todas las funcionalidades funcionan correctamente antes de la entrega.

---

### Prueba realizada

Se ha seguido el flujo completo de uso del sistema:

1. Crear un ticket
2. Asignar el ticket a un técnico
3. Añadir comentarios
4. Subir un archivo adjunto
5. Cambiar el estado a resuelto

---

### Auditoría

Se ha comprobado que todas las acciones quedan registradas:

- login/logout
- creación de ticket
- cambios de estado/prioridad/asignación
- comentarios
- subida de adjuntos
- exportaciones

---

### Exportaciones

Se han probado:

- Exportación de informe HTML
- Exportación de CSV

Ambas funcionan correctamente y muestran los datos esperados.

---

### Permisos por rol

Se ha validado el comportamiento de los tres roles:

- Admin → acceso completo (incluye auditoría y usuarios)
- Técnico → gestión de tickets, comentarios y adjuntos
- Lector → solo lectura (sin edición ni subida)

---

### Resultado final

El sistema funciona correctamente en todos los escenarios probados.

La demo ha sido validada y el proyecto está listo para su entrega.



## Entrega final — Checklist de evaluación

### Descripción
Se ha realizado una revisión final completa del sistema SecureDesk DAM para comprobar que todas las funcionalidades desarrolladas cumplen los requisitos establecidos.

---

### Checklist de validación

- Login + roles → OK  
- CRUD de tickets + estados → OK  
- Comentarios → OK  
- Adjuntos con seguridad → OK  
- Auditoría → OK  
- Exportaciones (HTML/CSV) → OK  
- Dashboard y búsqueda → OK  

---

### Verificación

Se han probado todas las funcionalidades principales del sistema:

- autenticación con distintos roles  
- creación, edición y gestión de tickets  
- comentarios en tickets  
- subida y descarga de adjuntos con validaciones  
- registro de acciones en auditoría  
- exportación de datos  
- uso del dashboard y búsqueda  

---

### Entrega del proyecto

El proyecto se entrega completamente funcional en local, incluyendo:

- código fuente  
- base de datos SQLite  
- estructura de carpetas  
- configuración lista para ejecutar  

---

### Estado final

El sistema está completamente terminado, probado y listo para su entrega.