<?php
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit;
}

// Fetch admission along with student and course
$stmt = $pdo->prepare("SELECT a.*, s.student_id as uid, s.name as student_name, s.email, s.phone, s.dob, c.course_name, c.fees 
                       FROM admissions a 
                       JOIN students s ON a.student_id = s.id 
                       LEFT JOIN courses c ON a.course_id = c.id 
                       WHERE a.id = ?");
$stmt->execute([$id]);
$application = $stmt->fetch();

if (!$application) {
    die("Application not found");
}

// Fetch documents
$stmt = $pdo->prepare("SELECT * FROM documents WHERE student_id = ?");
$stmt->execute([$application['student_id']]);
$docs = $stmt->fetch();

// Fetch payments
$stmt = $pdo->prepare("SELECT * FROM payments WHERE student_id = ? ORDER BY id ASC");
$stmt->execute([$application['student_id']]);
$payments = $stmt->fetchAll();

$total_paid = 0;
foreach($payments as $p) {
    $total_paid += $p['amount'];
}
$rem_fee = max(0, $application['fees'] - $total_paid);

$personal = json_decode($application['personal_details'], true) ?: [];
$parent = json_decode($application['parent_details'], true) ?: [];
$academic = json_decode($application['academic_details'], true) ?: [];

$pageTitle = "View Application - Admin";
$cssPath = "../styles.css";
include '../includes/header.php';
?>
<main class="main-content container mt-4" style="max-width: 900px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h2><i class="fa-solid fa-file-lines" style="color: var(--primary);"></i> Application Details #<?= htmlspecialchars($application['uid']) ?></h2>
        <a href="index.php" class="btn" style="background: #6c757d; color: white; text-decoration: none;"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <div class="card mb-4" style="padding: 2rem;">
        <h3 style="border-bottom: 1px solid #e1e7f0; padding-bottom: 0.5rem; margin-bottom: 1rem;"><i class="fa-solid fa-user"></i> Basic Information</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div><strong>Student ID:</strong> <?= htmlspecialchars($application['uid']) ?></div>
            <div><strong>Name:</strong> <?= htmlspecialchars($application['student_name']) ?></div>
            <div><strong>Email:</strong> <?= htmlspecialchars($application['email']) ?></div>
            <div><strong>Phone:</strong> <?= htmlspecialchars($application['phone']) ?></div>
            <div><strong>DOB:</strong> <?= htmlspecialchars($application['dob']) ?></div>
            <div><strong>Status:</strong> 
                <?php
                $statusColors = [
                    'Pending' => 'background: #ffc107; color: #333;',
                    'Approved' => 'background: #0d6efd; color: white;',
                    'Rejected' => 'background: #dc3545; color: white;',
                    'Confirmed' => 'background: #198754; color: white;'
                ];
                $stStyle = $statusColors[$application['status']] ?? 'background: gray; color: white;';
                ?>
                <span class="badge" style="padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; <?= $stStyle ?>"><?= htmlspecialchars($application['status']) ?></span>
            </div>
            <div><strong>Course:</strong> <?= $application['course_name'] ? htmlspecialchars($application['course_name']) : '<span style="color: #dc3545;">Not Selected</span>' ?></div>
            <div><strong>Applied On:</strong> <?= date('d M Y h:i A', strtotime($application['applied_at'])) ?></div>
        </div>
    </div>

    <div class="card mb-4" style="padding: 2rem;">
        <h3 style="border-bottom: 1px solid #e1e7f0; padding-bottom: 0.5rem; margin-bottom: 1rem;"><i class="fa-solid fa-address-card"></i> Personal Details (Form)</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <?php foreach($personal as $key => $val): ?>
                <div><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key))) ?>:</strong> <?= htmlspecialchars($val) ?></div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card mb-4" style="padding: 2rem;">
        <h3 style="border-bottom: 1px solid #e1e7f0; padding-bottom: 0.5rem; margin-bottom: 1rem;"><i class="fa-solid fa-users"></i> Parent/Guardian Details</h3>
        <div style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
            <?php foreach($parent as $key => $val): ?>
                <div><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key))) ?>:</strong> <?= nl2br(htmlspecialchars($val)) ?></div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card mb-4" style="padding: 2rem;">
        <h3 style="border-bottom: 1px solid #e1e7f0; padding-bottom: 0.5rem; margin-bottom: 1rem;"><i class="fa-solid fa-graduation-cap"></i> Academic Details</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <?php foreach($academic as $key => $val): ?>
                <div><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key))) ?>:</strong> <?= htmlspecialchars($val) ?></div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card mb-4" style="padding: 2rem;">
        <h3 style="border-bottom: 1px solid #e1e7f0; padding-bottom: 0.5rem; margin-bottom: 1rem;"><i class="fa-solid fa-file-pdf"></i> Uploaded Documents</h3>
        <?php if ($docs): ?>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="../uploads/<?= htmlspecialchars($docs['marksheet']) ?>" target="_blank" class="btn" style="background: #e1e7f0; color: #333; text-decoration: none;"><i class="fa-solid fa-download"></i> Marksheet</a>
                <a href="../uploads/<?= htmlspecialchars($docs['id_proof']) ?>" target="_blank" class="btn" style="background: #e1e7f0; color: #333; text-decoration: none;"><i class="fa-solid fa-download"></i> ID Proof</a>
                <?php if (!empty($docs['caste_certificate'])): ?>
                    <a href="../uploads/<?= htmlspecialchars($docs['caste_certificate']) ?>" target="_blank" class="btn" style="background: #e1e7f0; color: #333; text-decoration: none;"><i class="fa-solid fa-download"></i> Caste Certificate</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p style="color: #dc3545;"><i class="fa-solid fa-triangle-exclamation"></i> Documents not uploaded yet.</p>
        <?php endif; ?>
    </div>

    <div class="card mb-4" style="padding: 2rem;">
        <h3 style="border-bottom: 1px solid #e1e7f0; padding-bottom: 0.5rem; margin-bottom: 1rem;"><i class="fa-solid fa-money-bill-wave"></i> Payment Information</h3>
        <?php if ($payments): ?>
            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                <div><strong style="color: #6c757d;">Total Course Fee:</strong> ₹<?= number_format($application['fees'], 2) ?></div>
                <div><strong style="color: #198754;">Total Paid:</strong> ₹<?= number_format($total_paid, 2) ?></div>
                <div><strong style="color: <?= $rem_fee > 0 ? '#dc3545' : '#198754' ?>;">Balance Remaining:</strong> ₹<?= number_format($rem_fee, 2) ?></div>
            </div>
            
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                <thead style="background: #f8f9fa;">
                    <tr>
                        <th style="padding: 0.5rem; border-bottom: 1px solid #e1e7f0;">Installment</th>
                        <th style="padding: 0.5rem; border-bottom: 1px solid #e1e7f0;">Date</th>
                        <th style="padding: 0.5rem; border-bottom: 1px solid #e1e7f0;">Mode</th>
                        <th style="padding: 0.5rem; border-bottom: 1px solid #e1e7f0;">Transaction ID</th>
                        <th style="padding: 0.5rem; border-bottom: 1px solid #e1e7f0; text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($payments as $index => $payment): ?>
                    <tr style="border-bottom: 1px solid #e1e7f0;">
                        <td style="padding: 0.5rem;">#<?= $index + 1 ?></td>
                        <td style="padding: 0.5rem;"><?= date('d M Y h:i A', strtotime($payment['payment_date'])) ?></td>
                        <td style="padding: 0.5rem;"><?= htmlspecialchars($payment['payment_mode']) ?></td>
                        <td style="padding: 0.5rem;"><?= htmlspecialchars($payment['transaction_id']) ?></td>
                        <td style="padding: 0.5rem; text-align: right; font-weight: bold;">₹<?= number_format($payment['amount'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #dc3545;"><i class="fa-solid fa-triangle-exclamation"></i> Payment not completed yet.</p>
            <div style="margin-top: 10px;">
                <strong style="color: #6c757d;">Total Course Fee:</strong> ₹<?= number_format($application['fees'], 2) ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($application['status'] === 'Pending'): ?>
    <div class="card mt-4" style="padding: 1.5rem; background: #f8f9fa; border: 1px solid #e1e7f0; text-align: center;">
        <form action="process.php" method="POST" style="display: inline-block; margin-right: 10px;">
            <input type="hidden" name="admission_id" value="<?= $application['id'] ?>">
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="btn" style="background: #198754; color: white; border: none; padding: 10px 20px; font-weight: bold; cursor: pointer;">
                <i class="fa-solid fa-check"></i> Approve Application
            </button>
        </form>
        <form action="process.php" method="POST" style="display: inline-block;">
            <input type="hidden" name="admission_id" value="<?= $application['id'] ?>">
            <input type="hidden" name="action" value="reject">
            <button type="submit" class="btn" style="background: #dc3545; color: white; border: none; padding: 10px 20px; font-weight: bold; cursor: pointer;" onclick="return confirm('Are you sure you want to reject this application?');">
                <i class="fa-solid fa-xmark"></i> Reject Application
            </button>
        </form>
    </div>
    <?php endif; ?>
</main>
<?php include '../includes/footer.php'; ?>
