# API REST - Task Manager Comunitario

API REST segura basada en JWT para integración con aplicaciones móviles Android.

## Base URL

```
http://localhost/api
```

## Autenticación

La API utiliza **JSON Web Tokens (JWT)** para autenticación. El sistema web (sesiones) y la API (JWT) son completamente independientes.

### Obtener Token

**POST** `/api/auth/login`

**Request:**
```json
{
  "email": "usuario@example.com",  // o "username": "usuario"
  "password": "password123"
}
```

**Response 200:**
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "Bearer",
    "expires_at": "2025-12-18 15:30:00",
    "expires_in": 86400,
    "user": {
      "id": 1,
      "username": "usuario",
      "email": "usuario@example.com",
      "display_name": "Usuario Demo",
      "role": "user"
    }
  }
}
```

**Response 401:**
```json
{
  "success": false,
  "error": "Invalid credentials",
  "message": "Login failed"
}
```

### Usar Token

Include el token en el header `Authorization` en todas las peticiones protegidas:

```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

### Registro

**POST** `/api/auth/register`

**Request:**
```json
{
  "username": "nuevo_usuario",
  "email": "nuevo@example.com",
  "password": "password123",
  "display_name": "Nuevo Usuario"
}
```

**Response 201:**
```json
{
  "success": true,
  "message": "Account created successfully",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "Bearer",
    "expires_at": "2025-12-18 15:30:00",
    "expires_in": 86400,
    "user": { ... }
  }
}
```

**Response 400:**
```json
{
  "success": false,
  "error": "Registration failed",
  "message": "Could not create account",
  "errors": {
    "username": "El nombre de usuario ya existe",
    "email": "El email ya está registrado"
  }
}
```

### Logout

**POST** `/api/auth/logout`

Headers: `Authorization: Bearer {token}`

**Response 200:**
```json
{
  "success": true,
  "message": "Logged out successfully. Please discard your token."
}
```

*Nota: JWT es stateless, el logout es client-side (descartar el token).*

---

## Endpoints

### Usuario

#### GET /api/me

Obtener información del usuario autenticado.

**Headers:**
```
Authorization: Bearer {token}
```

**Response 200:**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "username": "usuario",
      "email": "usuario@example.com",
      "display_name": "Usuario Demo",
      "role": "user",
      "is_active": true,
      "created_at": "2025-01-01 10:00:00"
    }
  }
}
```

---

### Tareas

#### GET /api/tasks

Obtener tareas asignadas al usuario autenticado.

**Headers:**
```
Authorization: Bearer {token}
```

**Query Parameters:**
- `status` (opcional): `pending` | `completed`

**Response 200:**
```json
{
  "success": true,
  "data": {
    "tasks": [
      {
        "id": 1,
        "title": "Revisar documentación",
        "description": "Revisar y actualizar docs del proyecto",
        "status": "pending",
        "created_by": 2,
        "assigned_to": 1,
        "creator_display_name": "Admin",
        "created_at": "2025-12-17 10:00:00",
        "completed_at": null,
        "observations": null,
        "amount_spent": null
      }
    ],
    "stats": {
      "total": 5,
      "pending": 3,
      "completed": 2
    }
  }
}
```

#### POST /api/tasks/{id}/complete

Marcar tarea como completada.

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request:**
```json
{
  "observations": "Trabajo realizado correctamente",
  "amount_spent": 150.50  // opcional
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Tarea completada exitosamente"
}
```

**Response 422:**
```json
{
  "success": false,
  "error": "Solo el usuario asignado puede completar esta tarea"
}
```

---

### Calendario

#### GET /api/calendar

Obtener eventos del calendario (globales + personales del usuario).

**Headers:**
```
Authorization: Bearer {token}
```

**Response 200:**
```json
{
  "success": true,
  "data": {
    "events": [
      {
        "id": 1,
        "title": "Día de la Independencia",
        "description": "Feriado nacional",
        "event_month": 7,
        "event_day": 9,
        "is_global": true,
        "created_by": 1,
        "creator_name": "Admin",
        "active": true,
        "created_at": "2025-01-01 10:00:00"
      }
    ]
  }
}
```

*Nota: La API solo permite lectura del calendario. Crear/editar eventos debe hacerse desde la web.*

---

### Notificaciones

#### GET /api/notifications

Obtener notificaciones del usuario autenticado.

**Headers:**
```
Authorization: Bearer {token}
```

**Query Parameters:**
- `unread_only` (opcional): `1` | `true` - Solo no leídas

**Response 200:**
```json
{
  "success": true,
  "data": {
    "notifications": [
      {
        "id": 1,
        "user_id": 1,
        "type": "task_assigned",
        "title": "Nueva tarea asignada",
        "message": "Admin te asignó la tarea: Revisar documentación",
        "related_type": "task",
        "related_id": 1,
        "is_read": false,
        "is_sent": true,
        "created_at": "2025-12-17 10:00:00",
        "sent_at": "2025-12-17 10:01:00"
      }
    ],
    "unread_count": 3,
    "total_count": 10
  }
}
```

#### POST /api/notifications/{id}/read

Marcar notificación como leída.

**Headers:**
```
Authorization: Bearer {token}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Notification marked as read"
}
```

---

### Dispositivos (Push Notifications)

#### POST /api/devices/register

Registrar o actualizar token FCM para recibir push notifications.

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request:**
```json
{
  "fcm_token": "fJ8X9d...(token de 152+ caracteres)...abc123"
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

#### POST /api/devices/unregister

Eliminar token FCM del usuario (logout, desinstalación).

**Headers:**
```
Authorization: Bearer {token}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Device unregistered successfully"
}
```

---

## Códigos de Estado HTTP

| Código | Significado |
|--------|-------------|
| 200 | OK - Solicitud exitosa |
| 201 | Created - Recurso creado exitosamente |
| 400 | Bad Request - Datos inválidos |
| 401 | Unauthorized - Token inválido o faltante |
| 404 | Not Found - Recurso no encontrado |
| 422 | Unprocessable Entity - Validación fallida |
| 500 | Internal Server Error - Error del servidor |

---

## Formato de Respuesta

Todas las respuestas siguen el formato:

**Éxito:**
```json
{
  "success": true,
  "data": { ... },
  "message": "Mensaje opcional"
}
```

**Error:**
```json
{
  "success": false,
  "error": "Tipo de error",
  "message": "Descripción del error",
  "errors": { ... }  // opcional, errores de validación
}
```

---

## Ejemplo: Flutter/Dart

```dart
import 'package:http/http.dart' as http;
import 'dart:convert';

class ApiClient {
  static const String baseUrl = 'http://localhost/api';
  String? token;

  // Login
  Future<Map<String, dynamic>> login(String email, String password) async {
    final response = await http.post(
      Uri.parse('$baseUrl/auth/login'),
      headers: {'Content-Type': 'application/json'},
      body: jsonEncode({'email': email, 'password': password}),
    );

    final data = jsonDecode(response.body);
    if (data['success']) {
      token = data['data']['access_token'];
    }
    return data;
  }

  // Get Tasks
  Future<List<dynamic>> getTasks() async {
    final response = await http.get(
      Uri.parse('$baseUrl/tasks'),
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );

    final data = jsonDecode(response.body);
    return data['data']['tasks'];
  }

  // Complete Task
  Future<bool> completeTask(int taskId, String observations) async {
    final response = await http.post(
      Uri.parse('$baseUrl/tasks/$taskId/complete'),
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
      },
      body: jsonEncode({'observations': observations}),
    );

    final data = jsonDecode(response.body);
    return data['success'];
  }
}
```

---

## Seguridad

### JWT Secret

En producción, **CAMBIAR** el secret en `config/app.php`:

```bash
# Generar secret seguro
openssl rand -base64 64
```

Configurar en `.env` o directamente en `config/app.php`:
```php
'jwt' => [
    'secret' => getenv('JWT_SECRET') ?: 'YOUR_SECURE_SECRET_HERE',
    'expiration' => 86400, // 24 hours
],
```

### HTTPS

En producción, **SIEMPRE** usar HTTPS para proteger los tokens en tránsito.

### Rate Limiting

El sistema incluye rate limiting básico (60 requests/minuto por IP). Para producción, considerar:
- Redis-based rate limiting
- API keys por aplicación
- Throttling granular por endpoint

---

## Testing con cURL

### Login
```bash
curl -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'
```

### Get Tasks (reemplazar TOKEN)
```bash
curl http://localhost/api/tasks \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Complete Task
```bash
curl -X POST http://localhost/api/tasks/1/complete \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{"observations":"Trabajo completado"}'
```

---

## Push Notifications (PASO 10)

✅ **Sistema completo de push notifications implementado con Firebase Cloud Messaging (FCM)**.

Ver documentación detallada en [`docs/FCM.md`](FCM.md) para:
- Configuración de Firebase y Service Account
- Registro de dispositivos Android
- Integración con workers
- Testing y troubleshooting

**Endpoints:**
- `POST /api/devices/register` - Registrar token FCM
- `POST /api/devices/unregister` - Eliminar token FCM

---

## Próximos Pasos

- **Refresh Tokens**: Implementar refresh tokens para renovar acceso
- **WebSockets**: Notificaciones en tiempo real para web
- **Upload de archivos**: Adjuntar fotos/archivos a tareas completadas
- **iOS Support**: Apple Push Notification service (APNs)

---

## Troubleshooting

### "Missing authorization header"
Asegúrate de incluir el header `Authorization: Bearer {token}` en todas las peticiones protegidas.

### "Invalid or expired token"
El token expiró (24h por defecto). Realiza login nuevamente para obtener un nuevo token.

### CORS errors (desde web)
Agrega headers CORS en `public/index.php` si la API será consumida desde navegador:
```php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
```

### "Controller not found: Api\..."
Ejecuta `composer dump-autoload` para regenerar el autoloader.

---

**Sistema completamente listo para integrar con Android.**
