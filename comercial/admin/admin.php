<?php
define('APP_ENTRY', true);
require_once '../includes/config.php';
require_once '../includes/functions.php';
$page_title = "Vehicle Tracking";

requireRole('admin');
?>
<?php
// Get vehicles for the dropdown
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("
        SELECT 
            v.id,
            v.name,
            v.plate,
            v.driver_name as driver,
            v.vehicle_type as type,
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
        WHERE v.status = 'active'
        ORDER BY v.name
    ");
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $vehicles = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> Admin - <?= $page_title ?></title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/admin-style.css?v=<?= time() ?>">
    <style>
        body { margin: 0; padding: 0; }
        .tracking-container { display: flex; height: 100vh; }
        .tracking-sidebar { width: 350px; background: #1e293b; color: white; padding: 20px; overflow-y: auto; }
        .tracking-map { flex: 1; }
        #map { height: 100%; width: 100%; }
        
        .sidebar-header { margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #334155; }
        .sidebar-header h2 { margin: 0; font-size: 1.5rem; }
        
        .vehicle-selector { margin-bottom: 20px; }
        .vehicle-selector label { display: block; margin-bottom: 8px; font-weight: 600; }
        .vehicle-selector select { width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #475569; background: #334155; color: white; }
        
        .control-section { background: #334155; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        .control-section h3 { margin: 0 0 15px 0; font-size: 1rem; color: #94a3b8; }
        
        .input-group { margin-bottom: 12px; }
        .input-group label { display: block; font-size: 0.85rem; margin-bottom: 5px; color: #94a3b8; }
        .input-group input { width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: white; box-sizing: border-box; }
        
        .button-group { display: flex; gap: 10px; margin-top: 15px; }
        .btn-sim { flex: 1; padding: 10px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.2s; }
        .btn-sim-start { background: #10b981; color: white; }
        .btn-sim-start:hover { background: #059669; }
        .btn-sim-start:disabled { background: #475569; cursor: not-allowed; }
        
        .btn-sim-pause { background: #f59e0b; color: white; }
        .btn-sim-pause:hover { background: #d97706; }
        .btn-sim-pause:disabled { background: #475569; cursor: not-allowed; }
        
        .btn-sim-stop { background: #ef4444; color: white; }
        .btn-sim-stop:hover { background: #dc2626; }
        .btn-sim-stop:disabled { background: #475569; cursor: not-allowed; }
        
        .vehicle-info { background: #334155; padding: 15px; border-radius: 8px; margin-top: 20px; }
        .vehicle-info h3 { margin: 0 0 15px 0; font-size: 1rem; color: #94a3b8; }
        .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #475569; }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #94a3b8; }
        .info-value { font-weight: 600; }
        
        .status-indicator { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 8px; }
        .status-online { background: #10b981; }
        .status-idle { background: #f59e0b; }
        .status-offline { background: #ef4444; }
        
        @keyframes pulse {
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1.1); box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        
        .vehicle-marker {
            transition: all 0.3s ease;
        }
        
        .leaflet-popup-content-wrapper {
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="tracking-container">
        <div class="tracking-sidebar">
            <div class="sidebar-header">
                <h2>🚛 Vehicle Tracking</h2>
                <p style="color: #94a3b8; margin-top: 5px;">Real-time vehicle monitoring</p>
            </div>
            
            <div class="vehicle-selector">
                <label>Select Vehicle</label>
                <select id="vehicleSelect" onchange="selectVehicle()">
                    <option value="">-- Select a vehicle --</option>
                    <?php foreach ($vehicles as $v): ?>
                        <option value="<?= $v['id'] ?>" 
                                data-lat="<?= $v['lat'] ?: '-23.5505' ?>" 
                                data-lng="<?= $v['lng'] ?: '-46.6333' ?>"
                                data-speed="<?= $v['speed'] ?: 0 ?>"
                                data-heading="<?= $v['heading'] ?: 0 ?>">
                            <?= htmlspecialchars($v['name']) ?> - <?= htmlspecialchars($v['plate']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="control-section">
                <h3>📍 Current Position</h3>
                <div class="input-group">
                    <label>Latitude</label>
                    <input type="text" id="simLat" value="-23.5505">
                </div>
                <div class="input-group">
                    <label>Longitude</label>
                    <input type="text" id="simLng" value="-46.6333">
                </div>
            </div>
            
            <div class="control-section">
                <h3>⚙️ Movement Settings</h3>
                <div class="input-group">
                    <label>Movement Pattern</label>
                    <select id="movementPattern" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: white;">
                        <option value="straight">Straight Line</option>
                        <option value="random">Random</option>
                        <option value="circular">Circular</option>
                    </select>
                </div>
                <div class="input-group">
                    <label>Speed (km/h): <span id="speedValue">30</span></label>
                    <input type="range" id="simSpeed" min="0" max="120" value="30" oninput="document.getElementById('speedValue').textContent = this.value">
                </div>
                <div class="input-group">
                    <label>Heading (°): <span id="headingValue">0</span></label>
                    <input type="range" id="simHeading" min="0" max="359" value="0" oninput="document.getElementById('headingValue').textContent = this.value + '°'">
                </div>
            </div>
            
            <div class="button-group">
                <button id="startMoveBtn" class="btn-sim btn-sim-start" onclick="startMovement()">
                    <i class="fas fa-play"></i> Start
                </button>
                <button id="pauseMoveBtn" class="btn-sim btn-sim-pause" onclick="pauseMovement()" disabled>
                    <i class="fas fa-pause"></i> Pause
                </button>
                <button id="stopMoveBtn" class="btn-sim btn-sim-stop" onclick="stopMovement()" disabled>
                    <i class="fas fa-stop"></i> Stop
                </button>
            </div>
            
            <div class="vehicle-info" id="vehicleInfo" style="display: none;">
                <h3>📊 Vehicle Information</h3>
                <div class="info-row">
                    <span class="info-label">Status</span>
                    <span class="info-value" id="infoStatus"><span class="status-indicator status-offline"></span>Offline</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Speed</span>
                    <span class="info-value" id="infoSpeed">0 km/h</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Last Update</span>
                    <span class="info-value" id="infoLastUpdate">-</span>
                </div>
            </div>
        </div>
        
        <div class="tracking-map">
            <div id="map"></div>
        </div>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // ==================== MAP INITIALIZATION ====================
        let map;
        let vehicleMarkers = {};
        let selectedVehicleId = null;
        
        // Initialize map
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            loadVehicles();
            startMapUpdates();
        });
        
        function initMap() {
            map = L.map('map').setView([-23.5505, -46.6333], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);
        }
        
        function loadVehicles() {
            fetch('api/realtime_updates.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.vehicles) {
                        updateVehicleMarkers(data.vehicles);
                    }
                })
                .catch(error => console.error('Error loading vehicles:', error));
        }
        
        function updateVehicleMarkers(vehicles) {
            vehicles.forEach(vehicle => {
                if (!vehicle.lat || !vehicle.lng) return;
                
                const latlng = [vehicle.lat, vehicle.lng];
                
                if (vehicleMarkers[vehicle.id]) {
                    vehicleMarkers[vehicle.id].setLatLng(latlng);
                    vehicleMarkers[vehicle.id].setPopupContent(buildPopupContent(vehicle));
                    updateMarkerIcon(vehicle.id, vehicle.status);
                } else {
                    const marker = L.marker(latlng, {
                        icon: createMapIcon(vehicle.status)
                    }).bindPopup(buildPopupContent(vehicle));
                    
                    marker.on('click', function() {
                        selectVehicleById(vehicle.id);
                    });
                    
                    marker.addTo(map);
                    vehicleMarkers[vehicle.id] = marker;
                }
            });
        }
        
        function createMapIcon(status) {
            const colors = {
                online: '#10b981',
                idle: '#f59e0b',
                offline: '#ef4444'
            };
            const color = colors[status] || colors.offline;
            
            return L.divIcon({
                html: `
                    <div style="
                        width: 40px;
                        height: 40px;
                        background: ${color};
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        color: white;
                        font-size: 20px;
                        border: 2px solid white;
                        box-shadow: 0 4px 15px ${color}80;
                        animation: ${status === 'online' ? 'pulse 2s infinite' : 'none'};
                    ">
                        <i class="fas fa-truck"></i>
                    </div>
                `,
                className: 'vehicle-marker',
                iconSize: [40, 40],
                iconAnchor: [20, 40]
            });
        }
        
        function updateMarkerIcon(vehicleId, status) {
            const marker = vehicleMarkers[vehicleId];
            if (!marker) return;
            
            marker.setIcon(createMapIcon(status));
        }
        
        function buildPopupContent(vehicle) {
            const statusColor = vehicle.status === 'online' ? '#10b981' : 
                               vehicle.status === 'idle' ? '#f59e0b' : '#ef4444';
            
            const lastUpdate = vehicle.last_update ? 
                new Date(vehicle.last_update).toLocaleTimeString() : 'N/A';
            
            return `
                <div style="min-width:200px;">
                    <h6 style="margin:0 0 10px 0;">${escapeHtml(vehicle.name)}</h6>
                    <p style="margin:5px 0;">
                        <strong>Status:</strong> <span style="color:${statusColor}">${vehicle.status}</span><br>
                        <strong>Speed:</strong> ${Math.round(vehicle.speed || 0)} km/h<br>
                        <strong>Last Update:</strong> ${lastUpdate}
                    </p>
                    <button onclick="selectVehicleById(${vehicle.id})" class="btn btn-sm btn-primary" style="padding:5px 10px;font-size:12px;">Select</button>
                </div>
            `;
        }
        
        function selectVehicleById(id) {
            const select = document.getElementById('vehicleSelect');
            select.value = id;
            selectVehicle();
        }
        
        function selectVehicle() {
            const select = document.getElementById('vehicleSelect');
            const option = select.options[select.selectedIndex];
            
            if (option.value) {
                selectedVehicleId = parseInt(option.value);
                document.getElementById('simLat').value = option.dataset.lat || '-23.5505';
                document.getElementById('simLng').value = option.dataset.lng || '-46.6333';
                document.getElementById('simSpeed').value = option.dataset.speed || 30;
                document.getElementById('simHeading').value = option.dataset.heading || 0;
                document.getElementById('speedValue').textContent = option.dataset.speed || 30;
                document.getElementById('headingValue').textContent = (option.dataset.heading || 0) + '°';
                document.getElementById('vehicleInfo').style.display = 'block';
                
                // Center map on vehicle
                const lat = parseFloat(option.dataset.lat) || -23.5505;
                const lng = parseFloat(option.dataset.lng) || -46.6333;
                map.setView([lat, lng], 16);
            } else {
                selectedVehicleId = null;
                document.getElementById('vehicleInfo').style.display = 'none';
            }
        }
        
        // ==================== REAL-TIME MAP UPDATES ====================
        let mapUpdateInterval = null;
        
        function startMapUpdates() {
            if (mapUpdateInterval) clearInterval(mapUpdateInterval);
            mapUpdateInterval = setInterval(loadVehicles, 2000);
            console.log('Map real-time updates started');
        }
        
        // ==================== MOVEMENT CONTROL - FIXED VERSION ====================
        let movementInterval = null;
        let movementActive = false;
        
        function startMovement() {
            if (!selectedVehicleId) {
                alert('Please select a vehicle');
                return;
            }
        
            const pattern = document.getElementById('movementPattern').value || 'straight';
            const speed = parseInt(document.getElementById('simSpeed').value) || 30;
            const heading = parseInt(document.getElementById('simHeading').value) || 0;
            
            // Clear any existing interval
            if (movementInterval) {
                clearInterval(movementInterval);
            }
            
            movementActive = true;
            
            // Disable/Enable buttons
            document.getElementById('startMoveBtn').disabled = true;
            document.getElementById('pauseMoveBtn').disabled = false;
            document.getElementById('stopMoveBtn').disabled = false;
            
            console.log(`Movement started - vehicle will move every 2 seconds`);
            
            // Start movement interval
            movementInterval = setInterval(() => {
                if (!movementActive || !selectedVehicleId) return;
                
                // Get current values
                let lat = parseFloat(document.getElementById('simLat').value);
                let lng = parseFloat(document.getElementById('simLng').value);
                let currentHeading = parseInt(document.getElementById('simHeading').value);
                let currentSpeed = parseInt(document.getElementById('simSpeed').value);
                
                // Calculate movement (1 degree of latitude = 111 km)
                // Speed in km/h, update every 2 seconds
                const speedFactor = (currentSpeed / 3600) * 2 / 111; // degrees per 2 seconds
                
                // Move based on heading
                const newLat = lat + (Math.cos(currentHeading * Math.PI / 180) * speedFactor);
                const newLng = lng + (Math.sin(currentHeading * Math.PI / 180) * speedFactor / Math.cos(lat * Math.PI / 180));
                
                // Slight heading change for realism
                let newHeading = currentHeading;
                if (pattern === 'random') {
                    newHeading = (currentHeading + (Math.random() - 0.5) * 10) % 360;
                    if (newHeading < 0) newHeading += 360;
                } else if (pattern === 'circular') {
                    newHeading = (currentHeading + 5) % 360;
                }
                
                // Update input fields
                document.getElementById('simLat').value = newLat.toFixed(6);
                document.getElementById('simLng').value = newLng.toFixed(6);
                document.getElementById('simHeading').value = Math.round(newHeading);
                document.getElementById('headingValue').textContent = Math.round(newHeading) + '°';
                
                // Update vehicle info display
                document.getElementById('infoSpeed').textContent = currentSpeed + ' km/h';
                document.getElementById('infoLastUpdate').textContent = new Date().toLocaleTimeString();
                
                // Send update to server
                fetch('api/vehicle_manager.php?action=update_position', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        vehicle_id: selectedVehicleId,
                        lat: newLat,
                        lng: newLng,
                        speed: currentSpeed,
                        heading: newHeading
                    })
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        console.log('Position updated:', newLat.toFixed(6), newLng.toFixed(6));
                        
                        // Update marker on map
                        if (vehicleMarkers[selectedVehicleId]) {
                            vehicleMarkers[selectedVehicleId].setLatLng([newLat, newLng]);
                            vehicleMarkers[selectedVehicleId].setPopupContent(buildPopupContent({
                                id: selectedVehicleId,
                                name: document.getElementById('vehicleSelect').options[document.getElementById('vehicleSelect').selectedIndex].text.split(' - ')[0],
                                status: 'online',
                                speed: currentSpeed,
                                last_update: new Date().toISOString()
                            }));
                        }
                    }
                })
                .catch(error => {
                    console.error('Movement update error:', error);
                });
                
            }, 2000); // Update every 2 seconds
        }
        
        function pauseMovement() {
            movementActive = !movementActive;
            
            const pauseBtn = document.getElementById('pauseMoveBtn');
            if (movementActive) {
                pauseBtn.innerHTML = '<i class="fas fa-play"></i> Resume';
                console.log('Movement resumed');
            } else {
                pauseBtn.innerHTML = '<i class="fas fa-pause"></i> Pause';
                console.log('Movement paused');
            }
        }
        
        function stopMovement() {
            movementActive = false;
            if (movementInterval) {
                clearInterval(movementInterval);
                movementInterval = null;
            }
            
            document.getElementById('startMoveBtn').disabled = false;
            document.getElementById('pauseMoveBtn').disabled = true;
            document.getElementById('stopMoveBtn').disabled = true;
            
            // Reset pause button
            const pauseBtn = document.getElementById('pauseMoveBtn');
            pauseBtn.innerHTML = '<i class="fas fa-pause"></i> Pause';
            
            console.log('Movement stopped');
        }
        
        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/&/g, '&amp;').replace(/</g, '<').replace(/>/g, '>');
        }
        
        // Clean up on page unload
        window.addEventListener('beforeunload', function() {
            if (mapUpdateInterval) clearInterval(mapUpdateInterval);
            if (movementInterval) clearInterval(movementInterval);
        });
    </script>
</body>
</html>
