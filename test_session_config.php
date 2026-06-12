<?php
/**
 * Test Session Configuration
 * This script verifies that session settings are properly configured
 */

require_once 'config.php';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Session Configuration Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 800px;
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #4CAF50;
            padding-bottom: 10px;
        }
        .status {
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            color: #856404;
        }
        .info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #4CAF50;
            color: white;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .value {
            font-family: monospace;
            color: #e83e8c;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Session Configuration Test</h1>
        
        <?php if (session_status() === PHP_SESSION_ACTIVE): ?>
            <div class="status success">
                ✓ Session is active and running
            </div>
        <?php else: ?>
            <div class="status warning">
                ⚠ Session is NOT active
            </div>
        <?php endif; ?>
        
        <h2>Current Session Settings</h2>
        <table>
            <thead>
                <tr>
                    <th>Setting</th>
                    <th>Value</th>
                    <th>Expected</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $settings = [
                    'session.cookie_lifetime' => [
                        'current' => ini_get('session.cookie_lifetime'),
                        'expected' => '31536000',
                        'description' => 'Cookie lifetime (1 year in seconds)'
                    ],
                    'session.gc_maxlifetime' => [
                        'current' => ini_get('session.gc_maxlifetime'),
                        'expected' => '31536000',
                        'description' => 'Session data lifetime (1 year in seconds)'
                    ],
                    'session.gc_probability' => [
                        'current' => ini_get('session.gc_probability'),
                        'expected' => '0',
                        'description' => 'Garbage collection probability (disabled)'
                    ],
                    'session.cookie_httponly' => [
                        'current' => ini_get('session.cookie_httponly'),
                        'expected' => '1',
                        'description' => 'HTTP only cookies'
                    ],
                    'session.use_only_cookies' => [
                        'current' => ini_get('session.use_only_cookies'),
                        'expected' => '1',
                        'description' => 'Use only cookies for session ID'
                    ],
                    'session.cookie_secure' => [
                        'current' => ini_get('session.cookie_secure'),
                        'expected' => 'Varies',
                        'description' => 'Secure cookies (depends on HTTPS)'
                    ]
                ];
                
                foreach ($settings as $name => $info) {
                    $match = ($info['current'] == $info['expected']) || $info['expected'] === 'Varies';
                    $statusIcon = $match ? '✓' : '✗';
                    $statusClass = $match ? 'success' : 'warning';
                    
                    echo "<tr>";
                    echo "<td><strong>{$name}</strong><br><small>{$info['description']}</small></td>";
                    echo "<td><span class='value'>{$info['current']}</span></td>";
                    echo "<td><span class='value'>{$info['expected']}</span></td>";
                    echo "<td>{$statusIcon}</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
        
        <h2>Session Information</h2>
        <div class="status info">
            <strong>Session ID:</strong> <span class="value"><?php echo session_id(); ?></span><br>
            <strong>Session Name:</strong> <span class="value"><?php echo session_name(); ?></span><br>
            <strong>Session Save Path:</strong> <span class="value"><?php echo session_save_path(); ?></span>
        </div>
        
        <h2>Test Counter</h2>
        <div class="status info">
            <?php
            if (!isset($_SESSION['test_counter'])) {
                $_SESSION['test_counter'] = 0;
            }
            $_SESSION['test_counter']++;
            ?>
            <p>This page has been visited <strong class="value"><?php echo $_SESSION['test_counter']; ?></strong> time(s) in this session.</p>
            <p><small>Refresh the page to increment the counter. If sessions are working correctly, this number should increase.</small></p>
        </div>
        
        <p style="margin-top: 30px; text-align: center;">
            <a href="?" style="display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px;">Refresh Test</a>
        </p>
    </div>
</body>
</html>
