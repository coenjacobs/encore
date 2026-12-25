<?php

declare(strict_types=1);

// Use exactly the production dependencies installed in the application image.
$phar = new Phar('encore.phar');
$phar->startBuffering();
$phar->buildFromDirectory('/work/runtime', '~^/work/runtime/(bin|src|vendor)/~');
$phar->setSignatureAlgorithm(Phar::SHA256);
$phar->setStub(<<<'PHP'
#!/usr/bin/env php
<?php
require 'phar://' . __FILE__ . '/bin/encore';
__HALT_COMPILER();
PHP);
$phar->stopBuffering();
chmod('encore.phar', 0755);

// Stand in for Packagist. Install the actual Git export as a ZIP and mirror
// its dependencies from the image so neither Composer install needs a network.
$package = json_decode(file_get_contents('runtime/composer.json'), true, flags: JSON_THROW_ON_ERROR);
$package['version'] = $argv[1];
$package['dist'] = ['type' => 'zip', 'url' => '/work/encore.zip'];
$lock = json_decode(file_get_contents('runtime/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
$packages = [$package];
foreach ($lock['packages'] as $dependency) {
    $dependency['dist'] = ['type' => 'path', 'url' => '/work/runtime/vendor/' . $dependency['name']];
    $packages[] = $dependency;
}
$config = ['repositories' => [['type' => 'package', 'package' => $packages], ['packagist.org' => false]]];
file_put_contents('composer.json', json_encode($config, JSON_THROW_ON_ERROR));
