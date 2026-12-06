<?php

/*
 * This file is part of the divine/reserved-usernames package.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

declare(strict_types=1);

// Copies the names of mixmaxhq/role-based-email-addresses into src/Resources/role-addresses.php.
// Usage: php bin/sync-role-addresses.php [git ref, default "master"]

$ref = $argv[1] ?? 'master';
$url = 'https://raw.githubusercontent.com/mixmaxhq/role-based-email-addresses/'.rawurlencode($ref);

$source = @file_get_contents($url.'/src/index.js');
$package = @file_get_contents($url.'/package.json');

if (false === $source || false === $package) {
    fwrite(\STDERR, "Cannot download mixmaxhq/role-based-email-addresses@{$ref}.\n");
    exit(1);
}

preg_match_all("/^\\s*'([^']+)',?\\s*$/m", $source, $matches);
$names = array_unique($matches[1]);
sort($names, \SORT_STRING);

$invalid = array_filter($names, static fn (string $name): bool => 1 !== preg_match('/^[a-z0-9._-]+$/', $name));

if ([] !== $invalid) {
    fwrite(\STDERR, 'Names ReservedUsernames cannot match: '.implode(', ', $invalid).".\n");
    exit(1);
}

$package = json_decode($package, true);
$version = is_array($package) && is_string($package['version'] ?? null) ? $package['version'] : $ref;

$entries = implode('', array_map(static fn (string $name): string => '    '.var_export($name, true).",\n", $names));

file_put_contents(__DIR__.'/../src/Resources/role-addresses.php', <<<PHP
    <?php

    /*
     * This file is part of the divine/reserved-usernames package.
     *
     * For the full copyright and license information, please view the LICENSE.md
     * file that was distributed with this source code.
     */

    declare(strict_types=1);

    // mixmaxhq/role-based-email-addresses {$version}, copied by bin/sync-role-addresses.php. Do not edit by hand.

    return [
    {$entries}];

    PHP);

printf("%d names from mixmaxhq/role-based-email-addresses %s.\n", count($names), $version);
