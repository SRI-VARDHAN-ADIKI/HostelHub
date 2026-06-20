<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

include_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->action)) {
    echo json_encode(["success" => false, "message" => "No action specified.", "data" => null]);
    exit;
}

if ($data->action === 'register') {
    if (empty($data->username) || empty($data->password)) {
        echo json_encode(["success" => false, "message" => "Username and password are required.", "data" => null]);
        exit;
    }

    $query = "SELECT id FROM users WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":username", $data->username);
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => false, "message" => "Username already exists.", "data" => null]);
        exit;
    }

    $query = "INSERT INTO users (username, password_hash) VALUES (:username, :password_hash)";
    $stmt = $db->prepare($query);

    $password_hash = password_hash($data->password, PASSWORD_BCRYPT);

    $stmt->bindParam(":username", $data->username);
    $stmt->bindParam(":password_hash", $password_hash);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "User registered successfully.", "data" => ["id" => $db->lastInsertId(), "username" => $data->username]]);
    } else {
        echo json_encode(["success" => false, "message" => "Unable to register user.", "data" => null]);
    }
} elseif ($data->action === 'login') {
    if (empty($data->username) || empty($data->password)) {
        echo json_encode(["success" => false, "message" => "Username and password are required.", "data" => null]);
        exit;
    }

    $query = "SELECT id, username, password_hash FROM users WHERE username = :username LIMIT 0,1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":username", $data->username);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (password_verify($data->password, $row['password_hash'])) {
            echo json_encode([
                "success" => true, 
                "message" => "Login successful.", 
                "data" => [
                    "id" => $row['id'],
                    "username" => $row['username']
                ]
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Invalid password.", "data" => null]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "User not found.", "data" => null]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid action.", "data" => null]);
}
?>
