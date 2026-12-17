CREATE TABLE IF NOT EXISTS medication_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    medication_timing VARCHAR(20) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_medication_timing (user_id, medication_timing),
    INDEX idx_medication_images_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
