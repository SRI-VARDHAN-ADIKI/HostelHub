<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

include_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();

function timeAgo($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = "SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.status = 'approved' ORDER BY p.created_at DESC LIMIT 50";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $posts = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['time_ago'] = timeAgo($row['created_at']);
        $posts[] = $row;
    }
    
    echo json_encode(["success" => true, "message" => "Posts fetched successfully", "data" => $posts]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? null;
    $caption = $_POST['caption'] ?? '';
    
    if (!$user_id) {
        echo json_encode(["success" => false, "message" => "User ID is required.", "data" => null]);
        exit;
    }
    
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(["success" => false, "message" => "Image upload failed or missing.", "data" => null]);
        exit;
    }

    $image = $_FILES['image'];
    
    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $image['tmp_name']);
    finfo_close($finfo);
    
    $allowed_mimes = ['image/jpeg', 'image/png'];
    if (!in_array($mime, $allowed_mimes)) {
        echo json_encode(["success" => false, "message" => "Invalid file type. Only JPEG and PNG allowed.", "data" => null]);
        exit;
    }
    
    // Enforce 5MB limit
    if ($image['size'] > 5 * 1024 * 1024) {
        echo json_encode(["success" => false, "message" => "File size exceeds 5MB limit.", "data" => null]);
        exit;
    }

    // Secure upload directory
    $upload_dir = __DIR__ . '/../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $ext = $mime === 'image/jpeg' ? '.jpg' : '.png';
    $filename = uniqid('', true) . $ext;
    $destination = $upload_dir . $filename;
    
    if (!move_uploaded_file($image['tmp_name'], $destination)) {
        echo json_encode(["success" => false, "message" => "Failed to save uploaded file.", "data" => null]);
        exit;
    }

    // AI Moderation Engine
    $status = 'approved';
    if (!empty($caption)) {
        $apiKey = $_ENV['GEMINI_API_KEY'] ?? '';
        if ($apiKey && $apiKey !== 'your_gemini_api_key_here') {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;
            
            $prompt = "Analyze this caption for a college hostel feed. Is it highly toxic, bullying, or severely inappropriate? Reply ONLY with the exact string 'SAFE' or 'UNSAFE'. Caption: " . $caption;
            
            $postData = json_encode([
                "contents" => [
                    ["parts" => [["text" => $prompt]]]
                ]
            ]);
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            
            $response = curl_exec($ch);
            curl_close($ch);
            
            if ($response) {
                $resData = json_decode($response, true);
                if (isset($resData['candidates'][0]['content']['parts'][0]['text'])) {
                    $aiText = trim($resData['candidates'][0]['content']['parts'][0]['text']);
                    if (stripos($aiText, 'UNSAFE') !== false) {
                        $status = 'pending_review';
                    }
                }
            }
        }
    }

    // Insert to DB
    $query = "INSERT INTO posts (user_id, image_url, caption, status) VALUES (:user_id, :image_url, :caption, :status)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    // Store relative path for URL access
    $db_image_url = 'uploads/' . $filename;
    $stmt->bindParam(":image_url", $db_image_url);
    $stmt->bindParam(":caption", $caption);
    $stmt->bindParam(":status", $status);
    
    if ($stmt->execute()) {
        $post_id = $db->lastInsertId();
        
        // Fetch it back to return complete data
        $stmt2 = $db->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.id = :id");
        $stmt2->bindParam(":id", $post_id);
        $stmt2->execute();
        $new_post = $stmt2->fetch(PDO::FETCH_ASSOC);
        $new_post['time_ago'] = timeAgo($new_post['created_at']);
        
        $msg = $status === 'pending_review' ? "Post submitted and is pending review." : "Post created successfully.";
        
        echo json_encode(["success" => true, "message" => $msg, "data" => $new_post]);
    } else {
        echo json_encode(["success" => false, "message" => "Database insertion failed.", "data" => null]);
    }
}
?>
