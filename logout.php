<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
doLogout();
header('Location: index.php');
exit;
