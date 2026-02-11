<?php
/**
 * API Configuration для интеграции с WordPress через REST API
 * Используется для безопасного получения контента из WordPress
 * без загрузки всей системы WordPress
 */

// Конфигурация
define('WP_API_BASE', 'http://localhost:8080/wp/wp-json/wp/v2');
define('WP_API_TIMEOUT', 5);
define('WP_API_CONNECT_TIMEOUT', 3);

/**
 * Получить страницу WordPress по slug
 * @param string $slug - slug страницы (например: 'uslugi')
 * @return array|null - данные страницы или null при ошибке
 */
function get_wp_page_by_slug($slug) {
    $url = WP_API_BASE . '/pages?slug=' . urlencode($slug);
    
    $response = fetch_from_wp_api($url);
    
    if (!empty($response) && is_array($response)) {
        return $response[0];
    }
    
    return null;
}

/**
 * Получить страницу WordPress по ID
 * @param int $page_id - ID страницы
 * @return array|null - данные страницы или null при ошибке
 */
function get_wp_page_by_id($page_id) {
    $url = WP_API_BASE . '/pages/' . intval($page_id);
    
    $response = fetch_from_wp_api($url);
    
    return is_array($response) ? $response : null;
}

/**
 * Получить посты/записи WordPress по категории
 * @param string $category_slug - slug категории
 * @param int $per_page - количество записей
 * @return array|null - массив записей или null при ошибке
 */
function get_wp_posts_by_category($category_slug, $per_page = 10) {
    $url = WP_API_BASE . '/posts?categories=' . urlencode($category_slug) . '&per_page=' . intval($per_page);
    
    $response = fetch_from_wp_api($url);
    
    return is_array($response) ? $response : null;
}

/**
 * Получить меню из WordPress
 * @param string $menu_location - расположение меню
 * @return array|null - данные меню или null при ошибке
 */
function get_wp_menu($menu_location = 'primary') {
    $url = WP_API_BASE . '/menus/' . urlencode($menu_location);
    
    $response = fetch_from_wp_api($url);
    
    return is_array($response) ? $response : null;
}

/**
 * Основная функция для fetch из API с использованием curl
 * @param string $url - URL API endpoint
 * @return mixed - decoded JSON или null при ошибке
 */
function fetch_from_wp_api($url) {
    if (!function_exists('curl_init')) {
        // Fallback на file_get_contents если curl недоступен
        return fetch_from_wp_api_file($url);
    }
    
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => WP_API_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => WP_API_CONNECT_TIMEOUT,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json'
        ],
        CURLOPT_SSL_VERIFYPEER => false, // Для локальной разработки
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Логирование ошибок (при разработке)
    if ($http_code !== 200) {
        error_log("WP API Error: HTTP {$http_code} - URL: {$url}" . ($curl_error ? " - cURL: {$curl_error}" : ""));
        return null;
    }
    
    if (empty($response)) {
        return null;
    }
    
    $data = json_decode($response, true);
    
    return is_array($data) || is_object($data) ? $data : null;
}

/**
 * Fallback функция для fetch через file_get_contents
 * @param string $url - URL API endpoint
 * @return mixed - decoded JSON или null при ошибке
 */
function fetch_from_wp_api_file($url) {
    if (!ini_get('allow_url_fopen')) {
        return null;
    }
    
    $context = stream_context_create([
        'http' => [
            'timeout' => WP_API_TIMEOUT,
            'header' => "Accept: application/json\r\nContent-Type: application/json\r\n",
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        error_log("WP API Error: file_get_contents failed for URL: {$url}");
        return null;
    }
    
    $data = json_decode($response, true);
    
    return is_array($data) || is_object($data) ? $data : null;
}

/**
 * Получить контент страницы в безопасном виде
 * @param array $page - данные страницы из API
 * @param bool $strip_tags - убрать теги или нет
 * @return string - HTML контент
 */
function get_page_content($page, $strip_tags = false) {
    if (!is_array($page) || empty($page['content']['rendered'])) {
        return '';
    }
    
    $content = $page['content']['rendered'];
    
    if ($strip_tags) {
        $content = strip_tags($content);
    }
    
    return $content;
}

/**
 * Получить заголовок страницы
 * @param array $page - данные страницы из API
 * @return string - заголовок
 */
function get_page_title($page) {
    if (!is_array($page) || empty($page['title']['rendered'])) {
        return '';
    }
    
    return $page['title']['rendered'];
}

/**
 * Получить excerpt (краткое описание)
 * @param array $page - данные страницы из API
 * @return string - краткое описание
 */
function get_page_excerpt($page) {
    if (!is_array($page) || empty($page['excerpt']['rendered'])) {
        return '';
    }
    
    return strip_tags($page['excerpt']['rendered']);
}

/**
 * Кешировать результаты API (опционально для продакшена)
 * @param string $key - ключ кеша
 * @param string $url - URL для fetch
 * @param int $cache_time - время кеша в секундах (по умолчанию 1 час)
 * @return mixed - закешированные или свежие данные
 */
function get_cached_from_wp_api($key, $url, $cache_time = 3600) {
    // Эта функция требует setup для кеширования (файлы, memcache, redis и т.д.)
    // Простой пример для файловой системы:
    
    $cache_dir = sys_get_temp_dir() . '/wp_api_cache/';
    
    if (!is_dir($cache_dir)) {
        @mkdir($cache_dir, 0755, true);
    }
    
    $cache_file = $cache_dir . md5($key) . '.json';
    
    // Если кеш существует и актуален
    if (file_exists($cache_file)) {
        $file_time = filemtime($cache_file);
        if (time() - $file_time < $cache_time) {
            return json_decode(file_get_contents($cache_file), true);
        }
    }
    
    // Получить свежие данные
    $data = fetch_from_wp_api($url);
    
    if ($data !== null) {
        file_put_contents($cache_file, json_encode($data), LOCK_EX);
    }
    
    return $data;
}
?>
