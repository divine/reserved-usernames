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
 * Usernames that are risky to let people register.
 *
 * The default list is Resources/reserved.php plus the role-based addresses in Resources/role-addresses.php.
 */
final readonly class ReservedUsernames
{
    /**
     * @var array<array-key, true>
     */
    private array $index;

    /**
     * @param iterable<string> $reserve names to reserve on top of the default list
     * @param iterable<string> $allow   names to remove from the list, applied after $reserve
     *
     * @throws \InvalidArgumentException when a name is not made of ASCII letters, digits, ".", "-" and "_"
     */
    public function __construct(iterable $reserve = [], iterable $allow = [])
    {
        $this->index = array_diff_key(
            array_fill_keys([...self::defaults(), ...self::normalize($reserve, 'reserve')], true),
            array_fill_keys(self::normalize($allow, 'allow'), true),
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
     * Role-based email addresses from mixmaxhq/role-based-email-addresses. They are reserved by default.
     *
     * The copy also contains cities, product names and ordinary words. Pass those to $allow when an app needs them.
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
     * @deprecated since 3.0, use isReserved()
     */
    public function check(?string $username): bool
    {
        @trigger_error(\sprintf('Method "%s()" is deprecated since divine/reserved-usernames 3.0, use "isReserved()" instead.', __METHOD__), \E_USER_DEPRECATED);

        return null !== $username && $this->isReserved($username);
    }

    /**
     * @deprecated since 3.0, use all()
     *
     * @return list<string>
     */
    public function get(): array
    {
        @trigger_error(\sprintf('Method "%s()" is deprecated since divine/reserved-usernames 3.0, use "all()" instead.', __METHOD__), \E_USER_DEPRECATED);

        return $this->all();
    }

    /**
     * @return list<string>
     */
    private static function defaults(): array
    {
        /** @var array<string, list<string>> $groups */
        $groups = require __DIR__.'/Resources/reserved.php';

        return [...array_merge(...array_values($groups)), ...self::roleAddresses()];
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
