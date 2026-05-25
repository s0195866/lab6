<html>
<head>
    <meta charset="UTF-8">
    <title>Анкета разработчика (задание 5)</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 20px auto; padding: 20px; }
        .error-message { color: red; font-size: 0.9em; margin-top: 5px; }
        .success-message { color: green; background: #e0ffe0; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .error-input { border: 2px solid red !important; background-color: #ffe6e6; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        .required:after { content: " *"; color: red; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        select[multiple] { min-height: 120px; }
        .radio-group { display: flex; gap: 15px; }
        .btn-submit { background: #3498db; color: white; border: none; padding: 10px; font-size: 16px; border-radius: 5px; cursor: pointer; width: 100%; }
        .btn-submit:hover { background: #2980b9; }
        .logout { display: inline-block; margin-top: 20px; text-align: center; width: 100%; }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!empty($messages)): ?>
            <div id="messages">
                <?php foreach ($messages as $msg) echo $msg; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
  
            <div class="form-group">
                <label for="fio" class="required">ФИО</label>
                <input type="text" id="fio" name="fio" value="<?= htmlspecialchars($values['fio'] ?? '') ?>" class="<?= ($errors['fio'] ?? false) ? 'error-input' : '' ?>">
                <?php if ($errors['fio'] ?? false): ?>
                    <div class="error-message">Заполните ФИО.</div>
                <?php endif; ?>
            </div>


            <div class="form-group">
                <label for="phone" class="required">Телефон</label>
                <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($values['phone'] ?? '') ?>" class="<?= ($errors['phone'] ?? false) ? 'error-input' : '' ?>">
                <?php if ($errors['phone'] ?? false): ?>
                    <div class="error-message">Введите номер в формате +7XXXXXXXXXX.</div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email" class="required">E-mail</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($values['email'] ?? '') ?>" class="<?= ($errors['email'] ?? false) ? 'error-input' : '' ?>">
                <?php if ($errors['email'] ?? false): ?>
                    <div class="error-message">Введите корректный email.</div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="birth_date" class="required">Дата рождения</label>
                <input type="date" id="birth_date" name="birth_date" value="<?= htmlspecialchars($values['birth_date'] ?? '') ?>" class="<?= ($errors['birth_date'] ?? false) ? 'error-input' : '' ?>">
                <?php if ($errors['birth_date'] ?? false): ?>
                    <div class="error-message">Укажите корректную дату.</div>
                <?php endif; ?>
            </div>

  
            <div class="form-group">
                <label class="required">Пол</label>
                <div class="radio-group">
                    <label><input type="radio" name="gender" value="male" <?= ($values['gender'] ?? '') == 'male' ? 'checked' : '' ?>> Мужской</label>
                    <label><input type="radio" name="gender" value="female" <?= ($values['gender'] ?? '') == 'female' ? 'checked' : '' ?>> Женский</label>
                </div>
                <?php if ($errors['gender'] ?? false): ?>
                    <div class="error-message">Выберите пол.</div>
                <?php endif; ?>
            </div>

   
            <div class="form-group">
                <label for="languages" class="required">Любимый язык программирования</label>
                <select name="languages[]" id="languages" multiple class="<?= ($errors['languages'] ?? false) ? 'error-input' : '' ?>">
                    <?php
                    $lang_list = [1=>'Pascal',2=>'C',3=>'C++',4=>'JavaScript',5=>'PHP',6=>'Python',7=>'Java',8=>'Haskell',9=>'Clojure',10=>'Prolog',11=>'Scala',12=>'Go'];
                    $selected_langs = $values['languages'] ?? [];
                    foreach ($lang_list as $id => $name):
                        $selected = in_array($id, $selected_langs) ? 'selected' : '';
                    ?>
                        <option value="<?= $id ?>" <?= $selected ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($errors['languages'] ?? false): ?>
                    <div class="error-message">Выберите хотя бы один язык.</div>
                <?php endif; ?>
            </div>


            <div class="form-group">
                <label for="biography">Биография</label>
                <textarea id="biography" name="biography" rows="4"><?= htmlspecialchars($values['biography'] ?? '') ?></textarea>
            </div>


            <div class="form-group">
                <label><input type="checkbox" name="contract" <?= ($values['contract'] ?? '') == 'checked' ? 'checked' : '' ?>> <span class="required">Я ознакомлен(а) с контрактом</span></label>
                <?php if ($errors['contract'] ?? false): ?>
                    <div class="error-message">Подтвердите ознакомление.</div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn-submit">Сохранить</button>
        </form>

        <div class="logout">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="logout.php">Выйти</a>
            <?php else: ?>
                <a href="login.php">Войти для редактирования ранее сохранённых данных</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>