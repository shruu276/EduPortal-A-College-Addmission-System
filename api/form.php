<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please login first.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$student_id = $_SESSION['student_id'];

// Check if form already submitted
$stmt = $pdo->prepare("SELECT id FROM admissions WHERE student_id = ?");
$stmt->execute([$student_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => true]);
    exit;
}

$personal = $data['personal'] ?? [];
$parent = $data['parent'] ?? [];
$academic = $data['academic'] ?? [];

$stmt = $pdo->prepare("INSERT INTO admissions (student_id, personal_details, parent_details, academic_details) VALUES (?, ?, ?, ?)");
try {
    $stmt->execute([$student_id, json_encode($personal), json_encode($parent), json_encode($academic)]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
