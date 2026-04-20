<?php
require_once '../config/db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if ($action === 'create_demo') {
    $email = 'demo@student.com';
    $password = 'demo123';
    
    $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        $student_id = "EDU-" . date("Y") . "-" . rand(1000, 9999);
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO students (student_id, name, email, phone, dob, password) VALUES (?, 'Demo User', ?, '0000000000', '2000-01-01', ?)");
        $stmt->execute([$student_id, $email, $hashed]);
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'register') {
    $name = $data['name'] ?? '';
    $email = $data['email'] ?? '';
    $phone = $data['phone'] ?? '';
    $dob = $data['dob'] ?? '';
    $password = $data['password'] ?? '';
    
    if(empty($name) || empty($email) || empty($phone) || empty($dob) || empty($password)){
        echo json_encode(['success' => false, 'message' => 'Please fill all fields']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        exit;
    }
    
    $student_id = "EDU-" . date("Y") . "-" . rand(1000, 9999);
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO students (student_id, name, email, phone, dob, password) VALUES (?, ?, ?, ?, ?, ?)");
    
    try {
        $stmt->execute([$student_id, $name, $email, $phone, $dob, $hashed]);
        $_SESSION['student_id'] = $pdo->lastInsertId();
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Registration error: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'login') {
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    
    if(empty($email) || empty($password)){
        echo json_encode(['success' => false, 'message' => 'Please fill all fields']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM students WHERE email = ?");
    $stmt->execute([$email]);
    $student = $stmt->fetch();
    
    if ($student && password_verify($password, $student['password'])) {
        $_SESSION['student_id'] = $student['id'];
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
