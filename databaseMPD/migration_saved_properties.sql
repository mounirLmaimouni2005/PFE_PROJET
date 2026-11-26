-- Rentora Database Migration: Saved Properties
-- Allows authenticated users to bookmark / save properties
-- Safe creation with IF NOT EXISTS and CASCADE deletion rules

CREATE TABLE IF NOT EXISTS saved_properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_saved_properties_user
        FOREIGN KEY (user_id)
        REFERENCES users(id_user)
        ON DELETE CASCADE,

    CONSTRAINT fk_saved_properties_property
        FOREIGN KEY (property_id)
        REFERENCES properties(id_property)
        ON DELETE CASCADE,

    CONSTRAINT uq_saved_properties_user_property
        UNIQUE (user_id, property_id),

    INDEX idx_saved_properties_property (property_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
