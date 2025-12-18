# Push Notifications - Firebase Cloud Messaging (FCM)

Sistema completo de notificaciones push para Android integrado con Firebase Cloud Messaging HTTP v1 API.

## Características

- ✅ **Sin SDKs externos** - Implementación nativa con cURL y OpenSSL
- ✅ **OAuth2 con Service Account** - Autenticación segura usando JWT RS256
- ✅ **Data Messages** - Payload controlado por la app Android (no notification)
- ✅ **Deep Linking** - Links a tareas, calendario o notificaciones
- ✅ **Token Management** - Registro, actualización y cleanup automático
- ✅ **Error Handling** - Invalidación automática de tokens permanentemente inválidos
- ✅ **Multi-canal** - Web + Push en paralelo desde workers

---

## Arquitectura

```
┌─────────────────┐
│  Android App    │ ──── FCM Token ────> POST /api/devices/register
└─────────────────┘                              │
                                                  ▼
                                           ┌──────────────┐
                                           │    users     │
                                           │  fcm_token   │
                                           └──────────────┘
                                                  │
┌─────────────────┐                              │
│  Task/Calendar  │ ──── Event ─────>  ┌─────────▼──────────┐
│     Actions     │                     │ NotificationService│
└─────────────────┘                     └─────────┬──────────┘
                                                   │
                                        Insert notifications
                                                   │
                                                   ▼
                                        ┌──────────────────┐
                                        │  notifications   │
                                        │   is_sent = 0    │
                                        └──────────────────┘
                                                   │
        ┌──────────────────────────────────────┬──┴─────────────┐
        │                                      │                │
        │  Cron: * * * * *                    │                │
        │                                      │                │
        ▼                                      ▼                ▼
┌──────────────────────┐          ┌───────────────┐  ┌─────────────────┐
│process_notifications │          │  WebChannel   │  │  PushChannel    │
│       Worker         │ ─────> │  (placeholder)│  │   (FcmService)  │
└──────────────────────┘          └───────────────┘  └────────┬────────┘
                                                                │
                                                                │ HTTP v1 API
                                                                ▼
                                                    ┌───────────────────────┐
                                                    │ FCM (Google Firebase) │
                                                    └───────────┬───────────┘
                                                                │
                                                                ▼
                                                    ┌───────────────────────┐
                                                    │    Android Device     │
                                                    └───────────────────────┘
```

---

## Setup: Configuración de Firebase

### 1. Crear Proyecto en Firebase

1. Ir a [Firebase Console](https://console.firebase.google.com/)
2. Crear nuevo proyecto (ej: "task-manager-comunitario")
3. Habilitar Google Analytics (opcional)

### 2. Registrar App Android

1. En Firebase Console → Configuración del proyecto
2. Agregar app Android
3. Ingresar package name (ej: `com.example.taskmanager`)
4. Descargar `google-services.json` → colocar en `android/app/`

### 3. Obtener Service Account (para backend)

**Opción A: Desde Firebase Console (recomendado)**

1. Firebase Console → Configuración del proyecto (⚙️)
2. Pestaña "Cuentas de servicio"
3. Click "Generar nueva clave privada"
4. Guardar archivo JSON descargado

**Opción B: Desde Google Cloud Console**

1. Ir a [Google Cloud Console](https://console.cloud.google.com/)
2. Seleccionar proyecto de Firebase
3. IAM y administración → Cuentas de servicio
4. Buscar cuenta `firebase-adminsdk-*****@*******.iam.gserviceaccount.com`
5. Crear clave → JSON → Descargar

### 4. Configurar Backend

**Guardar Service Account:**

```bash
# Copiar el archivo JSON descargado al proyecto
cp ~/Downloads/firebase-adminsdk-xxxxx.json storage/firebase-service-account.json

# Proteger el archivo (IMPORTANTE)
chmod 600 storage/firebase-service-account.json
```

**Configurar Variables de Entorno:**

Crear archivo `.env` en la raíz del proyecto:

```bash
# Firebase Cloud Messaging
FCM_ENABLED=true
FCM_PROJECT_ID=task-manager-comunitario-xxxxx
FCM_SERVICE_ACCOUNT_PATH=/full/path/to/storage/firebase-service-account.json
```

**Nota:** Puedes obtener el `PROJECT_ID` desde:
- Firebase Console → Configuración del proyecto → ID del proyecto
- O desde el archivo `firebase-service-account.json` → campo `project_id`

**Aplicar Migración:**

```bash
mysql -u root -p task_manager_db < migrations/006_add_fcm_token_to_users.sql
```

---

## API Endpoints (Device Management)

### POST /api/devices/register

Registrar o actualizar token FCM del dispositivo.

**Headers:**
```
Authorization: Bearer {jwt_token}
Content-Type: application/json
```

**Request:**
```json
{
  "fcm_token": "fJ8X9d...(152+ caracteres)...abc123"
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Device registered successfully",
  "data": {
    "fcm_token_registered": true
  }
}
```

**Response 400:**
```json
{
  "success": false,
  "error": "Invalid FCM token",
  "message": "FCM token appears to be invalid"
}
```

### POST /api/devices/unregister

Eliminar token FCM del usuario (logout, desinstalación).

**Headers:**
```
Authorization: Bearer {jwt_token}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Device unregistered successfully"
}
```

---

## Integración Android

### 1. Agregar Firebase SDK

**build.gradle (project):**
```gradle
buildscript {
    dependencies {
        classpath 'com.google.gms:google-services:4.4.0'
    }
}
```

**build.gradle (app):**
```gradle
plugins {
    id 'com.google.gms.google-services'
}

dependencies {
    implementation platform('com.google.firebase:firebase-bom:32.7.0')
    implementation 'com.google.firebase:firebase-messaging'
}
```

### 2. Obtener FCM Token

```kotlin
import com.google.firebase.messaging.FirebaseMessaging

class MainActivity : AppCompatActivity() {

    private fun registerDeviceForPush(jwtToken: String) {
        FirebaseMessaging.getInstance().token.addOnCompleteListener { task ->
            if (!task.isSuccessful) {
                Log.w(TAG, "Fetching FCM token failed", task.exception)
                return@addOnCompleteListener
            }

            val fcmToken = task.result
            Log.d(TAG, "FCM Token: $fcmToken")

            // Enviar token al backend
            sendTokenToBackend(fcmToken, jwtToken)
        }
    }

    private fun sendTokenToBackend(fcmToken: String, jwtToken: String) {
        val url = "http://your-server.com/api/devices/register"
        val json = JSONObject().apply {
            put("fcm_token", fcmToken)
        }

        val request = Request.Builder()
            .url(url)
            .addHeader("Authorization", "Bearer $jwtToken")
            .addHeader("Content-Type", "application/json")
            .post(json.toString().toRequestBody("application/json".toMediaType()))
            .build()

        client.newCall(request).enqueue(object : Callback {
            override fun onResponse(call: Call, response: Response) {
                if (response.isSuccessful) {
                    Log.d(TAG, "Device registered successfully")
                }
            }

            override fun onFailure(call: Call, e: IOException) {
                Log.e(TAG, "Failed to register device", e)
            }
        })
    }
}
```

### 3. Manejar Notificaciones (Data Messages)

**MyFirebaseMessagingService.kt:**
```kotlin
import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Intent
import android.net.Uri
import androidx.core.app.NotificationCompat

class MyFirebaseMessagingService : FirebaseMessagingService() {

    override fun onMessageReceived(remoteMessage: RemoteMessage) {
        // El backend envía solo "data" (no "notification")
        val data = remoteMessage.data

        val title = data["title"] ?: "Notificación"
        val body = data["body"] ?: ""
        val type = data["type"] ?: "default"
        val entityId = data["entity_id"] ?: ""
        val clickAction = data["click_action"] ?: "app://notifications"

        // Mostrar notificación local
        showNotification(title, body, clickAction)
    }

    private fun showNotification(title: String, body: String, clickAction: String) {
        val notificationManager = getSystemService(NOTIFICATION_SERVICE) as NotificationManager

        // Crear canal (Android 8+)
        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                "task_notifications",
                "Notificaciones de Tareas",
                NotificationManager.IMPORTANCE_HIGH
            )
            notificationManager.createNotificationChannel(channel)
        }

        // Intent para deep link
        val intent = Intent(Intent.ACTION_VIEW, Uri.parse(clickAction))
        val pendingIntent = PendingIntent.getActivity(
            this,
            0,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        // Construir notificación
        val notification = NotificationCompat.Builder(this, "task_notifications")
            .setContentTitle(title)
            .setContentText(body)
            .setSmallIcon(R.drawable.ic_notification)
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setAutoCancel(true)
            .setContentIntent(pendingIntent)
            .build()

        notificationManager.notify(System.currentTimeMillis().toInt(), notification)
    }

    override fun onNewToken(token: String) {
        super.onNewToken(token)
        Log.d(TAG, "New FCM token: $token")

        // Reenviar token al backend si el usuario está autenticado
        // (implementar según tu lógica de sesión)
    }
}
```

**AndroidManifest.xml:**
```xml
<service
    android:name=".MyFirebaseMessagingService"
    android:exported="false">
    <intent-filter>
        <action android:name="com.google.firebase.MESSAGING_EVENT" />
    </intent-filter>
</service>
```

### 4. Deep Links

Manejar deep links en actividades:

**AndroidManifest.xml:**
```xml
<activity android:name=".TaskDetailActivity">
    <intent-filter>
        <action android:name="android.intent.action.VIEW" />
        <category android:name="android.intent.category.DEFAULT" />
        <category android:name="android.intent.category.BROWSABLE" />
        <data android:scheme="app" android:host="tasks" />
    </intent-filter>
</activity>

<activity android:name=".CalendarActivity">
    <intent-filter>
        <action android:name="android.intent.action.VIEW" />
        <category android:name="android.intent.category.DEFAULT" />
        <category android:name="android.intent.category.BROWSABLE" />
        <data android:scheme="app" android:host="calendar" />
    </intent-filter>
</activity>
```

**TaskDetailActivity.kt:**
```kotlin
class TaskDetailActivity : AppCompatActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        // Obtener ID de la tarea desde deep link
        val taskId = intent.data?.pathSegments?.get(0)?.toIntOrNull()

        if (taskId != null) {
            loadTask(taskId)
        }
    }
}
```

---

## Testing

### 1. Verificar Worker

```bash
# Ejecutar worker manualmente (modo verbose)
php cli/process_notifications.php --verbose

# Output esperado:
# [2025-12-17 10:00:00] Starting notification processing (limit: 100)
# FCM push notifications enabled
# Found 3 pending notifications
#   ✓ [#1] Sent to user #5 via [web, push]: Nueva tarea asignada
#   ✓ [#2] Sent to user #3 via [web]: Tarea completada
#   ✓ [#3] Sent to user #5 via [web, push]: Alerta: Evento en 30 días
# [2025-12-17 10:00:02] Completed: 3 sent, 0 errors, 1.85s
```

### 2. Test con cURL (desde backend)

Crear script de prueba `test_fcm.php`:

```php
<?php
require_once __DIR__ . '/vendor/autoload.php';

use App\Services\Push\FcmService;

$projectId = 'your-project-id';
$serviceAccountPath = __DIR__ . '/storage/firebase-service-account.json';

$fcmService = new FcmService($projectId, $serviceAccountPath);

// Reemplazar con token real de un dispositivo
$fcmToken = 'fJ8X9d...abc123';

$result = $fcmService->sendToDevice($fcmToken, [
    'title' => 'Test Notification',
    'message' => 'This is a test from backend',
    'type' => 'default',
    'related_id' => null,
    'related_type' => null,
]);

var_dump($result);
```

Ejecutar:
```bash
php test_fcm.php
```

### 3. Logs

**Ver logs del worker:**
```bash
tail -f storage/logs/worker.log
```

**Logs de errores FCM:**
```bash
grep "FCM" storage/logs/error.log
```

---

## Formato del Payload

El backend envía **data-only messages** (no notification), para que Android tenga control total:

```json
{
  "message": {
    "token": "fJ8X9d...abc123",
    "data": {
      "title": "Nueva tarea asignada",
      "body": "Admin te asignó la tarea: Revisar documentación",
      "type": "task_assigned",
      "entity_id": "42",
      "entity_type": "task",
      "click_action": "app://tasks/42"
    },
    "android": {
      "priority": "high",
      "ttl": "86400s"
    }
  }
}
```

**Tipos de notificación:**

| Tipo | Click Action | Descripción |
|------|-------------|-------------|
| `task_assigned` | `app://tasks/{id}` | Nueva tarea asignada |
| `task_completed` | `app://tasks/{id}` | Tarea completada |
| `calendar_alert_90` | `app://calendar/{id}` | Alerta 90 días |
| `calendar_alert_30` | `app://calendar/{id}` | Alerta 30 días |
| `default` | `app://notifications` | Otras notificaciones |

---

## Seguridad

### 1. Proteger Service Account

**NUNCA** commitear el archivo `firebase-service-account.json` a Git:

**.gitignore:**
```
storage/firebase-service-account.json
.env
```

### 2. Permisos del Archivo

```bash
chmod 600 storage/firebase-service-account.json
chown www-data:www-data storage/firebase-service-account.json
```

### 3. Validación de Tokens

El backend valida:
- Longitud mínima de 100 caracteres (tokens FCM son ~152 chars)
- Solo usuarios autenticados (JWT)
- Un token por usuario (sobrescribe el anterior)

### 4. Cleanup Automático

Si FCM retorna errores permanentes (`NOT_FOUND`, `INVALID_ARGUMENT`, `UNREGISTERED`), el backend automáticamente:
1. Invalida el token en la base de datos (set `fcm_token = NULL`)
2. Marca la notificación como enviada (para evitar reintentos)
3. Registra el error en logs

---

## Troubleshooting

### "Failed to obtain FCM access token"

**Causa:** Service account inválido o permisos insuficientes

**Solución:**
```bash
# Verificar formato del archivo JSON
cat storage/firebase-service-account.json | jq .

# Debe contener: project_id, private_key, client_email
```

### "NOT_FOUND: Requested entity was not found"

**Causa:** Token FCM inválido o expirado

**Solución:**
- Token ya fue invalidado automáticamente por el backend
- Usuario debe volver a autenticarse en la app para generar nuevo token

### "PERMISSION_DENIED"

**Causa:** Service account no tiene rol `Firebase Cloud Messaging API Admin`

**Solución:**
1. Google Cloud Console → IAM
2. Buscar cuenta `firebase-adminsdk-*****@*******.iam.gserviceaccount.com`
3. Agregar rol: `Firebase Cloud Messaging Admin`

### "FCM initialization failed"

**Causa:** Variables de entorno incorrectas o archivo no encontrado

**Solución:**
```bash
# Verificar configuración
php -r "var_dump(require 'config/app.php');"

# Verificar ruta del archivo
ls -la storage/firebase-service-account.json
```

### Android no recibe notificaciones

**Checklist:**
1. ✅ `google-services.json` en `android/app/`
2. ✅ Firebase SDK agregado a `build.gradle`
3. ✅ Service `MyFirebaseMessagingService` en `AndroidManifest.xml`
4. ✅ Token FCM enviado al backend (`/api/devices/register`)
5. ✅ Worker ejecutándose en servidor (`cron`)
6. ✅ Usuario tiene `fcm_token` en base de datos

**Debug en Android:**
```kotlin
// Ver si el token se generó
FirebaseMessaging.getInstance().token.addOnCompleteListener { task ->
    Log.d("FCM", "Token: ${task.result}")
}
```

---

## Producción

### 1. Cron Job

Configurar cron para ejecutar el worker cada minuto:

```bash
crontab -e
```

Agregar:
```
* * * * * cd /var/www/task-manager && php cli/process_notifications.php >> storage/logs/worker.log 2>&1
```

### 2. Monitoreo

**Script de monitoreo (`check_worker.sh`):**
```bash
#!/bin/bash

LOG_FILE="/var/www/task-manager/storage/logs/worker.log"
LAST_RUN=$(tail -1 "$LOG_FILE" | grep -oP '\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}')
CURRENT_TIME=$(date '+%Y-%m-%d %H:%M:%S')

TIME_DIFF=$(($(date -d "$CURRENT_TIME" +%s) - $(date -d "$LAST_RUN" +%s)))

if [ $TIME_DIFF -gt 300 ]; then
    echo "ALERT: Worker hasn't run in $TIME_DIFF seconds"
    # Enviar alerta (email, Slack, etc.)
fi
```

### 3. Rate Limiting

FCM tiene límites:
- **10 mensajes/segundo** por proyecto (burst)
- **1,000,000 mensajes/día** (gratis)

Si superas estos límites, considera:
- Implementar cola de mensajes (Redis, RabbitMQ)
- Batching de notificaciones
- Topic-based messaging (para broadcast)

---

## Próximas Mejoras

- [ ] **Topic Messaging** - Broadcast a grupos de usuarios
- [ ] **Message Priority** - Diferentes prioridades según tipo
- [ ] **iOS Support** - APNs (Apple Push Notification service)
- [ ] **Analytics** - Tracking de delivery rate y open rate
- [ ] **Rich Notifications** - Imágenes, botones de acción
- [ ] **Notification Grouping** - Agrupar múltiples notificaciones

---

**Sistema completo de push notifications listo para producción** 🚀
