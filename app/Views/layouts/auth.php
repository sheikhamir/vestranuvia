<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Welcome') - {{ APP_NAME }}</title>
    
    {{-- CSS Variables (must be first) --}}
    <link rel="stylesheet" href="/css/palette.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            /* background: linear-gradient(135deg, #1C2637 0%, #141B28 100%); */
            background: var(--logo-bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .auth-wrapper {
            width: 100%;
            max-width: 400px;
        }
        
        .logo-container {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo-container img {
            max-width: 380px;
            height: auto;
            margin-bottom: 10px;
        }
        
        .auth-container {
            background: #232D3F;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            width: 100%;
            padding: 40px;
            border: 1px solid rgba(74, 159, 255, 0.2);
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo h1 {
            color: #FFFFFF;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .logo p {
            color: #9CA3AF;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            color: #E5E7EB;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="password"],
        input[type="email"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #3A4557;
            border-radius: 6px;
            font-size: 15px;
            transition: border-color 0.3s;
            background: #1C2637;
            color: #FFFFFF;
        }
        
        input[type="text"]:focus,
        input[type="password"]:focus,
        input[type="email"]:focus {
            outline: none;
            border-color: #4A9FFF;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #4A9FFF 0%, #3A8FEF 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .alert {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }
    </style>
    
    @yield('styles')
</head>
<body>
    <div class="auth-wrapper">
        <div class="logo-container">
            <img src="/public/img/vn-full-logo.png" alt="VestraNuvia Logo">
        </div>
        
        <div class="auth-container">
            <div class="logo">
                <p>@yield('subtitle', 'Welcome back')</p>
            </div>
            
            @yield('content')
        </div>
    </div>
    
    @yield('scripts')
</body>
</html>
