<?php
// Front controller: index.php?r=controller/action
require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/helpers/audit.php';

$route = trim($_GET['r'] ?? '', '/');
if ($route === '') {
    $route = auth_user() ? 'home/index' : 'auth/login';
}
[$c, $a] = array_pad(explode('/', $route, 2), 2, 'index');
$a = $a === '' ? 'index' : $a;

$controllers = [
    'auth' => 'AuthController', 'home' => 'HomeController', 'students' => 'StudentController',
    'courses' => 'CourseController', 'certificates' => 'CertificateController',
    'reports' => 'ReportController',
    'users' => 'UserController', 'account' => 'AccountController', 'audit' => 'AuditController',
    'backup' => 'BackupController', 'settings' => 'SettingsController',
    'programs' => 'ProgramController',
];
if (!isset($controllers[$c]) || !preg_match('/^[a-zA-Z]+$/', $a)) {
    not_found();
}
if (is_post()) {
    csrf_check();
}
if ($c !== 'auth') {
    require_login();
}

// Load the controller file if bootstrap did not already load it
$class = $controllers[$c];
if (!class_exists($class, false)) {
    $file = __DIR__ . '/../app/controllers/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
}

$ctrl = new $class();
if (!method_exists($ctrl, $a) || !(new ReflectionMethod($ctrl, $a))->isPublic()) {
    not_found();
}

try {
    $ctrl->$a();
} catch (PDOException $e) {
    http_response_code(500);
    error_log($e->getMessage());
    exit('Database error. Check app/config/database.php and that schema.sql was imported.');
}