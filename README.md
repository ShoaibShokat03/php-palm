# 🌴 PHP Palm Framework

**The Modern, Modular, Developer-Friendly PHP Framework**

> Build powerful PHP applications with clean code, zero boilerplate, and no JavaScript build step.

[![PHP Version](https://img.shields.io/badge/PHP-8.1%2B-blue)](https://php.net)
[![Packagist](https://img.shields.io/packagist/v/php-palm/project)](https://packagist.org/packages/php-palm/project)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

---

## ✨ Why PHP Palm?

**PHP Palm** combines the simplicity of a micro-framework with the power of enterprise-grade features:

- 🚀 **Generate Full Modules in Seconds** - `palm make module Products` creates Controller, Service, Model and routes
- 🛡️ **NestJS-Style Validation** - Use PHP 8 Attributes (`#[Required]`, `#[IsEmail]`) in your Models
- 🔌 **HMVC Architecture** - Call routes like functions (`UserModule::get('/users')`) - no HTTP overhead!
- ⚡ **ActiveRecord ORM** - Fluent queries (`User::where('active', 1)->all()`)
- 🎨 **Complete Frontend System** - Views, UI components, light/dark theme, PWA, SEO tools
- 🗄️ **Database Optional** - Starts with no database server; switch MySQL on when you are ready
- 🔒 **Secure by Default** - CSRF on every form, admin-only API, XSS escaping, security headers, rate limiting

---

## 🚀 Quick Start

```bash
# 1. Install (creates config/.env for you)
composer create-project php-palm/project my-app
cd my-app

# 2. Start the development server (opens your browser)
palm serve
```

`palm` works as is in Windows CMD (`palm.bat`). In PowerShell type `.\palm serve`; on macOS and Linux
`php palm serve` (or `./palm serve`). All of them run `app/scripts/palm.php`.
Your app is live at `http://localhost:8000` (the next free port is used if 8000 is busy).

**The starter pages:**

| Page | What it shows |
|------|---------------|
| `/` | Home page |
| `/demo` | Live gallery of every UI component, with the code for each |
| `/users` | A complete CRUD module (search, sort, paging, create, edit, delete) |
| `/about`, `/contact` | Simple pages and a form with validation |
| `/cache` | View and component cache (only while `APP_DEBUG` is on) |

### Turning the database on

The database is **off** by default, so the app runs without MySQL. While it is off, `/users` shows sample
users from `database/data/users.json` (read only).

```env
# config/.env
DATABASE_ENABLED=true
DATABASE_SERVER_NAME=localhost
DATABASE_USERNAME=root
DATABASE_PASSWORD=
DATABASE_NAME=palm
```

```bash
php app/scripts/palm.php setup   # creates the database, runs migrations, adds an admin user
```

`setup` is safe to run again: it only creates what is missing.

---

## 💡 The Palm Way

### 1. Define Your Model (with Validation!)

No separate validation files. No configuration arrays. Just clean, declarative code:

```php
class ProductModel extends BaseModel {
    protected string $table = 'products';

    #[Required]
    #[IsString, Length(min: 3)]
    public string $name;

    #[Required]
    #[Min(0)]
    public float $price;
}
```

### 2. Use It in Your Service

Validation happens automatically. No boilerplate:

```php
public function create(array $data) {
    // ✨ validates AND hydrates
    $product = ProductModel::validate($data);
    $product->save();
    return $product;
}
```

### 3. That's It!

The Controller, Routes, and everything else was generated for you by `palm make module`.

---

## 📚 Features

### 🛠️ Developer Experience
- **Palm CLI** - Generate code, run migrations and seeders, manage caches and logs
- **Dev server** - Clear request logs (`time status method path duration`), opens your browser
- **Hot Reload** - Optional instant browser refresh (`HOT_RELOAD_ENABLED=true`)
- **One-step setup** - `palm setup` creates `config/.env`, the database, tables and default data

### 🗄️ Database
- **Optional** - `DATABASE_ENABLED=false` runs the app with no database server
- **ActiveRecord ORM** - Intuitive database operations
- **Query Builder** - Fluent interface for complex queries
- **Migrations** - Version control for your database (`->unique()`, foreign keys, indexes)
- **Seeders** - `palm db:seed` runs `database/seeders/DatabaseSeeder.php`

### 🔐 Security
- **CSRF Protection** - Every form POST/PUT/PATCH/DELETE is checked; tokens are added to pages automatically
- **Protected API** - `/api/*` is admin-only unless you list a route as public
- **XSS Protection** - Safe output helpers
- **SQL Injection Protection** - Prepared statements
- **Security Headers** - CSP, X-Frame-Options, HSTS
- **Rate Limiting** - Per-route protection

### 🎨 Frontend
- **Palm Views** - PHP templating with `.palm.php` files
- **UI Components** - Alert, Badge, Button, Card, Modal, Spinner, Pagination, plus FormBuilder, FlashMessage and Breadcrumb
- **Built-in design** - `src/assets/palm.css` (flat, no box shadows, AA contrast) with light and dark themes
- **PWA Support** - Manifest and service worker generation
- **SEO Tools** - Meta tags, sitemaps, Open Graph

### ⚡ Performance
- **Route Caching** - Zero overhead in production
- **View Caching** - Pre-compiled templates
- **Gzip/Brotli** - Automatic compression
- **Progressive Loading** - Early `<head>` flush and smart asset loading
- **Page Router** - Instant page changes with prefetch and background refresh, added automatically
- **Internal Calls** - HMVC pattern (no HTTP overhead)

---

## 📖 Documentation

### **[👉 Read the Complete Documentation (DOCS.md)](DOCS.md)**

**Quick Links:**
- [CLI Commands Reference](DOCS.md#-cli-commands)
- [Module System Guide](DOCS.md#-module-system)
- [Validation Attributes](DOCS.md#-model-validation)
- [ActiveRecord ORM](DOCS.md#️-activerecord-orm)
- [Routing & Internal Calls](DOCS.md#-routing)
- [Frontend & UI Components](DOCS.md#-frontend-features)
- [Security](DOCS.md#-security)

**Additional Guides:**
- [ActiveRecord Usage](ACTIVERECORD_USAGE.md) - Detailed ORM guide
- [Middleware Usage](MIDDLEWARE_USAGE.md) - Route and global middleware
- [SEO Meta Tags](SEO_META_TAGS.md) - SEO tools guide
- [Changelog](CHANGELOG.md) - What changed in each version

---

## 🎯 Use Cases

**Perfect for:**
- ✅ RESTful APIs
- ✅ Full-stack web applications
- ✅ Internal admin panels
- ✅ Microservices
- ✅ Rapid prototyping
- ✅ Learning modern PHP

**Not ideal for:**
- ❌ Extremely simple static sites (use flat HTML)
- ❌ Projects requiring specific frameworks (Laravel, Symfony)

---

## 🏗️ Project Structure

```
my-app/
├── modules/              # Your modules (generated by palm make module)
│   └── Users/
│       ├── Module.php
│       ├── Controller.php
│       ├── Service.php
│       └── Model.php
├── src/                  # Frontend
│   ├── routes/web.php    # Page routes
│   ├── layouts/main.php  # Header, navigation, footer
│   ├── views/home/       # *.palm.php views
│   └── assets/           # palm.css, palm.js
├── app/                  # Framework core
│   ├── Core/
│   ├── Database/
│   ├── Palm/
│   └── scripts/          # Palm CLI (palm.php) and setup
├── config/               # .env (yours, not committed), app.config.php, cors.php
├── database/             # migrations/, seeders/, data/users.json
├── routes/api.php        # API routes
├── public/               # Public files served at the site root
├── index.php             # Front controller
├── palm                  # CLI launcher: php palm <command>
└── palm.bat              # Windows CLI launcher: palm <command>
```

---

## 🔥 CLI Examples

Run the CLI with `php app/scripts/palm.php <command>` (or `palm <command>` on Windows).

```bash
# Code Generation
palm make module Products                 # Full CRUD module
palm make model Products Product          # Just a model
palm make component Button                # UI component
palm make frontend                        # src/ pages, layout and styles

# Database
palm setup                                # .env, database, tables, default data
palm make:migration create_orders_table
palm migrate                              # Run migrations
palm db:seed                              # Seed database

# Development
palm serve                                # Dev server
palm serve 8080 --no-open                 # Other port, don't open the browser
palm logs:tail                            # Watch logs in real-time

# Production
palm optimize                             # Minify CSS/JS
palm cache:clear                          # Clear all caches
```

---

## 🤝 Contributing

We welcome contributions! Please:
1. Fork the repository
2. Create a feature branch
3. Submit a pull request

---

## 📄 License

MIT License - feel free to use Palm in your projects!

---

## 💬 Community

- **Issues**: [GitHub Issues](https://github.com/ShoaibShokat03/php-palm/issues)
- **Packagist**: [php-palm/project](https://packagist.org/packages/php-palm/project)

---

<div align="center">
  <strong>Built with ❤️ for PHP developers who value their time</strong>
  <br><br>
  <a href="DOCS.md">📖 Read Full Documentation</a>
</div>
