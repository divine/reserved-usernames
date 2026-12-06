<?php

/*
 * This file is part of the divine/reserved-usernames package.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Divine\ReservedUsernames;

/**
 * Usernames that are risky to let people register. The default list is in Resources/reserved.php.
 */
final readonly class ReservedUsernames
{
    /**
     * @var array<array-key, true>
     */
    private array $index;

    /**
     * @var array<array-key, true>
     */
    private array $allowed;

    /**
     * @param iterable<string> $reserve names to reserve on top of the default list
     * @param iterable<string> $allow   names to remove from the list, applied after $reserve
     *
     * @throws \InvalidArgumentException when a name is not made of ASCII letters, digits, ".", "-" and "_"
     */
    public function __construct(iterable $reserve = [], iterable $allow = [])
    {
        $this->allowed = array_fill_keys(self::normalize($allow, 'allow'), true);
        $this->index = array_diff_key(
            array_fill_keys([...self::defaults(), ...self::normalize($reserve, 'reserve')], true),
            $this->allowed,
        );
    }

    /**
     * Ignores the case of ASCII letters and is otherwise exact: "Admin" is reserved, "admin42" is not.
     */
    public function isReserved(string $username): bool
    {
        return isset($this->index[strtolower($username)]);
    }

    /**
     * @return list<string> every reserved name, sorted
     */
    public function all(): array
    {
        return self::names($this->index);
    }

    /**
     * The role-based email addresses of mixmaxhq/role-based-email-addresses, which 2.x reserved. They include
     * cities, product names and ordinary words, so they are not reserved by default: pass them to $reserve.
     *
     * @return list<string>
     */
    public static function roleAddresses(): array
    {
        /** @var list<string>|null $addresses */
        static $addresses = null;

        if (null === $addresses) {
            /** @var list<string> $addresses */
            $addresses = require __DIR__.'/Resources/role-addresses.php';
        }

        return $addresses;
    }

    /**
     * @deprecated since 3.0, use isReserved(), which does not match roleAddresses() unless you reserve them
     */
    public function check(?string $username): bool
    {
        @trigger_error(\sprintf('Method "%s()" is deprecated since divine/reserved-usernames 3.0, use "isReserved()" instead. Unlike "check()", it does not match ReservedUsernames::roleAddresses() unless you pass them to $reserve.', __METHOD__), \E_USER_DEPRECATED);

        if (null === $username) {
            return false;
        }

        $username = strtolower($username);

        return isset($this->index[$username])
            || (!isset($this->allowed[$username]) && \in_array($username, self::roleAddresses(), true));
    }

    /**
     * @deprecated since 3.0, use all(), which does not include roleAddresses() unless you reserve them
     *
     * @return list<string>
     */
    public function get(): array
    {
        @trigger_error(\sprintf('Method "%s()" is deprecated since divine/reserved-usernames 3.0, use "all()" instead. Unlike "get()", it does not include ReservedUsernames::roleAddresses() unless you pass them to $reserve.', __METHOD__), \E_USER_DEPRECATED);

        return self::names($this->index + array_diff_key(array_fill_keys(self::roleAddresses(), true), $this->allowed));
    }

    /**
     * @return list<string>
     */
    private static function defaults(): array
    {
        /** @var array<string, list<string>> $groups */
        $groups = require __DIR__.'/Resources/reserved.php';

        return array_merge(...array_values($groups));
    }

    /**
     * @param iterable<mixed> $usernames
     *
     * @return list<string>
     */
    private static function normalize(iterable $usernames, string $parameter): array
    {
        $normalized = [];

        foreach ($usernames as $username) {
            $name = \is_string($username) ? strtolower($username) : null;

            if (null === $name || 1 !== preg_match('/^[a-z0-9._-]+$/', $name)) {
                throw new \InvalidArgumentException(\sprintf('Names in $%s must be made of ASCII letters, digits, ".", "-" and "_", got %s.', $parameter, \is_string($username) ? var_export($username, true) : get_debug_type($username)));
            }

            $normalized[] = $name;
        }

        return $normalized;
    }

    /**
     * @param array<array-key, true> $index
     *
     * @return list<string>
     */
    private static function names(array $index): array
    {
        // PHP turns numeric-string keys such as "2024" into integers.
        $names = array_map(strval(...), array_keys($index));
        sort($names, \SORT_STRING);

        return $names;
    }
}
