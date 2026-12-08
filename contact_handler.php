<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// 1. Database Connection Settings
$db_host = '127.0.0.1';
$db_name = 'twybrete_biccyweb';
$db_user = 'twybrete_DCSEPT23OBAIRE';
$db_pass = 'DCS@23Obaire$';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// 2. Parse Incoming JSON or Form Data
$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true);

if (!$data) {
    $data = $_POST;
}

$parent_name = trim($data['name'] ?? $data['parentName'] ?? '');
$phone       = trim($data['phone'] ?? '');
$email       = trim($data['email'] ?? '');
$wing        = trim($data['grade'] ?? $data['wing'] ?? '');
$message     = trim($data['message'] ?? '');
$ip_address  = $_SERVER['REMOTE_ADDR'] ?? '';

// 3. Validation
if (empty($parent_name) || empty($phone) || empty($email) || empty($wing)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email address provided.']);
    exit;
}

// 4. Save to Database
try {
    $stmt = $pdo->prepare("
        INSERT INTO `contact_inquiries` (`parent_name`, `phone`, `email`, `wing`, `message`, `status`, `ip_address`)
        VALUES (?, ?, ?, ?, ?, 'Pending', ?)
    ");
    $stmt->execute([$parent_name, $phone, $email, $wing, $message, $ip_address]);
    $inquiry_id = $pdo->lastInsertId();

    // 5. Send Email Notification to School Admin (biccylandschool8@gmail.com)
    $school_admin_email = 'biccylandschool8@gmail.com';
    $subject = "New Parent Inquiry: $parent_name [$wing]";
    
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Biccyland Portal <info@biccylandinternationalschool.com.ng>\r\n";
    $headers .= "Reply-To: " . filter_var($email, FILTER_SANITIZE_EMAIL) . "\r\n";

    $email_body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;'>
        <div style='background-color: #061a40; padding: 20px; text-align: center; color: #ffffff;'>
            <h2 style='margin: 0; font-size: 20px;'>Biccyland International School</h2>
            <p style='margin: 4px 0 0; color: #fbbf24; font-size: 12px; text-transform: uppercase;'>New Admission / Visit Inquiry #$inquiry_id</p>
        </div>
        <div style='padding: 24px; background-color: #ffffff; color: #334155; font-size: 14px; line-height: 1.6;'>
            <p><strong>Parent's Full Name:</strong> " . htmlspecialchars($parent_name) . "</p>
            <p><strong>Phone Number:</strong> <a href='tel:$phone' style='color: #0d3b8f;'>$phone</a></p>
            <p><strong>Email Address:</strong> <a href='mailto:$email' style='color: #0d3b8f;'>$email</a></p>
            <p><strong>Target Wing / Class:</strong> " . htmlspecialchars($wing) . "</p>
            <p><strong>Message / Notes:</strong></p>
            <div style='background: #f8fafc; border-left: 4px solid #0d3b8f; padding: 12px; font-style: italic; color: #1e293b;'>
                " . nl2br(htmlspecialchars($message ?: 'No additional message provided.')) . "
            </div>
            <p style='margin-top: 24px; font-size: 12px; color: #64748b;'>Received on " . date('F j, Y \a\t g:i A') . " from IP: $ip_address</p>
        </div>
        <div style='background-color: #f1f5f9; padding: 12px; text-align: center; font-size: 11px; color: #64748b;'>
            Powered by Obaire Devworks Solution
        </div>
    </div>";

    @mail($school_admin_email, $subject, $email_body, $headers);

    echo json_encode([
        'success' => true,
        'message' => 'Your inquiry has been submitted and registered successfully.',
        'inquiry_id' => $inquiry_id
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error saving inquiry to database.']);
}