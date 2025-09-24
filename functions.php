<?php
// Функция для получения событий на период с учетом повторений
function getEvents($start_date, $end_date) {
    global $pdo;
    
    // Получаем обычные события
    $stmt = $pdo->prepare("
        SELECT e.*, 
               GROUP_CONCAT(DISTINCT fm.name) as members, 
               GROUP_CONCAT(DISTINCT fm.color) as colors,
               c.name as category, 
               c.icon as icon,
               er.days_of_week, 
               er.recurrence_type, 
               er.end_date as recurrence_end
        FROM events e
        LEFT JOIN event_family_members efm ON e.id = efm.event_id
        LEFT JOIN family_members fm ON efm.family_member_id = fm.id
        LEFT JOIN event_categories ec ON e.id = ec.event_id
        LEFT JOIN categories c ON ec.category_id = c.id
        LEFT JOIN event_recurrences er ON e.id = er.event_id
        WHERE (e.start_date BETWEEN ? AND ?) 
           OR (e.is_recurring = TRUE AND e.start_date <= ?)
        GROUP BY e.id
        ORDER BY e.is_all_day DESC, e.start_time ASC
    ");
    
    $stmt->execute([$start_date, $end_date, $end_date]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Обрабатываем повторяющиеся события
    $recurring_events = [];
    $all_events = [];
    
    foreach ($events as $event) {
        if ($event['is_recurring'] && !empty($event['days_of_week'])) {
            // Генерируем события для каждого дня повторения в указанном периоде
            $recurring_events = array_merge($recurring_events, 
                generateRecurringEvents($event, $start_date, $end_date));
        } else {
            $all_events[] = $event;
        }
    }
    
    return array_merge($all_events, $recurring_events);
}

// Функция для генерации повторяющихся событий
function generateRecurringEvents($event, $start_date, $end_date) {
    $generated_events = [];
    
    if (empty($event['days_of_week'])) {
        return $generated_events;
    }
    
    $days_of_week = explode(',', $event['days_of_week']);
    
    $current_date = new DateTime($start_date);
    $end_datetime = new DateTime($end_date);
    $recurrence_end = !empty($event['recurrence_end']) ? new DateTime($event['recurrence_end']) : $end_datetime;
    
    // Определяем реальную конечную дату
    $real_end = ($recurrence_end < $end_datetime) ? $recurrence_end : $end_datetime;
    
    while ($current_date <= $real_end) {
        $current_day_of_week = $current_date->format('N'); // 1-7 (Пн-Вс)
        
        if (in_array($current_day_of_week, $days_of_week)) {
            // Проверяем, что дата не раньше начала события
            $event_start_date = new DateTime($event['start_date']);
            if ($current_date >= $event_start_date) {
                // Создаем копию события для этого дня
                $new_event = $event;
                $new_event['start_date'] = $current_date->format('Y-m-d');
                $new_event['is_recurring_instance'] = true;
                $new_event['original_event_id'] = $event['id'];
                
                $generated_events[] = $new_event;
            }
        }
        
        $current_date->modify('+1 day');
    }
    
    return $generated_events;
}

// Функция для получения памятных дат
function getMemorableDates($start_date, $end_date) {
    global $pdo;
    
    // Получаем все памятные даты из базы
    $stmt = $pdo->prepare("SELECT * FROM memorable_dates ORDER BY event_date");
    $stmt->execute();
    $all_dates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $filtered_dates = [];
    $current_year = date('Y');
    
    // Проверяем ближайшие 2 года (текущий и следующий)
    for ($year = $current_year; $year <= $current_year + 1; $year++) {
        foreach ($all_dates as $date) {
            $event_day = date('d', strtotime($date['event_date']));
            $event_month = date('m', strtotime($date['event_date']));
            $current_date = $year . '-' . $event_month . '-' . $event_day;
            
            if ($current_date >= $start_date && $current_date <= $end_date) {
                $date['display_date'] = $current_date;
                $date['display_day'] = $event_day . '.' . $event_month;
                $filtered_dates[] = $date;
            }
        }
    }
    
    // Сортируем по дате
    usort($filtered_dates, function($a, $b) {
        return strcmp($a['display_date'], $b['display_date']);
    });
    
    return $filtered_dates;
}

// Функция для получения задач
function getTodos() {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT t.*, GROUP_CONCAT(fm.name) as members
        FROM todos t
        LEFT JOIN todo_family_members tfm ON t.id = tfm.todo_id
        LEFT JOIN family_members fm ON tfm.family_member_id = fm.id
        WHERE t.is_completed = FALSE
        GROUP BY t.id
    ");
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Функция для получения членов семьи
function getFamilyMembers() {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM family_members ORDER BY id");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Функция для получения категорий
function getCategories() {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY id");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Функция для получения названия дня недели по номеру
function getDayNameByNumber($day_number) {
    $days = [
        1 => 'ПН',
        2 => 'ВТ', 
        3 => 'СР',
        4 => 'ЧТ',
        5 => 'ПТ',
        6 => 'СБ',
        7 => 'ВС'
    ];
    return $days[$day_number] ?? '';
}

// Функция для описания повторения
function getRecurrenceDescription($event) {
    if (empty($event['days_of_week'])) return '';
    
    $days = explode(',', $event['days_of_week']);
    $day_names = array_map('getDayNameByNumber', $days);
    
    return 'по ' . implode(', ', $day_names);
}

// Функция для получения русских названий дней недели
if (!function_exists('getRussianDayName')) {
    function getRussianDayName($englishDay) {
        $days = [
            'Mon' => 'Пн',
            'Tue' => 'Вт', 
            'Wed' => 'Ср',
            'Thu' => 'Чт',
            'Fri' => 'Пт',
            'Sat' => 'Сб',
            'Sun' => 'Вс'
        ];
        return $days[$englishDay] ?? $englishDay;
    }
}
?>