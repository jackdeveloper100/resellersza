<?php
$ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
$query = $_SERVER['QUERY_STRING'] ?? '';
$playStore = 'https://play.google.com/store/apps/details?id=com.resellersza.app';
$website = 'https://www.resellersza.com';

if ($query) {
    $playStore .= '&referrer=' . urlencode($query);
    $website .= '?' . $query;
}

if (strpos($ua, 'android') !== false) {
    header("Location: $playStore");
} elseif (strpos($ua, 'iphone') !== false || strpos($ua, 'ipad') !== false || strpos($ua, 'ipod') !== false) {
    header("Location: $website");
} else {
    header("Location: $website");
}
exit;
