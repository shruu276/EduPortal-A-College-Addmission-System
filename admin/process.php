<?php
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admission_id = (int)$_POST['admission_id'];
    $action = $_POST['action'];

    if ($action === 'approve') {
        $stmt_check = $pdo->prepare("SELECT course_id FROM admissions WHERE id = ? AND status = 'Pending'");
        $stmt_check->execute([$admission_id]);
        $admission = $stmt_check->fetch();

        if ($admission && $admission['course_id']) {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE admissions SET status = 'Approved' WHERE id = ?");
                $stmt->execute([$admission_id]);

                $stmt_course = $pdo->prepare("UPDATE courses SET available_seats = available_seats - 1 WHERE id = ? AND available_seats > 0");
                $stmt_course->execute([$admission['course_id']]);

                if ($stmt_course->rowCount() > 0) {
                    $pdo->commit();
                    $msg = "Application Approved successfully. Seat reserved. Student can now proceed to payment.";
                } else {
                    $pdo->rollBack();
                    $msg = "Error: No available seats in the selected course.";
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $msg = "Error approving application: " . $e->getMessage();
            }
        } else {
            $msg = "Application is not in Pending status or has no course selected.";
        }
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE admissions SET status = 'Rejected' WHERE id = ? AND status = 'Pending'");
        $stmt->execute([$admission_id]);
        $msg = "Application Rejected successfully.";
    } else {
        $msg = "Invalid action.";
    }
    header("Location: index.php?msg=" . urlencode($msg));
    exit;
}
header("Location: index.php");
exit;
