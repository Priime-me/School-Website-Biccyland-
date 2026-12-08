<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');


$host = '127.0.0.1';
$db = 'twybrete_biccyweb';
$user = 'twybrete_DCSEPT23OBAIRE';
$pass = 'DCS@23Obaire$';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$action = $_GET['action'] ?? '';

// 1. Authenticate Admin (Password checked via bcrypt hash)
if ($action === 'admin_login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    $email = trim($payload['email'] ?? '');
    $password = $payload['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        echo json_encode([
            'success' => true,
            'admin' => ['name' => $admin['name'], 'email' => $admin['email']]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
    }
    exit;
}

// 2. Fetch Questions
if ($action === 'get_questions') {
    $wing = $_GET['grade'] ?? '';
    if ($wing) {
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE wing = ?");
        $stmt->execute([$wing]);
    } else {
        $stmt = $pdo->query("SELECT * FROM questions");
    }
    echo json_encode($stmt->fetchAll());
    exit;
}

// 3. Save Candidate Exam Attempt
if ($action === 'save_candidate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $regNo = 'BIS-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5));
    $pct = ($data['score'] / $data['total']) * 100;
    $status = $pct >= 60 ? 'Recommended for Admission' : 'Review Required';

    $stmt = $pdo->prepare("INSERT INTO candidates (reg_no, student_name, parent_email, parent_phone, grade, score, total, percentage, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $regNo,
        $data['studentName'],
        $data['parentEmail'],
        $data['parentPhone'],
        $data['grade'],
        $data['score'],
        $data['total'],
        $pct,
        $status
    ]);

    echo json_encode(['success' => true, 'reg_no' => $regNo, 'status' => $status, 'percentage' => $pct]);
    exit;
}

// 4. Save Inquiry
if ($action === 'save_inquiry' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = $pdo->prepare("INSERT INTO contact_inquiries (parent_name, phone, email, wing, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $data['parentName'] ?? $data['name'] ?? '',
        $data['phone'] ?? '',
        $data['email'] ?? '',
        $data['grade'] ?? $data['wing'] ?? '',
        $data['message'] ?? '',
        $ip
    ]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['status' => 'online']);