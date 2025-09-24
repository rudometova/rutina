<?php
include 'config.php';
include 'functions.php';

// Получаем все задачи
$todos = getTodos();

// Получаем членов семьи и их цвета
$family_members = getFamilyMembers();
$members_colors = [];
foreach ($family_members as $member) {
    $members_colors[$member['name']] = $member['color'];
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Задачи - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/mobile.css">
    <style>
        .todos-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .family-member-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            animation: fadeIn 0.5s ease-out;
        }

        .family-member-card:hover {
            transform: translateY(-5px);
        }

        .member-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }

        .member-color {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            margin-right: 10px;
        }

        .member-name {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
        }

        .todo-item {
            background: #f8f9fa;
            padding: 10px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }

        .todo-title {
            font-weight: bold;
            margin-bottom: 5px;
            color: #2c3e50;
        }

        .todo-description {
            font-size: 14px;
            color: #666;
        }

        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            background: #3498db;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .back-button:hover {
            background: #2980b9;
        }

        .page-title {
            text-align: center;
            color: white;
            margin-bottom: 30px;
            font-size: 2.5em;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-button">← Назад к календарю</a>
        
        <h1 class="page-title">Задачи членов семьи</h1>
        
        <div class="todos-container">
            <?php
            // Группируем задачи по членам семьи
            $members_todos = [];
            foreach ($todos as $todo) {
                if (!empty($todo['members'])) {
                    $members = explode(',', $todo['members']);
                    foreach ($members as $member) {
                        $member = trim($member);
                        if (!isset($members_todos[$member])) {
                            $members_todos[$member] = [];
                        }
                        $members_todos[$member][] = $todo;
                    }
                }
            }
            
            // Выводим карточки для каждого члена семьи
            foreach ($members_colors as $member_name => $color) {
                $member_todos = isset($members_todos[$member_name]) ? $members_todos[$member_name] : [];
                ?>
                <div class="family-member-card">
                    <div class="member-header">
                        <div class="member-color" style="background-color: <?= $color ?>"></div>
                        <div class="member-name"><?= htmlspecialchars($member_name) ?></div>
                    </div>
                    
                    <div class="todos-list">
                        <?php if (empty($member_todos)): ?>
                            <div class="todo-item">
                                <div class="todo-title">Задач нет</div>
                                <div class="todo-description">Все задачи выполнены! 🎉</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($member_todos as $todo): ?>
                                <div class="todo-item">
                                    <div class="todo-title"><?= htmlspecialchars($todo['title']) ?></div>
                                    <?php if (!empty($todo['description'])): ?>
                                        <div class="todo-description"><?= htmlspecialchars($todo['description']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
            }
            
            // Если у некоторых членов семьи нет задач, показываем их тоже
            $members_without_todos = array_diff(array_keys($members_colors), array_keys($members_todos));
            foreach ($members_without_todos as $member_name) {
                ?>
                <div class="family-member-card">
                    <div class="member-header">
                        <div class="member-color" style="background-color: <?= $members_colors[$member_name] ?>"></div>
                        <div class="member-name"><?= htmlspecialchars($member_name) ?></div>
                    </div>
                    
                    <div class="todos-list">
                        <div class="todo-item">
                            <div class="todo-title">Задач нет</div>
                            <div class="todo-description">Все задачи выполнены! 🎉</div>
                        </div>
                    </div>
                </div>
                <?php
            }
            ?>
        </div>
    </div>
</body>
</html>