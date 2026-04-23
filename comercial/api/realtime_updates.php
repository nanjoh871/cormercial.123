<?php
/**
 * Real-time vehicle updates for the map
 * Returns the latest vehicle positions
 */

require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Get all vehicles with their latest locations
    $stmt = $pdo->query("
        SELECT 
            v.id,
            v.name,
            v.plate,
            v.driver_name as driver,
            v.tracker_imei as imei,
            v.vehicle_type as type,
            l.latitude as lat,
            l.longitude as lng,
            l.speed,
            l.heading,
            l.timestamp as last_update,
            CASE 
                WHEN l.timestamp IS NULL THEN 'offline'
                WHEN TIMESTAMPDIFF(SECOND, l.timestamp, NOW()) > 30 THEN 'offline'
                WHEN l.speed > 5 THEN 'online'
                ELSE 'idle'
            END as status,
            l.battery_level as battery,
            l.fuel_level as fuel
        FROM vehicles v
        LEFT JOIN (
            SELECT vehicle_id, latitude, longitude, speed, heading, battery_level, fuel_level, timestamp,
                   ROW_NUMBER() OVER (PARTITION BY vehicle_id ORDER BY timestamp DESC) as rn
            FROM locations
        ) l ON v.id = l.vehicle_id AND l.rn = 1
        WHERE v.status = 'active'
        ORDER BY v.name
    ");
    
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the data
    foreach ($vehicles as &$v) {
        $v['id'] = (int)$v['id'];
        $v['lat'] = $v['lat'] ? (float)$v['lat'] : null;
        $v['lng'] = $v['lng'] ? (float)$v['lng'] : null;
        $v['speed'] = (float)$v['speed'];
        $v['battery'] = (int)$v['battery'];
        $v['fuel'] = (int)$v['fuel'];
    }
    
    echo json_encode([
        'success' => true,
        'timestamp' => time(),
        'vehicles' => $vehicles
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
