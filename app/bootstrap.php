<?php
require dirname(__DIR__) . '/config/constants.php';
require APP_PATH . '/helpers/Functions.php';

spl_autoload_register(function (string $class): void {
    foreach (['helpers', 'controllers', 'models', 'services'] as $dir) {
        $file = APP_PATH . "/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

date_default_timezone_set(config('timezone'));
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', 'php://stderr'); // tampil di Logs pada dasbor Vercel
error_reporting(E_ALL);
mb_internal_encoding('UTF-8');
