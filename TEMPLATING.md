# Blade-like Template Engine Documentation

This project now includes a powerful Blade-like templating engine that provides Laravel-style syntax for your views.

## Features

### 1. Template Inheritance

Use `@extends` to inherit from a layout:

```php
@extends('layouts/app')
```

### 2. Sections

Define sections in your views:

```php
@section('content')
    <h1>Welcome!</h1>
@endsection
```

Yield sections in layouts:

```php
@yield('content')
@yield('scripts', '<script>console.log("default")</script>')
```

### 3. Echoing Data

**Escaped Output (safe):**
```php
{{ $variable }}
{{ $user->name }}
```

**Unescaped Output (raw HTML):**
```php
{!! $htmlContent !!}
```

### 4. Conditional Statements

**If/Else:**
```php
@if($user->isAdmin())
    <p>You are an admin!</p>
@elseif($user->isModerator())
    <p>You are a moderator!</p>
@else
    <p>You are a regular user.</p>
@endif
```

**Unless:**
```php
@unless($user->isGuest())
    <p>Welcome, registered user!</p>
@endunless
```

**Isset & Empty:**
```php
@isset($user)
    <p>User exists!</p>
@endisset

@empty($posts)
    <p>No posts available.</p>
@endempty
```

### 5. Loops

**Foreach:**
```php
@foreach($users as $user)
    <p>{{ $user->name }}</p>
@endforeach
```

**Forelse (foreach with empty handling):**
```php
@forelse($posts as $post)
    <p>{{ $post->title }}</p>
@empty
    <p>No posts found.</p>
@endforelse
```

**For:**
```php
@for($i = 0; $i < 10; $i++)
    <p>Item {{ $i }}</p>
@endfor
```

**While:**
```php
@while($condition)
    <p>Processing...</p>
@endwhile
```

### 6. Authentication

```php
@auth
    <p>Welcome back, {{ $username }}!</p>
@endauth

@guest
    <a href="/login">Please login</a>
@endguest
```

### 7. Including Sub-views

```php
@include('partials/header')
@include('partials/sidebar', ['active' => 'dashboard'])
```

### 8. Comments

```php
{{-- This comment will not be rendered --}}
```

### 9. Raw PHP

```php
@php
    $customVariable = calculateSomething();
    echo "Custom logic";
@endphp
```

## Usage Examples

### Creating a Layout

**app/Views/layouts/app.php:**
```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Default Title') - {{ APP_NAME }}</title>
    @yield('styles')
</head>
<body>
    @yield('content')
    @yield('scripts')
</body>
</html>
```

### Creating a View

**app/Views/dashboard/index.php:**
```php
@extends('layouts/app')

@section('title', 'Dashboard')

@section('styles')
<style>
    .dashboard { padding: 20px; }
</style>
@endsection

@section('content')
    <h1>Welcome, {{ $username }}!</h1>
    
    @if($posts->count() > 0)
        <ul>
            @foreach($posts as $post)
                <li>{{ $post->title }}</li>
            @endforeach
        </ul>
    @else
        <p>No posts available.</p>
    @endif
@endsection

@section('scripts')
<script>
    console.log('Dashboard loaded');
</script>
@endsection
```

### Using in Controllers

```php
class DashboardController extends Controller {
    public function index() {
        $this->view('dashboard/index', [
            'username' => 'John Doe',
            'posts' => $this->getPosts()
        ]);
    }
}
```

## Cache Management

The templating engine automatically caches compiled views in `cache/views/` for better performance.

To clear the cache programmatically:

```php
$view = new \App\Core\View();
$view->clearCache();
```

Or manually delete files in the `cache/views/` directory.

## Available Layouts

1. **layouts/app** - Basic application layout
2. **layouts/auth** - Authentication pages layout (login, register)
3. **layouts/dashboard** - Dashboard layout with navigation

## Migration from Old Views

**Before (Old PHP):**
```php
<?php echo htmlspecialchars($username); ?>
<?php if (!empty($error)): ?>
    <div><?php echo $error; ?></div>
<?php endif; ?>
```

**After (Blade-like):**
```php
{{ $username }}
@isset($error)
    <div>{{ $error }}</div>
@endisset
```

## Best Practices

1. **Always use `{{ }}` for user-generated content** to prevent XSS attacks
2. **Use `{!! !!}` only for trusted HTML** (admin-generated, sanitized content)
3. **Create reusable layouts** for different sections of your application
4. **Use `@include`** for repeated components (headers, footers, sidebars)
5. **Keep views clean** - business logic belongs in controllers/models
6. **Cache clearing** - Clear cache after updating templates in production

## Performance

- Compiled templates are cached automatically
- Cache is only regenerated when source files change
- Production environments benefit from persistent caching
- Development can clear cache frequently for testing

## Security

- `{{ }}` syntax automatically escapes HTML entities
- Protection against XSS attacks by default
- Only use `{!! !!}` for trusted content
- Session-based `@auth` and `@guest` directives

## Troubleshooting

**Views not updating?**
- Clear the cache directory: `rm -rf cache/views/*`

**Syntax errors?**
- Check for matching `@endif`, `@endforeach`, etc.
- Ensure proper parentheses in directives: `@if($condition)`

**Layout not loading?**
- Verify path in `@extends()` matches file structure
- Use forward slashes: `layouts/app` not `layouts\app`
