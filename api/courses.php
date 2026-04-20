<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$student_id = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Check if already selected
    $stmt = $pdo->prepare("SELECT course_id FROM admissions WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $admission = $stmt->fetch();

    if ($admission && $admission['course_id']) {
        echo json_encode(['success' => true, 'already_selected' => true]);
        exit;
    }

    $stmt = $pdo->query("SELECT * FROM courses");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'courses' => $courses]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $course_id = $data['course_id'] ?? null;
    
    if (!$course_id) {
        echo json_encode(['success' => false, 'message' => 'Please select a course.']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT available_seats FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        $course = $stmt->fetch();

        if ($course && $course['available_seats'] > 0) {
            $update_stmt = $pdo->prepare("UPDATE admissions SET course_id = ?, status = 'Pending' WHERE student_id = ?");
            $update_stmt->execute([$course_id, $student_id]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        } else {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Sorry, no seats available for this course.']);
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
