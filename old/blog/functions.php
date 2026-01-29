<?php
/**
 * Blog Helper Functions
 * Segédfüggvények a blog oldalakhoz
 */

/**
 * Dátum formázása magyar nyelven
 */
function formatDateHu($date) {
    $months = [
        1 => 'január', 2 => 'február', 3 => 'március', 4 => 'április',
        5 => 'május', 6 => 'június', 7 => 'július', 8 => 'augusztus',
        9 => 'szeptember', 10 => 'október', 11 => 'november', 12 => 'december'
    ];

    $timestamp = strtotime($date);
    $year = date('Y', $timestamp);
    $month = (int)date('m', $timestamp);
    $day = date('d', $timestamp);

    return "{$year}. {$months[$month]} {$day}.";
}

/**
 * Rövidítés készítése szövegből
 */
function truncateText($text, $length = 150, $suffix = '...') {
    $text = strip_tags($text);
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * Olvasási idő számítása
 */
function calculateReadingTime($content) {
    $word_count = str_word_count(strip_tags($content));
    $minutes = ceil($word_count / 200); // Átlag 200 szó/perc
    return $minutes;
}

/**
 * SEO-barát slug generálása
 */
function createSlug($text) {
    // Magyar karakterek átírása
    $hungarian = ['á', 'é', 'í', 'ó', 'ö', 'ő', 'ú', 'ü', 'ű', 'Á', 'É', 'Í', 'Ó', 'Ö', 'Ő', 'Ú', 'Ü', 'Ű'];
    $english = ['a', 'e', 'i', 'o', 'o', 'o', 'u', 'u', 'u', 'a', 'e', 'i', 'o', 'o', 'o', 'u', 'u', 'u'];

    $text = str_replace($hungarian, $english, $text);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');

    return $text;
}

/**
 * Featured image URL beszerzése (fallback default képpel)
 */
function getFeaturedImage($post, $default = '../images/blog-default.jpg') {
    return !empty($post['featured_image']) ? $post['featured_image'] : $default;
}

/**
 * Meta description generálása excerpt alapján
 */
function generateMetaDescription($excerpt, $content, $length = 160) {
    if (!empty($excerpt)) {
        return truncateText($excerpt, $length, '');
    }
    return truncateText($content, $length, '');
}

/**
 * Breadcrumb generálás
 */
function generateBreadcrumb($items) {
    echo '<nav class="breadcrumb" aria-label="Breadcrumb">';
    echo '<ol itemscope itemtype="https://schema.org/BreadcrumbList">';

    foreach ($items as $index => $item) {
        $position = $index + 1;
        $isLast = ($position === count($items));

        echo '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';

        if (!$isLast) {
            echo '<a itemprop="item" href="' . htmlspecialchars($item['url']) . '">';
            echo '<span itemprop="name">' . htmlspecialchars($item['name']) . '</span>';
            echo '</a>';
        } else {
            echo '<span itemprop="name">' . htmlspecialchars($item['name']) . '</span>';
        }

        echo '<meta itemprop="position" content="' . $position . '" />';
        echo '</li>';
    }

    echo '</ol>';
    echo '</nav>';
}

/**
 * Social share gombok generálása
 */
function generateSocialShareButtons($title, $url) {
    $encoded_title = urlencode($title);
    $encoded_url = urlencode($url);

    echo '<div class="social-share">';
    echo '<h4>Megosztás:</h4>';
    echo '<div class="share-buttons">';

    // Facebook
    echo '<a href="https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url . '" target="_blank" rel="noopener" class="share-btn facebook" aria-label="Facebook megosztás">';
    echo '<i class="fab fa-facebook-f"></i> Facebook';
    echo '</a>';

    // LinkedIn
    echo '<a href="https://www.linkedin.com/sharing/share-offsite/?url=' . $encoded_url . '" target="_blank" rel="noopener" class="share-btn linkedin" aria-label="LinkedIn megosztás">';
    echo '<i class="fab fa-linkedin-in"></i> LinkedIn';
    echo '</a>';

    // Twitter/X
    echo '<a href="https://twitter.com/intent/tweet?text=' . $encoded_title . '&url=' . $encoded_url . '" target="_blank" rel="noopener" class="share-btn twitter" aria-label="Twitter megosztás">';
    echo '<i class="fab fa-twitter"></i> Twitter';
    echo '</a>';

    // Email
    echo '<a href="mailto:?subject=' . $encoded_title . '&body=' . $encoded_url . '" class="share-btn email" aria-label="Email megosztás">';
    echo '<i class="fas fa-envelope"></i> Email';
    echo '</a>';

    echo '</div>';
    echo '</div>';
}

/**
 * Relatív idő generálása ("2 órája", "3 napja")
 */
function getRelativeTime($date) {
    $timestamp = strtotime($date);
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return 'most';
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
    } else {
        return formatDateHu($date);
    }
}

/**
 * HTML kimenet biztonságossá tétele
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
