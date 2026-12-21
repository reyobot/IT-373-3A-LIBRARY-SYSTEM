<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Library System

The app supports category browsing and filtering, staff catalog management, librarian-recorded loans and returns, reservations, favorites, and borrower reviews.

Run the schema migrations and sample catalog seeders with:

```bash
php artisan migrate --seed
```

`DatabaseSeeder` creates the six default categories, 30 sample books, and one admin account. Set `LIBRARY_ADMIN_NAME`, `LIBRARY_ADMIN_EMAIL`, and `LIBRARY_ADMIN_PASSWORD` in `.env` before seeding to choose the admin credentials. If no admin password is configured, the seeder generates a random password and prints it once.

Run the automated feature tests with:

```bash
php artisan test
```

## Library features

### Members
- Register, sign in, manage a profile, and change a password.
- Search and browse books by title, author, and category; view book covers and availability.
- View active loans, due dates, returned-loan history, and fines.
- Reserve books, see queue positions and reservation updates, and cancel eligible reservations.
- Save favorite books and rate/review books they have borrowed. Edit or delete their own reviews.

### Librarians
- View loan, return, overdue, and pending-reservation activity on a dashboard.
- Review reservations, approve or reject them with notes, and set pickup dates.
- Receive automatically balanced pending reservations, assigned to active librarians with the fewest open assignments.
- Record loans and process returns.

### Administrators
- Manage books, categories, accounts, and librarian roles.
- Activate or deactivate accounts and issue temporary password resets.
- Review audit history, loan and reservation reports, and librarian activity; export loan data.

## Account credentials

### Accounts in the current local database

These accounts currently exist in `database/database.sqlite`:

| Email | Role |
|---|---|
| `admin123@gmail.com` | Admin |
| `admin@example.com` | Librarian |
| `rio@gmail.com` | Librarian |
| `riosamuray15@gmail.com` | Member |

This SQLite database is ignored by Git, so these account records are not included in a clean clone. Passwords are stored as hashes and are not listed here.

### Fresh database setup

On a fresh database, the seeder creates an administrator with the default email `admin@example.com`. To choose its credentials, set these values in your private local `.env` file before seeding:

```dotenv
LIBRARY_ADMIN_NAME="Library Administrator"
LIBRARY_ADMIN_EMAIL=admin@example.com
LIBRARY_ADMIN_PASSWORD=replace-with-your-own-private-password
```

If `LIBRARY_ADMIN_PASSWORD` is omitted, the seeder generates a random password and prints it once in the seeding command output. Save it securely. Re-seeding an existing admin account does not change its password.

Members register and choose their own passwords. Administrators create librarian accounts and issue temporary passwords, which must be changed at first sign-in. Passwords are stored as hashes, so existing account passwords cannot be recovered or safely listed in this README; reset them through the app instead.

**Do not commit `.env` or put real account passwords in this file.** Use private local configuration for development credentials.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
