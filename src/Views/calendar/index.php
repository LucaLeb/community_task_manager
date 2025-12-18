<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario Comunitario - Task Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f7fa;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 20px 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 { color: #333; font-size: 24px; }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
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
            background: #e0e7ff;
            color: #667eea;
        }
        .btn-secondary:hover { background: #c7d2fe; }
        .btn-danger {
            background: #ef4444;
            color: white;
            font-size: 13px;
            padding: 6px 12px;
        }
        .btn-danger:hover { background: #dc2626; }
        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .alert-error { background: #fee; color: #991b1b; border-left: 4px solid #ef4444; }
        .events-grid {
            display: grid;
            gap: 15px;
        }
        .event-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
            display: flex;
            justify-content: space-between;
            align-items: start;
        }
        .event-card.global { border-left-color: #10b981; }
        .event-card.personal { border-left-color: #f59e0b; }
        .event-content { flex: 1; }
        .event-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .event-date {
            font-size: 15px;
            color: #667eea;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .event-meta {
            font-size: 13px;
            color: #666;
            margin-bottom: 12px;
        }
        .event-description {
            color: #555;
            line-height: 1.5;
            margin-bottom: 12px;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-global { background: #d1fae5; color: #065f46; }
        .badge-personal { background: #fef3c7; color: #92400e; }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 8px;
            color: #666;
        }
        .empty-state h2 { margin-bottom: 10px; }
        .month-names {
            color: #666;
            font-size: 13px;
            font-style: italic;
        }
        .event-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Calendario Comunitario</h1>
            <div style="display: flex; gap: 10px;">
                <a href="/tasks" class="btn btn-secondary">Ver Tareas</a>
                <a href="/calendar/create" class="btn btn-primary">Nuevo Evento</a>
                <form method="POST" action="/logout" style="display:inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-secondary">Cerrar Sesión</button>
                </form>
            </div>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= escape($success) ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?= escape($error) ?></div>
        <?php endif; ?>

        <div class="events-grid">
            <?php if (empty($events)): ?>
                <div class="empty-state">
                    <h2>No hay eventos en el calendario</h2>
                    <p>Crea un nuevo evento para comenzar</p>
                </div>
            <?php else: ?>
                <?php
                $monthNames = [
                    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
                ];
                ?>
                <?php foreach ($events as $event): ?>
                    <div class="event-card <?= $event['is_global'] ? 'global' : 'personal' ?>">
                        <div class="event-content">
                            <div class="event-title"><?= escape($event['title']) ?></div>
                            <div class="event-date">
                                <?= $event['event_day'] ?> de <?= $monthNames[$event['event_month']] ?>
                                <span class="month-names">(se repite todos los años)</span>
                            </div>
                            <div class="event-meta">
                                Creado por <strong><?= escape($event['creator_name']) ?></strong>
                            </div>

                            <?php if (!empty($event['description'])): ?>
                                <div class="event-description"><?= escape($event['description']) ?></div>
                            <?php endif; ?>

                            <div>
                                <span class="badge badge-<?= $event['is_global'] ? 'global' : 'personal' ?>">
                                    <?= $event['is_global'] ? 'Evento Global' : 'Evento Personal' ?>
                                </span>
                            </div>

                            <?php if ($event['created_by'] == $_SESSION['user_id'] ?? 0): ?>
                                <div class="event-actions">
                                    <form method="POST" action="/calendar/delete" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-danger"
                                            onclick="return confirm('¿Estás seguro de eliminar este evento?')"
                                        >
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
