<?php
include '../includes/config.php';
include '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $start_date = $_GET['start'] ?? date('Y-m-d');
    $end_date = $_GET['end'] ?? date('Y-m-d', strtotime('+7 days'));
    
    $events = getEvents($start_date, $end_date);
    echo json_encode($events);
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Добавление нового события
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        $pdo->beginTransaction();
        
        // Вставляем событие
        $stmt = $pdo->prepare("
            INSERT INTO events (title, description, start_date, end_date, start_time, end_time, is_all_day, is_recurring, recurrence_pattern)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['title'],
            $data['description'] ?? '',
            $data['start_date'],
            $data['end_date'] ?? null,
            $data['start_time'] ?? null,
            $data['end_time'] ?? null,
            $data['is_all_day'] ? 1 : 0,
            $data['is_recurring'] ? 1 : 0,
            $data['recurrence_pattern'] ?? null
        ]);
        
        $event_id = $pdo->lastInsertId();
        
        // Связываем с членами семьи
        if (!empty($data['members'])) {
            $stmt = $pdo->prepare("INSERT INTO event_family_members (event_id, family_member_id) VALUES (?, ?)");
            foreach ($data['members'] as $member_id) {
                $stmt->execute([$event_id, $member_id]);
            }
        }
        
        // Связываем с категорией
        if (!empty($data['category_id'])) {
            $stmt = $pdo->prepare("INSERT INTO event_categories (event_id, category_id) VALUES (?, ?)");
            $stmt->execute([$event_id, $data['category_id']]);
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'event_id' => $event_id]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>