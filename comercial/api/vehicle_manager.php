<?php
/**
 * Vehicle Manager API
 * Handles vehicle position updates and management
 */

require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_position':
            handleUpdatePosition($pdo);
            break;
            
        case 'get_vehicles':
            getVehicles($pdo);
            break;
            
        case 'get_vehicle':
            getVehicle($pdo);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

function handleUpdatePosition($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $vehicle_id = $data['vehicle_id'] ?? null;
    $lat = $data['lat'] ?? null;
    $lng = $data['lng'] ?? null;
    $speed = $data['speed'] ?? 0;
    $heading = $data['heading'] ?? 0;
    
    if (!$vehicle_id || !$lat || !$lng) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required parameters']);
        return;
    }
    
    // Insert new location record
    $stmt = $pdo->prepare("
        INSERT INTO locations (vehicle_id, latitude, longitude, speed, heading, timestamp)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([$vehicle_id, $lat, $lng, $speed, $heading]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Position updated successfully'
    ]);
}

function getVehicles($pdo) {
    $stmt = $pdo->query("
        SELECT 
            v.id,
            v.name,
            v.plate,
            v.driver_name as driver,
            v.vehicle_type as type,
            v.status,
            l.latitude as lat,
            l.longitude as lng,
            l.speed,
            l.heading,
            l.timestamp as last_update
        FROM vehicles v
        LEFT JOIN (
            SELECT vehicle_id, latitude, longitude, speed, heading, timestamp,
                   ROW_NUMBER() OVER (PARTITION BY vehicle_id ORDER BY timestamp DESC) as rn
            FROM locations
        ) l ON v.id = l.vehicle_id AND l.rn = 1
        ORDER BY v.name
    ");
    
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'vehicles' => $vehicles
    ]);
}

function getVehicle($pdo) {
    $vehicle_id = $_GET['vehicle_id'] ?? null;
    
    if (!$vehicle_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing vehicle_id']);
        return;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            v.id,
            v.name,
            v.plate,
            v.driver_name as driver,
            v.vehicle_type as type,
            v.status,
            l.latitude as lat,
            l.longitude as lng,
            l.speed,
            l.heading,
            l.timestamp as last_update,
            l.battery_level as battery,
            l.fuel_level as fuel
        FROM vehicles v
        LEFT JOIN (
            SELECT vehicle_id, latitude, longitude, speed, heading, battery_level, fuel_level, timestamp,
                   ROW_NUMBER() OVER (PARTITION BY vehicle_id ORDER BY timestamp DESC) as rn
            FROM locations
        ) l ON v.id = l.vehicle_id AND l.rn = 1
        WHERE v.id = ?
    ");
    
    $stmt->execute([$vehicle_id]);
    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$vehicle) {
        http_response_code(404);
        echo json_encode(['error' => 'Vehicle not found']);
        return;
    }
    
    echo json_encode([
        'success' => true,
        'vehicle' => $vehicle
    ]);
}
?>
