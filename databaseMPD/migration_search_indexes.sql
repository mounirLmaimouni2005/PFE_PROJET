-- Rentora Database Optimization Migration
-- Adds indexes on searchable columns in properties table to optimize search performance
-- Run safely with IF NOT EXISTS checks or standard index creation

ALTER TABLE properties ADD INDEX idx_properties_search_composite (status, type, rent_type, price);
ALTER TABLE properties ADD INDEX idx_properties_status (status);
