<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Task Manager Comunitario</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        label {
            display: block;
            color: #333;
            font-weight: 500;
            margin-bottom: 6px;
            font-size: 14px;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
            font-size: 15px;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        input.error {
            border-color: #c33;
        }
        .error-message {
            color: #c33;
            font-size: 13px;
            margin-top: 5px;
        }
        .btn {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }
        .btn:hover {
            background: #5568d3;
        }
        .link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #666;
        }
        .link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .link a:hover {
            text-decoration: underline;
        }
        .help-text {
            font-size: 12px;
            color: #999;
            margin-top: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Crear Cuenta</h1>
        <p class="subtitle">Task Manager Comunitario</p>

        <form method="POST" action="/register">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="username">Usuario</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= escape(old('username')) ?>"
                    class="<?= isset($errors['username']) ? 'error' : '' ?>"
                    required
                    autofocus
                >
                <?php if (isset($errors['username'])): ?>
                    <div class="error-message"><?= escape($errors['username']) ?></div>
                <?php endif; ?>
                <div class="help-text">Letras, números y guiones bajos. Mínimo 3 caracteres.</div>
            </div>

            <div class="form-group">
                <label for="display_name">Nombre para mostrar</label>
                <input
                    type="text"
                    id="display_name"
                    name="display_name"
                    value="<?= escape(old('display_name')) ?>"
                    class="<?= isset($errors['display_name']) ? 'error' : '' ?>"
                    required
                >
                <?php if (isset($errors['display_name'])): ?>
                    <div class="error-message"><?= escape($errors['display_name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= escape(old('email')) ?>"
                    class="<?= isset($errors['email']) ? 'error' : '' ?>"
                    required
                >
                <?php if (isset($errors['email'])): ?>
                    <div class="error-message"><?= escape($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="<?= isset($errors['password']) ? 'error' : '' ?>"
                    required
                >
                <?php if (isset($errors['password'])): ?>
                    <div class="error-message"><?= escape($errors['password']) ?></div>
                <?php endif; ?>
                <div class="help-text">Mínimo 8 caracteres, incluir letras y números.</div>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirmar Contraseña</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="<?= isset($errors['password_confirmation']) ? 'error' : '' ?>"
                    required
                >
                <?php if (isset($errors['password_confirmation'])): ?>
                    <div class="error-message"><?= escape($errors['password_confirmation']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn">Registrarse</button>
        </form>

        <div class="link">
            ¿Ya tienes cuenta? <a href="/login">Inicia sesión aquí</a>
        </div>
    </div>
</body>
</html>
