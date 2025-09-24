<?php
include '../includes/config.php';

// Функция для получения погоды из OpenWeatherMap
function getWeatherData($city) {
    $api_key = 'your_api_key_here'; // Нужно получить на openweathermap.org
    $url = "http://api.openweathermap.org/data/2.5/weather?q={$city}&units=metric&lang=ru&appid={$api_key}";
    
    // Временная заглушка, так как нужен API ключ
    return [
        'success' => true,
        'temperature' => rand(-5, 25),
        'description' => 'Облачно',
        'icon' => '04d'
    ];
    
    /*
    // Рабочий код (раскомментировать после получения API ключа)
    $response = file_get_contents($url);
    if ($response) {
        $data = json_decode($response, true);
        return [
            'success' => true,
            'temperature' => round($data['main']['temp']),
            'description' => $data['weather'][0]['description'],
            'icon' => $data['weather'][0]['icon']
        ];
    }
    return ['success' => false];
    */
}

header('Content-Type: application/json');
echo json_encode(getWeatherData(CITY));
?>