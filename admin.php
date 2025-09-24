<?php
include 'config.php';

// Проверка авторизации
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if ($_POST['login'] === ADMIN_LOGIN && $_POST['password'] === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $error = "Неверный логин или пароль";
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    showLoginForm($error ?? '');
    exit;
}

// Если авторизованы, показываем админ-панель
showAdminPanel();

function showLoginForm($error = '') {
    echo '
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Вход в админку - Rutina</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                background: linear-gradient(135deg, #667eea, #764ba2);
                display: flex; 
                justify-content: center; 
                align-items: center; 
                min-height: 100vh; 
                margin: 0; 
            }
            .login-form { 
                background: white; 
                padding: 40px; 
                border-radius: 15px; 
                box-shadow: 0 10px 25px rgba(0,0,0,0.2); 
                width: 100%; 
                max-width: 400px; 
            }
            .login-form h2 { 
                text-align: center; 
                margin-bottom: 30px; 
                color: #333; 
            }
            .form-group { 
                margin-bottom: 20px; 
            }
            .form-group label { 
                display: block; 
                margin-bottom: 5px; 
                color: #666; 
                font-weight: bold;
            }
            .form-group input { 
                width: 100%; 
                padding: 12px; 
                border: 2px solid #ddd; 
                border-radius: 8px; 
                font-size: 16px; 
                transition: border-color 0.3s;
            }
            .form-group input:focus {
                border-color: #3498db;
                outline: none;
            }
            .submit-btn { 
                width: 100%; 
                padding: 12px; 
                background: #3498db; 
                color: white; 
                border: none; 
                border-radius: 8px; 
                font-size: 16px; 
                cursor: pointer; 
                transition: background 0.3s;
            }
            .submit-btn:hover { 
                background: #2980b9; 
            }
            .error { 
                color: #e74c3c; 
                text-align: center; 
                margin-bottom: 15px; 
            }
        </style>
    </head>
    <body>
        <div class="login-form">
            <h2>Вход в админку Rutina</h2>
            ' . ($error ? '<div class="error">' . $error . '</div>' : '') . '
            <form method="POST">
                <div class="form-group">
                    <label>Логин:</label>
                    <input type="text" name="login" required>
                </div>
                <div class="form-group">
                    <label>Пароль:</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="submit-btn">Войти</button>
            </form>
        </div>
    </body>
    </html>';
}

function showAdminPanel() {
    global $pdo;
    
    // Получаем данные для форм
    $family_members = getFamilyMembers();
    $categories = getCategories();
    
    // Показываем сообщения об успехе/ошибке
    $message_html = '';
    if (isset($_SESSION['admin_message'])) {
        $message_type = $_SESSION['admin_success'] ? 'success' : 'error';
        $message_html = '<div class="message ' . $message_type . '">' . $_SESSION['admin_message'] . '</div>';
        unset($_SESSION['admin_message']);
        unset($_SESSION['admin_success']);
    }
    
    echo '
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Админка - Rutina</title>
        <link rel="stylesheet" href="assets/css/style.css">
        <link rel="stylesheet" href="assets/css/mobile.css">
        <style>
            .admin-panel {
                background: rgba(255, 255, 255, 0.95);
                border-radius: 15px;
                padding: 30px;
                margin-top: 20px;
            }
            
            .admin-section {
                margin-bottom: 30px;
                padding: 20px;
                border: 2px solid #eee;
                border-radius: 10px;
            }
            
            .admin-section h3 {
                color: #2c3e50;
                margin-bottom: 20px;
                padding-bottom: 10px;
                border-bottom: 2px solid #eee;
            }
            
            .admin-form .form-group {
                margin-bottom: 15px;
            }
            
            .admin-form label {
                display: block;
                margin-bottom: 5px;
                font-weight: bold;
                color: #2c3e50;
            }
            
            .admin-form input,
            .admin-form select,
            .admin-form textarea {
                width: 100%;
                padding: 10px;
                border: 2px solid #ddd;
                border-radius: 5px;
                font-size: 14px;
            }
            
            .admin-form input:focus,
            .admin-form select:focus,
            .admin-form textarea:focus {
                border-color: #3498db;
                outline: none;
            }
            
            .checkbox-group {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 10px;
                margin-top: 10px;
            }
            
            .checkbox-item {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .submit-btn {
                background: #27ae60;
                color: white;
                padding: 12px 30px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 16px;
                transition: background 0.3s;
            }
            
            .submit-btn:hover {
                background: #219a52;
            }
            
            .form-actions {
                display: flex;
                gap: 15px;
                margin-top: 20px;
            }
            
            .message {
                padding: 15px;
                margin-bottom: 20px;
                border-radius: 5px;
                font-weight: bold;
            }
            
            .message.success {
                background: #d4edda;
                color: #155724;
                border: 1px solid #c3e6cb;
            }
            
            .message.error {
                background: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
            }
            
            .work-type-selector {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 5px;
                margin-top: 10px;
                border-left: 4px solid #3498db;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <header class="header">
                <h1>Панель администрирования Rutina</h1>
                <div>
                    <a href="index.php" class="nav-button">На главную</a>
                    <a href="?logout=1" class="nav-button admin-link">Выйти</a>
                </div>
            </header>

            ' . $message_html . '

            <div class="admin-panel">
                <!-- Форма добавления события -->
                <div class="admin-section">
                    <h3>📅 Добавить событие</h3>
                    <form method="POST" class="admin-form" action="admin_actions.php">
                        <input type="hidden" name="action" value="add_event">
                        
                        <div class="form-group">
                            <label>Название события:</label>
                            <input type="text" name="title" required placeholder="Например: Посещение врача">
                        </div>
                        
                        <div class="form-group">
                            <label>Описание (необязательно):</label>
                            <textarea name="description" rows="2" placeholder="Дополнительные детали..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Дата начала:</label>
                            <input type="date" name="start_date" required value="' . date('Y-m-d') . '">
                        </div>
                        
                        <div class="form-group">
                            <label>Дата окончания (если период):</label>
                            <input type="date" name="end_date">
                        </div>
                        
                        <div class="form-group">
                            <label>Время начала:</label>
                            <input type="time" name="start_time">
                        </div>
                        
                        <div class="form-group">
                            <label>Время окончания:</label>
                            <input type="time" name="end_time">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="is_all_day" value="1" id="is_all_day"> Событие на весь день
                            </label>
                        </div>
                        <!-- Блок повторяющихся событий -->
<div class="form-group">
    <label>
        <input type="checkbox" name="is_recurring" value="1" id="is_recurring"> 
        Повторяющееся событие
    </label>
</div>

<div id="recurrence-options" style="display: none; background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 10px;">
    <div class="form-group">
        <label>Повторять по дням недели:</label>
        <div class="checkbox-group" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; margin-top: 10px;">
            <div class="checkbox-item">
                <input type="checkbox" name="recurrence_days[]" value="1" id="day_mon">
                <label for="day_mon">Понедельник</label>
            </div>
            <div class="checkbox-item">
                <input type="checkbox" name="recurrence_days[]" value="2" id="day_tue">
                <label for="day_tue">Вторник</label>
            </div>
            <div class="checkbox-item">
                <input type="checkbox" name="recurrence_days[]" value="3" id="day_wed">
                <label for="day_wed">Среда</label>
            </div>
            <div class="checkbox-item">
                <input type="checkbox" name="recurrence_days[]" value="4" id="day_thu">
                <label for="day_thu">Четверг</label>
            </div>
            <div class="checkbox-item">
                <input type="checkbox" name="recurrence_days[]" value="5" id="day_fri">
                <label for="day_fri">Пятница</label>
            </div>
            <div class="checkbox-item">
                <input type="checkbox" name="recurrence_days[]" value="6" id="day_sat">
                <label for="day_sat">Суббота</label>
            </div>
            <div class="checkbox-item">
                <input type="checkbox" name="recurrence_days[]" value="7" id="day_sun">
                <label for="day_sun">Воскресенье</label>
            </div>
        </div>
    </div>
    
    <div class="form-group">
        <label>Дата окончания повторений (необязательно):</label>
        <input type="date" name="recurrence_end_date" id="recurrence_end_date">
    </div>
</div>
                        <div class="form-group">
                            <label>Члены семьи:</label>
                            <div class="checkbox-group">';
    
    foreach ($family_members as $member) {
        echo '<div class="checkbox-item">
                <input type="checkbox" name="members[]" value="' . $member['id'] . '" id="member_' . $member['id'] . '" class="member-checkbox">
                <label for="member_' . $member['id'] . '" style="color: ' . $member['color'] . '; font-weight: bold;">' . $member['name'] . '</label>
              </div>';
    }
    
    echo '              </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Категория:</label>
                            <select name="category_id" required id="category_id">
                                <option value="">Выберите категорию</option>';
    
    foreach ($categories as $category) {
        echo '<option value="' . $category['id'] . '">' . $category['icon'] . ' ' . $category['name'] . '</option>';
    }
    
    echo '              </select>
                        </div>
                        
                        <div id="work-type-selector" class="work-type-selector" style="display: none;">
                            <div class="form-group">
                                <label>Тип работы (для Папы):</label>
                                <select name="work_type">
                                    <option value="">Выберите тип работы</option>
                                    <option value="Дежурный">Дежурный</option>
                                    <option value="Помогающий">Помогающий</option>
                                    <option value="Хлебзавод">Хлебзавод</option>
                                    <option value="МЧС">МЧС</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="submit-btn">✅ Добавить событие</button>
                            <button type="reset" class="nav-button">Очистить</button>
                        </div>
                    </form>
                </div>

                <!-- Форма добавления задачи -->
                <div class="admin-section">
                    <h3>📝 Добавить задачу в To-Do лист</h3>
                    <form method="POST" class="admin-form" action="admin_actions.php">
                        <input type="hidden" name="action" value="add_todo">
                        
                        <div class="form-group">
                            <label>Название задачи:</label>
                            <input type="text" name="title" required placeholder="Например: Купить продукты">
                        </div>
                        
                        <div class="form-group">
                            <label>Комментарий (необязательно):</label>
                            <textarea name="description" rows="3" placeholder="Дополнительные детали..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Члены семьи:</label>
                            <div class="checkbox-group">';
    
    foreach ($family_members as $member) {
        echo '<div class="checkbox-item">
                <input type="checkbox" name="members[]" value="' . $member['id'] . '" id="todo_member_' . $member['id'] . '">
                <label for="todo_member_' . $member['id'] . '" style="color: ' . $member['color'] . '; font-weight: bold;">' . $member['name'] . '</label>
              </div>';
    }
    
    echo '              </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="submit-btn">✅ Добавить задачу</button>
                        </div>
                    </form>
                </div>

                <!-- Форма добавления памятной даты -->
                <div class="admin-section">
                    <h3>🎉 Добавить памятную дату</h3>
                    <form method="POST" class="admin-form" action="admin_actions.php">
                        <input type="hidden" name="action" value="add_memorable_date">
                        
                        <div class="form-group">
                            <label>Событие:</label>
                            <input type="text" name="event_name" required placeholder="Например: День рождения Мамы">
                        </div>
                        
                        <div class="form-group">
                            <label>Дата:</label>
                            <input type="date" name="event_date" required value="' . date('Y-m-d') . '">
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="submit-btn">✅ Добавить памятную дату</button>
                        </div>
                    </form>
                </div>
                
                <!-- Просмотр существующих данных -->
                <div class="admin-section">
                    <h3>👁️ Просмотр данных</h3>
                    <div class="form-actions">
                        <a href="index.php" class="nav-button">Посмотреть календарь</a>
                        <a href="todos.php" class="nav-button">Посмотреть задачи</a>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
            // Автоматическое скрытие/показ времени при выборе "весь день"
            document.getElementById("is_all_day").addEventListener("change", function() {
                const timeInputs = document.querySelectorAll("input[type=\"time\"]");
                timeInputs.forEach(input => {
                    input.disabled = this.checked;
                    if (this.checked) {
                        input.value = "";
                    }
                });
            });
            
            // Проверка комбинации "Работа + Папа"
            function checkWorkDadCombination() {
                const categorySelect = document.getElementById("category_id");
                const memberCheckboxes = document.querySelectorAll(".member-checkbox");
                const workTypeSelector = document.getElementById("work-type-selector");
                
                const isWorkSelected = categorySelect.value === "1"; // ID работы
                let isDadSelected = false;
                
                memberCheckboxes.forEach(checkbox => {
                    // Проверяем, выбран ли чекбокс с ID Папы (обычно ID=1)
                    if (checkbox.checked && checkbox.value === "1") {
                        isDadSelected = true;
                    }
                });
                
                if (isWorkSelected && isDadSelected) {
                    workTypeSelector.style.display = "block";
                } else {
                    workTypeSelector.style.display = "none";
                    // Очищаем значение при скрытии
                    const workTypeSelect = workTypeSelector.querySelector("select");
                    if (workTypeSelect) {
                        workTypeSelect.value = "";
                    }
                }
            }
            
            // Назначаем обработчики событий
            document.getElementById("category_id").addEventListener("change", checkWorkDadCombination);
            document.querySelectorAll(".member-checkbox").forEach(checkbox => {
                checkbox.addEventListener("change", checkWorkDadCombination);
            });
            
            // Автоматическое заполнение названия при выборе типа работы
            const workTypeSelect = document.querySelector("select[name=\"work_type\"]");
            const eventTitleInput = document.querySelector("input[name=\"title\"]");
            
            if (workTypeSelect && eventTitleInput) {
                workTypeSelect.addEventListener("change", function() {
                    if (this.value) {
                        eventTitleInput.value = "Работа: " + this.value;
                    }
                });
            }
            
            // Валидация форм
            document.querySelectorAll(".admin-form").forEach(form => {
                form.addEventListener("submit", function(e) {
                    let isValid = true;
                    const requiredFields = this.querySelectorAll("[required]");
                    
                    requiredFields.forEach(field => {
                        if (!field.value.trim()) {
                            isValid = false;
                            field.style.borderColor = "red";
                        } else {
                            field.style.borderColor = "";
                        }
                    });
                    
                    if (!isValid) {
                        e.preventDefault();
                        alert("Пожалуйста, заполните все обязательные поля");
                    }
                });
            });
          // Управление отображением опций повторения
document.getElementById('is_recurring').addEventListener('change', function() {
    const recurrenceOptions = document.getElementById('recurrence-options');
    recurrenceOptions.style.display = this.checked ? 'block' : 'none';
    
    // Автоматически выбираем день недели начальной даты
    if (this.checked) {
        const startDateInput = document.querySelector('input[name="start_date"]');
        if (startDateInput.value) {
            const startDate = new Date(startDateInput.value);
            const dayOfWeek = startDate.getDay(); // 0-6 (Вс-Сб)
            const adjustedDay = dayOfWeek === 0 ? 7 : dayOfWeek; // Преобразуем в 1-7 (Пн-Вс)
            
            const dayCheckbox = document.querySelector(`input[name="recurrence_days[]"][value="${adjustedDay}"]`);
            if (dayCheckbox) {
                dayCheckbox.checked = true;
            }
        }
    }
});

// Автоматическое заполнение даты окончания повторений
const startDateInput = document.querySelector('input[name="start_date"]');
const endDateInput = document.querySelector('input[name="recurrence_end_date"]');

if (startDateInput && endDateInput) {
    startDateInput.addEventListener('change', function() {
        if (!endDateInput.value && document.getElementById('is_recurring').checked) {
            // Устанавливаем окончание повторений через 3 месяца от начала
            const startDate = new Date(this.value);
            startDate.setMonth(startDate.getMonth() + 3);
            endDateInput.value = startDate.toISOString().split('T')[0];
        }
    });
}  
        </script>
    </body>
    </html>';
}

// Функции для получения данных
function getFamilyMembers() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM family_members ORDER BY id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


?>

