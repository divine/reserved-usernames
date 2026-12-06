# Reserved usernames

[![CI](https://img.shields.io/github/actions/workflow/status/divine/reserved-usernames/ci.yml?branch=master&label=CI&style=flat-square)](https://github.com/divine/reserved-usernames/actions/workflows/ci.yml)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/divine/reserved-usernames.svg?style=flat-square)](https://packagist.org/packages/divine/reserved-usernames)
[![Total Downloads](https://img.shields.io/packagist/dt/divine/reserved-usernames.svg?style=flat-square)](https://packagist.org/packages/divine/reserved-usernames)

Reserved usernames for PHP: the names you should not let people register (`admin`, `root`, `postmaster`, `autodiscover`, `robots.txt`...), with a case-insensitive check.

Usernames end up in email addresses (`jane@example.com`), subdomains (`jane.example.com`) and URLs (`example.com/jane`), which makes some of them dangerous to hand out. A user who registers `hostmaster` can receive the email a certificate authority sends to validate your domain. One who registers `autodiscover` can collect the passwords of Outlook users on your domain. The default list covers those cases, and the role-based addresses people use for teams and automated mail.

## Installation

```bash
composer require divine/reserved-usernames
```

Requires PHP 8.2 or later, no dependencies. Upgrading from 2.x? Read the [changelog](CHANGELOG.md): the default list changed.

## Usage

```php
use Divine\ReservedUsernames\ReservedUsernames;

$reserved = new ReservedUsernames();

$reserved->isReserved('admin');      // true
$reserved->isReserved('PostMaster'); // true, ASCII letters are compared case-insensitively
$reserved->isReserved('admin42');    // false, the match is otherwise exact
$reserved->isReserved('jane');       // false

$reserved->all(); // list<string>, sorted
```

Reserve the names that matter to your app, such as your brand or top-level routes, and allow the ones it has no use for. `allow` is applied last, so it wins over `reserve` and the default list. Names must be made of ASCII letters, digits, `.`, `-` and `_`, or the constructor throws an `InvalidArgumentException`.

```php
$reserved = new ReservedUsernames(
    reserve: ['acme', 'pricing', 'changelog'],
    allow: ['blog', 'status'],
);
```

### Role-based email addresses

The default list includes [mixmaxhq/role-based-email-addresses](https://github.com/mixmaxhq/role-based-email-addresses) 3.1.0, the local parts companies use for teams and automated senders (`soporte`, `vendas`, `bookings`, `newsletter`). That copy also contains cities, product names and ordinary words (`paris`, `stripe`, `football`). Allow the ones your users need:

```php
$reserved = new ReservedUsernames(allow: ['paris', 'football']);
```

`ReservedUsernames::roleAddresses()` returns the copy.

### Laravel

```php
use Divine\ReservedUsernames\ReservedUsernames;

// AppServiceProvider::register()
$this->app->singleton(ReservedUsernames::class, fn () => new ReservedUsernames(reserve: ['acme']));

// Controller or form request
$request->validate([
    'username' => ['bail', 'required', 'string', function (string $attribute, string $value, \Closure $fail) {
        if (app(ReservedUsernames::class)->isReserved($value)) {
            $fail("The {$attribute} is reserved.");
        }
    }],
]);
```

### Symfony

Register the service, then validate with a constraint:

```yaml
# config/services.yaml
services:
    Divine\ReservedUsernames\ReservedUsernames:
        arguments:
            $reserve: ['acme']
```

```php
// src/Validator/NotReserved.php
namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
final class NotReserved extends Constraint
{
    public string $message = 'This username is reserved.';
}
```

```php
// src/Validator/NotReservedValidator.php
namespace App\Validator;

use Divine\ReservedUsernames\ReservedUsernames;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

final class NotReservedValidator extends ConstraintValidator
{
    public function __construct(private readonly ReservedUsernames $reserved)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        \assert($constraint instanceof NotReserved);

        if (\is_string($value) && $this->reserved->isReserved($value)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
```

Then put `#[NotReserved]` on the username property.

## What is reserved

[`src/Resources/reserved.php`](src/Resources/reserved.php) groups the sign-up names by the spec or the attack behind them. Geoffrey Thomas's [Hostnames and usernames to reserve](https://ldpreload.com/blog/names-to-reserve) explains most of those. [`src/Resources/role-addresses.php`](src/Resources/role-addresses.php) is the role-based copy, reserved along with them.

## Contributing

To reserve a name, or argue against one, see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT, see [LICENSE.md](LICENSE.md).
