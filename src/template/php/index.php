<?php

use The\Route;

require_once __DIR__ . '/vendor/autoload.php';
// Settings: .env one level above the web root (best), or next to this file.
if (!\The\Env::load(dirname(__DIR__) . '/.env', __DIR__ . '/.env')) {
    http_response_code(503);
    exit('The site is not set up yet: no .env file.');
}
require_once __DIR__ . '/additionalenv.php';
require_once __DIR__ . '/Routes/web.php';
new Route($route);
if ((session_status() === PHP_SESSION_ACTIVE) && isset($_SESSION['user_id'])) {
    session_regenerate_id();
}
