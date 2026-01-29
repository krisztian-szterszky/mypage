<?php
/**
 * Reviews Helper Functions
 * Segédfunkciók az értékelések kezeléséhez
 */

/**
 * Input tisztítása (XSS védelem)
 */
function sanitizeInput($input) {
    $input = trim($input);
    $input = strip_tags($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

/**
 * Rate limiting ellenőrzés (opcionális)
 * Megakadályozza, hogy ugyanaz az IP cím túl sok értékelést küldjön rövid időn belül
 */
function checkRateLimit($ip_address, $limit = 3, $timeframe = 3600) {
    $cache_file = __DIR__ . '/../cache/rate_limit_' . md5($ip_address) . '.txt';

    // Cache mappa létrehozása, ha nem létezik
    $cache_dir = dirname($cache_file);
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir, 0755, true);
    }

    $current_time = time();
    $requests = [];

    // Korábbi kérések betöltése
    if (file_exists($cache_file)) {
        $data = file_get_contents($cache_file);
        $requests = json_decode($data, true) ?? [];

        // Régi kérések szűrése
        $requests = array_filter($requests, function($timestamp) use ($current_time, $timeframe) {
            return ($current_time - $timestamp) < $timeframe;
        });
    }

    // Ellenőrzés
    if (count($requests) >= $limit) {
        throw new Exception('Túl sok értékelést küldött rövid időn belül. Kérjük, próbálja később.');
    }

    // Új kérés hozzáadása
    $requests[] = $current_time;
    file_put_contents($cache_file, json_encode($requests));
}

/**
 * Csillagok HTML generálása
 */
function generateStarsHTML($rating, $max_stars = 5) {
    $html = '';

    for ($i = 1; $i <= $max_stars; $i++) {
        if ($i <= $rating) {
            $html .= '<i class="fas fa-star"></i>';
        } else {
            $html .= '<i class="far fa-star"></i>';
        }
    }

    return $html;
}

/**
 * Relatív időformátum
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $current = time();
    $diff = $current - $timestamp;

    if ($diff < 60) {
        return 'Most';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' perce';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' órája';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' napja';
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' hete';
    } elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return $months . ' hónapja';
    } else {
        $years = floor($diff / 31536000);
        return $years . ' éve';
    }
}

/**
 * Név rövidítése (csak keresztnév és vezetéknév kezdőbetűje)
 */
function shortenName($full_name) {
    $parts = explode(' ', $full_name);

    if (count($parts) >= 2) {
        return $parts[0] . ' ' . mb_substr($parts[1], 0, 1, 'UTF-8') . '.';
    }

    return $full_name;
}
