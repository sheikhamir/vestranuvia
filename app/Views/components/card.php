{{-- Card Component --}}
<div class="card {{ $class ?? '' }}">
    @isset($header)
        <div class="card-header">
            {{ $header }}
        </div>
    @endisset
    
    <div class="card-body">
        {{ $content ?? $slot ?? '' }}
    </div>
    
    @isset($footer)
        <div class="card-footer">
            {{ $footer }}
        </div>
    @endisset
</div>

<style>
    .card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: transform 0.3s, box-shadow 0.3s;
    }
    
    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .card-header {
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        font-weight: 600;
        color: #333;
    }
    
    .card-body {
        padding: 20px;
    }
    
    .card-footer {
        padding: 15px 20px;
        border-top: 1px solid #eee;
        background: #f9f9f9;
    }
</style>
