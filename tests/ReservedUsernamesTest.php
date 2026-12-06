<?php

/*
 * This file is part of the divine/reserved-usernames package.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Divine\ReservedUsernames\Tests;

use Divine\ReservedUsernames\ReservedUsernames;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReservedUsernames::class)]
final class ReservedUsernamesTest extends TestCase
{
    #[DataProvider('provideReservedNames')]
    public function testIsReserved(string $username): void
    {
        $this->assertTrue((new ReservedUsernames())->isReserved($username));
    }

    /**
     * Kept apart from Resources/reserved.php on purpose, so that a bad edit of the data fails here.
     *
     * @return iterable<string, array{string}>
     */
    public static function provideReservedNames(): iterable
    {
        $sources = [
            'CA/B Forum BR 3.2.2.4.4' => ['admin', 'administrator', 'hostmaster', 'postmaster', 'webmaster'],
            'legacy CA' => ['info', 'is', 'it', 'mis', 'root', 'ssladmin', 'ssladministrator', 'sslcertificates', 'sslwebmaster', 'sysadmin'],
            'RFC 2142' => ['abuse', 'ftp', 'hostmaster', 'info', 'marketing', 'news', 'noc', 'postmaster', 'sales', 'security', 'support', 'usenet', 'uucp', 'webmaster', 'www'],
            'autodiscovery' => ['autoconfig', 'autodiscover', 'imap', 'isatap', 'mail', 'mta-sts', 'openpgpkey', 'pop', 'pop3', 'smtp', 'wpad'],
            'hosts file' => ['broadcasthost', 'localdomain', 'localhost'],
            'top-level path' => ['.well-known', 'ads.txt', 'crossdomain.xml', 'favicon.ico', 'keybase.txt', 'robots.txt', 'security.txt'],
            'automated sender' => ['mailer-daemon', 'no-reply', 'nobody', 'noreply'],
            'cited in the docs' => ['billing', 'channel', 'csirt', 'cto', 'dpo', 'everyone', 'gdpr', 'here', 'login', 'logout', 'me', 'moderator', 'null', 'official', 'settings', 'status', 'sudo', 'superuser', 'sysop', 'undefined', 'www-data'],
        ];

        foreach ($sources as $source => $usernames) {
            foreach ($usernames as $username) {
                yield "$source: $username" => [$username];
            }
        }
    }

    #[DataProvider('provideUnreservedNames')]
    public function testIsNotReserved(string $username): void
    {
        $this->assertFalse((new ReservedUsernames())->isReserved($username));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnreservedNames(): iterable
    {
        yield 'regular name' => ['jane'];
        yield 'reserved prefix' => ['admin42'];
        yield 'reserved suffix' => ['janeadmin'];
        yield 'empty' => [''];
        yield 'role address' => ['soporte'];
        yield 'role address that is an ordinary word' => ['football'];
    }

    public function testMatchingIgnoresAsciiCase(): void
    {
        $reserved = new ReservedUsernames();

        $this->assertTrue($reserved->isReserved('Admin'));
        $this->assertTrue($reserved->isReserved('MAILER-DAEMON'));
        $this->assertTrue($reserved->isReserved('Robots.TXT'));
        $this->assertFalse($reserved->isReserved("ADM\u{130}N"), 'Only ASCII letters are folded.');
    }

    public function testRoleAddressesAreOptIn(): void
    {
        $reserved = new ReservedUsernames(reserve: ReservedUsernames::roleAddresses());

        $this->assertTrue($reserved->isReserved('soporte'));
        $this->assertTrue($reserved->isReserved('Football'));
        $this->assertTrue($reserved->isReserved('admin'));
        $this->assertContains('soporte', $reserved->all());
    }

    public function testNumericNames(): void
    {
        $reserved = new ReservedUsernames(reserve: [...ReservedUsernames::roleAddresses(), '42']);

        $this->assertTrue($reserved->isReserved('2024'));
        $this->assertTrue($reserved->isReserved('42'));
        $this->assertContains('2024', $reserved->all());
        $this->assertContains('42', $reserved->all());
    }

    public function testReserve(): void
    {
        $reserved = new ReservedUsernames(reserve: ['Acme', 'pricing']);

        $this->assertTrue($reserved->isReserved('acme'));
        $this->assertTrue($reserved->isReserved('ACME'));
        $this->assertTrue($reserved->isReserved('pricing'));
        $this->assertContains('acme', $reserved->all());
        $this->assertFalse((new ReservedUsernames())->isReserved('acme'));
    }

    public function testAllow(): void
    {
        $reserved = new ReservedUsernames(allow: ['About', 'blog']);

        $this->assertFalse($reserved->isReserved('about'));
        $this->assertFalse($reserved->isReserved('Blog'));
        $this->assertNotContains('about', $reserved->all());
        $this->assertTrue($reserved->isReserved('admin'));
    }

    public function testAllowWinsOverReserve(): void
    {
        $this->assertFalse((new ReservedUsernames(reserve: ['acme'], allow: ['acme']))->isReserved('acme'));
    }

    /**
     * @param array{reserve?: list<mixed>, allow?: list<mixed>} $arguments
     */
    #[DataProvider('provideInvalidNames')]
    public function testInvalidNamesAreRejected(array $arguments, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new ReservedUsernames(...$arguments); // @phpstan-ignore argument.type, argument.type (invalid on purpose)
    }

    /**
     * @return iterable<string, array{array{reserve?: list<mixed>, allow?: list<mixed>}, string}>
     */
    public static function provideInvalidNames(): iterable
    {
        yield 'whitespace' => [['reserve' => [' admin']], "Names in \$reserve must be made of ASCII letters, digits, \".\", \"-\" and \"_\", got ' admin'."];
        yield 'empty' => [['reserve' => ['']], "Names in \$reserve must be made of ASCII letters, digits, \".\", \"-\" and \"_\", got ''."];
        yield 'non-ASCII' => [['reserve' => ['Müller']], "got 'Müller'."];
        yield 'not a string' => [['reserve' => [null]], 'got null.'];
        yield 'integer' => [['reserve' => [42]], 'got int.'];
        yield 'allow' => [['allow' => ['jane doe']], "Names in \$allow must be made of ASCII letters, digits, \".\", \"-\" and \"_\", got 'jane doe'."];
    }

    public function testAllReturnsTheDefaultListSorted(): void
    {
        $expected = array_unique(array_merge(...array_values(self::defaultGroups())));
        sort($expected, \SORT_STRING);

        $this->assertSame($expected, (new ReservedUsernames())->all());
    }

    public function testDataIsSortedAndUnique(): void
    {
        foreach ([...self::defaultGroups(), 'role addresses' => ReservedUsernames::roleAddresses()] as $group => $usernames) {
            $expected = array_unique($usernames);
            sort($expected, \SORT_STRING);

            $this->assertSame($expected, $usernames, "Keep \"$group\" sorted and without duplicates.");
        }
    }

    public function testDataIsLowercaseAscii(): void
    {
        $usernames = array_merge(ReservedUsernames::roleAddresses(), ...array_values(self::defaultGroups()));

        // isReserved() lowercases its input: a name with an uppercase letter would never match.
        $this->assertSame([], preg_grep('/^[a-z0-9._-]+$/', $usernames, \PREG_GREP_INVERT));
    }

    public function testCheckIsDeprecatedAndKeepsMatchingRoleAddresses(): void
    {
        $this->expectUserDeprecationMessage('Method "Divine\ReservedUsernames\ReservedUsernames::check()" is deprecated since divine/reserved-usernames 3.0, use "isReserved()" instead. Unlike "check()", it does not match ReservedUsernames::roleAddresses() unless you pass them to $reserve.');

        $reserved = new ReservedUsernames(allow: ['vendas']);

        $this->assertTrue($reserved->check('Admin'));
        $this->assertTrue($reserved->check('soporte'));
        $this->assertFalse($reserved->check('vendas'));
        $this->assertFalse($reserved->check('jane'));
        $this->assertFalse($reserved->check(null));
    }

    public function testGetIsDeprecatedAndKeepsIncludingRoleAddresses(): void
    {
        $this->expectUserDeprecationMessage('Method "Divine\ReservedUsernames\ReservedUsernames::get()" is deprecated since divine/reserved-usernames 3.0, use "all()" instead. Unlike "get()", it does not include ReservedUsernames::roleAddresses() unless you pass them to $reserve.');

        $usernames = (new ReservedUsernames(allow: ['vendas']))->get();

        $this->assertContains('admin', $usernames);
        $this->assertContains('soporte', $usernames);
        $this->assertContains('2024', $usernames);
        $this->assertNotContains('vendas', $usernames);
    }

    /**
     * @return array<string, list<string>>
     */
    private static function defaultGroups(): array
    {
        /** @var array<string, list<string>> $groups */
        $groups = require __DIR__.'/../src/Resources/reserved.php';

        return $groups;
    }
}
