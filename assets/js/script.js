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

// Получение погоды
async function getWeather() {
    try {
        const response = await fetch('api/weather.php');
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('weather').innerHTML = `
                Колпино: ${data.temperature}°C, ${data.description}
                <img src="http://openweathermap.org/img/wn/${data.icon}.png" alt="${data.description}">
            `;
        } else {
            document.getElementById('weather').textContent = 'Колпино: данные недоступны';
        }
    } catch (error) {
        console.error('Ошибка получения погоды:', error);
        document.getElementById('weather').textContent = 'Колпино: ошибка загрузки';
    }
}

getWeather();
setInterval(getWeather, 300000); // Обновление каждые 5 минут

// Анимация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    const days = document.querySelectorAll('.day');
    days.forEach((day, index) => {
        day.style.animationDelay = `${index * 0.1}s`;
        day.classList.add('fade-in');
    });
});