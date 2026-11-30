<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/db.php';
return ['PDO database connection',db() instanceof PDO,'Connected to configured MySQL database.'];
