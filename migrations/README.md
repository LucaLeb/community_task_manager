# Database Migrations

## Orden de Ejecución

Las migraciones deben ejecutarse en este orden estricto:

1. `001_create_users_table.sql` - Base (sin dependencias)
2. `002_create_tasks_table.sql` - Depende de users
3. `003_create_calendar_events_table.sql` - Depende de users
4. `004_create_notifications_table.sql` - Depende de users
5. `005_create_sessions_table.sql` - Opcional, depende de users

## Método 1: Ejecutar Todas las Migraciones

```bash
mysql -u root -p < run_all_migrations.sql
```

Este comando:
- Crea la base de datos `task_manager` si no existe
- Ejecuta todas las migraciones en orden
- Muestra el progreso de cada paso

## Método 2: Ejecutar Manualmente (Paso a Paso)

```bash
# 1. Crear base de datos
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS task_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Ejecutar migraciones en orden
mysql -u root -p task_manager < 001_create_users_table.sql
mysql -u root -p task_manager < 002_create_tasks_table.sql
mysql -u root -p task_manager < 003_create_calendar_events_table.sql
mysql -u root -p task_manager < 004_create_notifications_table.sql
mysql -u root -p task_manager < 005_create_sessions_table.sql
```

## Método 3: Cliente MySQL Interactivo

```sql
-- Conectar a MySQL
mysql -u root -p

-- Crear y usar base de datos
CREATE DATABASE IF NOT EXISTS task_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE task_manager;

-- Ejecutar cada migración
SOURCE 001_create_users_table.sql;
SOURCE 002_create_tasks_table.sql;
SOURCE 003_create_calendar_events_table.sql;
SOURCE 004_create_notifications_table.sql;
SOURCE 005_create_sessions_table.sql;

-- Verificar
SHOW TABLES;
```

## Verificar Instalación

```sql
USE task_manager;

-- Ver todas las tablas
SHOW TABLES;

-- Ver estructura de cada tabla
DESCRIBE users;
DESCRIBE tasks;
DESCRIBE calendar_events;
DESCRIBE notifications;
DESCRIBE sessions;

-- Ver índices
SHOW INDEX FROM tasks;
SHOW INDEX FROM notifications;
```

## Rollback (Desarrollo Únicamente)

**⚠️ ADVERTENCIA: Esto eliminará TODOS los datos**

```sql
DROP DATABASE IF EXISTS task_manager;
```

## Notas Importantes

1. **Encoding**: Todas las tablas usan `utf8mb4_unicode_ci` para soportar caracteres especiales
2. **Engine**: Todas las tablas usan `InnoDB` para soporte de transacciones y foreign keys
3. **Índices**: Optimizados para queries con 100 usuarios concurrentes
4. **Foreign Keys**: Configuradas con `ON DELETE CASCADE` para integridad referencial
5. **Sessions**: Tabla opcional - puede usarse file-based sessions en su lugar

## Configuración de config/database.php

Después de ejecutar las migraciones, actualizar:

```php
return [
    'host' => 'localhost',
    'port' => 3306,
    'database' => 'task_manager',
    'username' => 'root',
    'password' => 'tu_password_aqui',
    // ... resto de configuración
];
```
