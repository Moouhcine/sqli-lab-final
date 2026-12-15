<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/Project.php';
projectGuard();
require dirname(__DIR__, 2) . '/src/InternalApiProxy.php';
projectProxyInternalApi('/metadata.php');
