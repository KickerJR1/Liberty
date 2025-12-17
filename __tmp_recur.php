<?php
require 'vendor/autoload.php';
require 'app/Core/helpers.php';
use App\Services\CalendarService;
use App\Core\Auth;
use App\Services\SettingsService;
$db = require 'config/database.php';
$env = \App\Core\Config::get('environment','development');
$cfg = isset($db['driver']) ? $db : ($db[$env] ?? $db['development']);
$pdo = new PDO(sprintf('%s:host=%s;port=%s;dbname=%s;charset=%s',$cfg['driver'],$cfg['host'],$cfg['port'],$cfg['database'],$cfg['charset']),$cfg['username'],$cfg['password'],$cfg['options']);
$auth = new Auth($pdo, new SettingsService($pdo));
$svc = new CalendarService($pdo, $auth);
$start = new DateTimeImmutable('2025-12-01');
$end = new DateTimeImmutable('2026-01-10');
$events = $svc->events($start, $end, []);
echo "Occurrences: ".count($events)."\n";
foreach ($events as $e) {
    echo $e['title'].' | '.$e['start']."\n";
}
?>
