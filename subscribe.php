<?php
// subscribe.php
// Database configuration
$db_host = getenv('KALUT_SUBSCRIBE_DB_HOST') ?: 'localhost';
$db_name = getenv('KALUT_SUBSCRIBE_DB_NAME');
$db_user = getenv('KALUT_SUBSCRIBE_DB_USER');
$db_pass = getenv('KALUT_SUBSCRIBE_DB_PASSWORD');

// Set JSON content type header
header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'code' => 'method_not_allowed', 'message' => 'Only POST requests allowed']);
    exit;
}

// Get and sanitize email
$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'code' => 'invalid', 'message' => "Invalid email address: $email"]);
    exit;
}

try {
    // Assume $db_name is now the correct, pre-existing database
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create table if not exists (user must have CREATE TABLE privilege on that database)
    $createTableSQL = "
        CREATE TABLE IF NOT EXISTS `subscribers` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `email` varchar(255) NOT NULL,
            `subscribed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($createTableSQL);
    // Try to insert email (unique constraint prevents duplicates)
    $stmt = $pdo->prepare("INSERT INTO `subscribers` (`email`) VALUES (:email)");
    $stmt->execute([':email' => $email]);

    // Success
    echo json_encode(['success' => true, 'code' => 'inserted', 'message' => 'Email successfully subscribed']);

} catch (PDOException $e) {
    // Check for duplicate entry error code (1062)
    if (($e->errorInfo[1] ?? null) == 1062) {
        echo json_encode(['success' => false, 'code' => 'duplicate', 'message' => 'Email already subscribed']);
    } else {
        // Other database errors
        error_log('Database error in subscribe.php: ' . $e->getMessage());
        echo json_encode(['success' => false, 'code' => 'server_error', 'message' => 'Internal server error']);
    }
}
?>
