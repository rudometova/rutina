<?php
include 'config.php';

session_start();
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header('Location: admin.php');
    exit;
}

$success = false;
$message = '';

try {
    if ($_POST['action'] === 'add_event') {
        // Обработка добавления события
    $is_recurring = isset($_POST['is_recurring']) ? 1 : 0;
    
    $stmt = $pdo->prepare("
        INSERT INTO events (title, description, start_date, end_date, start_time, end_time, is_all_day, is_recurring) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $is_all_day = isset($_POST['is_all_day']) ? 1 : 0;
    $start_time = $is_all_day ? null : ($_POST['start_time'] ?: null);
    $end_time = $is_all_day ? null : ($_POST['end_time'] ?: null);
    
    $stmt->execute([
        $_POST['title'],
        $_POST['description'] ?? '',
        $_POST['start_date'],
        $_POST['end_date'] ?: null,
        $start_time,
        $end_time,
        $is_all_day,
        $is_recurring
    ]);
    
    $event_id = $pdo->lastInsertId();
    
    // Если это повторяющееся событие, добавляем информацию о повторениях
    if ($is_recurring && isset($_POST['recurrence_days']) && !empty($_POST['recurrence_days'])) {
        $days_of_week = implode(',', $_POST['recurrence_days']);
        $recurrence_end = $_POST['recurrence_end_date'] ?: null;
        
        $stmt = $pdo->prepare("
            INSERT INTO event_recurrences (event_id, recurrence_type, days_of_week, end_date) 
            VALUES (?, 'weekly', ?, ?)
        ");
        
        $stmt->execute([$event_id, $days_of_week, $recurrence_end]);
    }
    
    // Добавляем связи с членами семьи
    if (isset($_POST['members']) && is_array($_POST['members'])) {
        $stmt = $pdo->prepare("INSERT INTO event_family_members (event_id, family_member_id) VALUES (?, ?)");
        foreach ($_POST['members'] as $member_id) {
            $stmt->execute([$event_id, $member_id]);
        }
    }
    
    // Добавляем связь с категорией
    if (!empty($_POST['category_id'])) {
        $stmt = $pdo->prepare("INSERT INTO event_categories (event_id, category_id) VALUES (?, ?)");
        $stmt->execute([$event_id, $_POST['category_id']]);
    }
    
    $success = true;
    $message = 'Событие успешно добавлено!' . ($is_recurring ? ' (Повторяющееся)' : '');
        
    } elseif ($_POST['action'] === 'add_todo') {
        // Обработка добавления задачи
        $stmt = $pdo->prepare("
            INSERT INTO todos (title, description) 
            VALUES (?, ?)
        ");
        
        $stmt->execute([
            $_POST['title'],
            $_POST['description'] ?? ''
        ]);
        
        $todo_id = $pdo->lastInsertId();
        
        // Добавляем связи с членами семьи
        if (isset($_POST['members']) && is_array($_POST['members'])) {
            $stmt = $pdo->prepare("INSERT INTO todo_family_members (todo_id, family_member_id) VALUES (?, ?)");
            foreach ($_POST['members'] as $member_id) {
                $stmt->execute([$todo_id, $member_id]);
            }
        }
        
        $success = true;
        $message = 'Задача успешно добавлена!';
        
    } elseif ($_POST['action'] === 'add_memorable_date') {
    // Обработка добавления памятной даты
    $stmt = $pdo->prepare("
        INSERT INTO memorable_dates (event_name, event_date) 
        VALUES (?, ?)
    ");
    
    // Сохраняем дату с любым годом (например, 2024), но важно только месяц и день
    $event_date = $_POST['event_date'];
    $event_date = date('2024-m-d', strtotime($event_date)); // Сохраняем с фиксированным годом
    
    $stmt->execute([
        $_POST['event_name'],
        $event_date
    ]);
    
    $success = true;
    $message = 'Памятная дата успешно добавлена!';
}
} catch (Exception $e) {
    $success = false;
    $message = 'Ошибка: ' . $e->getMessage();
}

// Перенаправляем обратно в админку с сообщением
$_SESSION['admin_message'] = $message;
$_SESSION['admin_success'] = $success;
header('Location: admin.php');
exit;
?>