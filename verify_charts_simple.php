<?php
require_once 'config.php';

echo "=== BOTH CHARTS DATE RANGE VERIFICATION ===\n";
echo "UTC time: " . gmdate('Y-m-d H:i:s') . "\n\n";

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Calculate UTC date range (matching the models)
    $endDate = gmdate('Y-m-d');
    $startDate = gmdate('Y-m-d', strtotime('-8 days'));
    
    echo "--- Date Range (UTC) ---\n";
    echo "Start: $startDate\n";
    echo "End: $endDate (exclusive)\n\n";
    
    // Generate expected dates
    echo "--- Expected Dates ---\n";
    $expectedDates = [];
    for ($i = 8; $i >= 1; $i--) {
        $expectedDates[] = gmdate('Y-m-d', strtotime("-$i days"));
    }
    echo implode(', ', $expectedDates) . "\n\n";
    
    // Test Volume Spikes query
    echo "--- Volume Spikes Query ---\n";
    $sql = "SELECT DATE(detected_at) as date, COUNT(*) as count 
            FROM volume_spikes 
            WHERE DATE(detected_at) >= :start_date 
            AND DATE(detected_at) < :end_date
            GROUP BY DATE(detected_at) 
            ORDER BY date ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':start_date', $startDate);
    $stmt->bindValue(':end_date', $endDate);
    $stmt->execute();
    $spikeResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($spikeResults as $row) {
        echo "{$row['date']}: {$row['count']} spikes\n";
    }
    
    // Test Trading Signals query
    echo "\n--- Trading Signals Query ---\n";
    $sql = "SELECT DATE(detected_at) as date, COUNT(*) as count 
            FROM volume_anomaly_signals 
            WHERE DATE(detected_at) >= :start_date 
            AND DATE(detected_at) < :end_date
            GROUP BY DATE(detected_at) 
            ORDER BY date ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':start_date', $startDate);
    $stmt->bindValue(':end_date', $endDate);
    $stmt->execute();
    $signalResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($signalResults as $row) {
        echo "{$row['date']}: {$row['count']} signals\n";
    }
    
    echo "\n✓ Both queries using the same UTC date range!\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
