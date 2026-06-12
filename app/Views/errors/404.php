@extends('layouts/auth')

@section('title', '404 - Page Not Found')

@section('subtitle', '')

@section('content')
    <div style="text-align: center; padding: 20px 0;">
        <div style="font-size: 72px; font-weight: bold; color: #4A9FFF; margin-bottom: 20px;">
            404
        </div>
        
        <h2 style="color: #FFFFFF; font-size: 24px; margin-bottom: 15px;">
            Page Not Found
        </h2>
        
        <p style="color: #9CA3AF; margin-bottom: 30px; line-height: 1.6;">
            The page you're looking for doesn't exist or has been moved.
        </p>
        
        <a href="/" class="btn" style="display: inline-block; text-decoration: none;">
            Go Back Home
        </a>
    </div>
@endsection
