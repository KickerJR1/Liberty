<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  Config
 * @brief    Configuration for database.
 */
$core = require __DIR__ . '/core.php';
$env = $core['environment'] ?? 'development';

return $core['database'][$env] ?? [];


