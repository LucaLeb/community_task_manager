# Task Manager Comunitario

Sistema de gestión de tareas y calendario comunitario desarrollado con PHP 8.2 puro siguiendo Clean Architecture.

## Características

- Gestión de usuarios (registro, login, roles)
- Task manager comunitario (crear, asignar, completar tareas)
- Calendario de eventos recurrentes anuales
- Sistema de notificaciones desacoplado con workers asíncronos
- API REST-ready para futura app Android
- Arquitectura limpia y mantenible

## Requisitos

- PHP >= 8.2
- MySQL >= 8.0
- Composer

## Instalación

1. Instalar dependencias:
```bash
composer install
```

2. Configurar base de datos en `config/database.php`

3. Ejecutar migraciones:
```bash
mysql -u root -p < migrations/001_create_users_table.sql
mysql -u root -p < migrations/002_create_tasks_table.sql
mysql -u root -p < migrations/003_create_calendar_events_table.sql
mysql -u root -p < migrations/004_create_notifications_table.sql
```

4. Configurar servidor web con document root en `/public`

5. Configurar cron jobs:
```bash
# Worker de notificaciones (cada minuto)
* * * * * php /path/to/cli/process_notifications.php

# Alertas de calendario (diario a las 00:05)
5 0 * * * php /path/to/cli/check_calendar_alerts.php
```

## Estructura

```
/public           - Document root
/src              - Código fuente
  /Core           - Framework mínimo
  /Controllers    - Controladores
  /Services       - Lógica de negocio
  /Repositories   - Acceso a datos
  /Models         - Entidades de dominio
/config           - Configuración
/cli              - Workers asíncronos
/migrations       - Migraciones SQL
```

## Arquitectura

Clean Architecture con separación en capas:
- **Controllers:** Orquestan requests
- **Services:** Lógica de negocio
- **Repositories:** Acceso a base de datos
- **Models:** Entidades de dominio

## Seguridad

- Prepared statements (PDO)
- CSRF protection
- Password hashing (bcrypt cost 12)
- XSS protection (htmlspecialchars)
- Rate limiting
- Sesiones seguras

## Pendiente (TODO)

- Implementar lógica de negocio en Services
- Completar queries en Repositories
- Crear vistas HTML
- Implementar middleware pipeline
- Tests unitarios e integración
