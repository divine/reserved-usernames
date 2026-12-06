# Changelog

All notable changes to `reserved-usernames` will be documented in this file

## 3.1.0 - 2026-12-06

`isReserved()` and `all()` reserve the role-based addresses by default. 3.0.0 did not: those names matched only when you passed `reserve: ReservedUsernames::roleAddresses()`, or when you called the deprecated `check()` and `get()`.

`soporte`, `paris`, `football` and the rest of that copy are now reserved. Allow one the app needs:

```php
new ReservedUsernames(allow: ['paris', 'football']);
```

Passing `reserve: ReservedUsernames::roleAddresses()` still works. `check()` and `get()` match `isReserved()` and `all()`.

## 3.0.0 - 2026-12-06

The default list is now made for sign-up checks: 190 names, grouped by the spec or the attack that makes each one risky (see `src/Resources/reserved.php`). The role-based email addresses that made up 2.x are still shipped, as an exact copy of mixmaxhq/role-based-email-addresses 3.1.0, but you have to opt in to them.

- Require PHP 8.2 or later
- Add `isReserved()` and `all()`. Deprecate `check()` and `get()`, which keep matching the role-based addresses like 2.x
- Add `ReservedUsernames::roleAddresses()` and the `reserve` and `allow` constructor arguments
- Compare ASCII letters case-insensitively: `Admin` and `ADMIN` are reserved too
- Make `ReservedUsernames` final and readonly
- Add tests, PHPStan, PHP-CS-Fixer and GitHub Actions

### Upgrading from 2.x

With the default list, `isReserved()` refuses 109 names 2.x accepted (`autodiscover`, `logout`, `moderator`...) and accepts 863 names 2.x refused (`football`, `paris`, `soporte`...). To refuse what 2.x refused, reserve the role-based addresses:

```php
$reserved = new ReservedUsernames(reserve: ReservedUsernames::roleAddresses());
```

That list refuses 214 names 2.x accepted, and accepts 35 names upstream removed since 2.x (`dean`, `vendor`, `vip`...).

- `check()` and `get()` still work, and trigger a deprecation. They use the default list plus the role-based addresses, compared case-insensitively.
- `isReserved()` takes a `string`, where `check(null)` returned `false`. `check(null)` still does.
- The class is final. If you extended it to change the list, pass `reserve` and `allow` instead. If you overrode `check()`, wrap the class.
- Check usernames when they are chosen or changed, not on every save: existing accounts may hold names that 3.0 reserves.

## 2.2.0 - 2021-03-24

- Fix check logic

## 2.1.0 - 2021-03-24

- Add strict check by @szepeviktor (#1)
- Remove unneeded array
- Sync reserved username

## 2.0.0 - 2020-12-14

- Update reserved usernames
- Change constraint

## 1.0.0 - 2020-06-17

- initial release
