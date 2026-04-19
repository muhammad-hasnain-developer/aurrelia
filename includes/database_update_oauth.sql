-- Add OAuth columns to users table for Google and Facebook login

ALTER TABLE users 
ADD COLUMN google_id VARCHAR(255) NULL AFTER email_verified,
ADD COLUMN facebook_id VARCHAR(255) NULL AFTER google_id,
ADD INDEX idx_google_id (google_id),
ADD INDEX idx_facebook_id (facebook_id);

-- Make password nullable for OAuth users
ALTER TABLE users 
MODIFY password VARCHAR(255) NULL;

-- Create social auth tokens table for storing access tokens
CREATE TABLE IF NOT EXISTS user_social_auth (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    provider ENUM('google', 'facebook') NOT NULL,
    provider_id VARCHAR(255) NOT NULL,
    access_token TEXT NULL,
    refresh_token TEXT NULL,
    token_expires DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_provider (provider, provider_id)
);
