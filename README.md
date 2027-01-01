# CI4 Facades

![Packagist Version](https://img.shields.io/packagist/v/immachakata/ci4-facades)
![Packagist Downloads](https://img.shields.io/packagist/dt/immachakata/ci4-facades)
![Packagist License](https://img.shields.io/packagist/l/immachakata/ci4-facades)

CI4 Facades is a PHP package that adds expressive, Laravel-inspired helpers to CodeIgniter 4. It currently provides schema and migration helpers, logging, database transactions, and attribute-based routing.

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Schema and migrations](#schema-and-migrations)
- [Logging](#logging)
- [Database transactions](#database-transactions)
- [Attribute routing](#attribute-routing)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [Author](#author)
- [License](#license)

## Requirements

- PHP 7.4 or later
- CodeIgniter 4
- PHP 8.0 or later to use attribute routing

## Installation

Install the package in your CodeIgniter project with Composer:

```bash
composer require immachakata/ci4-facades
```

## Schema and migrations

You can use the `Schema` facade directly in a migration; the `Ci4Facades` trait is not required for static calls like `Schema::create()` or `Schema::dropIfExists()`.

```php
<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use IsaacMachakata\Ci4Facades\Blueprint;
use IsaacMachakata\Ci4Facades\Schema;

class CreateUsersTable extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
}
```

If you prefer instance helpers such as `$this->create()` and `$this->dropIfExists()`, add the `Ci4Facades` trait to your migration and use those methods instead:

```php
<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use IsaacMachakata\Ci4Facades;
use IsaacMachakata\Ci4Facades\Blueprint;

class CreatePostsTable extends Migration
{
    use Ci4Facades;

    public function up()
    {
        $this->create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->constrained('users');
            $table->foreignId('reviewer_id')->constrained('users', 'id', 'fk_posts_reviewer');
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamps();
        });
    }
}
```

### Modify tables and columns

Use `Schema::table()` or `$this->table()` to change an existing table. You can add columns, modify or rename columns, and add or remove foreign keys:

```php
Schema::table('posts', function (Blueprint $table) {
    // Modify an existing column
    $table->string('title', 200)->nullable()->change();

    // Rename and modify an existing column
    $table->text('body')->renameTo('content')->nullable()->change();

    // Add a new constrained foreign key column
    $table->foreignId('organization_id')->nullable()->after('user_id')->constrained()->nullOnDelete();

    // Drop a constrained foreign key and its column
    $table->dropConstrainedForeignId('category_id');
});
```

### Blueprint methods

The `Blueprint` callback defines columns and constraints. Common column methods include:

- **Keys:** `$table->id('id')`, `$table->increments('id')`
- **Foreign IDs:** `$table->foreignId('user_id')->constrained()`, `$table->foreignUuid('tenant_id')->constrained()`
- **Strings:** `$table->string('name', 255)`, `$table->char('code', 10)`, `$table->uuid('uuid')`
- **Text:** `$table->text('description')`, `$table->mediumText('summary')`, `$table->longText('content')`
- **Integers:** `$table->integer('votes')`, `$table->unsignedInteger('user_id')`, `$table->smallInteger('rank')`, `$table->unsignedSmallInteger('count')`, `$table->bigInteger('views')`, `$table->unsignedBigInteger('user_id')`
- **Boolean and small integers:** `$table->boolean('is_admin')`, `$table->tinyInteger('status')`, `$table->unsignedTinyInteger('level')`
- **Numbers:** `$table->decimal('amount', 8, 2)`, `$table->float('rating', 8, 2)`, `$table->double('score', 8, 2)`
- **Date and time:** `$table->date('birth_date')`, `$table->time('starts_at')`, `$table->dateTime('published_at')`, `$table->timestamp('logged_at')`
- **Timestamps and JSON:** `$table->timestamps()`, `$table->softDeletes()`, `$table->json('options')`
- **Enums:** `$table->enum('status', ['draft', 'published'])`

Other available helpers:

- **Column modifiers:** `->nullable()`, `->default($value)`, `->unsigned()`, `->comment('...')`, `->after('column')`, `->first()`, `->change()`, and `->renameTo('new_name')`
- **Indexes and keys:** `->unique()`, `->primary()`, `->index()`, `->dropIndex('index_name')`, `->dropUnique('index_name')`, and `->dropPrimary()`
- **Foreign keys:** `->constrained($table, $column, $name)`, `->references('id')`, `->cascadeOnDelete()`, `->cascadeOnUpdate()`, `->nullOnDelete()`, `->restrictOnDelete()`, `->restrictOnUpdate()`, `->noActionOnDelete()`, `->noActionOnUpdate()`, `->onDelete('...')`, `->onUpdate('...')`, and `->name('fk_name')`
- **Drop columns and foreign keys:** `->dropColumn('column')`, `->dropForeign(['user_id'])`, and `->dropConstrainedForeignId('user_id')`

## Logging

Instead of calling CodeIgniter's procedural `log_message('info', 'message')` helper, you can use the expressive `Log` facade:

```php
use IsaacMachakata\Ci4Facades\Log;

// Instead of: log_message('info', 'User logged in');
Log::info('User logged in');

// Other log levels:
Log::error('Something went wrong');
Log::debug('Debugging payload data');
Log::warning('Disk space is running low');
Log::critical('Database connection failed');
```

## Database transactions

`DB::transaction()` commits after the callback completes. If the callback throws an exception, the transaction is rolled back and the exception is rethrown.

The callback can use a model created with CodeIgniter's `model()` helper:

```php
use App\Models\Users;
use IsaacMachakata\Ci4Facades\DB;

$users = model(Users::class);

DB::transaction(function () use ($users) {
    $users->insert(['name' => 'Ada']);
});
```

Model writes are included when the model uses the same database connection as the transaction. The callback's return value is returned by `DB::transaction()`.

For direct queries, accept the database connection as the callback argument:

```php
DB::transaction(function ($db) {
    $db->table('users')->insert(['name' => 'Ada']);
});
```

If your class uses the `Ci4Facades` trait, you can call the equivalent `$this->transaction()` helper:

```php
$users = model(Users::class);

$this->transaction(function () use ($users) {
    $users->insert(['name' => 'Ada']);
});
```

## Attribute routing

Attribute routing lets you define routes on controllers with PHP 8+ attributes. The package supports CodeIgniter 4, Laravel, and Symfony-style syntax, and allows you to combine them.

### 1. Register routes

In `app/Config/Routes.php`, register a directory of controllers, configure a registrar, or pass specific controller classes:

```php
use IsaacMachakata\Ci4Facades\Route;

// Discover and register controllers in app/Controllers
Route::registerDirectory(APPPATH . 'Controllers', $routes);

// Configure a prefix, route-name prefix, or filter
Route::registrar($routes)
    ->prefix('api/v1')
    ->as('api.')
    ->filter('api')
    ->registerDirectory(APPPATH . 'Controllers/Api');

// Or register specific controllers
Route::registerClasses([
    \App\Controllers\UserController::class,
    \App\Controllers\PostController::class,
], $routes);
```

### 2. CodeIgniter-style attributes

Use CI4 route placeholders and route options. Options can be provided as an array or as named arguments. The example also shows CI4-specific attributes for groups, resources, redirects, views, and environment restrictions:

```php
<?php

namespace App\Controllers;

use IsaacMachakata\Ci4Facades\Attributes\Add;
use IsaacMachakata\Ci4Facades\Attributes\Cli;
use IsaacMachakata\Ci4Facades\Attributes\Environment;
use IsaacMachakata\Ci4Facades\Attributes\Get;
use IsaacMachakata\Ci4Facades\Attributes\Group;
use IsaacMachakata\Ci4Facades\Attributes\Placeholder;
use IsaacMachakata\Ci4Facades\Attributes\Post;
use IsaacMachakata\Ci4Facades\Attributes\Presenter;
use IsaacMachakata\Ci4Facades\Attributes\Redirect;
use IsaacMachakata\Ci4Facades\Attributes\Resource;
use IsaacMachakata\Ci4Facades\Attributes\View;

#[Group('admin', ['filter' => 'auth', 'as' => 'admin.'])]
#[Placeholder('uuid', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}')]
#[View('about', 'pages/about', ['as' => 'about'])]
#[Redirect('legacy-home', 'admin.dashboard', 301)]
class AdminController extends BaseController
{
    #[Get('dashboard', ['as' => 'dashboard'])]
    public function dashboard() {}

    #[Get('users/(:uuid)', as: 'users.show', hostname: 'admin.example.com')]
    #[Redirect('old-users/(:uuid)', status: 301)] // Targets 'admin.users.show' automatically
    public function show(string $uuid) {}

    #[Get('{locale}/books/(:num)', as: 'books.show')]
    public function book(int $id) {} // Preserves CI4's native {locale} placeholder

    #[Add('fallback/(:any)', ['as' => 'fallback'])]
    public function fallback(string $path) {}

    #[Cli('sync/(:segment)')]
    #[Environment('development', 'testing')]
    public function sync(string $target) {}
}

// RESTful CI4 Resource & Presenter controllers
#[Resource('photos', only: ['index', 'show', 'create'], websafe: true, placeholder: '(:num)', filter: 'auth')]
class Photos extends BaseController {}

#[Presenter('articles', ['except' => ['remove', 'delete'], 'filter' => 'auth'])]
class Articles extends BaseController {}
```

The attributes on `AdminController` configure several different things:

- `#[Group('admin', ...)]` puts the controller's routes under `/admin`, applies the `auth` filter, and adds `admin.` to route names.
- `#[Placeholder('uuid', '...')]` registers a custom `(:uuid)` route placeholder using the supplied regular expression.
- `#[View('about', 'pages/about', ['as' => 'about'])]` maps `/admin/about` directly to the `app/Views/pages/about.php` view and names the route `admin.about`. The first argument is the URI, the second is the view file, and `as` is the route name before the group prefix is applied. This registers a view route; it does not call a controller method.
- `#[Redirect('legacy-home', 'admin.dashboard', 301)]` redirects `/admin/legacy-home` to the route named `admin.dashboard` with HTTP status `301`.
- `#[Get(...)]` and `#[Add(...)]` register routes for controller methods. `Get` handles GET requests; `Add` matches any HTTP verb.
- `#[Cli(...)]` registers a command-line route, and `#[Environment(...)]` limits it to the listed CI4 environments.
- `#[Resource(...)]` and `#[Presenter(...)]` register CI4 resource and presenter routes for their controller classes.

### 3. Laravel-style attributes

```php
<?php

namespace App\Controllers;

use IsaacMachakata\Ci4Facades\Attributes\Delete;
use IsaacMachakata\Ci4Facades\Attributes\Get;
use IsaacMachakata\Ci4Facades\Attributes\MatchRoute;
use IsaacMachakata\Ci4Facades\Attributes\Middleware;
use IsaacMachakata\Ci4Facades\Attributes\Patch;
use IsaacMachakata\Ci4Facades\Attributes\Post;
use IsaacMachakata\Ci4Facades\Attributes\Prefix;
use IsaacMachakata\Ci4Facades\Attributes\Put;
use IsaacMachakata\Ci4Facades\Attributes\WhereNumber;
use IsaacMachakata\Ci4Facades\Attributes\WithoutMiddleware;

#[Prefix('api/users', name: 'users.')]
#[Middleware('auth')]
class UserController extends BaseController
{
    #[Get('/', name: 'index')]
    public function index() {}

    #[Get('/{id}', name: 'show')]
    #[WhereNumber('id')]
    public function show(int $id) {}

    #[Post('/', name: 'store')]
    public function store() {}

    #[Put('/{id}', name: 'update')]
    #[Patch('/{id}')]
    #[WhereNumber('id')]
    public function update(int $id) {}

    #[Delete('/{id}', name: 'destroy')]
    #[WhereNumber('id')]
    public function destroy(int $id) {}

    #[Get('/public/{page?}', name: 'public')]
    #[WithoutMiddleware('auth')]
    public function publicList($page = 1) {}

    #[MatchRoute(['GET', 'POST'], '/search', name: 'search')]
    public function search() {}
}
```

### 4. Symfony-style attributes

```php
<?php

namespace App\Controllers;

use IsaacMachakata\Ci4Facades\Attributes\Route;

#[Route('/blog', name: 'blog_')]
class BlogController extends BaseController
{
    #[Route('/{page<\d+>?1}', name: 'list', methods: ['GET'])]
    public function list(int $page = 1) {}

    #[Route('/{slug}', name: 'show', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function show(string $slug) {}

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'], filter: 'auth')]
    public function update(int $id) {}
}
```

### 5. Combine styles

All three styles use the same route registrar, so you can mix them across controllers or on the same controller and method:

```php
<?php

namespace App\Controllers;

use IsaacMachakata\Ci4Facades\Attributes\Environment;
use IsaacMachakata\Ci4Facades\Attributes\Get;
use IsaacMachakata\Ci4Facades\Attributes\Group;
use IsaacMachakata\Ci4Facades\Attributes\Middleware;
use IsaacMachakata\Ci4Facades\Attributes\Placeholder;
use IsaacMachakata\Ci4Facades\Attributes\Redirect;
use IsaacMachakata\Ci4Facades\Attributes\Route;
use IsaacMachakata\Ci4Facades\Attributes\Where;
use IsaacMachakata\Ci4Facades\Attributes\WithoutFilter;

#[Group('api', ['as' => 'api.', 'filter' => 'auth'])] // CodeIgniter 4 style
#[Middleware('throttle:60,1')]                         // Laravel style
#[Placeholder('uuid', '[0-9a-f-]{36}')]                // CodeIgniter 4 custom placeholder
class MixedController extends BaseController
{
    // Symfony #[Route] + CI4 (:uuid) & {locale} + Symfony inline regex + Laravel optional & #[Where]
    #[Route('{locale}/tenants/(:uuid)/posts/{page<\d+>?1}/{slug?}', name: 'posts.list', methods: ['GET'])]
    #[Where('slug', '[a-z0-9-]+')]
    #[Redirect('legacy/posts', status: 301)]
    public function list(string $tenantUuid, int $page = 1, ?string $slug = null) {}

    // Laravel verb + CI4 options array + CI4 #[WithoutFilter] + CI4 #[Environment]
    #[Get('debug/{id}', ['as' => 'debug', 'priority' => 1])]
    #[WithoutFilter('auth')]
    #[Environment('development')]
    public function debug(string $id) {}
}
```

When styles are combined, values are resolved as follows:

- **Paths and names:** Prefixes and route names are joined in this order: registrar `->prefix()` / `->as()`, class `#[Group]` / `#[Prefix]` / `#[Name]`, class `#[Route]`, method `#[Prefix]` / `#[Name]`, then the method's route attribute. `as` and `name` are interchangeable; if both are set on one attribute, `as` takes precedence.
- **Filters and middleware:** `#[Filter]`, `#[Middleware]`, and `'filter' => ...` options are merged and deduplicated. `#[WithoutFilter]` / `#[WithoutMiddleware]` removes inherited filters from that method.
- **Constraints:** Constraints merge from registrar to class to method. Inline `{param<regex>}` / `{param:regex}` constraints take precedence over `#[Where*]` and `requirements:`.
- **Placeholders:** CI4 (`(:num)`, `(:uuid)`, `{locale}`), Laravel (`{id}`, `{slug?}`), and Symfony (`{page<\d+>?1}`) placeholders can share a path and map in order to `$1`, `$2`, `$3`, and so on. CI4 preserves `{locale}` unless it is bound to a `$locale` method parameter or constraint.

### 6. Invokable controllers

```php
use IsaacMachakata\Ci4Facades\Attributes\Get;

#[Get('/health', name: 'health')]
class HealthCheckController extends BaseController
{
    public function __invoke() {}
}
```

### Route attribute reference

These attributes are in the `IsaacMachakata\Ci4Facades\Attributes` namespace.

#### Declaring routes

- **`#[Route('/path', ...)]`** defines a route. On a method, it sets that route's path and options; on a controller class, it supplies a shared path prefix. Use `methods: ['GET', 'POST']` to choose HTTP methods.
- **`#[Get]`, `#[Post]`, `#[Put]`, `#[Patch]`, `#[Delete]`, `#[Options]`, and `#[Head]`** define routes for the named HTTP method.
- **`#[Any]` and `#[Add]`** define routes that match any HTTP method. `Any` is the Laravel-style spelling; `Add` mirrors CI4's `$routes->add()`.
- **`#[MatchRoute(['GET', 'POST'], '/path')]`** defines a route that matches only the listed methods.
- **`#[Cli('task')]`** defines a route available from the command line.

#### Grouping and route options

- **`#[Group('admin', ...)]`** applies shared route settings to a controller, including a URI prefix, route-name prefix, filters, hostname/subdomain, parameter constraints, and defaults.
- **`#[Prefix('api', name: 'api.')]`** adds a URI prefix and, optionally, a route-name prefix.
- **`#[Name('users.')]`** sets a route-name prefix on a controller or a route name on a method.
- **`#[Filter('auth')]` and `#[Middleware('auth')]`** apply CI4 filters to routes. These are aliases; `Middleware` uses Laravel-style terminology.
- **`#[WithoutFilter('auth')]` and `#[WithoutMiddleware('auth')]`** remove an inherited filter from a method. Use either with no arguments, or pass `'*'`, to remove all inherited filters from that method.
- **`#[Domain('admin.example.com')]` and `#[Hostname('admin.example.com')]`** restrict routes to a hostname. `Hostname` is the CI4-style alias for `Domain`.
- **`#[Subdomain('admin')]`** restricts routes to a subdomain.
- **`#[Defaults('page', 1)]`** supplies a default route parameter value. You can also pass an associative array, such as `#[Defaults(['page' => 1])]`.

#### Parameter constraints and placeholders

- **`#[Where('id', '[0-9]+')]`** constrains a route parameter with a regular expression. It also accepts an associative array of parameter-to-pattern pairs.
- **`#[WhereNumber('id')]`, `#[WhereAlpha('name')]`, `#[WhereAlphaNumeric('code')]`, and `#[WhereUuid('id')]`** apply common numeric, alphabetic, alphanumeric, or UUID constraints.
- **`#[WhereIn('status', ['draft', 'published'])]`** limits a parameter to one of the listed values.
- **`#[Placeholder('uuid', '[0-9a-f-]+')]`** registers a CI4 custom placeholder, usable in a route path as `(:uuid)`. You can pass one name and pattern or an associative array of names and patterns.
- **`#[Environment('development', 'testing')]`** registers the route only in the listed CI4 environments.

#### CodeIgniter route helpers

- **`#[Resource('photos', only: ['index', 'show'])]`** registers CI4 RESTful resource routes for a controller. Use `only` or `except` to choose which resource actions to include.
- **`#[Presenter('articles', except: ['remove', 'delete'])]`** registers CI4 presenter routes. It also accepts `only` and `except` options.
- **`#[View('about', 'pages/about', ['as' => 'about'])]`** registers a route that renders a view directly, without invoking a controller action. The arguments are the incoming URI, the view file (relative to `app/Views`), and route options. Here, `as` sets the route name to `about`.
- **`#[Redirect('old-page', 'new-page', 301)]`** redirects one URI to another with the given HTTP status (default `302`). On a controller method, the destination can be omitted to redirect to that method's route.

#### Inline placeholder syntax

Route paths can use CI4 placeholders (`(:num)`, `(:segment)`, `(:any)`, `(:alpha)`, `(:alphanum)`, `(:hash)`, custom `(:name)`, and `{locale}`), Laravel placeholders (`{id}`, `{id?}`, `{id:\d+}`), and Symfony placeholders (`{id<\d+>}`, `{page?1}`, `{page<\d+>?1}`).

## Roadmap

- [x] Migration traits (`use IsaacMachakata\Ci4Facades`)
- [x] Logging facade (`Log::info("message")`)
- [x] Expressive `Schema` & `Blueprint` builder helpers
- [x] Database transactions (`DB::transaction()`)
- [x] Attribute routing (`Route` facade & CodeIgniter 4 / Laravel / Symfony attributes)
- [ ] Additional CodeIgniter 4 service facades

## Contributing

Contributions, issues, and feature requests are welcome! Feel free to open an issue or submit a pull request.

## Author

- **Isaac Machakata** - [hie@isaac.co.zw](mailto:hie@isaac.co.zw)

## License

This package is open-sourced software licensed under the [MIT license](LICENSE.md).
