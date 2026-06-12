# MVC Web Application with TDD

A modern PHP web application built with MVC architecture and Test-Driven Development principles.

## Architecture

### MVC Structure
```
app/
├── Controllers/     # Handle request logic
├── Models/          # Database operations and business logic
├── Views/           # Presentation templates
└── Core/            # Base classes (Controller, Model, Router)

public/              # Web-accessible directory (entry point)
tests/               # Unit and integration tests
```

## Features

✅ **MVC Architecture** - Clean separation of concerns  
✅ **Clean URLs** - SEO-friendly slug URLs (`/login`, `/dashboard`)  
✅ **PSR-4 Autoloading** - Modern PHP autoloading standards  
✅ **Test-Driven Development** - Comprehensive unit test coverage  
✅ **Secure** - App code outside public directory, CSRF protection ready  
✅ **Database Abstraction** - Base Model with CRUD operations  

## Installation

### Requirements
- PHP >= 7.4
- MySQL/MariaDB
- Composer
- Apache with mod_rewrite

### Setup
1. Clone the repository
2. Install dependencies:
   ```bash
   composer install
   ```

3. Configure environment:
   - Copy `.env.example` to `.env`
   - Update database credentials

4. Run migrations:
   ```bash
   php migrate.php
   ```

5. Configure Apache to point to the project root (not `public/`)

## Testing

### Run All Tests
```bash
composer test
# or
./vendor/bin/phpunit
```

### Run Tests with Detailed Output
```bash
./vendor/bin/phpunit --testdox
```

### Run Specific Test Suite
```bash
./vendor/bin/phpunit tests/Unit/Models/
./vendor/bin/phpunit tests/Unit/Controllers/
./vendor/bin/phpunit tests/Unit/Core/
```

### Run with Coverage Report
```bash
composer test-coverage
```

### Test Structure
```
tests/
├── bootstrap.php           # Test bootstrap
└── Unit/
    ├── Controllers/        # Controller tests
    ├── Models/             # Model tests
    └── Core/               # Core class tests
```

## Routes

| URL         | Controller          | Method | Description      |
|-------------|---------------------|--------|------------------|
| `/`         | HomeController      | index  | Home/redirect    |
| `/login`    | AuthController      | login  | Login page       |
| `/logout`   | AuthController      | logout | Logout handler   |
| `/dashboard`| DashboardController | index  | User dashboard   |

## Usage

### Creating a New Controller

```php
<?php
namespace App\Controllers;

use App\Core\Controller;

class MyController extends Controller {
    public function index() {
        $data = ['title' => 'My Page'];
        $this->view('myview', $data);
    }
}
```

### Creating a New Model

```php
<?php
namespace App\Models;

use App\Core\Model;

class MyModel extends Model {
    protected $table = 'my_table';
    
    public function getAll() {
        return $this->findAll();
    }
}
```

### Adding New Routes

Edit `public/index.php` or `router.php`:

```php
$router->get('profile', 'ProfileController', 'index');
$router->post('profile/update', 'ProfileController', 'update');
```

## Testing Approach (TDD)

We follow Test-Driven Development:

1. **Write tests first** - Define expected behavior
2. **Run tests (they fail)** - Red phase
3. **Write minimal code** - Make tests pass
4. **Refactor** - Clean up while keeping tests green

### Example: Adding New Feature

```bash
# 1. Write the test first
tests/Unit/Models/ProductTest.php

# 2. Run tests (will fail)
./vendor/bin/phpunit

# 3. Implement the feature
app/Models/Product.php

# 4. Run tests again (should pass)
./vendor/bin/phpunit
```

## Current Test Coverage

- **43 Tests**, **46 Assertions**
- All tests passing ✅

### Test Breakdown:
- **Controllers**: 11 tests
- **Models**: 5 tests
- **Core Classes**: 27 tests

## CLI Tool

Use the `comcater` CLI tool for database management:

```bash
php comcater help
php comcater user:create
php comcater user:list
php comcater migrate
```

## Security

- All app code outside `public/` directory
- Environment variables in `.env` (excluded from git)
- Password hashing with `password_hash()`
- Prepared statements for SQL queries
- XSS protection with `htmlspecialchars()`

## License

Proprietary
