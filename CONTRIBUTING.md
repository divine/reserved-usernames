# Contributing

## The lists

- [`src/Resources/reserved.php`](src/Resources/reserved.php) is the default list, in groups. Each group is sorted and starts with a comment saying why its names are reserved.
- [`src/Resources/role-addresses.php`](src/Resources/role-addresses.php) is a copy of [mixmaxhq/role-based-email-addresses](https://github.com/mixmaxhq/role-based-email-addresses). Don't edit it by hand: run `php bin/sync-role-addresses.php` and commit the diff. If upstream drops a name by mistake, get it restored upstream.

## Reserving a name

A name goes in the default list when giving it to a stranger can hurt any app that turns usernames into mailboxes, hostnames or URLs, or lets someone pass as staff. Add it to the group that explains why, or start a group with a comment citing the spec or the attack. Ordinary words, first names, cities and product names stay out, even if some company uses them as a mailbox.

If a spec requires the name, also add it to `provideReservedNames()` in the tests.

## Removing a name

Removing a name makes it available again on every site using the default list, so open an issue first. An app that needs a name can already allow it with `new ReservedUsernames(allow: [...])`.

## Checks

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan
vendor/bin/php-cs-fixer fix
```
