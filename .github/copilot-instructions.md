# VestraNuvia Trading Intelligence Platform - AI Coding Guide

## Project Overview
VestraNuvia is a cryptocurrency trading signal intelligence platform built with a custom PHP MVC framework featuring Laravel-inspired patterns. The platform integrates with exchanges (Bybit, Binance, Kraken), provides real-time position tracking, and delivers notifications via OneSignal.

## Architecture & Core Patterns

### MVC Structure
```
app/
├── Controllers/     # Request handlers extending App\Core\Controller
├── Models/          # Database operations extending App\Core\Model
├── Views/           # Blade-like templates with @extends, @section, @yield
├── Services/        # External integrations (Bybit, OneSignal, PushBullet)
├── Middleware/      # API authentication, request filtering
└── Core/            # Base classes (Router, Controller, Model, View)
```

**Critical**: Files are loaded via explicit `require_once` in `router.php` (lines 1-44), NOT Composer autoloader at runtime. When creating new controllers/models/services, you MUST add them to `router.php`.

### Custom Template Engine
Uses Laravel Blade-like syntax compiled by `App\Core\View`:
- `@extends('layouts.main')` - Template inheritance
- `@section('content')...@endsection` - Define sections
- `@yield('content', 'default')` - Output sections
- `{{ $variable }}` - Escaped output
- `{!! $html !!}` - Raw output
- `@if/$else/@endif`, `@foreach/$endforeach` - Conditionals and loops

View caching is **disabled by default** in View.php - templates compile on every request for development.

### Routing Pattern
Routes are defined in `router.php` using the Router class:
```php
$router->get('portfolio', 'PortfolioController', 'index');
$router->post('api/trade/update', 'TradeApiController', 'update');
$router->any('dashboard', 'DashboardController', 'index');
```

Dynamic routes use `{parameter}` syntax: `portfolio/trade/{id}` matches to controller method with `$id` parameter.

### Database & Models
- Models extend `App\Core\Model` and define `protected $table = 'table_name'`
- Base CRUD: `find($id)`, `findAll()`, `where($conditions, $params)`, `create($data)`, `update($id, $data)`
- Database singleton: `Database::getInstance()->getConnection()`
- Models are manually required in `router.php` (lines 13-23)

Example model pattern:
```php
namespace App\Models;
use App\Core\Model;

class Trade extends Model {
    protected $table = 'trades';
    
    public function getOpenTrades($userId) {
        return $this->where('user_id = ? AND status = ?', [$userId, 'OPEN']);
    }
}
```

### Controllers & Response Patterns
Controllers extend `App\Core\Controller` and have these helper methods:
- `$this->view('view.name', $data)` - Render template
- `$this->json($data, $statusCode)` - Return JSON response
- `$this->redirect('/path')` - Redirect (converts .php to slug URLs)
- `$this->post('key', 'default')` - Access POST data
- `$this->get('key', 'default')` - Access GET data

Authentication check pattern in all protected routes:
```php
if (!isset($_SESSION['user_id'])) {
    $this->redirect('/login');
    return;
}
```

### Services Layer
External integrations live in `app/Services/`:
- `BybitPositionService` - Exchange API integration, position syncing
- `OneSignalService` - Push notifications
- `PushBulletService` - Legacy notification system

Services are instantiated in controllers, not injected. Example: `$service = new BybitPositionService();`

### Helper Functions
Global helpers in `app/Core/helpers.php`:
- `view($view, $data)` - Render views
- `dd(...$vars)` - Dump and die (debugging)
- `dump(...$vars)` - Dump without dying
- `auth()` - Check if user authenticated
- `userId()`, `username()` - Get current user info
- `csrf_token()`, `csrf_field()` - CSRF protection
- `old('field', 'default')` - Form repopulation

## Development Workflows

### CLI Tool - Comcater
Custom CLI tool (like Laravel Artisan) for database/user management:
```bash
comcater user:create           # Interactive user creation
comcater user:list             # List all users
comcater user:password         # Change password
comcater migrate               # Run migrations
comcater help [command]        # Show help
```

Run directly: `./comcater [command]` or `php comcater [command]`

### Testing with PHPUnit
```bash
composer test                           # Run all tests
./vendor/bin/phpunit --testdox        # Detailed output
./vendor/bin/phpunit tests/Unit/Models/ # Specific suite
composer test-coverage                 # Generate coverage report
```

Tests are in `tests/Unit/{Controllers,Models,Core}/` with namespace `Tests\Unit\...`

### Migrations
Migration files in `migrations/` directory. Run via:
```bash
php migrate.php          # Run all pending migrations
comcater migrate         # Alternative method
```

Migrations are standalone PHP files that execute SQL directly using PDO.

### Environment Configuration
`.env` file loaded by `config.php` - defines constants:
- Database: `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
- App: `APP_NAME`, `APP_URL`, `APP_ENV`
- APIs: `ONESIGNAL_APP_ID`, `ONESIGNAL_REST_API_KEY`
- Auth: `API_TOKEN` for API endpoints
- Security: `ENCRYPTION_KEY` for sensitive data (API keys)

**Critical**: Session lifetime is 1 year (31536000 seconds) - configured in `config.php` before session_start().

### Cache Management
View cache in `cache/views/`:
```php
clearViewCache();  // Clear all cached views
```

OpCache clearing: `opcache_clear.php` for production PHP cache reset.

## Project-Specific Patterns

### Trading Domain Logic
- **Trades** have states: `OPEN`, `PENDING`, `PARTIAL_TP`, `CLOSED`
- **ROI Calculation**: `((current_price - entry_price) / entry_price) * 100 * leverage`
- **PnL**: `(exit_price - entry_price) * position_size` for closed trades
- **Position Syncing**: Real-time sync with Bybit via WebSocket and REST API

### Real-Time Features
- WebSocket authentication via `WebSocketAuthController` - generates JWT tokens
- Position updates via `BybitPositionService` polling
- Chart data updates using AJAX endpoints (e.g., `/portfolio/data`, `/spikes/data`)

### Notification System
OneSignal push notifications:
1. User subscribes in browser → saves `player_id` to `users.onesignal_player_id`
2. Alerts trigger via `process-alerts-onesignal.php` worker
3. API endpoints in `ApiController` handle subscription CRUD

### API Authentication
API routes use `ApiAuthMiddleware` checking `API_TOKEN` header:
```php
if ($_SERVER['HTTP_X_API_TOKEN'] !== API_TOKEN) {
    die(json_encode(['error' => 'Unauthorized']));
}
```

### PWA Configuration
Progressive Web App with:
- `manifest.json` - App metadata for installation
- `sw-app.js` - Service worker for offline support
- `app.html` - Mobile-optimized entry point with iOS-specific meta tags
- Theme color: `#1a1a2e` (deep navy)

## Key Files to Reference

- `router.php` - Route definitions and file loading
- `config.php` - Environment setup, constants, session config
- `app/Core/View.php` - Template compilation logic
- `app/Core/Controller.php` - Base controller helpers
- `app/Core/Model.php` - Database abstraction
- `comcater` - CLI tool for management tasks
- `DESIGN_IMPLEMENTATION.md` - Visual identity and database schema
- `PROJECT_STATUS.md` - Implementation status and testing info
- `TEMPLATING.md` - Complete template syntax reference

## Common Tasks

### Add New Controller
1. Create `app/Controllers/MyController.php` extending `App\Core\Controller`
2. Add `require_once __DIR__ . '/app/Controllers/MyController.php';` to `router.php`
3. Register route: `$router->get('my-route', 'MyController', 'index');`

### Add New Model
1. Create `app/Models/MyModel.php` extending `App\Core\Model`
2. Set `protected $table = 'my_table';`
3. Add `require_once __DIR__ . '/app/Models/MyModel.php';` to `router.php`

### Add New View
1. Create file in `app/Views/` (e.g., `dashboard/new-view.php`)
2. Use `@extends('layouts.main')` and `@section('content')`
3. Render from controller: `$this->view('dashboard.new-view', $data);`

### Debug Issues
- Check `error_log` files in root and `public/` directories
- Use `dd($variable)` or `dump($variable)` helpers
- Verify session: `dd($_SESSION)`
- Check Apache error logs for routing issues

## Anti-Patterns to Avoid

- ❌ Don't use Composer autoloader for runtime loading - files are explicitly required
- ❌ Don't cache views in development - caching is disabled by default
- ❌ Don't forget to add anti-cache headers for dynamic dashboards
- ❌ Don't use route patterns without registering them in `router.php`
- ❌ Don't access `$_SESSION['user_id']` without checking `isset()` first
- ❌ Don't create migrations without checking existing schema in docs
