<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$student_id = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upload_dir = __DIR__ . '/../uploads/';
    
    if (!isset($_FILES['marksheet']) || !isset($_FILES['id_proof'])) {
        echo json_encode(['success' => false, 'message' => 'Please upload required documents.']);
        exit;
    }

    $marksheet = $_FILES['marksheet'];
    $id_proof = $_FILES['id_proof'];
    $caste_certificate = $_FILES['caste_certificate'] ?? null;

    if ($marksheet['error'] !== 0) {
        echo json_encode(['success' => false, 'message' => 'Marksheet upload failed. Error code: ' . $marksheet['error']]);
        exit;
    }

    if ($id_proof['error'] !== 0) {
        echo json_encode(['success' => false, 'message' => 'ID Proof upload failed. Error code: ' . $id_proof['error']]);
        exit;
    }

    $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
    $max_size = 5 * 1024 * 1024;

    if (!in_array($marksheet['type'], $allowed_types) || !in_array($id_proof['type'], $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, PNG & PDF files are allowed.']);
        exit;
    }

    if ($marksheet['size'] > $max_size || $id_proof['size'] > $max_size) {
        echo json_encode(['success' => false, 'message' => 'File size must be less than 5MB.']);
        exit;
    }

    $marksheet_name = time() . "_marksheet_" . basename($marksheet['name']);
    $id_proof_name = time() . "_idproof_" . basename($id_proof['name']);
    $caste_cert_name = null;

    if (!move_uploaded_file($marksheet['tmp_name'], $upload_dir . $marksheet_name)) {
        echo json_encode(['success' => false, 'message' => 'Failed to move marksheet to uploads directory.']);
        exit;
    }
    
    if (!move_uploaded_file($id_proof['tmp_name'], $upload_dir . $id_proof_name)) {
        echo json_encode(['success' => false, 'message' => 'Failed to move ID proof to uploads directory.']);
        exit;
    }

    if ($caste_certificate && $caste_certificate['error'] === 0) {
        $caste_cert_name = time() . "_caste_" . basename($caste_certificate['name']);
        if (!move_uploaded_file($caste_certificate['tmp_name'], $upload_dir . $caste_cert_name)) {
            $caste_cert_name = null; // Ignore error but don't set it
        }
    }

    $stmt = $pdo->prepare("INSERT INTO documents (student_id, marksheet, id_proof, caste_certificate) VALUES (?, ?, ?, ?) 
                           ON CONFLICT(student_id) DO UPDATE SET 
                           marksheet=excluded.marksheet, 
                           id_proof=excluded.id_proof, 
                           caste_certificate=excluded.caste_certificate");
    
    try {
        $stmt->execute([$student_id, $marksheet_name, $id_proof_name, $caste_cert_name]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
