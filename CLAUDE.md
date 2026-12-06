# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Personal expense tracking application built with Laravel 10, Inertia.js, and Vue 3. Tracks expenses, income, receipts, and categories with monthly/yearly summaries. Uses the Money PHP library for proper currency handling (all amounts stored as cents in USD).

## Development Environment

### Docker-Based Development

The application runs in Docker containers. All commands should be executed via Docker:

```bash
# Start containers
make up

# Stop containers
make down

# PHP/Laravel commands
docker-compose exec -u $(id -u):$(id -g) php-fpm sh -c "php artisan [command]"

# Composer commands
make composer c="install"
make composer c="require vendor/package"
make composer c="update"

# Access shell in PHP container
make shell

# Laravel Tinker REPL
make tinker

# Fresh database with seed data
make dbfresh
```

### Frontend Development

```bash
# Install npm dependencies (runs in node container)
make npminstall

# Run Vite dev server (with HMR on port 5173)
make vite

# Build for production
docker-compose run --rm node sh -c "npm run build"

# Lint JavaScript/Vue files
docker-compose run --rm node sh -c "npm run lint"
```

### Testing

```bash
# Run all tests (PHPUnit/Pest)
docker-compose exec php-fpm sh -c "./vendor/bin/pest"

# Run specific test file
docker-compose exec php-fpm sh -c "./vendor/bin/pest tests/Feature/ExpenseTest.php"

# Run specific test
docker-compose exec php-fpm sh -c "./vendor/bin/pest --filter test_name"
```

### Code Quality

```bash
# Format PHP code with Laravel Pint
make pint

# ESLint for JavaScript/Vue
docker-compose run --rm node sh -c "npm run lint"
```

## Architecture

### Backend Structure

**Core Models:**
- `Expense`: Main expense records with money handling, receipt relationships, and Scout search
- `Income`: Income tracking with earned/unearned classification
- `Category`: User-defined expense categories (each user gets a default "Uncategorized")
- `Receipt`: File attachments for expenses stored in S3-compatible storage
- `User`: Authentication via Laravel Breeze

**Key Services:**
- `ExpenseService`: Aggregates monthly/yearly totals, calculates income vs expenses

**Money Handling:**
- All amounts stored as integers (cents) in database
- Uses `moneyphp/money` library for calculations
- `DecimalMoneyParser` for input (converts "123.45" → 12345 cents)
- `IntlMoneyFormatter` for output (formats with locale-specific currency symbols)
- Amount accessors/mutators in models handle conversion automatically

**Search:**
- Laravel Scout integration on `Expense` and `Income` models
- Configure search driver in `.env` (SCOUT_DRIVER)

**Authentication & Authorization:**
- Laravel Breeze for authentication
- Policy-based authorization: `ExpensePolicy`, `CategoryPolicy`, `IncomePolicy`
- Custom gate: `access-application` (check implementation in `AuthServiceProvider`)

### Frontend Structure

**Tech Stack:**
- Vue 3 with Composition API
- Inertia.js for SPA-like experience without API
- TailwindCSS + Headless UI for components
- Heroicons for icons
- Chart.js + vue-chartjs for visualizations
- Pinia for state management
- Vueuse for composables

**Directory Structure:**
- `resources/js/Pages/` - Inertia page components organized by feature (Auth, Dashboard, Expenses, Incomes, Categories, Profile)
- `resources/js/Components/` - Reusable Vue components
- `resources/js/Layouts/` - Layout wrappers
- `resources/js/Stores/` - Pinia stores
- `resources/js/Composables/` - Shared composition functions

**Routing:**
- Routes in `routes/web.php` using Inertia rendering
- Ziggy package provides Laravel routes to JavaScript

### Database

**Migrations:**
Database schema in `database/migrations/`:
- Users, password resets, personal access tokens (Laravel defaults)
- Categories: user-scoped with name and color
- Expenses: with transaction_date, effective_date, amount (cents), currency, category, payment method, business expense flag, notes (markdown)
- Receipts: file storage paths linked to expenses
- Incomes: with payment_date, effective_date, amount (cents), currency, earned income flag, notes (markdown)

**Important:**
- All date fields use `effective_date` for reporting/calculations and `transaction_date`/`payment_date` for record-keeping
- Notes fields support markdown (rendered with `Str::markdown()`)

### Business Logic

**Default Category Creation:**
- Event: `UserCreated` → Listener: `CreateDefaultCategory`
- Automatically creates "Uncategorized" category for new users

**Dashboard Summaries:**
- `ExpenseService::getMonthlyTotals()` calculates yearly and monthly totals
- Returns expenses, income, difference, and loss indicator
- Uses effective_date for all calculations

**Receipt Storage:**
- Path pattern: `user_{id}/{year}/{month}/` (see `Expense::getReceiptStoragePath()`)
- Storage driver configured via `FILESYSTEM_DISK` (default: S3)

## Common Patterns

### Creating New Features

1. **Add database migration** if schema changes needed
2. **Create/update model** with proper casts, relationships, accessors
3. **Add policy** for authorization if needed
4. **Create controller** with validation via Form Requests
5. **Add routes** in `routes/web.php` with appropriate middleware
6. **Create Inertia page component** in `resources/js/Pages/`
7. **Update tests** in `tests/Feature/`

### Working with Money

Always use Money objects for calculations:

```php
// In models - accessor handles conversion
protected function amount(): Attribute
{
    return Attribute::make(
        set: fn (string $value) => app(DecimalMoneyParser::class)
            ->parse($value, new Currency('USD'))->getAmount()
    );
}

// In services - use Money for math
$total = $collection->reduce(
    fn (Money $carry, Model $item) => $carry->add(Money::USD($item->amount)),
    Money::USD(0)
);
```

### Enums

Use ArchTech Enums package for backed enums with helpful traits:
- `InvokableCases`, `Names`, `Options`, `Values`
- Add `label()` method for display names
- See `PaymentMethod` enum for reference

## Configuration Notes

- **Environment:** Copy `.env.example` to `.env` and configure
- **Docker:** Service names use `COMPOSE_PROJECT_NAME` environment variable
- **Vite HMR:** Configured for Docker with host '0.0.0.0' and port 5173
- **Testing:** Uses SQLite in-memory database (configured in phpunit.xml)
- **Mail:** Uses Mailpit for development (accessible at localhost:8025)

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
