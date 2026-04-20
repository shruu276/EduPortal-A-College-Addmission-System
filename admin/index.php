<?php
require_once '../config/db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Fetch all applications with payment aggregation
$stmt = $pdo->query("SELECT a.*, s.name as student_name, s.student_id as uid, s.email, c.course_name, c.fees,
                     (SELECT SUM(amount) FROM payments p WHERE p.student_id = a.student_id) as total_paid
                     FROM admissions a 
                     JOIN students s ON a.student_id = s.id 
                     LEFT JOIN courses c ON a.course_id = c.id 
                     ORDER BY a.applied_at DESC");
$applications = $stmt->fetchAll();

$pageTitle = "Admin Dashboard";
$cssPath = "../styles.css";
include '../includes/header.php';
?>
<main class="main-content container mt-4" style="max-width: 1200px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h2><i class="fa-solid fa-users-gear" style="color: var(--primary);"></i> Admin Verification Panel</h2>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div style="color: #155724; padding: 10px; background: #d4edda; border-radius: 5px; margin-bottom: 1rem;"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($_GET['msg']) ?></div>
    <?php endif; ?>

    <div class="card" style="padding: 0; overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead style="background: #f8f9fa;">
                <tr>
                    <th style="padding: 1rem; border-bottom: 2px solid #e1e7f0;">App ID</th>
                    <th style="padding: 1rem; border-bottom: 2px solid #e1e7f0;">Student Info</th>
                    <th style="padding: 1rem; border-bottom: 2px solid #e1e7f0;">Course</th>
                    <th style="padding: 1rem; border-bottom: 2px solid #e1e7f0;">Fee Status</th>
                    <th style="padding: 1rem; border-bottom: 2px solid #e1e7f0;">Status</th>
                    <th style="padding: 1rem; border-bottom: 2px solid #e1e7f0; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($applications) > 0): ?>
                    <?php foreach ($applications as $app): ?>
                        <tr style="border-bottom: 1px solid #e1e7f0;">
                            <td style="padding: 1rem; font-weight: bold; font-size: 0.9rem;"><?= htmlspecialchars($app['uid']) ?></td>
                            <td style="padding: 1rem;">
                                <strong><?= htmlspecialchars($app['student_name']) ?></strong><br>
                                <span style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($app['email']) ?></span>
                            </td>
                            <td style="padding: 1rem;">
                                <?= $app['course_name'] ? htmlspecialchars($app['course_name']) : '<span style="color: #dc3545; font-size: 0.8rem;">Not Selected</span>' ?>
                            </td>
                            <td style="padding: 1rem;">
                                <?php if ($app['fees']): 
                                    $paid = $app['total_paid'] ?? 0;
                                    $rem = max(0, $app['fees'] - $paid);
                                    if ($rem == 0) {
                                        echo '<span class="badge" style="background: #198754; color: white; padding: 4px 8px; font-size: 0.75rem;">Fully Paid</span>';
                                    } else if ($paid > 0) {
                                        echo '<span class="badge" style="background: #ffc107; color: #333; padding: 4px 8px; font-size: 0.75rem;">Pending: ₹' . number_format($rem) . '</span>';
                                    } else {
                                        echo '<span class="badge" style="background: #dc3545; color: white; padding: 4px 8px; font-size: 0.75rem;">Unpaid</span>';
                                    }
                                    echo '<br><span style="font-size: 0.75rem; color: #666; margin-top: 4px; display: inline-block;">Total: ₹' . number_format($app['fees']) . '</span>';
                                else: ?>
                                    <span style="font-size: 0.8rem; color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 1rem;">
                                <?php
                                $statusColors = [
                                    'Pending' => 'background: #ffc107; color: #333;',
                                    'Approved' => 'background: #0d6efd; color: white;',
                                    'Rejected' => 'background: #dc3545; color: white;',
                                    'Confirmed' => 'background: #198754; color: white;'
                                ];
                                $stStyle = $statusColors[$app['status']] ?? 'background: gray; color: white;';
                                ?>
                                <span class="badge" style="padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; <?= $stStyle ?>">
                                    <?= htmlspecialchars($app['status']) ?>
                                </span>
                            </td>
                            <td style="padding: 1rem; text-align: center;">
                                <div style="display: flex; gap: 5px; justify-content: center;">
                                    <a href="view.php?id=<?= $app['id'] ?>" class="btn" style="background: #6c757d; color: white; padding: 0.4rem 0.8rem; font-size: 0.8rem;" title="View Details"><i class="fa-solid fa-eye"></i></a>
                                    
                                    <?php if ($app['status'] === 'Pending' && $app['course_id']): ?>
                                        <form action="process.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="admission_id" value="<?= $app['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn" style="background: #198754; color: white; padding: 0.4rem 0.8rem; font-size: 0.8rem; border: none; cursor: pointer;" title="Approve"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                        <form action="process.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="admission_id" value="<?= $app['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn" style="background: #dc3545; color: white; padding: 0.4rem 0.8rem; font-size: 0.8rem; border: none; cursor: pointer;" title="Reject" onclick="return confirm('Are you sure you want to reject this application?');"><i class="fa-solid fa-xmark"></i></button>
                                        </form>
                                    <?php else: ?>
                                         <button class="btn" style="background: #e9ecef; color: #adb5bd; padding: 0.4rem 0.8rem; font-size: 0.8rem; cursor: not-allowed; border: none;"><i class="fa-solid fa-check"></i></button>
                                         <button class="btn" style="background: #e9ecef; color: #adb5bd; padding: 0.4rem 0.8rem; font-size: 0.8rem; cursor: not-allowed; border: none;"><i class="fa-solid fa-xmark"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="padding: 2rem; text-align: center; color: var(--text-muted);">
                            <i class="fa-solid fa-inbox fa-3x" style="margin-bottom: 1rem; color: #e1e7f0;"></i>
                            <p>No applications found.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
