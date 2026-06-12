@extends('layouts/auth')

@section('title', 'Login')

@section('subtitle', 'Sign in to your account')

@section('content')
    {{-- Display error messages --}}
    @if(isset($error) && !empty($error))
        <div class="alert alert-error">{{ $error }}</div>
    @endif
    
    {{-- Display success messages --}}
    @if(isset($success) && !empty($success))
        <div class="alert alert-success">{{ $success }}</div>
    @endif
    
    <form method="POST" action="/login">
        <div class="form-group">
            <label for="username">Username or Email</label>
            <input type="text" id="username" name="username" required autofocus>
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <button type="submit" class="btn">Sign In</button>
    </form>
@endsection

