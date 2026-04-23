# TODO - Fix Vehicle Loading in Admin

## Problem Analysis
The admin panel has a vehicle tracking feature (admin/admin.php) that tries to load vehicles from a `vehicles` table, but this table (and the related `locations` table) doesn't exist in the database schema (sql/database.sql).

## Plan

### 1. Add Missing Database Tables
- [ ] Add `vehicles` table to sql/database.sql
- [ ] Add `locations` table to sql/database.sql

### 2. Update Files to Use Correct Columns
- [ ] Fix api/vehicle_manager.php - use correct column names
- [ ] Fix api/realtime_updates.php - use correct column names
- [ ] Fix admin/admin.php - use correct column names

## Database Schema Required

### vehicles table
```
sql
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    plate VARCHAR(20) UNIQUE NOT NULL,
    driver_name VARCHAR(100),
    vehicle_type VARCHAR(50) DEFAULT 'car',
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
    tracker_imei VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### locations table
```
sql
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    speed DECIMAL(6, 2) DEFAULT 0,
    heading INT DEFAULT 0,
    battery_level DECIMAL(5, 2),
    fuel_level DECIMAL(5, 2),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
);
