<?php
require_once 'config.php';

echo "=== CURRENT DATE INFO ===\n";
echo "Timezone: " . date_default_timezone_get() . "\n";
echo "Current date/time: " . date('Y-m-d H:i:s') . "\n";
echo "CURDATE() equivalent: " . date('Y-m-d') . "\n\n";

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== VOLUME SPIKES QUERY (8 DAYS) ===\n";
    $sql = "SELECT DATE(detected_at) as date, COUNT(*) as count 
            FROM volume_spikes 
            WHERE DATE(detected_at) >= DATE_SUB(CURDATE(), INTERVAL 8 DAY) 
            AND DATE(detected_at) < CURDATE()
            GROUP BY DATE(detected_at) 
            ORDER BY date ASC";
    
    echo "SQL: $sql\n\n";
    
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Database Results:\n";
    print_r($results);
    
    echo "\n=== DATE RANGE GENERATION (8 DAYS) ===\n";
    $dateRange = [];
    for ($i = 8; $i >= 1; $i--) {
        $dateRange[] = date('Y-m-d', strtotime("-{$i} days"));
    }
    echo "Generated dates:\n";
    print_r($dateRange);
    
    echo "\n=== FINAL DATA STRUCTURE ===\n";
    $data = [];
    foreach ($dateRange as $date) {
        $data[$date] = 0;
    }
    
    foreach ($results as $row) {
        if (isset($data[$row['date']])) {
            $data[$row['date']] = (int)$row['count'];
        }
    }
    
    echo "Final data array:\n";
    print_r($data);
    
    echo "\n=== JSON OUTPUT ===\n";
    echo json_encode($data);
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
