<?php

$vendorDir = dirname(__DIR__);
$baseDir = dirname($vendorDir);

return array(
    'WP_CLI' => array('version' => '1.0', 'path' => $baseDir . '/tests/Stubs/WpCli.php'),
    'WP_CLI_Command' => array('version' => '1.0', 'path' => $baseDir . '/tests/Stubs/WpCli.php'),
);
