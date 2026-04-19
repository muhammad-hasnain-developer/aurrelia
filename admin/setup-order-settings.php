<?php
/**
 * Setup Order Settings Table
 * Run this script to create the order_settings table
 */
require_once __DIR__ . '/../includes/config.php';

try {
    // Create order_settings table
    $sql = "CREATE TABLE IF NOT EXISTS order_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value VARCHAR(255) NOT NULL,
        setting_label VARCHAR(255) NOT NULL,
        unit VARCHAR(20) DEFAULT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->query($sql);
    $db->execute();
    
    echo "✅ Table 'order_settings' created successfully!<br>";
    
    // Insert default settings
    $defaultSettings = [
        ['tax_rate', '0', 'Tax Rate', '%', 'Tax percentage applied to orders'],
        ['shipping_flat_rate', '25', 'Flat Shipping Rate', '$', 'Default shipping cost'],
        ['free_shipping_threshold', '500', 'Free Shipping Threshold', '$', 'Minimum order amount for free shipping'],
        ['enable_tax', '1', 'Enable Tax', '', 'Toggle tax on/off (1=on, 0=off)'],
        ['enable_shipping', '1', 'Enable Shipping', '', 'Toggle shipping on/off (1=on, 0=off)'],
        ['enable_free_shipping', '1', 'Enable Free Shipping', '', 'Toggle free shipping on/off (1=on, 0=off)']
    ];
    
    foreach ($defaultSettings as $setting) {
        $db->query("INSERT IGNORE INTO order_settings (setting_key, setting_value, setting_label, unit, description) 
                   VALUES (:key, :value, :label, :unit, :desc)");
        $db->bind(':key', $setting[0]);
        $db->bind(':value', $setting[1]);
        $db->bind(':label', $setting[2]);
        $db->bind(':unit', $setting[3]);
        $db->bind(':desc', $setting[4]);
        $db->execute();
    }
    
    echo "✅ Default settings inserted!<br>";
    echo "<a href='order-settings.php'>Go to Order Settings</a>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
