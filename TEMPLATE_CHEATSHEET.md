# Blade-like Template Engine - Quick Reference

## Output

```php
{{ $variable }}              // Escaped output (safe)
{!! $html !!}               // Raw output (unescaped)
{{ $var ?? 'default' }}     // With default value
```

## Template Inheritance

```php
@extends('layouts/app')     // Extend a layout
@section('name')            // Start a section
    Content here
@endsection                 // End section
@yield('name')              // Output a section
@yield('name', 'default')   // With default content
```

## Conditionals

```php
@if($condition)
    ...
@elseif($other)
    ...
@else
    ...
@endif

@unless($condition)         // If NOT condition
    ...
@endunless

@isset($var)                // If variable is set
    ...
@endisset

@empty($var)                // If variable is empty
    ...
@endempty
```

## Loops

```php
@foreach($items as $item)
    {{ $item }}
@endforeach

@forelse($items as $item)   // Foreach with empty handling
    {{ $item }}
@empty
    No items
@endforelse

@for($i = 0; $i < 10; $i++)
    {{ $i }}
@endfor

@while($condition)
    ...
@endwhile
```

## Authentication

```php
@auth
    // User is authenticated
@endauth

@guest
    // User is NOT authenticated
@endguest
```

## Including Sub-views

```php
@include('partials/header')
@include('partials/nav', ['active' => 'home'])
```

## Comments

```php
{{-- This will not appear in HTML --}}
```

## Raw PHP

```php
@php
    $custom = doSomething();
    echo "Custom logic";
@endphp
```

## Helper Functions

```php
view('viewName', ['data' => $value])    // Render a view
csrf_token()                            // Get CSRF token
csrf_field()                            // Generate CSRF input
auth()                                  // Check if authenticated
userId()                                // Get current user ID
username()                              // Get current username
url('path')                             // Generate URL
asset('path')                           // Generate asset URL
redirect('path')                        // Redirect to URL
flash('key', 'message')                 // Flash message
getFlash('key')                         // Get flash message
old('input', 'default')                 // Get old input
dd($var)                                // Dump and die
dump($var)                              // Dump variable
clearViewCache()                        // Clear compiled views
```

## Layout Structure

```php
// layouts/app.php
<!DOCTYPE html>
<html>
<head>
    <title>@yield('title') - {{ APP_NAME }}</title>
    @yield('styles')
</head>
<body>
    @yield('content')
    @yield('scripts')
</body>
</html>

// views/page.php
@extends('layouts/app')

@section('title', 'Page Title')

@section('content')
    <h1>Welcome!</h1>
@endsection
```

## Component Pattern

```php
// components/alert.php
<div class="alert alert-{{ $type }}">
    {{ $message }}
</div>

// Usage in view
@include('components/alert', [
    'type' => 'success',
    'message' => 'Saved successfully!'
])
```

## Security Best Practices

✅ DO: Use `{{ }}` for all user input
✅ DO: Use `{!! !!}` only for trusted HTML
✅ DO: Clear cache after template updates
✅ DO: Use CSRF protection on forms

❌ DON'T: Use `{!! !!}` for user-generated content
❌ DON'T: Put business logic in views
❌ DON'T: Forget to close directives (@endif, @endforeach, etc.)

## File Locations

- **Views:** `app/Views/`
- **Layouts:** `app/Views/layouts/`
- **Components:** `app/Views/components/`
- **Cache:** `cache/views/`
- **Engine:** `app/Core/View.php`
- **Helpers:** `app/Core/helpers.php`
