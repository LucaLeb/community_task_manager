# CLI Workers - Sistema de Notificaciones Asíncrono

Este directorio contiene los workers CLI que procesan notificaciones de forma asíncrona, desacoplada de los requests HTTP.

## Arquitectura

### Fase 1: Generación (Síncrona)
Ocurre durante el request HTTP:
- **TaskService**: Genera notificación cuando se asigna o completa una tarea
- **CalendarService**: NO genera notificaciones directamente
- Las notificaciones se insertan en la tabla `notifications` con `is_sent=0`

### Fase 2: Envío (Asíncrona)
Ocurre fuera del request HTTP via workers:
- **process_notifications.php**: Procesa y envía notificaciones pendientes
- **check_calendar_alerts.php**: Genera alertas de eventos próximos

## Workers Disponibles

### 1. process_notifications.php
**Propósito**: Procesar y enviar notificaciones pendientes

**Función**:
- Lee notificaciones con `is_sent=0`
- Las envía a través del canal configurado (web/push/email)
- Marca como `is_sent=1` tras envío exitoso
- Procesa en lotes para evitar sobrecarga

**Uso**:
```bash
# Básico
php cli/process_notifications.php

# Con límite custom
php cli/process_notifications.php --limit=50

# Modo verbose (debug)
php cli/process_notifications.php --verbose
```

**Cron Job Recomendado** (cada minuto):
```cron
* * * * * cd /path/to/project && php cli/process_notifications.php >> storage/logs/worker.log 2>&1
```

### 2. check_calendar_alerts.php
**Propósito**: Generar alertas para eventos próximos

**Función**:
- Calcula fecha actual + 90 días y + 30 días
- Busca eventos calendario que coincidan con esas fechas (month/day)
- Genera notificaciones para TODOS los usuarios activos (fan-out)
- Previene duplicados verificando si ya existe la alerta

**Uso**:
```bash
# Básico
php cli/check_calendar_alerts.php

# Modo verbose (debug)
php cli/check_calendar_alerts.php --verbose
```

**Cron Job Recomendado** (diario a las 5am):
```cron
5 0 * * * cd /path/to/project && php cli/check_calendar_alerts.php >> storage/logs/calendar-alerts.log 2>&1
```

## Configuración de Cron Jobs

### Instalación

1. Editar crontab:
```bash
crontab -e
```

2. Agregar ambos workers:
```cron
# Procesar notificaciones pendientes (cada minuto)
* * * * * cd /path/to/project && php cli/process_notifications.php >> storage/logs/worker.log 2>&1

# Revisar alertas de calendario (diario a las 5am)
5 0 * * * cd /path/to/project && php cli/check_calendar_alerts.php >> storage/logs/calendar-alerts.log 2>&1
```

3. Verificar cron activo:
```bash
crontab -l
```

### Logs

Crear directorio de logs si no existe:
```bash
mkdir -p storage/logs
```

Ver logs en tiempo real:
```bash
# Worker de notificaciones
tail -f storage/logs/worker.log

# Worker de alertas de calendario
tail -f storage/logs/calendar-alerts.log
```

## Performance y Escalabilidad

### Optimizaciones Implementadas

1. **Índices de Base de Datos**:
   - `idx_unsent` en `notifications(is_sent, created_at)` - Para `findUnsent()`
   - `idx_month_day` en `calendar_events(event_month, event_day)` - Para `findByMonthDay()`

2. **Procesamiento en Lotes**:
   - `process_notifications.php` usa `--limit` (default: 100)
   - Evita cargar miles de notificaciones en memoria

3. **Transacciones**:
   - `bulkInsert()` usa transacción para fan-out atómico
   - Rollback automático en caso de error

4. **Prevención de Duplicados**:
   - `existsForEventAndType()` verifica alertas ya generadas
   - Evita spam de notificaciones

### Monitoreo

Métricas clave a monitorear:
- Tiempo de procesamiento de workers
- Número de notificaciones procesadas por minuto
- Tasa de errores
- Tamaño de la cola (`COUNT(*) WHERE is_sent=0`)

### Escalabilidad Futura

Para >1000 usuarios concurrentes, considerar:
- **Redis/RabbitMQ**: Cola de mensajes dedicada
- **Supervisord**: Gestión de múltiples workers paralelos
- **Horizontal Scaling**: Múltiples servidores ejecutando workers
- **Push Real**: WebSockets, Firebase Cloud Messaging (FCM)

## Estructura de Notificaciones

### Tipos de Notificación

```php
// Tarea asignada
'task_assigned' => 'Nueva tarea asignada'

// Tarea completada
'task_completed' => 'Tarea completada'

// Alerta calendario 90 días
'calendar_alert_90' => 'Recordatorio de evento (90 días)'

// Alerta calendario 30 días
'calendar_alert_30' => 'Recordatorio de evento (30 días)'
```

### Campos de Notificación

```sql
id              BIGINT (alta capacidad)
user_id         INT (destinatario)
type            VARCHAR(50) (tipo de notificación)
title           VARCHAR(255) (título corto)
message         TEXT (contenido)
related_type    VARCHAR(50) ('task', 'calendar_event', etc.)
related_id      INT (ID del objeto relacionado)
is_read         TINYINT (0/1) - Para UI web
is_sent         TINYINT (0/1) - Para worker
created_at      TIMESTAMP
sent_at         TIMESTAMP (cuando se envió)
```

## Canales de Notificación

### Implementados

- **WebChannel**: Placeholder para web (notificaciones en DB, frontend las consulta)

### Futuros (Preparados)

- **PushChannel**: Push notifications móviles (FCM, APNs)
- **EmailChannel**: Notificaciones por email
- **SMSChannel**: Notificaciones por SMS

Para agregar un canal:
1. Implementar `NotificationChannelInterface`
2. Instanciar en worker
3. Configurar routing por tipo de notificación

## Troubleshooting

### Worker no ejecuta

```bash
# Verificar permisos
ls -la cli/*.php

# Dar permisos de ejecución
chmod +x cli/*.php

# Verificar cron está corriendo
systemctl status cron  # Linux
```

### Notificaciones no se envían

```bash
# Verificar notificaciones pendientes
mysql -u user -p database -e "SELECT COUNT(*) FROM notifications WHERE is_sent=0;"

# Ejecutar worker manualmente con verbose
php cli/process_notifications.php --verbose

# Ver errores
cat storage/logs/worker.log | grep ERROR
```

### Duplicados de alertas

```bash
# Limpiar alertas duplicadas (CUIDADO en producción)
mysql -u user -p database <<EOF
DELETE n1 FROM notifications n1
INNER JOIN notifications n2
WHERE n1.id > n2.id
  AND n1.related_type = 'calendar_event'
  AND n1.related_id = n2.related_id
  AND n1.type = n2.type;
EOF
```

## Testing

### Test Manual

1. Crear una tarea (genera notificación de asignación)
2. Ejecutar worker: `php cli/process_notifications.php --verbose`
3. Verificar en DB: `SELECT * FROM notifications ORDER BY id DESC LIMIT 5;`

### Test de Calendario

1. Crear evento con fecha dentro de 90 días
2. Ejecutar worker: `php cli/check_calendar_alerts.php --verbose`
3. Ejecutar procesador: `php cli/process_notifications.php --verbose`
4. Verificar fan-out (una notificación por usuario activo)

## Próximos Pasos

Para PASO 9 (Android):
- Las notificaciones ya están generándose en DB
- El worker ya las está procesando
- Solo falta:
  - Endpoint API REST `/api/notifications` (ya definido en routes)
  - PushChannel para FCM
  - Token de dispositivo en tabla users

El sistema está **100% listo para escalar**.
