<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Tarea - Task Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        .container {
            max-width: 700px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 { color: #333; font-size: 24px; margin-bottom: 10px; }
        .subtitle { color: #666; font-size: 14px; }
        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 6px;
            font-size: 15px;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        .form-group.error input,
        .form-group.error textarea,
        .form-group.error select {
            border-color: #ef4444;
        }
        .error-message {
            color: #ef4444;
            font-size: 13px;
            margin-top: 5px;
        }
        .help-text {
            color: #6b7280;
            font-size: 13px;
            margin-top: 5px;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.2s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover { background: #5568d3; }
        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }
        .btn-secondary:hover { background: #d1d5db; }
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Nueva Tarea</h1>
            <p class="subtitle">Crea una tarea y asígnala a un miembro del equipo</p>
        </div>

        <div class="card">
            <form method="POST" action="/tasks">
                <?= csrf_field() ?>

                <div class="form-group <?= isset($errors['title']) ? 'error' : '' ?>">
                    <label for="title">Título de la tarea*</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?= escape(old('title')) ?>"
                        placeholder="Ej: Revisar documentación del proyecto"
                        required
                        autofocus
                    >
                    <?php if (isset($errors['title'])): ?>
                        <div class="error-message"><?= escape($errors['title']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group <?= isset($errors['description']) ? 'error' : '' ?>">
                    <label for="description">Descripción (opcional)</label>
                    <textarea
                        id="description"
                        name="description"
                        placeholder="Describe los detalles de la tarea..."
                    ><?= escape(old('description')) ?></textarea>
                    <?php if (isset($errors['description'])): ?>
                        <div class="error-message"><?= escape($errors['description']) ?></div>
                    <?php else: ?>
                        <div class="help-text">Máximo 1000 caracteres</div>
                    <?php endif; ?>
                </div>

                <div class="form-group <?= isset($errors['assigned_to']) ? 'error' : '' ?>">
                    <label for="assigned_to">Asignar a*</label>
                    <select id="assigned_to" name="assigned_to" required>
                        <option value="">-- Selecciona un usuario --</option>
                        <?php foreach ($users as $user): ?>
                            <option
                                value="<?= $user['id'] ?>"
                                <?= old('assigned_to') == $user['id'] ? 'selected' : '' ?>
                            >
                                <?= escape($user['display_name']) ?> (@<?= escape($user['username']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['assigned_to'])): ?>
                        <div class="error-message"><?= escape($errors['assigned_to']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Crear Tarea</button>
                    <a href="/tasks" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
