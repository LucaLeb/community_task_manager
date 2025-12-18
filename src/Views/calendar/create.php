<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Evento - Task Manager</title>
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
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin: 0;
        }
        .checkbox-group label {
            margin: 0;
            font-weight: normal;
            cursor: pointer;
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
        .info-box {
            background: #e0e7ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .info-box p {
            color: #374151;
            font-size: 14px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Nuevo Evento</h1>
            <p class="subtitle">Crea un evento anual recurrente</p>
        </div>

        <div class="card">
            <div class="info-box">
                <p><strong>Nota:</strong> Los eventos se repiten automáticamente todos los años en la fecha indicada. Los eventos globales son visibles para todos los usuarios, mientras que los personales solo para ti.</p>
            </div>

            <form method="POST" action="/calendar">
                <?= csrf_field() ?>

                <div class="form-group <?= isset($errors['title']) ? 'error' : '' ?>">
                    <label for="title">Título del evento*</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?= escape(old('title')) ?>"
                        placeholder="Ej: Día de la Independencia"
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
                        placeholder="Describe el evento..."
                    ><?= escape(old('description')) ?></textarea>
                    <?php if (isset($errors['description'])): ?>
                        <div class="error-message"><?= escape($errors['description']) ?></div>
                    <?php else: ?>
                        <div class="help-text">Máximo 1000 caracteres</div>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group <?= isset($errors['event_month']) ? 'error' : '' ?>">
                        <label for="event_month">Mes*</label>
                        <select id="event_month" name="event_month" required>
                            <option value="">-- Selecciona --</option>
                            <?php
                            $months = [
                                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                                5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                                9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                            ];
                            foreach ($months as $num => $name):
                            ?>
                                <option value="<?= $num ?>" <?= old('event_month') == $num ? 'selected' : '' ?>>
                                    <?= $name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['event_month'])): ?>
                            <div class="error-message"><?= escape($errors['event_month']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group <?= isset($errors['event_day']) ? 'error' : '' ?>">
                        <label for="event_day">Día*</label>
                        <select id="event_day" name="event_day" required>
                            <option value="">-- Selecciona --</option>
                            <?php for ($day = 1; $day <= 31; $day++): ?>
                                <option value="<?= $day ?>" <?= old('event_day') == $day ? 'selected' : '' ?>>
                                    <?= $day ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <?php if (isset($errors['event_day'])): ?>
                            <div class="error-message"><?= escape($errors['event_day']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <div class="checkbox-group">
                        <input
                            type="checkbox"
                            id="is_global"
                            name="is_global"
                            value="1"
                            <?= old('is_global') ? 'checked' : '' ?>
                        >
                        <label for="is_global">Evento global (visible para todos los usuarios)</label>
                    </div>
                    <div class="help-text" style="margin-left: 30px;">
                        Si no se marca, el evento será personal y solo tú podrás verlo
                    </div>
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Crear Evento</button>
                    <a href="/calendar" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
