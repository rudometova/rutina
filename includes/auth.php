<?php
// Функции для аутентификации
function checkAdminAuth() {
    if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
        header('Location: admin.php');
        exit;
    }
}

function logout() {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Автопроверка для админских страниц
if (basename($_SERVER['PHP_SELF']) != 'admin.php' && 
    strpos($_SERVER['REQUEST_URI'], 'admin') !== false) {
    checkAdminAuth();
}
?>