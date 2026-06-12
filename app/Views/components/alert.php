{{-- Alert Component --}}
<div class="alert alert-{{ $type ?? 'info' }}" role="alert">
    @isset($icon)
        <span class="alert-icon">{{ $icon }}</span>
    @endisset
    
    <div class="alert-content">
        @isset($title)
            <strong class="alert-title">{{ $title }}</strong>
        @endisset
        
        <div class="alert-message">
            {{ $message }}
        </div>
    </div>
    
    @isset($dismissible)
        @if($dismissible)
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                &times;
            </button>
        @endif
    @endisset
</div>

<style>
    .alert {
        padding: 15px 20px;
        border-radius: 6px;
        margin-bottom: 15px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        position: relative;
    }
    
    .alert-info {
        background: #e3f2fd;
        color: #1565c0;
        border: 1px solid #90caf9;
    }
    
    .alert-success {
        background: #e8f5e9;
        color: #2e7d32;
        border: 1px solid #81c784;
    }
    
    .alert-warning {
        background: #fff3e0;
        color: #e65100;
        border: 1px solid #ffb74d;
    }
    
    .alert-error {
        background: #ffebee;
        color: #c62828;
        border: 1px solid #ef5350;
    }
    
    .alert-icon {
        font-size: 20px;
        flex-shrink: 0;
    }
    
    .alert-content {
        flex: 1;
    }
    
    .alert-title {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
    }
    
    .alert-message {
        font-size: 14px;
    }
    
    .alert-close {
        background: none;
        border: none;
        font-size: 24px;
        line-height: 1;
        cursor: pointer;
        opacity: 0.6;
        padding: 0;
        margin: 0;
        width: 24px;
        height: 24px;
        flex-shrink: 0;
        transition: opacity 0.2s;
    }
    
    .alert-close:hover {
        opacity: 1;
    }
</style>
