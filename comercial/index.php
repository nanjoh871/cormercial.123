<?php
$page_title = 'Welcome';
require_once 'includes/config.php';
require_once 'includes/functions.php';
require 'includes/header.php';

// Get featured products
$featured = $conn->query("
    SELECT p.*, u.business_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    WHERE p.status = 'active' 
    ORDER BY p.created_at DESC 
    LIMIT 8
");
?>

<div style="text-align: center; padding: 3rem 1rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px; margin-bottom: 2rem;">
    <h1 style="font-size: 2.5rem; margin-bottom: 1rem;">Welcome to <?php echo SITE_NAME; ?></h1>
    <p style="font-size: 1.2rem; margin-bottom: 2rem;">Your Premier Multi-Vendor Marketplace</p>
    
    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
        <a href="shop.php" class="btn btn-primary" style="background: white; color: #764ba2;">Start Shopping</a>
        <a href="register.php?type=seller" class="btn btn-success" style="background: #2ecc71;">Sell With Us</a>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; margin-bottom: 3rem;">
    <div style="text-align: center; padding: 2rem; background: white; border-radius: 8px;">
        <h3>🛍️ For Shoppers</h3>
        <p>Browse thousands of products from trusted sellers</p>
    </div>
    <div style="text-align: center; padding: 2rem; background: white; border-radius: 8px;">
        <h3>🚀 For Sellers</h3>
        <p>Start your online business today - no monthly fees</p>
    </div>
    <div style="text-align: center; padding: 2rem; background: white; border-radius: 8px;">
        <h3>🔒 Secure Payments</h3>
        <p>Safe and secure transactions guaranteed</p>
    </div>
</div>

<h2 style="margin-bottom: 1rem;">Featured Products</h2>

<div class="row">
    <?php if ($featured->num_rows > 0): ?>
        <?php while ($product = $featured->fetch_assoc()): ?>
            <div class="card">
                <img src="<?php echo UPLOAD_URL . $product['image']; ?>" alt="<?php echo $product['name']; ?>" class="card-image">
                <div class="card-body">
                    <h3 class="card-title"><?php echo $product['name']; ?></h3>
                    <p style="color: #666; margin-bottom: 0.5rem;">Seller: <?php echo $product['business_name']; ?></p>
                    <p class="card-price">$<?php echo number_format($product['price'], 2); ?></p>
                    <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-primary" style="width: 100%; text-align: center;">View Details</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="grid-column: 1/-1; text-align: center;">No products available yet.</p>
    <?php endif; ?>
</div>

<section style="margin-top: 3rem; padding: 3rem; background: white; border-radius: 8px; text-align: center;">
    <h2 style="margin-bottom: 1rem;">Become a Seller Today</h2>
    <p style="margin-bottom: 2rem; max-width: 600px; margin-left: auto; margin-right: auto;">
        Join our growing community of sellers and reach thousands of customers. 
        No setup fees, no monthly charges - just a simple commission on sales.
    </p>
    <a href="register.php?type=seller" class="btn btn-success" style="padding: 1rem 2rem; font-size: 1.2rem;">Start Selling Now</a>
</section>

<!-- Vehicle Tracking Map Section -->
<section style="margin-top: 3rem;">
    <h2 style="margin-bottom: 1rem;">🚛 Live Vehicle Tracking</h2>
    <div id="tracking-map" style="height: 400px; border-radius: 8px; overflow: hidden; border: 2px solid #e5e7eb;"></div>
</section>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// ==================== REAL-TIME MAP UPDATES ====================
let mapUpdateInterval = null;
let vehicleMarkers = {};
let trackingMap = null;

function initTrackingMap() {
    trackingMap = L.map('tracking-map').setView([-23.5505, -46.6333], 10);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(trackingMap);
}

function startMapUpdates() {
    if (trackingMap === null) {
        initTrackingMap();
    }
    
    if (mapUpdateInterval) clearInterval(mapUpdateInterval);
    mapUpdateInterval = setInterval(updateMapVehicles, 2000);
    console.log('Map real-time updates started');
}

function updateMapVehicles() {
    fetch('api/realtime_updates.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.vehicles) {
                updateVehicleMarkers(data.vehicles);
            }
        })
        .catch(error => {
            console.error('Map update error:', error);
        });
}

function updateVehicleMarkers(vehicles) {
    if (!trackingMap) return;
    
    vehicles.forEach(vehicle => {
        if (!vehicle.lat || !vehicle.lng) return;
        
        const latlng = [vehicle.lat, vehicle.lng];
        
        if (vehicleMarkers[vehicle.id]) {
            // Update existing marker
            vehicleMarkers[vehicle.id].setLatLng(latlng);
            
            // Update popup content
            vehicleMarkers[vehicle.id].setPopupContent(buildPopupContent(vehicle));
            
            // Update icon based on status
            updateMarkerIcon(vehicle.id, vehicle.status);
        } else {
            // Create new marker
            const marker = L.marker(latlng, {
                icon: createMapIcon(vehicle.status, vehicle.type)
            }).bindPopup(buildPopupContent(vehicle));
            
            marker.addTo(trackingMap);
            vehicleMarkers[vehicle.id] = marker;
        }
    });
    
    // Remove markers for vehicles that no longer exist
    Object.keys(vehicleMarkers).forEach(id => {
        if (!vehicles.find(v => v.id == id)) {
            trackingMap.removeLayer(vehicleMarkers[id]);
            delete vehicleMarkers[id];
        }
    });
}

function createMapIcon(status, type = 'truck') {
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
    
    const colors = {
        online: '#10b981',
        idle: '#f59e0b',
        offline: '#ef4444'
    };
    const color = colors[status] || colors.offline;
    
    const newIcon = L.divIcon({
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
    
    marker.setIcon(newIcon);
}

function buildPopupContent(vehicle) {
    const statusColor = vehicle.status === 'online' ? '#10b981' : 
                       vehicle.status === 'idle' ? '#f59e0b' : '#ef4444';
    
    const lastUpdate = vehicle.last_update ? 
        new Date(vehicle.last_update).toLocaleTimeString() : 'N/A';
    
    return `
        <div style="min-width:250px;">
            <h6>${escapeHtml(vehicle.name)}</h6>
            <p>Status: <span style="color:${statusColor}">${vehicle.status}</span><br>
            Speed: ${Math.round(vehicle.speed || 0)} km/h<br>
            Last: ${lastUpdate}</p>
            <button onclick="centerOnVehicle(${vehicle.id})" class="btn btn-sm btn-primary">Center</button>
        </div>
    `;
}

function centerOnVehicle(id) {
    const marker = vehicleMarkers[id];
    if (marker) {
        trackingMap.setView(marker.getLatLng(), 16);
        marker.openPopup();
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '<').replace(/>/g, '>');
}

// Start real-time updates when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Check if tracking map element exists
    if (document.getElementById('tracking-map')) {
        startMapUpdates();
    }
});

// Add CSS animation
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0% { transform: scale(1); box-shadow: 0 4px 15px rgba(16, 185, 129, 0.5); }
        50% { transform: scale(1.1); box-shadow: 0 4px 25px rgba(16, 185, 129, 0.8); }
        100% { transform: scale(1); box-shadow: 0 4px 15px rgba(16, 185, 129, 0.5); }
    }
    .vehicle-marker {
        transition: all 0.3s ease;
    }
    .vehicle-marker:hover {
        transform: scale(1.2);
        z-index: 1000;
    }
`;
document.head.appendChild(style);

// Clean up on page unload
window.addEventListener('beforeunload', function() {
    if (mapUpdateInterval) {
        clearInterval(mapUpdateInterval);
    }
});
</script>

<?php require 'includes/footer.php'; ?>
