<?php
include 'config.php';
include 'functions.php';

// Определяем текущую неделю
$current_week = isset($_GET['week']) ? $_GET['week'] : date('Y-W');
list($year, $week) = explode('-', $current_week);
$week_start = new DateTime();
$week_start->setISODate($year, $week);
$week_days = [];

for ($i = 0; $i < 7; $i++) {
    $day = clone $week_start;
    $day->modify("+$i days");
    $week_days[] = $day;
}

// Получаем события для недели
$start_date = $week_days[0]->format('Y-m-d');
$end_date = $week_days[6]->format('Y-m-d');
$events = getEvents($start_date, $end_date);

// Получаем памятные даты (текущая неделя + следующая)
$next_week_end = clone $week_days[6];
$next_week_end->modify('+7 days');
$memorable_dates = getMemorableDates($start_date, $next_week_end->format('Y-m-d'));

// Функция для получения русских названий дней недели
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

// Функция для получения событий дня с учетом повторяющихся
function getEventsForDay($date, $events) {
    $day_events = array_filter($events, function($event) use ($date) {
        return $event['start_date'] === $date;
    });
    
    // События на весь день
    $all_day_events = array_filter($day_events, function($event) {
        return $event['is_all_day'];
    });
    
    // События по времени
    $timed_events = array_filter($day_events, function($event) {
        return !$event['is_all_day'];
    });
    
    // Сортируем по времени
    usort($timed_events, function($a, $b) {
        return strtotime($a['start_time']) - strtotime($b['start_time']);
    });
    
    return [
        'all_day' => $all_day_events,
        'timed' => $timed_events
    ];
}

// Функция для проверки, является ли событие прошедшим
function isEventPast($event, $current_date) {
    if ($event['is_all_day']) {
        return $event['start_date'] < $current_date;
    } else {
        $event_datetime = $event['start_date'] . ' ' . $event['start_time'];
        $current_datetime = $current_date . ' ' . date('H:i:s');
        return strtotime($event_datetime) < strtotime($current_datetime);
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> - Семейный ежедневник</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/mobile.css">
    <style>
        .event.recurring {
            border-left: 4px solid #9b59b6;
            background: #f8f0fc;
        }
        
        .recurring-badge {
            background: #9b59b6;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 0.7em;
            margin-left: 5px;
        }
        
        .event-icon {
            margin-right: 5px;
        }
        
        .event-time {
            font-size: 0.9em;
            color: #666;
            display: block;
            margin-bottom: 2px;
        }
        
        .no-events {
            text-align: center;
            color: #999;
            font-style: italic;
            padding: 20px;
            font-size: 0.9em;
        }
        
        .day-today {
            background: linear-gradient(135deg, #ffeaa7, #fab1a0) !important;
            border: 3px solid #e17055;
            transform: scale(1.02);
            z-index: 10;
        }
        
        .day-past {
            background: #f8f9fa;
            opacity: 0.8;
        }
        
        .event-past {
            opacity: 0.6;
            background: #ecf0f1 !important;
        }
        
        .weather-widget img {
            vertical-align: middle;
            margin-left: 5px;
        }
        
        .current-time {
            font-family: 'Courier New', monospace;
            font-size: 1.2em;
            background: #2c3e50;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Шапка -->
        <header class="header">
            <div class="weather-widget" id="weather">
                <span>Колпино: загрузка...</span>
            </div>
            <div class="current-time" id="current-time">
                <?= date('H:i') ?>
            </div>
        </header>

        <!-- Навигация по неделям -->
        <div class="week-navigation">
            <?php
            $prev_week = (new DateTime($week_days[0]->format('Y-m-d')))->modify('-1 week');
            $next_week = (new DateTime($week_days[0]->format('Y-m-d')))->modify('+1 week');
            ?>
            <a href="?week=<?= $prev_week->format('Y-W') ?>" class="nav-button">← Предыдущая неделя</a>
            <h2>Неделя <?= $week_days[0]->format('d.m.Y') ?> - <?= $week_days[6]->format('d.m.Y') ?></h2>
            <a href="?week=<?= $next_week->format('Y-W') ?>" class="nav-button">Следующая неделя →</a>
        </div>

        <!-- Сетка недели -->
        <div class="week-grid">
            <?php foreach ($week_days as $day): ?>
                <?php
                $is_today = $day->format('Y-m-d') === date('Y-m-d');
                $is_past = $day->format('Y-m-d') < date('Y-m-d');
                $day_class = $is_today ? 'day-today' : ($is_past ? 'day-past' : 'day-future');
                $day_events = getEventsForDay($day->format('Y-m-d'), $events);
                ?>
                
                <div class="day <?= $day_class ?>">
                    <div class="day-header">
                        <div class="day-name"><?= getRussianDayName($day->format('D')) ?></div>
                        <div class="day-date"><?= $day->format('d.m') ?></div>
                        <?php if ($is_today): ?>
                            <div class="today-badge">Сегодня</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="events-list">
                        <!-- События на весь день -->
                        <?php if (!empty($day_events['all_day'])): ?>
                            <?php foreach ($day_events['all_day'] as $event): ?>
                                <?php
                                $is_recurring = !empty($event['days_of_week']);
                                $event_class = $is_recurring ? 'event all-day recurring' : 'event all-day';
                                ?>
                                <div class="<?= $event_class ?>" data-members="<?= htmlspecialchars($event['members']) ?>">
                                    <span class="event-icon"><?= htmlspecialchars($event['icon']) ?></span>
                                    <?= htmlspecialchars($event['title']) ?>
                                    <?php if ($is_recurring): ?>
                                        <span class="recurring-badge" title="<?= getRecurrenceDescription($event) ?>">🔄</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <!-- События по времени -->
                        <?php if (!empty($day_events['timed'])): ?>
                            <?php foreach ($day_events['timed'] as $event): ?>
                                <?php
                                $is_past_event = isEventPast($event, $day->format('Y-m-d'));
                                $is_recurring = !empty($event['days_of_week']);
                                $event_class = $is_past_event ? 'event timed event-past' : 'event timed';
                                $event_class .= $is_recurring ? ' recurring' : '';
                                ?>
                                <div class="<?= $event_class ?>" data-members="<?= htmlspecialchars($event['members']) ?>">
                                    <span class="event-time">
                                        <?= date('H:i', strtotime($event['start_time'])) ?>
                                        <?php if ($event['end_time']): ?>
                                            - <?= date('H:i', strtotime($event['end_time'])) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="event-icon"><?= htmlspecialchars($event['icon']) ?></span>
                                    <?= htmlspecialchars($event['title']) ?>
                                    <?php if ($is_recurring): ?>
                                        <span class="recurring-badge" title="<?= getRecurrenceDescription($event) ?>">🔄</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <?php if (empty($day_events['all_day']) && empty($day_events['timed'])): ?>
                            <div class="no-events">Событий нет</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Памятные даты -->
        <div class="memorable-dates">
            <h3>📅 Ближайшие памятные даты</h3>
            <div class="dates-list">
                <?php if (empty($memorable_dates)): ?>
                    <div class="no-dates">Ближайших памятных дат нет</div>
                <?php else: ?>
                    <?php foreach ($memorable_dates as $date): ?>
                        <div class="memorable-date">
                            <span class="date"><?= isset($date['display_day']) ? $date['display_day'] : date('d.m', strtotime($date['event_date'])) ?></span>
                            <span class="event"><?= htmlspecialchars($date['event_name']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Кнопка перехода к задачам -->
        <div class="navigation-links">
            <a href="todos.php" class="nav-button">📋 Перейти к задачам</a>
            <a href="admin.php" class="nav-button admin-link">⚙️ Администрирование</a>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        // Обновление времени в реальном времени
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('ru-RU', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('current-time').textContent = timeString;
        }

        setInterval(updateTime, 1000);
        updateTime();

        // Получение погоды (упрощенная версия)
        async function getWeather() {
            try {
                // Список возможных описаний погоды для демонстрации
                const weatherConditions = [
                    { temp: '+3°C', desc: 'Облачно', icon: '04d' },
                    { temp: '+5°C', desc: 'Небольшой дождь', icon: '10d' },
                    { temp: '+7°C', desc: 'Переменная облачность', icon: '03d' },
                    { temp: '+2°C', desc: 'Пасмурно', icon: '04d' },
                    { temp: '+6°C', desc: 'Ясно', icon: '01d' }
                ];
                
                // Выбираем случайное состояние погоды для демонстрации
                const randomWeather = weatherConditions[Math.floor(Math.random() * weatherConditions.length)];
                
                document.getElementById('weather').innerHTML = `
                    Колпино: ${randomWeather.temp}, ${randomWeather.desc}
                    <img src="https://openweathermap.org/img/wn/${randomWeather.icon}.png" alt="${randomWeather.desc}" width="30" height="30">
                `;
            } catch (error) {
                console.error('Ошибка получения погоды:', error);
                document.getElementById('weather').innerHTML = 'Колпино: данные недоступны';
            }
        }

        getWeather();
        // Обновляем погоду каждые 10 минут
        setInterval(getWeather, 600000);

        // Анимация при загрузке страницы
        document.addEventListener('DOMContentLoaded', function() {
            const days = document.querySelectorAll('.day');
            days.forEach((day, index) => {
                setTimeout(() => {
                    day.style.opacity = '0';
                    day.style.transform = 'translateY(20px)';
                    day.style.transition = 'all 0.5s ease';
                    
                    setTimeout(() => {
                        day.style.opacity = '1';
                        day.style.transform = 'translateY(0)';
                    }, 50);
                }, index * 100);
            });
        });

        // Подсветка текущего времени в событиях
        function highlightCurrentTimeEvents() {
            const today = new Date().toISOString().split('T')[0];
            const currentTime = new Date().toTimeString().substring(0, 5);
            
            document.querySelectorAll('.day-today .event.timed').forEach(event => {
                const eventTime = event.querySelector('.event-time').textContent.split(' - ')[0];
                if (eventTime <= currentTime && !event.classList.contains('event-past')) {
                    event.classList.add('event-past');
                }
            });
        }

        // Обновляем подсветку каждую минуту
        setInterval(highlightCurrentTimeEvents, 60000);
        highlightCurrentTimeEvents();

        // Обработка кликов по событиям (можно расширить для редактирования)
        document.querySelectorAll('.event').forEach(event => {
            event.addEventListener('click', function() {
                const members = this.getAttribute('data-members');
                const title = this.textContent.trim();
                
                // В будущем здесь можно добавить модальное окно с деталями события
                console.log('Событие:', title, 'Участники:', members);
            });
        });

        // Адаптация для мобильных устройств
        function checkMobile() {
            if (window.innerWidth <= 768) {
                document.body.classList.add('mobile');
                // Скрываем некоторые элементы на мобильных
                const weekNavigation = document.querySelector('.week-navigation');
                if (weekNavigation) {
                    const links = weekNavigation.querySelectorAll('a');
                    links.forEach(link => {
                        link.textContent = link.textContent.includes('Предыдущая') ? '← Назад' : 
                                         link.textContent.includes('Следующая') ? 'Вперед →' : link.textContent;
                    });
                }
            } else {
                document.body.classList.remove('mobile');
            }
        }

        window.addEventListener('resize', checkMobile);
        checkMobile();
    </script>
</body>
</html>