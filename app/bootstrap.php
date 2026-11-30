<?php
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('STORAGE_PATH', ROOT_PATH . '/storage');

if (!is_file(ROOT_PATH . '/vendor/autoload.php')) {
    http_response_code(500);
    exit('Dependencies missing. Run "composer install" in the project folder.');
}
require ROOT_PATH . '/vendor/autoload.php';

$GLOBALS['config'] = require APP_PATH . '/config/app.php';
require APP_PATH . '/config/database.php';
require APP_PATH . '/helpers/functions.php';
require APP_PATH . '/helpers/auth.php';

date_default_timezone_set('Asia/Colombo');

spl_autoload_register(function (string $class): void {
    foreach (['models', 'controllers', 'services'] as $dir) {
        $file = APP_PATH . "/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
