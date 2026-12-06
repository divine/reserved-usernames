<?php

declare(strict_types=1);

$header = <<<'HEADER'
    This file is part of the divine/reserved-usernames package.

    For the full copyright and license information, please view the LICENSE.md
    file that was distributed with this source code.
    HEADER;

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        '@Symfony:risky' => true,
        'declare_strict_types' => true,
        'header_comment' => ['header' => $header, 'location' => 'after_open'],
    ])
    ->setFinder((new PhpCsFixer\Finder())->in(__DIR__));
