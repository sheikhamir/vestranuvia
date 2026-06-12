@extends('layouts/app')

@section('title', 'Template Engine Examples')

@section('styles')
<style>
    .example-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 20px;
    }
    
    .example-section {
        margin-bottom: 40px;
    }
    
    .example-section h2 {
        color: #333;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #667eea;
    }
    
    .example-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        margin: 5px;
    }
    
    .badge-primary { background: #667eea; color: white; }
    .badge-success { background: #4caf50; color: white; }
    .badge-warning { background: #ff9800; color: white; }
    .badge-danger { background: #f44336; color: white; }
</style>
@endsection

@section('content')
<div class="example-container">
    <h1>Blade-like Template Engine Examples</h1>
    
    {{-- Example 1: Alert Component --}}
    <div class="example-section">
        <h2>Alert Components</h2>
        
        @include('components/alert', [
            'type' => 'success',
            'icon' => '✓',
            'title' => 'Success!',
            'message' => 'Your action was completed successfully.',
            'dismissible' => true
        ])
        
        @include('components/alert', [
            'type' => 'error',
            'icon' => '✗',
            'message' => 'An error occurred. Please try again.'
        ])
        
        @include('components/alert', [
            'type' => 'warning',
            'icon' => '⚠',
            'title' => 'Warning',
            'message' => 'This action cannot be undone.'
        ])
        
        @include('components/alert', [
            'type' => 'info',
            'icon' => 'ℹ',
            'message' => 'Here is some useful information.'
        ])
    </div>
    
    {{-- Example 2: Conditional Rendering --}}
    <div class="example-section">
        <h2>Conditional Statements</h2>
        
        @auth
            <div class="card">
                <div class="card-body">
                    <p>You are logged in as: <strong>{{ username() }}</strong></p>
                </div>
            </div>
        @endauth
        
        @guest
            <div class="card">
                <div class="card-body">
                    <p>Please <a href="/login">log in</a> to continue.</p>
                </div>
            </div>
        @endguest
    </div>
    
    {{-- Example 3: Loops with Sample Data --}}
    <div class="example-section">
        <h2>Loop Examples</h2>
        
        @php
            $features = [
                'Template Inheritance',
                'Component System',
                'Conditional Rendering',
                'Loop Directives',
                'XSS Protection',
                'Automatic Caching'
            ];
        @endphp
        
        <div class="card">
            <div class="card-header">Available Features</div>
            <div class="card-body">
                @forelse($features as $feature)
                    <span class="badge badge-primary">{{ $feature }}</span>
                @empty
                    <p>No features available.</p>
                @endforelse
            </div>
        </div>
    </div>
    
    {{-- Example 4: Cards Grid --}}
    <div class="example-section">
        <h2>Card Grid Example</h2>
        
        <div class="example-grid">
            @for($i = 1; $i <= 6; $i++)
                @include('components/card', [
                    'header' => 'Card ' . $i,
                    'content' => 'This is card number ' . $i . ' demonstrating the component system.',
                    'footer' => 'Footer content'
                ])
            @endfor
        </div>
    </div>
    
    {{-- Example 5: Variable Types --}}
    <div class="example-section">
        <h2>Variable Rendering</h2>
        
        <div class="card">
            <div class="card-body">
                <p><strong>Escaped Output:</strong> {{ '<script>alert("XSS")</script>' }}</p>
                <p><strong>Raw Output:</strong> {!! '<em>Italicized text</em>' !!}</p>
                
                @isset($undefinedVar)
                    <p>Variable is set</p>
                @else
                    <p>Variable is not set (this will show)</p>
                @endisset
                
                @empty($emptyArray ?? [])
                    <p>Array is empty (this will show)</p>
                @endempty
            </div>
        </div>
    </div>
    
    {{-- Example 6: Comments --}}
    {{-- This is a template comment and won't be visible in the HTML source --}}
    
</div>
@endsection

@section('scripts')
<script>
    console.log('Template examples loaded successfully!');
</script>
@endsection
