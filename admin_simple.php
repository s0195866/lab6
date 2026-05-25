<?php
header('Content-Type: text/html; charset=UTF-8');


$valid_login = 'admin';
$valid_password = '123';

if (!isset($_SERVER['PHP_AUTH_USER']) || !isset($_SERVER['PHP_AUTH_PW']) ||
    $_SERVER['PHP_AUTH_USER'] != $valid_login || $_SERVER['PHP_AUTH_PW'] != $valid_password) {
    header('HTTP/1.1 401 Unauthorized');
    header('WWW-Authenticate: Basic realm="Admin Panel"');
    echo '<h1>401 Требуется авторизация</h1>';
    exit();
}


$db_user = 'u82257';
$db_pass = '2312202'; 

try {
    $pdo = new PDO("mysql:host=localhost;dbname=$db_user;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Ошибка БД: " . $e->getMessage());
}


if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
    header('Location: admin_simple.php');
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    $id = (int)$_POST['update_id'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $birth_date = $_POST['birth_date'];
    $gender = $_POST['gender'];
    $biography = trim($_POST['biography']);
    $contract = isset($_POST['contract']) ? 1 : 0;
    $languages = isset($_POST['languages']) ? $_POST['languages'] : [];
    if (!empty($full_name) && !empty($phone) && !empty($email) && !empty($birth_date) && !empty($gender) && !empty($languages) && $contract) {
        $lang_str = implode(',', $languages);
        $stmt = $pdo->prepare("UPDATE saved_forms SET full_name=?, phone=?, email=?, birth_date=?, gender=?, biography=?, contract_agreed=?, languages=? WHERE user_id=?");
        $stmt->execute([$full_name, $phone, $email, $birth_date, $gender, $biography, $contract, $lang_str, $id]);
    }
    header('Location: admin_simple.php');
    exit();
}


$users = $pdo->query("
    SELECT u.id, u.login, sf.full_name, sf.phone, sf.email, sf.birth_date,
           sf.gender, sf.biography, sf.contract_agreed, sf.languages
    FROM users u
    JOIN saved_forms sf ON u.id = sf.user_id
    ORDER BY u.id DESC
")->fetchAll();


$lang_stats = [];
$langs = $pdo->query("SELECT id, name FROM programming_languages")->fetchAll();
foreach ($langs as $lang) {
    $lang_stats[$lang['id']] = ['name' => $lang['name'], 'count' => 0];
}
foreach ($users as $user) {
    $user_langs = explode(',', $user['languages']);
    foreach ($user_langs as $lang_id) {
        if (isset($lang_stats[$lang_id])) {
            $lang_stats[$lang_id]['count']++;
        }
    }
}


$edit_data = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("
        SELECT u.id, sf.full_name, sf.phone, sf.email, sf.birth_date,
               sf.gender, sf.biography, sf.contract_agreed, sf.languages
        FROM users u
        JOIN saved_forms sf ON u.id = sf.user_id
        WHERE u.id = ?
    ");
    $stmt->execute([$edit_id]);
    $edit_data = $stmt->fetch();
    if ($edit_data) {
        $edit_data['languages_arr'] = explode(',', $edit_data['languages']);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель администратора</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1200px; margin: 20px auto; padding: 20px; background: #f5f5f5; }
        h1, h2 { color: #2c3e50; }
        table { width: 100%; border-collapse: collapse; background: white; margin-bottom: 30px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; vertical-align: top; }
        th { background: #3498db; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .action-btn { display: inline-block; padding: 4px 10px; margin: 2px; text-decoration: none; border-radius: 4px; font-size: 12px; }
        .edit-btn { background: #f39c12; color: white; }
        .delete-btn { background: #e74c3c; color: white; }
        .edit-form { background: white; padding: 20px; border-radius: 8px; margin-bottom: 30px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .edit-form input, .edit-form select, .edit-form textarea { width: 100%; padding: 6px; margin: 5px 0 15px; }
        .stat { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 10px 15px; border-radius: 8px; box-shadow: 0 0 5px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <h1>Панель администратора</h1>
    <p>Вы вошли как <strong><?php echo htmlspecialchars($_SERVER['PHP_AUTH_USER']); ?></strong>. <a href="admin_simple.php">Выход</a></p>

    <?php if ($edit_data): ?>
        <div class="edit-form">
            <h2>Редактирование записи пользователя (ID <?php echo $edit_data['id']; ?>)</h2>
            <form method="POST">
                <input type="hidden" name="update_id" value="<?php echo $edit_data['id']; ?>">
                <label>ФИО:</label> <input type="text" name="full_name" value="<?php echo htmlspecialchars($edit_data['full_name']); ?>" required>
                <label>Телефон:</label> <input type="text" name="phone" value="<?php echo htmlspecialchars($edit_data['phone']); ?>" required>
                <label>Email:</label> <input type="email" name="email" value="<?php echo htmlspecialchars($edit_data['email']); ?>" required>
                <label>Дата рождения:</label> <input type="date" name="birth_date" value="<?php echo $edit_data['birth_date']; ?>" required>
                <label>Пол:</label>
                <select name="gender">
                    <option value="male" <?php echo $edit_data['gender'] == 'male' ? 'selected' : ''; ?>>Мужской</option>
                    <option value="female" <?php echo $edit_data['gender'] == 'female' ? 'selected' : ''; ?>>Женский</option>
                </select>
                <label>Любимые языки (Ctrl+выбор):</label>
                <select name="languages[]" multiple size="5">
                    <?php
                    $all_langs = $pdo->query("SELECT id, name FROM programming_languages")->fetchAll();
                    foreach ($all_langs as $lang):
                        $selected = in_array($lang['id'], $edit_data['languages_arr']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $lang['id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($lang['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label>Биография:</label> <textarea name="biography" rows="3"><?php echo htmlspecialchars($edit_data['biography']); ?></textarea>
                <label><input type="checkbox" name="contract" <?php echo $edit_data['contract_agreed'] ? 'checked' : ''; ?>> Ознакомлен с контрактом</label>
                <button type="submit">Сохранить изменения</button>
                <a href="admin_simple.php">Отмена</a>
            </form>
        </div>
    <?php endif; ?>

    <h2>Статистика по языкам программирования</h2>
    <div class="stat">
        <?php foreach ($lang_stats as $stat): ?>
            <div class="stat-card"><strong><?php echo htmlspecialchars($stat['name']); ?></strong>: <?php echo $stat['count']; ?> чел.</div>
        <?php endforeach; ?>
    </div>

    <h2>Все пользователи</h2>
    <table>
        <thead>
            <tr><th>ID</th><th>Логин</th><th>ФИО</th><th>Телефон</th><th>Email</th><th>Дата рождения</th><th>Пол</th><th>Языки</th><th>Контракт</th><th>Действия</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?php echo $user['id']; ?></td>
                <td><?php echo htmlspecialchars($user['login']); ?></td>
                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                <td><?php echo htmlspecialchars($user['phone']); ?></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
                <td><?php echo $user['birth_date']; ?></td>
                <td><?php echo $user['gender'] == 'male' ? 'Мужской' : 'Женский'; ?></td>
                <td>
                    <?php
                    $lang_ids = explode(',', $user['languages']);
                    $lang_names = [];
                    foreach ($lang_ids as $id) {
                        if (isset($lang_stats[$id])) $lang_names[] = $lang_stats[$id]['name'];
                    }
                    echo implode(', ', $lang_names);
                    ?>
                </td>
                <td><?php echo $user['contract_agreed'] ? 'Да' : 'Нет'; ?></td>
                <td>
                    <a class="action-btn edit-btn" href="admin_simple.php?edit=<?php echo $user['id']; ?>">Ред.</a>
                    <a class="action-btn delete-btn" href="admin_simple.php?delete=<?php echo $user['id']; ?>" onclick="return confirm('Удалить пользователя?')">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>