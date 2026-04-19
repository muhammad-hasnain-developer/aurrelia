<?php
echo "Step 1: Before config<br>";
flush();

require_once 'includes/config.php';
echo "Step 2: Config loaded<br>";
flush();

echo "Step 3: Testing database...<br>";
flush();

try {
    $db->query("SELECT 1 as test");
    $result = $db->single();
    echo "Step 4: Database OK - result: " . ($result['test'] ?? 'none') . "<br>";
    flush();
} catch (Exception $e) {
    echo "Step 4: Database ERROR: " . $e->getMessage() . "<br>";
    flush();
}

echo "Step 5: Done<br>";
