<?php

// To support running PHP CS Fixer via PHAR file (e.g. in GitHub Actions)
require_once __DIR__ . '/vendor/netgen/layouts-coding-standard/lib/PhpCsFixer/Config.php';

return (new Netgen\Layouts\CodingStandard\PhpCsFixer\Config())
    ->addRules([
        // Makes sure "time" function is not imported to make time sensitive
        // tests working by overriding the function, which would not be possible
        // if function was imported from global namespace
        'native_function_invocation' => ['include' => ['@all'], 'exclude' => ['time']],

        // This line supports PHP 7.4, which does not allow trailing commas
        // in parameter lists, closure use lists or match expressions
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments']],

        // mb_trim() and mb_rtrim() exist only from PHP 8.4
        'mb_str_functions' => false,
    ])
    ->setFinder(
        PhpCsFixer\Finder::create()
            ->exclude(['vendor', 'node_modules', 'tests/application'])
            ->in(__DIR__)
    )
;
