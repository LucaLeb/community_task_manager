<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Tareas - Task Manager</title>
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
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .alert-error { background: #fee; color: #991b1b; border-left: 4px solid #ef4444; }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-label { color: #666; font-size: 14px; margin-bottom: 5px; }
        .stat-value { color: #333; font-size: 28px; font-weight: bold; }
        .tasks-grid {
            display: grid;
            gap: 15px;
        }
        .task-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #e5e7eb;
        }
        .task-card.pending { border-left-color: #f59e0b; }
        .task-card.completed { border-left-color: #10b981; }
        .task-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .task-meta {
            font-size: 13px;
            color: #666;
            margin-bottom: 12px;
        }
        .task-description {
            color: #555;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        .task-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-completed { background: #d1fae5; color: #065f46; }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 8px;
            color: #666;
        }
        .completion-form {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
            display: none;
        }
        .completion-form.active { display: block; }
        .form-group {
            margin-bottom: 12px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #374151;
            margin-bottom: 5px;
        }
        .form-group textarea,
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        .actions-row {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }
        .btn-link {
            background: none;
            border: none;
            color: #667eea;
            cursor: pointer;
            padding: 8px 12px;
            font-size: 14px;
        }
        .btn-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Mis Tareas</h1>
            <div style="display: flex; gap: 10px;">
                <a href="/tasks/create" class="btn btn-primary">Nueva Tarea</a>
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

        <div class="stats">
            <div class="stat-card">
                <div class="stat-label">Total</div>
                <div class="stat-value"><?= $stats['total'] ?? 0 ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pendientes</div>
                <div class="stat-value" style="color: #f59e0b;"><?= $stats['pending'] ?? 0 ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Completadas</div>
                <div class="stat-value" style="color: #10b981;"><?= $stats['completed'] ?? 0 ?></div>
            </div>
        </div>

        <div class="tasks-grid">
            <?php if (empty($tasks)): ?>
                <div class="empty-state">
                    <h2>No tienes tareas asignadas</h2>
                    <p>Crea una nueva tarea para comenzar</p>
                </div>
            <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                    <div class="task-card <?= $task['status'] ?>">
                        <div class="task-title"><?= escape($task['title']) ?></div>
                        <div class="task-meta">
                            Creada por <strong><?= escape($task['creator_display_name']) ?></strong> •
                            <?= date('d/m/Y H:i', strtotime($task['created_at'])) ?>
                        </div>

                        <?php if (!empty($task['description'])): ?>
                            <div class="task-description"><?= escape($task['description']) ?></div>
                        <?php endif; ?>

                        <div class="task-actions">
                            <span class="badge badge-<?= $task['status'] ?>">
                                <?= $task['status'] === 'pending' ? 'Pendiente' : 'Completada' ?>
                            </span>

                            <?php if ($task['status'] === 'pending'): ?>
                                <button class="btn-link" onclick="toggleCompletion(<?= $task['id'] ?>)">
                                    Marcar como completada
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if ($task['status'] === 'pending'): ?>
                            <div class="completion-form" id="completion-form-<?= $task['id'] ?>">
                                <form method="POST" action="/tasks/complete">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">

                                    <div class="form-group">
                                        <label for="observations-<?= $task['id'] ?>">Observaciones*</label>
                                        <textarea
                                            id="observations-<?= $task['id'] ?>"
                                            name="observations"
                                            placeholder="Describe el trabajo realizado..."
                                            required
                                        ></textarea>
                                    </div>

                                    <div class="form-group">
                                        <label for="amount-<?= $task['id'] ?>">Monto gastado (opcional)</label>
                                        <input
                                            type="number"
                                            id="amount-<?= $task['id'] ?>"
                                            name="amount_spent"
                                            step="0.01"
                                            min="0"
                                            placeholder="0.00"
                                        >
                                    </div>

                                    <div class="actions-row">
                                        <button type="button" class="btn-link" onclick="toggleCompletion(<?= $task['id'] ?>)">
                                            Cancelar
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            Completar Tarea
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php else: ?>
                            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                                <div style="font-size: 13px; color: #666; margin-bottom: 8px;">
                                    <strong>Completada:</strong> <?= date('d/m/Y H:i', strtotime($task['completed_at'])) ?>
                                </div>
                                <div style="font-size: 13px; color: #666; margin-bottom: 8px;">
                                    <strong>Observaciones:</strong> <?= escape($task['observations']) ?>
                                </div>
                                <?php if ($task['amount_spent'] !== null): ?>
                                    <div style="font-size: 13px; color: #666;">
                                        <strong>Monto gastado:</strong> $<?= number_format($task['amount_spent'], 2) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleCompletion(taskId) {
            const form = document.getElementById('completion-form-' + taskId);
            form.classList.toggle('active');
        }
    </script>
</body>
</html>
