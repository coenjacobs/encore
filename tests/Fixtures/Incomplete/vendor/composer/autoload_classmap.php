<?php

throw new RuntimeException('Encore executed a classmap.');

return array(
    'Unknown' => getenv('CLASS_FILE'),
    'Missing' => __DIR__ . '/Missing.php',
);
