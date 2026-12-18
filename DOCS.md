# 🌴 PHP Palm Framework - Complete Documentation

**Modern, Modular, Developer-Friendly PHP Framework**

---

## 📚 Table of Contents

1. [Quick Start](#-quick-start)
2. [CLI Commands](#-cli-commands)
3. [Module System](#-module-system)
4. [Model Validation](#-model-validation)
5. [ActiveRecord ORM](#️-activerecord-orm)
6. [Routing](#-routing)
7. [Frontend Features](#-frontend-features)
8. [Database & Migrations](#-database--migrations)
9. [Security](#-security)
10. [Performance](#-performance)
11. [Best Practices](#-best-practices)
12. [Configuration](#-configuration)

---

## 🚀 Quick Start

### Installation

```bash
# Create a new project (composer also runs the setup script and creates config/.env)
composer create-project php-palm/project my-app
cd my-app

# Start the development server
palm serve
```

Your application is now running at `http://localhost:8000` (or the next free port), and the browser opens
by itself. How to type `palm`:

| Where | Command |
|---|---|
| Windows CMD | `palm serve` (runs `palm.bat`) |
| Windows PowerShell | `.\palm serve` |
| macOS / Linux | `php palm serve` or `./palm serve` |
| Anywhere | `php app/scripts/palm.php serve` |

The examples below write `palm` for short.

Working from a git clone instead? Run `composer install`, then `php app/scripts/palm.php setup`.

### What `setup` does

`php app/scripts/palm.php setup` (also run by `composer create-project`) is safe to run again:

1. Copies `config/.env.example` to `config/.env` if it does not exist
2. Creates the `storage/` folders
3. If `DATABASE_ENABLED=true`: creates the database, runs the migrations and seeds one admin user
   (`admin@example.com`, role `admin`, no password)

### Database on or off

New projects start with `DATABASE_ENABLED=false`, so they run without a database server.
While it is off:

- `/users` reads sample users from `database/data/users.json`; creating, editing and deleting show a
  "not saved" message
- Code that opens a connection gets a clear error: *The database is turned off. Set DATABASE_ENABLED=true in config/.env to use it.*
- `App::databaseEnabled()` tells your code which mode it is in

To use MySQL / MariaDB, set `DATABASE_ENABLED=true` and the connection details in `config/.env`, then run `palm setup`.

### Starter pages

| Path | Shows |
|------|-------|
| `/` | Home page |
| `/demo` | Gallery of every UI component, with the PHP code for each |
| `/users` | CRUD example module (search, sort, paging, delete confirmation) |
| `/about`, `/contact` | Content page and a validated form |
| `/cache` | Cache tools, only in debug mode (404 when `APP_DEBUG=false`) |

---

## 🛠 CLI Commands

Run the CLI with `php app/scripts/palm.php <command>`, or `palm <command>` on Windows (`palm.bat`).
`palm help` lists every command.

### Setup

| Command | Description |
|---------|-------------|
| `palm setup` | Create `config/.env`, storage folders and (if enabled) the database, tables and default data |

### Code Generation

| Command | Description | Example |
|---------|-------------|---------|
| `palm make module <Name> [route]` | Full module (Module/Controller/Service/Model) | `palm make module Products` |
| `palm make model <Module> <Name> [table]` | Model with validation | `palm make model Products Product` |
| `palm make controller <Module> <Name>` | Controller only | `palm make controller Products ProductController` |
| `palm make service <Module> <Name>` | Service only | `palm make service Products ProductService` |
| `palm make middleware <Name>` | Middleware | `palm make middleware AuthMiddleware` |
| `palm make frontend` | `src/` routes, layout, pages and `palm.css`/`palm.js` | `palm make frontend` |
| `palm make view <name>` | View file | `palm make view home.pricing` |
| `palm make component <Name>` | Component class | `palm make component PriceTag` |
| `palm make pwa` | PWA manifest and service worker | `palm make pwa` |
| `palm make usetable all` | Modules from existing database tables | `palm make usetable all` |
| `palm make security:policy [preset]` | Security policy config | `palm make security:policy` |

`palm make frontend` never overwrites a file that already exists.

### Database & Migrations

| Command | Description |
|---------|-------------|
| `palm make:migration <name>` | Create a migration file |
| `palm migrate` | Run all pending migrations |
| `palm migrate:rollback` | Roll back the last batch |
| `palm migrate:reset` | Roll back all migrations |
| `palm migrate:refresh` | Reset and re-run all migrations |
| `palm migrate:status` | Show migration status |
| `palm migrate:test` | Generate the SQL without running it (`database/migrations/sql/`) |
| `palm make:seeder <Name>` | Create a seeder class |
| `palm db:seed [Name]` | Run `DatabaseSeeder` (or the named seeder) |

### Server & Development

| Command | Description |
|---------|-------------|
| `palm serve [port]` | Dev server; opens the browser and prints one line per request |
| `palm serve [port] --no-open` | Same, without opening the browser |
| `palm serve [port] --reload` / `--no-reload` | Force hot reload on or off (default: `HOT_RELOAD_ENABLED` in `.env`) |
| `palm serve:worker [port]` | Persistent worker server (high performance) |

Request log lines look like `14:02:11  200  GET  /users  (12 ms)`.

### Cache Management

| Command | Description |
|---------|-------------|
| `palm cache:clear` | Clear all Palm cache files |
| `palm route:list` | List all registered routes |
| `palm route:clear` | Clear the route cache |
| `palm view:clear` | Clear the compiled view cache |

### Logging

| Command | Description |
|---------|-------------|
| `palm logs:view [lines]` | Show recent log entries (default 100) |
| `palm logs:tail` | Watch logs in real time |
| `palm logs:clear` | Clear log files |

### Internationalization

| Command | Description |
|---------|-------------|
| `palm i18n:extract` | Extract translatable strings from views |
| `palm i18n:generate [locale]` | Generate a translation file |
| `palm i18n:check` | Check for missing translations |

### Security & Optimization

| Command | Description |
|---------|-------------|
| `palm security:headers [show\|test]` | Show or test the security headers |
| `palm optimize [css\|js\|all]` | Minify CSS/JS assets |
| `palm sitemap:generate` | Generate `sitemap.xml` and `robots.txt` |

---

## 📦 Module System

Modules are self-contained features organized in `modules/`.

### Structure
```
modules/
└── Products/
    ├── Module.php      # Route definitions
    ├── Controller.php  # HTTP handlers
    ├── Service.php     # Business logic
    └── Model.php       # Database & Validation
```

### 1. Model (Database + Validation)

Models handle database operations AND validation using PHP 8 Attributes.

**`modules/Products/Model.php`**
```php
<?php
namespace App\Modules\Products;

use App\Core\Model as BaseModel;
use Frontend\Palm\Validation\Attributes\Required;
use Frontend\Palm\Validation\Attributes\IsString;
use Frontend\Palm\Validation\Attributes\Min;
use Frontend\Palm\Validation\Attributes\Length;

class Model extends BaseModel
{
    protected string $table = 'products';

    // Primary Key
    public int $id;

    // Validated Fields
    #[Required]
    #[IsString]
    #[Length(min: 3, max: 100)]
    public string $name;

    #[Required]
    #[Min(0)]
    public float $price;

    #[IsString]
    public ?string $description = null;

    // Timestamps
    public ?string $created_at = null;
    public ?string $updated_at = null;
}
```

### 2. Service (Business Logic)

Services contain business logic and use `Model::validate()` for automatic validation.

**`modules/Products/Service.php`**
```php
<?php
namespace App\Modules\Products;

use App\Core\Service as BaseService;
use Frontend\Palm\Validation\ValidationException;

class Service extends BaseService
{
    public function create(array $data): array
    {
        // Automatic validation & hydration
        // Throws ValidationException if invalid
        $model = Model::validate($data);

        // Save to database
        if ($model->save()) {
            return [
                'success' => true,
                'data' => $model->toArray()
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to create product'
        ];
    }

    public function getAll(): array
    {
        $products = Model::all();
        return [
            'total' => $products->count(),
            'items' => $products
        ];
    }

    public function getById(int $id): ?array
    {
        $model = Model::find($id);
        return $model ? $model->toArray() : null;
    }
}
```

### 3. Controller (HTTP Handling)

Controllers handle HTTP requests and responses.

**`modules/Products/Controller.php`**
```php
<?php
namespace App\Modules\Products;

use App\Core\Controller as BaseController;
use Frontend\Palm\Validation\ValidationException;

class Controller extends BaseController
{
    protected Service $service;

    public function __construct()
    {
        $this->service = new Service();
    }

    // POST /products
    public function store(): array
    {
        try {
            $result = $this->service->create($this->getRequestData());
            return $this->success($result['data'], 'Product created', 201);
        } catch (ValidationException $e) {
            return $this->error('Validation failed', $e->getErrors(), 422);
        }
    }

    // GET /products
    public function index(): array
    {
        $data = $this->service->getAll();
        return $this->success($data);
    }

    // GET /products/{id}
    public function show(string $id): array
    {
        $data = $this->service->getById((int)$id);
        return $data 
            ? $this->success($data)
            : $this->error('Product not found', [], 404);
    }
}
```

### 4. Module (Route Registration)

**`modules/Products/Module.php`**
```php
<?php
namespace App\Modules\Products;

use App\Core\Module as BaseModule;
use PhpPalm\Core\Route;

class Module extends BaseModule
{
    public function __construct()
    {
        parent::__construct('Products', '/products');
    }

    public function registerRoutes(): void
    {
        $c = new Controller();

        // CRUD Routes
        Route::get($this->route(''), [$c, 'index']);
        Route::post($this->route(''), [$c, 'store']);
        Route::get($this->route('/{id}'), [$c, 'show']);
        Route::put($this->route('/{id}'), [$c, 'update']);
        Route::delete($this->route('/{id}'), [$c, 'destroy']);

        // Custom Routes
        Route::get($this->route('/featured'), [$c, 'featured']);
    }
}
```

---

## 🛡 Model Validation

Validate data declaratively using PHP 8 Attributes.

### Available Attributes

```php
#[Required]              // Field is required
#[Optional]              // Field is optional (default)
#[IsString]              // Must be string
#[IsInt]                 // Must be integer
#[IsBool]                // Must be boolean
#[IsArray]               // Must be array
#[IsEmail]               // Must be valid email
#[IsUrl]                 // Must be valid URL
#[IsDate]                // Must be valid date
#[Length(min: 5, max: 20)]  // String length constraints
#[Min(10)]               // Minimum value (numeric)
#[Max(100)]              // Maximum value (numeric)
#[Matches('/^[A-Z]/')]   // Regex pattern match
#[Enum(['active', 'pending'])]  // Must be one of values
```

### Usage Example

```php
class UserModel extends BaseModel
{
    #[Required]
    #[IsString]
    #[Length(min: 3, max: 50)]
    public string $username;

    #[Required]
    #[IsEmail]
    public string $email;

    #[Required]
    #[Length(min: 8)]
    public string $password;

    #[IsInt]
    #[Min(18)]
    #[Max(120)]
    public ?int $age = null;

    #[Enum(['active', 'pending', 'banned'])]
    public string $status = 'pending';
}
```

### Validating in Service

```php
public function create(array $data): array
{
    try {
        // Validates AND hydrates model
        $user = UserModel::validate($data);
        $user->save();
        return ['success' => true, 'data' => $user->toArray()];
    } catch (ValidationException $e) {
        return [
            'success' => false,
            'errors' => $e->getErrors()
        ];
    }
}
```

---

## 🗄️ ActiveRecord ORM

Palm includes a powerful ActiveRecord ORM for database operations.

### Basic CRUD

```php
// Find by ID
$user = User::find(1);

// Find or fail (throws exception)
$user = User::findOrFail(1);

// Get all records
$users = User::all();

// Create
$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com'
]);

// Update
$user->name = 'Jane Doe';
$user->save();

// Delete
$user->delete();
```

### Query Builder

```php
// Basic WHERE
$users = User::where('status', 'active')->all();

// Multiple conditions
$users = User::where('status', 'active')
             ->where('age', '>', 18)
             ->all();

// WHERE IN
$users = User::whereIn('id', [1, 2, 3])->all();

// ORDER BY
$users = User::where('status', 'active')
             ->orderBy('created_at', 'DESC')
             ->all();

// LIMIT & OFFSET
$users = User::limit(10)->offset(20)->all();

// Count
$count = User::where('status', 'active')->count();

// Exists
$exists = User::where('email', 'john@example.com')->exists();
```

### Aggregates

```php
$total = Order::sum('amount');
$average = Employee::avg('salary');
$max = Product::max('price');
$min = Product::min('price');
```

### Relationships

```php
// In Model
public function posts()
{
    return $this->hasMany(Post::class, 'user_id');
}

// Usage
$user = User::find(1);
$posts = $user->posts; // Lazy loading
```

---

## 🛣 Routing

### Modular Routes (Recommended)

Defined in `Module.php`:

```php
Route::get($this->route('/path'), [$controller, 'method']);
Route::post($this->route('/path'), [$controller, 'method']);
Route::put($this->route('/{id}'), [$controller, 'method']);
Route::delete($this->route('/{id}'), [$controller, 'method']);
```

### Internal Calls (HMVC)

Call routes internally without HTTP overhead:

```php
use App\Modules\Users\Module as UserModule;

// GET request
$users = UserModule::get('/users');

// POST request  
$newUser = UserModule::post('/users', [
    'name' => 'John',
    'email' => 'john@example.com'
]);

// Update
$updated = UserModule::put('/users/1', ['name' => 'Jane']);

// Delete
$deleted = UserModule::delete('/users/1');
```

### Route Groups

```php
Route::group(['prefix' => '/api/v1'], function() {
    Route::get('/users', [$controller, 'index']);
    Route::get('/products', [$controller, 'products']);
});
```

### Page Routes (frontend)

Pages live in `src/routes/web.php` and render views from `src/views/`:

```php
use Frontend\Palm\Route;
use Frontend\Palm\Page;

// Static page: Route::view() returns a handler
Route::get('/about', Route::view('home.about', ['title' => 'About']), 'about');

// Page with logic: Route::render() inside a closure
Route::get('/products/{slug}', function (string $slug) {
    Page::title('Product')->description('Product details');
    Route::render('home.product', ['slug' => $slug]);
}, 'product');

// Middleware for a group of pages
Route::middleware(['AuthMiddleware'], function () {
    Route::get('/account', Route::view('home.account'));
});
```

Any URL with an `api` path segment (for example `/api/...` or `/shop/api`) goes to the API pipeline
(`routes/api.php` and modules), so never use `api` as a segment in a page route.

---

## 🎨 Frontend Features

### Views

View files use the `.palm.php` extension in `src/views/`. They are plain PHP: the data you pass is
available as variables. Always escape output with `htmlspecialchars()`.

**`src/views/home/product.palm.php`**
```php
<header class="page-header">
    <div>
        <h1><?= htmlspecialchars($product['name']) ?></h1>
        <p class="lead"><?= htmlspecialchars($product['description']) ?></p>
    </div>
</header>
```

Views render inside `src/layouts/main.php` (header, navigation, footer). Pass a third argument to
`Route::render()` / `Route::view()` to use another layout from `src/layouts/`.

### UI styles (`palm.css` and `palm.js`)

The layout loads `src/assets/palm.css` and `src/assets/palm.js` (no build step, no CSS framework):

- **Look:** flat surfaces with 1px borders and **no box shadows**; the Palm emerald and amber colours
- **Contrast:** every text colour passes WCAG AA (4.5:1) in both themes; input borders 3:1
- **Themes:** light and dark. The header button switches them; the choice is saved in `localStorage`
  (`palm_theme`, the same key as `Frontend\Palm\DarkMode`) and the system setting is used until then
- **Accessibility:** visible focus outlines, skip link, `aria-current` on the active nav link,
  modals trap focus and close on Escape
- **Mobile (below 760px):** it looks and works like an app. The menu becomes a bottom tab bar with icons
  (safe-area aware), buttons and fields are 44px tall, tables with `.table-list` turn into list rows, and the
  `/demo` section links become a sticky strip of chips
- **Copy and tabs:** `data-copy="text"` on a button copies the text (it shows "Copied"); a `[data-tabs]`
  wrapper with `role="tab"` buttons and `role="tabpanel"` panels gives keyboard-friendly tabs
- **Icons:** `src/assets/icons/` holds the Palm favicon (`.svg`, `.ico`) and app icons (192, 512, Apple 180)

Colours are CSS variables, so you can re-theme the whole app in one place:

```css
:root {
    --primary: #047857;       /* buttons, active states (white text on it) */
    --primary-hover: #065f46;
    --primary-text: #047857;  /* green text and links on light backgrounds */
    --bg: #f6faf7;
    --text: #064e3b;
}
```

Use `--primary-text` for green text and `--primary` only for fills, so text keeps its contrast.

**Layout classes:** `.container`, `.page-header`, `.lead`, `.section`, `.panel`, `.grid`,
`.grid-2`, `.cluster`, `.stack`, `.feature`, `.feature-list`, `.file-list`, `.steps`, `.table-wrap` + `.table`
(add `.table-list` and the cell classes `.cell-main`, `.cell-sub`, `.cell-tag`, `.cell-actions`, `.cell-num`
for phone list rows), `.install` + `.cmd-list` (copyable commands), `.empty-state`,
`.breadcrumb`, `.form-group`, `.form-row`, `.form-actions`.
**Buttons:** `.btn` with `.btn-primary`, `.btn-secondary`, `.btn-danger`, `.btn-warning`, `.btn-info`,
`.btn-link`, `.btn-ghost`, `.btn-outline-*`, sizes `.btn-sm` / `.btn-lg`.

### UI Components

Every component renders with the same styles. Open `/demo` in the starter to see each one with its code.

```php
use Frontend\Palm\Render;

Render::component('Button', ['text' => 'Save']);
Render::component('Button', ['text' => 'Delete', 'type' => 'danger', 'size' => 'sm']);
Render::component('Button', ['text' => 'Docs', 'type' => 'primary', 'outline' => true, 'href' => '/docs']);

Render::component('Alert', ['type' => 'success', 'message' => 'Saved.']);
Render::component('Alert', ['type' => 'error', 'message' => 'Failed.', 'dismissible' => true]);

Render::component('Badge', ['text' => 'Active', 'type' => 'success']);
Render::component('Spinner', ['size' => 'sm', 'text' => 'Loading...']);

Render::component('Card', ['title' => 'Report', 'subtitle' => 'Updated today'], [
    'default' => '<p>Body HTML</p>',
    'footer'  => '<a href="/report" class="btn btn-secondary btn-sm">Open</a>',
]);

Render::component('Pagination', ['meta' => $result['meta']]);
```

| Component | Props | Slots |
|-----------|-------|-------|
| `Button` | `text`, `type`, `size` (`sm`/`lg`), `outline`, `href`, `disabled` | |
| `Alert` | `type` (`success`, `error`, `warning`, `info`...), `message`, `dismissible` | `default` |
| `Badge` | `text`, `type`, `pill` | |
| `Card` | `title`, `subtitle` | `default`, `header`, `footer` |
| `Modal` | `id`, `title`, `size` (`sm`/`lg`/`xl`/`fullscreen`), `centered`, `scrollable`, `static` | `body`, `footer` |
| `Spinner` | `size`, `type` (`border`/`grow`), `text` | |
| `Pagination` | `meta` (`total`, `page`, `per_page`, `last_page`, `from`, `to`), `options` | |

Create your own with `palm make component <Name>`.

### Modals

Open a modal from any button; `palm.js` handles the rest (Escape, close buttons, click outside, focus):

```php
<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#confirm">Delete</button>

<?php Render::component('Modal', ['id' => 'confirm', 'title' => 'Delete project?', 'centered' => true], [
    'body'   => '<p>You cannot undo this.</p>',
    'footer' => '<button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>',
]); ?>
```

One modal can serve many rows: give the trigger `data-modal-action="/users/5/delete"` and
`data-modal-text="Ayesha"`, and the modal's `<form>` action and any `[data-modal-text]` element are filled
in when it opens (see `src/views/home/users.palm.php`). From JavaScript: `PalmUI.openModal('confirm')`,
`PalmUI.closeModal('confirm')`, `PalmUI.setTheme('dark')`.

### Forms, flash messages and breadcrumbs

```php
use Frontend\Palm\FormBuilder;
use Frontend\Palm\FlashMessage;
use Frontend\Palm\Breadcrumb;

$form = new FormBuilder('/signup');
echo $form->open();                                   // includes the CSRF field
echo $form->group('name', 'Full name');               // label + input + error message
echo $form->group('email', 'Email address', 'email');
echo $form->submit('Create account', ['class' => 'btn btn-primary']);
echo $form->close();

FlashMessage::success('Saved.');                      // shown on the next page
echo FlashMessage::render('success');

Breadcrumb::set([
    ['label' => 'Home', 'url' => '/'],
    ['label' => 'Projects', 'url' => '/projects'],
    ['label' => 'PHP Palm', 'url' => null],
]);
echo Breadcrumb::render();
```

Fields with errors (from `$_SESSION['_validation_errors']`) get a red border and their message below.

### SEO & Meta Tags

```php
use Frontend\Palm\Page;

Page::title('Product List')
    ->description('Browse our amazing products')
    ->keywords(['products', 'shop'])
    ->ogImage('/images/products.jpg')
    ->canonical('https://example.com/products')
    ->robots('index, follow');
```

See [SEO_META_TAGS.md](SEO_META_TAGS.md) for more.

### PWA Support

PWA support is on by default (`'pwa_enabled' => false` in `config/app.config.php` turns it off).
`public/manifest.json` and `public/sw.js` are generated for you; `palm make pwa` regenerates them.
The service worker uses network-first caching and pre-caches `/`; a missing pre-cache file no longer
stops it from installing.

Optional settings for the installed app:

```php
'pwa_theme_color'      => '#047857',   // manifest theme colour (default #000000)
'pwa_background_color' => '#f6faf7',   // splash screen (default #ffffff)
'pwa_icons' => [                         // replaces the default /favicon.ico, /icon-192.png, /icon-512.png
    ['src' => '/src/assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
    ['src' => '/src/assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
],
```

If the layout already has `theme-color` or `apple-touch-icon` tags, the PWA code does not add its own.
The page `og:site_name` comes from `'name'`, and a plain `theme-color` tag is added only when `'theme_color'` is set.

### Hot Reload

Set `HOT_RELOAD_ENABLED=true` in `config/.env`, or run `palm serve --reload`. Saving a file refreshes
the browser.

---

## 💾 Database & Migrations

### Creating Migrations

```bash
palm make:migration create_products_table
```

**`database/migrations/YYYY_MM_DD_HHMMSS_create_products_table.php`**
```php
return [
    'up' => function($db) {
        return $db->createTable('products', [
            'name' => ['type' => 'VARCHAR', 'length' => 100],
            'price' => ['type' => 'DECIMAL', 'precision' => 10, 'scale' => 2],
            'description' => ['type' => 'TEXT', 'nullable' => true],
        ]);
    },
    'down' => function($db) {
        return $db->dropTable('products');
    }
];
```

### Running Migrations

```bash
# Run all pending
palm migrate

# Rollback last
palm migrate:rollback

# Reset all
palm migrate:reset

# Reset and re-run
palm migrate:refresh
```

### Seeders

```bash
palm make:seeder ProductSeeder
```

**`database/seeders/ProductSeeder.php`**
```php
<?php

use App\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $this->db()->prepare(
            'INSERT INTO products (name, price) VALUES (?, ?)',
            ['Product 1', 29.99]
        );
    }
}
```

**Run seeders:**
```bash
palm db:seed                 # runs database/seeders/DatabaseSeeder.php
palm db:seed ProductSeeder   # runs one seeder
```

Inside `DatabaseSeeder::run()` you can call others with `$this->call(ProductSeeder::class)`.
The starter's `DatabaseSeeder` adds one admin user, only when the `users` table is empty.

### Unique columns

`->unique()` on a column now creates a real `UNIQUE KEY` in `CREATE TABLE`:

```php
$table->string('email')->unique();
```

---

## 🔒 Security

### Built-in Security Features

- **CSRF Protection**: every frontend POST/PUT/PATCH/DELETE needs a valid token and must come from your own site
- **Protected API**: `/api/*` is admin-only by default
- **XSS Protection**: output escaping helpers
- **SQL Injection Protection**: prepared statements in the ORM and `Db::prepare()`
- **Security Headers**: CSP, X-Frame-Options, etc.
- **Rate Limiting**: configurable per route
- **Input Validation**: attribute-based validation

### CSRF Protection

`App\Core\Security\RequestGuard` checks every frontend write request before your route runs.
You do not need to add anything: the token and a small script are added to every page, and the script
attaches the token to your forms, `fetch()` and `XMLHttpRequest` calls. `FormBuilder::open()` also adds
the hidden field, and you can add it by hand:

```php
<form method="POST" action="/contact">
    <?= csrf_field() ?>
    <!-- form fields -->
</form>
```

A request without a valid token gets a friendly "Please try again" page (403), or JSON for AJAX calls.
In tests, send the `csrf_token` field.

### API Protection

`/api/*` routes are for admins (`users.role = 'admin'`) unless you make them public. `GET /api` and
`GET /api/health` are always public. Internal calls (`UserModule::get('/users')`) are not affected.

### Security settings (`config/app.config.php`)

All keys are optional; the defaults are the safe choice.

```php
'csrf_protection'   => true,                 // false switches the form check off
'csrf_except'       => ['/webhook/*'],       // paths other servers post to
'csrf_failure'      => 'page',               // 'redirect' = back to the form with an error flash
'api_protection'    => true,                 // false makes the whole API public
'api_public_routes' => [                     // API routes anyone may call
    'GET' => ['/api/products', '/api/products/{id}'],
    'POST' => ['/api/contact'],
],
'trusted_proxies'   => ['10.0.0.0/8'],       // only these may set X-Forwarded-For
```

### Security Headers

```bash
palm security:headers show   # list the headers the app sends
palm security:headers test   # check them
```

Content Security Policy is configured in `config/app_access.php` (`enable_csp`, `csp_allowed_scripts`,
`csp_allowed_styles`, `csp_allowed_fonts`), next to the global IP block and allow lists.

---

## ⚡ Performance

### Caching

```bash
palm cache:clear     # clear all Palm cache files
palm route:clear     # clear the route cache
palm view:clear      # clear compiled views
```

In code, `Cache::getInstance()` works with the file, APCu, Redis and Memcached stores; Redis and
Memcached are only used when their server answers, otherwise the file store is used.
Optional `'db_query_cache' => <seconds>` in `config/app.config.php` caches `Db::query()` SELECTs; writes
through `Db` and models clear the cached tables.

### Response Optimization

Automatic:
- Gzip compression
- Brotli compression
- HTML minification
- Asset minification

### Fast page navigation (page router)

With `'page_router' => true` in `config/app.config.php` (on in new projects), links open pages
without a full reload. The framework adds the script to every page for you: there is nothing to
include in your layout.

What it does:
- **Instant clicks.** A click swaps only `<main>`. Header, footer, scripts and styles stay loaded.
- **Prefetch.** Pages are fetched when the visitor hovers, presses or focuses a link, and the menu
  pages when the browser is idle (skipped on data-saver and 2G).
- **Cache, then fresh.** A page seen before shows from memory at once. The router then fetches a
  fresh copy in the background and updates only what changed, in place. Coming back to the tab after
  a minute refreshes the page the same way. Fields the visitor is typing in are never overwritten.
- **SEO stays the same.** Every URL is still a full PHP page. Title, meta tags, canonical, Open Graph
  and JSON-LD are taken from the fetched page; the active menu link follows too.
- **Safe fallback.** Error pages, redirects to other sites, pages with other stylesheets, and any
  network error load normally.
- **Back and Forward** restore the scroll position. Focus moves to the new content for screen readers.
- **Forms:** GET forms (search, filters) navigate like links. POST forms submit normally, with CSRF.

Settings (all optional):

```php
'page_router'            => true,                       // off when missing
'page_router_exclude'    => ['/admin', '/checkout/*'],  // always load these in full
'page_router_revalidate' => true,                       // background refresh
'page_router_prefetch'   => true,                       // hover / press / focus prefetch
```

In your HTML:

| Attribute / API | Effect |
|---|---|
| `data-no-router` on a link, form or container | Load normally |
| `target="_blank"`, `download`, `rel="external"` | Load normally |
| `data-router-permanent` | Element is never touched by updates (a video, a map) |
| `data-router-sync` + `id` outside `<main>` | Region is updated on every page change (a cart count) |
| `PalmRouter.onLoad(fn)` | Run `fn` now and after every page change (start widgets here) |
| `palm:navigate`, `palm:load`, `palm:update` events | Before a change, after it, after a background refresh changed the page |
| `PalmRouter.go(url)`, `PalmRouter.prefetch(url)`, `PalmRouter.clear()` | Navigate, prefetch, empty the cache |

Scripts inside `<main>` run again when their page is shown. Code that sets up widgets on page load
should use `PalmRouter.onLoad(...)` (or listen for `palm:load`), because `DOMContentLoaded` fires only once.
The script is served by the core at `/_palm/router.js` (gzip, cached for a year, versioned URL).

### Progressive Resource Loading

Automatically optimizes:
- Image lazy loading
- Script deferral
- Preloading critical resources
- Prefetching next pages

---

## 📖 Best Practices

### 1. Use Modules for Organization

Organize features into modules rather than scattered files.

### 2. Leverage Model Validation

Define validation rules in models using attributes instead of manual validation.

### 3. Use Services for Business Logic

Keep controllers thin, move logic to services.

### 4. Utilize Internal Calls

Use `Module::get()` for internal API calls to avoid HTTP overhead.

### 5. Cache Aggressively

Clear stale caches after a deploy (`palm cache:clear`) and minify your own CSS/JS with:

```bash
palm optimize
```

### 6. Follow Naming Conventions

- Models: Singular (`Product`, `User`)
- Tables: Plural (`products`, `users`)
- Controllers: Descriptive (`ProductController`)
- Services: Descriptive (`ProductService`)

---

## 🔧 Configuration

### Environment Variables

`config/.env` holds your settings and is not committed (`config/.env.example` is the template):

```env
APP_ENV=local            # local | production
APP_DEBUG=true           # show error details and the /cache page

DATABASE_ENABLED=false   # true to use the database below
DATABASE_DRIVER=mysql
DATABASE_SERVER_NAME=localhost
DATABASE_PORT=3306
DATABASE_USERNAME=root
DATABASE_PASSWORD=
DATABASE_NAME=palm

HOT_RELOAD_ENABLED=false # optional: refresh the browser when files change
PALM_FILEMANAGER_ROOT=storage/files
```

Error details are shown only in debug mode: `APP_DEBUG=true`, or, when `APP_DEBUG` is not set, `APP_ENV` `local`/`dev`. Errors are always logged.

### Request data

`Request::get()`, `input()` and `all()` (and `App::request()->get()`) read `$_GET` / `$_POST` live, so
values you set before calling a service are seen. Unset them afterwards.

### CORS Configuration

Edit `config/cors.php` to configure allowed origins, methods, and headers.

---

## 📚 Additional Resources

- **ActiveRecord ORM**: [ACTIVERECORD_USAGE.md](ACTIVERECORD_USAGE.md)
- **Middleware**: [MIDDLEWARE_USAGE.md](MIDDLEWARE_USAGE.md) and [middlewares/README.md](middlewares/README.md)
- **Security classes**: [app/Core/Security/README.md](app/Core/Security/README.md)
- **SEO Features**: [SEO_META_TAGS.md](SEO_META_TAGS.md)
- **Changes per version**: [CHANGELOG.md](CHANGELOG.md)

---

## 🤝 Contributing

Contributions welcome! Please follow the existing code style and include tests for new features.

## 📄 License

MIT License
