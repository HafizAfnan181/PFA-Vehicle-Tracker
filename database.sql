-- PFA Vehicle Maintenance Tracker
-- Import this file in phpMyAdmin (XAMPP) to create the database & tables.
-- This file does NOT create the login user -- run install.php in the
-- browser once after import, it will create the admin login for you.

CREATE DATABASE IF NOT EXISTS pfa_vehicle_tracker
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE pfa_vehicle_tracker;

-- ---------------------------------------------------------------
-- Users (login)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Vehicles (cars & bikes, distinguished by vehicle_type)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_type ENUM('car','bike') NOT NULL,
  vehicle_number VARCHAR(50) NOT NULL,
  engine_number VARCHAR(100) DEFAULT NULL,
  chassis_number VARCHAR(100) DEFAULT NULL,
  brand VARCHAR(100) DEFAULT NULL,
  model VARCHAR(100) DEFAULT NULL,
  power VARCHAR(50) DEFAULT NULL,          -- e.g. 70cc, 125cc, 1300cc, 1800cc
  transmission ENUM('manual','auto') NOT NULL DEFAULT 'manual',
  year_of_manufacture VARCHAR(10) DEFAULT NULL,
  color VARCHAR(50) DEFAULT NULL,
  assigned_to VARCHAR(150) DEFAULT NULL,   -- optional: officer/office it is assigned to
  team VARCHAR(150) DEFAULT NULL,          -- which team/department this vehicle belongs to
  notes TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_vehicle_number (vehicle_number),
  UNIQUE KEY uniq_engine_number (engine_number),
  UNIQUE KEY uniq_chassis_number (chassis_number)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Maintenance Types (custom, user-defined columns per vehicle)
-- e.g. "Oil Change", "Indicator Change", "Tyre Change" ...
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS maintenance_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT NOT NULL,
  type_name VARCHAR(150) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Maintenance Records (each entry under a maintenance type)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS maintenance_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type_id INT NOT NULL,
  work_date DATE NOT NULL,
  workshop VARCHAR(200) DEFAULT NULL,     -- "Repair krwaya kidar say"
  description TEXT DEFAULT NULL,
  cost DECIMAL(10,2) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (type_id) REFERENCES maintenance_types(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Accidents
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS accidents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT DEFAULT NULL,
  accident_date DATE NOT NULL,
  driver_name VARCHAR(150) DEFAULT NULL,
  venue VARCHAR(200) DEFAULT NULL,
  details TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- UPGRADING AN EXISTING DATABASE (already imported an older version
-- of this file before)? Running the CREATE TABLE above again will
-- NOT add the new uniqueness rules to an existing "vehicles" table.
-- Run these 3 lines once instead (skip any that error out saying
-- the key already exists):
-- ---------------------------------------------------------------
-- ALTER TABLE vehicles ADD UNIQUE KEY uniq_vehicle_number (vehicle_number);
-- ALTER TABLE vehicles ADD UNIQUE KEY uniq_engine_number (engine_number);
-- ALTER TABLE vehicles ADD UNIQUE KEY uniq_chassis_number (chassis_number);
--
-- Also run this one if you are upgrading from a version before the
-- "Team" field was added:
-- ALTER TABLE vehicles ADD COLUMN team VARCHAR(150) DEFAULT NULL AFTER assigned_to;
--
-- After running the ALTER TABLE above, also open migrate_fixed_types.php
-- once in your browser -- it will add the 3 fixed maintenance columns
-- (Lubricants, Maintenance, Accessories) to any vehicle that was added
-- before this update.
