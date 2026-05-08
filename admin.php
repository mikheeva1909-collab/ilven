<?php
session_start();

// ============== АВТОРИЗАЦИЯ ==============
$valid_user = 'admin';
$valid_pass = 'ilven';

// Принудительный выход
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Проверка авторизации
$is_logged_in = isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true;

if (!$is_logged_in) {
    if (isset($_POST['login']) && isset($_POST['password'])) {
        if ($_POST['login'] === $valid_user && $_POST['password'] === $valid_pass) {
            $_SESSION['admin_logged'] = true;
            header('Location: admin.php');
            exit;
        } else {
            $error = "Неверный логин или пароль!";
        }
    }
}

if (!$is_logged_in) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Вход в админ-панель - ИльВен</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Segoe UI', Arial, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
            }
            .login-container {
                background: white;
                padding: 40px;
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                width: 100%;
                max-width: 400px;
            }
            .login-container h2 {
                color: #4A90E2;
                font-size: 28px;
                margin-bottom: 10px;
                text-align: center;
            }
            .login-container p {
                text-align: center;
                color: #666;
                margin-bottom: 30px;
            }
            input {
                width: 100%;
                padding: 14px 16px;
                margin-bottom: 15px;
                border: 2px solid #e0e0e0;
                border-radius: 10px;
                font-size: 16px;
            }
            input:focus {
                outline: none;
                border-color: #4A90E2;
            }
            button {
                width: 100%;
                padding: 14px;
                background: #4A90E2;
                color: white;
                border: none;
                border-radius: 10px;
                font-size: 16px;
                font-weight: bold;
                cursor: pointer;
            }
            button:hover { background: #3570a0; }
            .error {
                background: #f8d7da;
                color: #721c24;
                padding: 12px;
                border-radius: 10px;
                margin-bottom: 20px;
                text-align: center;
            }
            .hint {
                font-size: 12px;
                color: #999;
                text-align: center;
                margin-top: 20px;
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <h2>ИльВен</h2>
            <p>Вход в административную панель</p>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="text" name="login" placeholder="Логин" required autofocus>
                <input type="password" name="password" placeholder="Пароль" required>
                <button type="submit">Войти</button>
            </form>
            
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ============== ПОДКЛЮЧЕНИЕ К БАЗЕ ДАННЫХ ==============
$host = 'localhost';
$dbname = 'ilven_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

// Обработка действий
if (isset($_POST['action']) && $_POST['action'] == 'update_status' && isset($_POST['id']) && isset($_POST['status'])) {
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $_POST['id']]);
    header('Location: admin.php');
    exit;
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: admin.php');
    exit;
}

if (isset($_POST['action']) && $_POST['action'] == 'mass_delete' && isset($_POST['ids'])) {
    $ids = explode(',', $_POST['ids']);
    $ids = array_map('intval', $ids);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    header('Location: admin.php');
    exit;
}

// Фильтрация
$filter_status = $_GET['status'] ?? 'all';
$filter_type = $_GET['type'] ?? 'all';

$sql = "SELECT * FROM appointments WHERE 1=1";
$params = [];

if ($filter_status !== 'all') {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
}
if ($filter_type !== 'all') {
    $sql .= " AND type = ?";
    $params[] = $filter_type;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Статистика
$total = count($appointments);
$new_count = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'new'")->fetchColumn();
$processed_count = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'processed'")->fetchColumn();
$canceled_count = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'canceled'")->fetchColumn();
$appointment_count = $pdo->query("SELECT COUNT(*) FROM appointments WHERE type = 'appointment'")->fetchColumn();
$callback_count = $pdo->query("SELECT COUNT(*) FROM appointments WHERE type = 'callback'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель - ИльВен</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        .header {
            background: linear-gradient(135deg, #4A90E2 0%, #3570a0 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .logout-link {
            color: white;
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            margin-left: 15px;
        }
        .logout-link:hover { background: rgba(255,255,255,0.3); }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            padding: 18px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .stat-number { font-size: 32px; font-weight: bold; color: #4A90E2; }
        .filters {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }
        .filter-btn {
            padding: 6px 16px;
            background: #e0e0e0;
            border-radius: 20px;
            text-decoration: none;
            color: #333;
            font-size: 14px;
        }
        .filter-btn.active { background: #4A90E2; color: white; }
        .table-container {
            background: white;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #f8f9fa; font-weight: 600; }
        tr:hover { background: #fafafa; }
        .type-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .type-appointment { background: #4A90E2; color: white; }
        .type-callback { background: #6BB3A8; color: white; }
        .delete-btn { color: #dc3545; text-decoration: none; font-size: 18px; }
        .action-select {
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid #ddd;
            font-size: 12px;
            cursor: pointer;
        }
        .mass-actions {
            margin-bottom: 15px;
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .btn {
            padding: 6px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
        }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        @media (max-width: 768px) {
            th, td { font-size: 11px; padding: 8px; }
            .stat-number { font-size: 22px; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2>Админ-панель - ИльВен</h2>
        <div>
            <span><?php echo htmlspecialchars($valid_user); ?></span>
            <a href="?logout=1" class="logout-link" onclick="return confirm('Выйти?')">Выйти</a>
        </div>
    </div>
    
    <div class="stats">
        <div class="stat-card"><div class="stat-number"><?php echo $total; ?></div><div>Всего</div></div>
        <div class="stat-card"><div class="stat-number" style="color:#ffc107;"><?php echo $new_count; ?></div><div>🆕 Новые</div></div>
        <div class="stat-card"><div class="stat-number" style="color:#28a745;"><?php echo $processed_count; ?></div><div>✅ Обработаны</div></div>
        <div class="stat-card"><div class="stat-number" style="color:#dc3545;"><?php echo $canceled_count; ?></div><div>❌ Отменены</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $appointment_count; ?></div><div>📅 Запись</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $callback_count; ?></div><div>📞 Обратная связь</div></div>
    </div>
    
    <div class="filters">
        <a href="?status=all&type=<?php echo $filter_type; ?>" class="filter-btn <?php echo $filter_status == 'all' ? 'active' : ''; ?>">Все статусы</a>
        <a href="?status=new&type=<?php echo $filter_type; ?>" class="filter-btn <?php echo $filter_status == 'new' ? 'active' : ''; ?>">Новые</a>
        <a href="?status=processed&type=<?php echo $filter_type; ?>" class="filter-btn <?php echo $filter_status == 'processed' ? 'active' : ''; ?>">Обработанные</a>
        <a href="?status=canceled&type=<?php echo $filter_type; ?>" class="filter-btn <?php echo $filter_status == 'canceled' ? 'active' : ''; ?>">Отменённые</a>
        <span style="margin-left:5px;">|</span>
        <a href="?status=<?php echo $filter_status; ?>&type=all" class="filter-btn <?php echo $filter_type == 'all' ? 'active' : ''; ?>">Все типы</a>
        <a href="?status=<?php echo $filter_status; ?>&type=appointment" class="filter-btn <?php echo $filter_type == 'appointment' ? 'active' : ''; ?>">Запись к врачу</a>
        <a href="?status=<?php echo $filter_status; ?>&type=callback" class="filter-btn <?php echo $filter_type == 'callback' ? 'active' : ''; ?>">Обратная связь</a>
    </div>
    
    <?php if (!empty($appointments)): ?>
    <div class="mass-actions">
        <input type="checkbox" id="selectAllCheckbox" onclick="toggleAll(this)">
        <label for="selectAllCheckbox">Выбрать все</label>
        <button class="btn btn-danger" onclick="massDelete()">🗑️ Удалить выбранные</button>
        <span id="selectedCount"></span>
    </div>
    <?php endif; ?>
    
    <div class="table-container">
        <?php if (empty($appointments)): ?>
            <div style="padding: 50px; text-align: center; color: #999;">📭 Нет заявок</div>
        <?php else: ?>
        <form method="POST" id="massForm">
            <input type="hidden" name="action" value="mass_delete">
            <input type="hidden" name="ids" id="massIds" value="">
            <table>
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll"></th>
                        <th>ID</th>
                        <th>Тип</th>
                        <th>Дата/Время</th>
                        <th>Имя</th>
                        <th>Телефон</th>
                        <th>Врач</th>
                        <th>Услуга</th>
                        <th>Статус</th>
                        <th>Создано</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $row): ?>
                    <tr>
                        <td><input type="checkbox" class="row-checkbox" value="<?php echo $row['id']; ?>"></td>
                        <td><?php echo $row['id']; ?></td>
                        <td><span class="type-badge type-<?php echo $row['type']; ?>"><?php echo $row['type'] == 'appointment' ? '📅 Запись' : '📞 Обратная связь'; ?></span></td>
                        <td>
                            <?php if ($row['date'] && $row['time']): ?>
                                <?php echo date('d.m.Y', strtotime($row['date'])); ?><br><small><?php echo $row['time']; ?></small>
                            <?php else: ?>
                                <?php echo date('d.m.Y H:i', strtotime($row['created_at'])); ?>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['doctor']) ?: '—'; ?></td>
                        <td><?php echo htmlspecialchars($row['service']) ?: '—'; ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <select name="status" class="action-select" onchange="this.form.submit()">
                                    <option value="new" <?php echo $row['status'] == 'new' ? 'selected' : ''; ?>>🆕 Новая</option>
                                    <option value="processed" <?php echo $row['status'] == 'processed' ? 'selected' : ''; ?>>✅ Обработана</option>
                                    <option value="canceled" <?php echo $row['status'] == 'canceled' ? 'selected' : ''; ?>>❌ Отменена</option>
                                </select>
                            </form>
                        </td>
                        <td><?php echo date('d.m.Y H:i', strtotime($row['created_at'])); ?></td>
                        <td>
                            <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Удалить заявку №<?php echo $row['id']; ?>?')" class="delete-btn">🗑️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleAll(source) {
    let checkboxes = document.querySelectorAll('.row-checkbox');
    for(let i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = source.checked;
    }
    updateSelectedCount();
}

function updateSelectedCount() {
    let checkboxes = document.querySelectorAll('.row-checkbox:checked');
    let count = checkboxes.length;
    let span = document.getElementById('selectedCount');
    if(span) span.textContent = count > 0 ? 'Выбрано: ' + count : '';
}

function massDelete() {
    let checkboxes = document.querySelectorAll('.row-checkbox:checked');
    if(checkboxes.length === 0) {
        alert('Выберите заявки');
        return;
    }
    let ids = [];
    for(let i = 0; i < checkboxes.length; i++) {
        ids.push(checkboxes[i].value);
    }
    if(confirm('Удалить ' + ids.length + ' заявок?')) {
        document.getElementById('massIds').value = ids.join(',');
        document.getElementById('massForm').submit();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    let selectAll = document.getElementById('selectAll');
    let checkboxes = document.querySelectorAll('.row-checkbox');
    if(selectAll) {
        selectAll.onclick = function() {
            for(let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = this.checked;
            }
            updateSelectedCount();
        };
    }
    for(let i = 0; i < checkboxes.length; i++) {
        checkboxes[i].onchange = function() { updateSelectedCount(); };
    }
});
</script>
</body>
</html>