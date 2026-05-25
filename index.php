<?php
header('Content-Type: text/html; charset=UTF-8');
session_start();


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

function getValue($fieldName) {
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST[$fieldName])) {
        return $_POST[$fieldName];
    } elseif (isset($_COOKIE[$fieldName . '_value'])) {
        return $_COOKIE[$fieldName . '_value'];
    }
    return '';
}

function getLanguagesValue() {
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['languages'])) {
        return $_POST['languages'];
    } elseif (isset($_COOKIE['languages_value'])) {
        return explode(',', $_COOKIE['languages_value']);
    }
    return [];
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $messages = [];
    $errors = [];

    $error_flags = ['fio', 'phone', 'email', 'birth_date', 'gender', 'languages', 'contract'];
    foreach ($error_flags as $field) {
        $errors[$field] = isset($_COOKIE[$field . '_error']);
        if ($errors[$field]) {
            setcookie($field . '_error', '', 100000);
            $messages[] = '<div class="error-message">Ошибка в поле "' . htmlspecialchars($field) . '".</div>';
        }
    }

    $values = [];
    $values['fio'] = getValue('fio');
    $values['phone'] = getValue('phone');
    $values['email'] = getValue('email');
    $values['birth_date'] = getValue('birth_date');
    $values['gender'] = getValue('gender');
    $values['biography'] = getValue('biography');
    $values['contract'] = getValue('contract') ? 'checked' : '';
    $values['languages'] = getLanguagesValue();

    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM saved_forms WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $data = $stmt->fetch();
        if ($data) {
            $values['fio'] = htmlspecialchars($data['full_name']);
            $values['phone'] = htmlspecialchars($data['phone']);
            $values['email'] = htmlspecialchars($data['email']);
            $values['birth_date'] = $data['birth_date'];
            $values['gender'] = $data['gender'];
            $values['biography'] = htmlspecialchars($data['biography']);
            $values['contract'] = $data['contract_agreed'] ? 'checked' : '';
            $values['languages'] = explode(',', $data['languages']);
        }
        $messages[] = '<div class="success-message">Вы вошли как ' . htmlspecialchars($_SESSION['login']) . '. Можете редактировать.</div>';
    }

    if (isset($_COOKIE['save'])) {
        setcookie('save', '', 100000);
        $messages[] = '<div class="success-message">Данные сохранены.</div>';
        if (!empty($_COOKIE['login']) && !empty($_COOKIE['pass'])) {
            $login = strip_tags($_COOKIE['login']);
            $pass  = strip_tags($_COOKIE['pass']);
            $messages[] = "<div class='success-message'>Ваш логин: <strong>$login</strong>, пароль: <strong>$pass</strong>. Сохраните их для редактирования.</div>";
            setcookie('login', '', 100000);
            setcookie('pass', '', 100000);
        }
    }

    include('form.php');
    exit();
}


$errors_flag = false;

$fio = trim($_POST['fio'] ?? '');
if (empty($fio)) {
    setcookie('fio_error', '1', 0);
    $errors_flag = true;
} else {
    setcookie('fio_value', $fio, time() + 365*24*3600);
}

$phone = trim($_POST['phone'] ?? '');
if (empty($phone)) {
    setcookie('phone_error', '1', 0);
    $errors_flag = true;
} elseif (!preg_match('/^(\+7|8)[\s\-]?\(?\d{3}\)?[\s\-]?\d{3}[\s\-]?\d{2}[\s\-]?\d{2}$/', preg_replace('/\s+/', '', $phone))) {
    setcookie('phone_error', '1', 0);
    $errors_flag = true;
} else {
    setcookie('phone_value', $phone, time() + 365*24*3600);
}

$email = trim($_POST['email'] ?? '');
if (empty($email)) {
    setcookie('email_error', '1', 0);
    $errors_flag = true;
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setcookie('email_error', '1', 0);
    $errors_flag = true;
} else {
    setcookie('email_value', $email, time() + 365*24*3600);
}

$birth_date = $_POST['birth_date'] ?? '';
if (empty($birth_date)) {
    setcookie('birth_date_error', '1', 0);
    $errors_flag = true;
} else {
    $dp = explode('-', $birth_date);
    if (count($dp) != 3 || !checkdate($dp[1], $dp[2], $dp[0])) {
        setcookie('birth_date_error', '1', 0);
        $errors_flag = true;
    } else {
        setcookie('birth_date_value', $birth_date, time() + 365*24*3600);
    }
}

$gender = $_POST['gender'] ?? '';
if (!in_array($gender, ['male', 'female'])) {
    setcookie('gender_error', '1', 0);
    $errors_flag = true;
} else {
    setcookie('gender_value', $gender, time() + 365*24*3600);
}

$languages = $_POST['languages'] ?? [];
$allowed_langs = [1,2,3,4,5,6,7,8,9,10,11,12];
if (empty($languages)) {
    setcookie('languages_error', '1', 0);
    $errors_flag = true;
} else {
    $valid = true;
    foreach ($languages as $lang) {
        if (!in_array($lang, $allowed_langs)) {
            $valid = false;
            break;
        }
    }
    if (!$valid) {
        setcookie('languages_error', '1', 0);
        $errors_flag = true;
    } else {
        setcookie('languages_value', implode(',', $languages), time() + 365*24*3600);
    }
}

$biography = trim($_POST['biography'] ?? '');
setcookie('biography_value', $biography, time() + 365*24*3600);

$contract = isset($_POST['contract']) ? 1 : 0;
if (!$contract) {
    setcookie('contract_error', '1', 0);
    $errors_flag = true;
} else {
    setcookie('contract_value', '1', time() + 365*24*3600);
}

if ($errors_flag) {
    header('Location: index.php');
    exit();
}

$languages_str = implode(',', $languages);

if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("UPDATE saved_forms SET full_name=?, phone=?, email=?, birth_date=?, gender=?, biography=?, contract_agreed=?, languages=? WHERE user_id=?");
    $stmt->execute([$fio, $phone, $email, $birth_date, $gender, $biography, $contract, $languages_str, $_SESSION['user_id']]);
    setcookie('save', '1', 0);
    header('Location: index.php');
    exit();
}


$login = 'user_' . substr(uniqid(), -6);
$plain_password = substr(md5(uniqid()), 0, 8);
$password_hash = password_hash($plain_password, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO users (login, password_hash) VALUES (?, ?)");
    $stmt->execute([$login, $password_hash]);
    $user_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO saved_forms (user_id, full_name, phone, email, birth_date, gender, biography, contract_agreed, languages) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$user_id, $fio, $phone, $email, $birth_date, $gender, $biography, $contract, $languages_str]);

    $pdo->commit();
    setcookie('login', $login, 0);
    setcookie('pass', $plain_password, 0);
    setcookie('save', '1', 0);
    header('Location: index.php');
    exit();
} catch (Exception $e) {
    $pdo->rollBack();
    setcookie('save_error', '1', 0);
    header('Location: index.php');
    exit();
}
?>