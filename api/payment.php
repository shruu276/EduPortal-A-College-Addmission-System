<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$student_id = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT a.id, a.status, c.fees, c.course_name FROM admissions a JOIN courses c ON a.course_id = c.id WHERE a.student_id = ?");
    $stmt->execute([$student_id]);
    $admission = $stmt->fetch();

    if (!$admission) {
        echo json_encode(['success' => false, 'message' => 'Admission record not found.']);
        exit;
    }

    $stmt_pay = $pdo->prepare("SELECT SUM(amount) as total_paid, COUNT(id) as installments_count FROM payments WHERE student_id = ?");
    $stmt_pay->execute([$student_id]);
    $pay = $stmt_pay->fetch();
    
    $total_paid = $pay['total_paid'] ?? 0;
    $installments_count = $pay['installments_count'] ?? 0;
    $remaining_fee = $admission['fees'] - $total_paid;
    
    if ($remaining_fee <= 0 && $admission['fees'] > 0) {
        $stmt_tx = $pdo->prepare("SELECT transaction_id FROM payments WHERE student_id = ? ORDER BY id DESC LIMIT 1");
        $stmt_tx->execute([$student_id]);
        $tx = $stmt_tx->fetchColumn();
        echo json_encode(['success' => true, 'already_paid' => true, 'transaction_id' => $tx]);
        exit;
    }
    
    // Fetch individual installments
    $stmt_inst = $pdo->prepare("SELECT amount, transaction_id, payment_date FROM payments WHERE student_id = ? ORDER BY id ASC");
    $stmt_inst->execute([$student_id]);
    $installments = $stmt_inst->fetchAll();

    echo json_encode([
        'success' => true,
        'status' => $admission['status'],
        'fees' => $admission['fees'],
        'paid' => $total_paid,
        'remaining' => $remaining_fee,
        'installments_count' => $installments_count,
        'installments' => $installments,
        'course_name' => $admission['course_name']
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify approval before allowing payment
    $stmt = $pdo->prepare("SELECT a.status, c.fees FROM admissions a JOIN courses c ON a.course_id = c.id WHERE a.student_id = ?");
    $stmt->execute([$student_id]);
    $admission = $stmt->fetch();

    if ($admission['status'] !== 'Approved' && $admission['status'] !== 'Confirmed') {
        echo json_encode(['success' => false, 'message' => 'Your application must be approved by Administration before making a payment. Currently: ' . $admission['status']]);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $payment_mode = $data['payment_mode'] ?? 'Card';
    $amount = (float)($data['amount'] ?? 0);
    $transaction_id = "TXN" . date("Ymd") . rand(1000, 9999);

    $stmt_pay = $pdo->prepare("SELECT SUM(amount) as total_paid, COUNT(id) as installments_count FROM payments WHERE student_id = ?");
    $stmt_pay->execute([$student_id]);
    $pay = $stmt_pay->fetch();
    
    $total_paid = $pay['total_paid'] ?? 0;
    $installments_count = $pay['installments_count'] ?? 0;
    $remaining_fee = $admission['fees'] - $total_paid;
    
    if ($remaining_fee <= 0) {
        echo json_encode(['success' => false, 'message' => 'Fees are already fully paid.']);
        exit;
    }
    
    if ($amount <= 0 || $amount > $remaining_fee) {
        echo json_encode(['success' => false, 'message' => 'Invalid payment amount. Please enter an amount up to ' . $remaining_fee]);
        exit;
    }

    if ($installments_count == 0 && $amount < 30000 && $remaining_fee >= 30000) {
        echo json_encode(['success' => false, 'message' => 'Initial deposit must be at least ₹30,000.']);
        exit;
    }
    
    if ($installments_count == 3 && $amount < $remaining_fee) {
        echo json_encode(['success' => false, 'message' => 'This is your 4th and final installment. You must pay the full remaining balance of ₹' . number_format($remaining_fee, 2)]);
        exit;
    }

    if ($installments_count >= 4) {
        echo json_encode(['success' => false, 'message' => 'You have reached the maximum of 4 installments. Please contact administration.']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        
        $pay_stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, payment_mode, transaction_id) VALUES (?, ?, ?, ?)");
        $pay_stmt->execute([$student_id, $amount, $payment_mode, $transaction_id]);

        if ($admission['status'] === 'Approved') {
            $update_stmt = $pdo->prepare("UPDATE admissions SET status = 'Confirmed' WHERE student_id = ?");
            $update_stmt->execute([$student_id]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'transaction_id' => $transaction_id]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Payment processing failed: ' . $e->getMessage()]);
    }
}
?>
