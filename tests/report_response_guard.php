<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Services/Reports/ReportResponseGuard.php';
ReportResponseGuard::register();
trigger_error('Synthetic fatal error',E_USER_ERROR);
