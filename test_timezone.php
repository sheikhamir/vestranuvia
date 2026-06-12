<?php
date_default_timezone_set('America/New_York'); // Simulate web environment

echo "=== TIMEZONE TEST ===\n";
echo "PHP Timezone: " . date_default_timezone_get() . "\n";
echo "Current time (local): " . date('Y-m-d H:i:s') . "\n";
echo "Current time (UTC): " . gmdate('Y-m-d H:i:s') . "\n\n";

echo "=== OLD METHOD (using date() with local timezone) ===\n";
$oldDates = [];
for ($i = 8; $i >= 1; $i--) {
    $oldDates[] = date('Y-m-d', strtotime("-$i days"));
}
echo "Dates: " . implode(', ', $oldDates) . "\n\n";

echo "=== NEW METHOD (using gmdate() with UTC) ===\n";
$newDates = [];
for ($i = 8; $i >= 1; $i--) {
    $newDates[] = gmdate('Y-m-d', strtotime("-$i days"));
}
echo "Dates: " . implode(', ', $newDates) . "\n\n";

echo "=== SQL DATE RANGE ===\n";
$endDate = gmdate('Y-m-d');
$startDate = gmdate('Y-m-d', strtotime('-8 days'));
echo "Start: $startDate\n";
echo "End: $endDate\n";
echo "SQL: WHERE DATE(detected_at) >= '$startDate' AND DATE(detected_at) < '$endDate'\n";
