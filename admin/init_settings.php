<?php
require_once __DIR__ . '/../config/db.php';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT
    )");

    $defaults = [
        'company_name' => 'MOU Portal',
        'company_logo' => '',
        'timezone' => 'UTC',
        'enable_registration' => '0',
        'password_min_length' => '8',
        'password_require_special' => '0',
        'max_mou_size' => '10',
        'allowed_mou_types' => 'pdf'
    ];

    foreach ($defaults as $key => $value) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute([$key, $value]);
    }

    echo "Settings table initialized successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
