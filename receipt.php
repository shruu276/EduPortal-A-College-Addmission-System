<?php
require_once 'config/db.php';

if (!isset($_SESSION['student_id'])) {
    header('Location: index.html');
    exit;
}

$student_id = $_SESSION['student_id'];

// Fetch comprehensive admission and course data
$stmt = $pdo->prepare("
    SELECT 
        s.name as student_name, 
        s.student_id, 
        s.email, 
        s.phone,
        c.course_name, 
        c.duration,
        c.fees
    FROM students s
    JOIN admissions a ON s.id = a.student_id
    JOIN courses c ON a.course_id = c.id
    WHERE s.id = ?
");
$stmt->execute([$student_id]);
$data = $stmt->fetch();

// Fetch payments
$stmt_pay = $pdo->prepare("SELECT * FROM payments WHERE student_id = ? ORDER BY id ASC");
$stmt_pay->execute([$student_id]);
$payments = $stmt_pay->fetchAll();

if (!$data || empty($payments)) {
    die("No payment record found. Please complete your payment first.");
}

$total_paid = 0;
foreach($payments as $p) {
    $total_paid += $p['amount'];
}
$remaining = max(0, $data['fees'] - $total_paid);
$last_payment = end($payments);
$last_tx = $last_payment['transaction_id'];
$last_date = $last_payment['payment_date'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - <?php echo $last_tx; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --text: #1e293b;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: var(--text);
            line-height: 1.5;
            margin: 0;
            padding: 40px;
            background: #f1f5f9;
        }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .college-info h1 {
            margin: 0;
            color: var(--primary);
            font-size: 1.5rem;
        }
        .receipt-label {
            background: var(--primary);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 30px;
        }
        .section-title {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 5px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }
        .info-label {
            color: #64748b;
        }
        .info-value {
            font-weight: 600;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
        }
        .table th {
            text-align: left;
            background: #f8fafc;
            padding: 12px;
            font-size: 0.8rem;
            color: #64748b;
        }
        .table td {
            padding: 15px 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        .total-section {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            margin-top: 20px;
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            width: 300px;
            margin-bottom: 8px;
            font-size: 1rem;
        }
        .total-row.bold {
            font-size: 1.1rem;
            font-weight: 700;
            margin-top: 5px;
            padding-top: 10px;
            border-top: 1px dashed #ccc;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 0.8rem;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
            padding-top: 20px;
        }
        .no-print {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            border: none;
            transition: 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-print { background: var(--primary); color: white; }
        .btn-back { background: #64748b; color: white; }

        @media print {
            body { background: white; padding: 0; }
            .receipt-container { box-shadow: none; border: 1px solid #f1f5f9; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="header">
            <div class="college-info">
                <h1><i class="fa-solid fa-graduation-cap"></i> EduPortal College</h1>
                <p style="font-size: 0.8rem; color: #64748b; margin: 5px 0;">123 Academic Square, Knowledge City<br>Maharashtra, India - 411001</p>
            </div>
            <div style="text-align: right;">
                <span class="receipt-label">Official Fee Receipt</span>
                <p style="margin: 10px 0 0 0; font-size: 0.9rem;">Date: <?php echo date('d M Y', strtotime($last_date)); ?></p>
            </div>
        </div>

        <div class="grid">
            <div>
                <div class="section-title">Student Details</div>
                <div class="info-row">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($data['student_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Student ID:</span>
                    <span class="info-value"><?php echo htmlspecialchars($data['student_id']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Course:</span>
                    <span class="info-value"><?php echo htmlspecialchars($data['course_name']); ?></span>
                </div>
            </div>
            <div>
                <div class="section-title">Latest Payment</div>
                <div class="info-row">
                    <span class="info-label">Transaction ID:</span>
                    <span class="info-value" style="color: var(--primary);"><?php echo htmlspecialchars($last_tx); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Method:</span>
                    <span class="info-value"><?php echo htmlspecialchars($last_payment['payment_mode']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Amount:</span>
                    <span class="info-value">₹<?php echo number_format($last_payment['amount'], 2); ?></span>
                </div>
            </div>
        </div>

        <div class="section-title" style="margin-top: 30px;">Payment History (Installments)</div>
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Mode</th>
                    <th>Transaction ID</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($payments as $index => $payment): ?>
                <tr>
                    <td>Installment <?php echo $index + 1; ?></td>
                    <td><?php echo date('d M Y h:i A', strtotime($payment['payment_date'])); ?></td>
                    <td><?php echo htmlspecialchars($payment['payment_mode']); ?></td>
                    <td><?php echo htmlspecialchars($payment['transaction_id']); ?></td>
                    <td style="text-align: right; font-weight: 600;">₹<?php echo number_format($payment['amount'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total-section">
            <div class="total-row">
                <span class="info-label">Total Course Fee:</span>
                <span class="info-value">₹<?php echo number_format($data['fees'], 2); ?></span>
            </div>
            <div class="total-row bold" style="color: #10b981;">
                <span>Total Amount Paid:</span>
                <span>₹<?php echo number_format($total_paid, 2); ?></span>
            </div>
            <div class="total-row bold" style="color: <?php echo $remaining > 0 ? '#dc3545' : '#64748b'; ?>;">
                <span>Balance Remaining:</span>
                <span>₹<?php echo number_format($remaining, 2); ?></span>
            </div>
        </div>      

        <div style="margin-top: 40px; display: flex; justify-content: space-between; align-items: flex-end;">
            <div style="text-align: center;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=VERIFIED-<?php echo $last_tx; ?>" alt="Verify" style="width: 80px; height: 80px;">
                <p style="font-size: 0.6rem; color: #64748b; margin: 5px 0;">Scan to verify</p>
            </div>
            <div style="text-align: center;">
                <div style="width: 150px; border-bottom: 1px solid var(--text); margin-bottom: 5px;"></div>
                <p style="font-size: 0.8rem; font-weight: 600;">Authorized Signatory</p>
            </div>
        </div>

        <div class="footer">
            <p>This is a computer-generated receipt and does not require a physical signature.</p>
            <p>EduPortal Admission System | Powered by Antigravity AI</p>
        </div>
    </div>

    <div class="no-print">
        <a href="index.html" class="btn btn-back"><i class="fa-solid fa-house"></i> Home</a>
        <button onclick="window.print()" class="btn btn-print"><i class="fa-solid fa-print"></i> Print Receipt</button>
    </div>
</body>
</html>
