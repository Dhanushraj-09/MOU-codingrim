<?php
// college/my_mou.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'college') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$college_id = $_SESSION['college_id'] ?? 0;
$page_title = "Memorandum of Understanding";
$mou = false;

try {
    $stmt = $pdo->prepare("SELECT m.*, c.college_name FROM mou m JOIN colleges c ON m.college_id = c.id WHERE m.college_id = ? ORDER BY m.id DESC LIMIT 1");
    $stmt->execute([$college_id]);
    $mou = $stmt->fetch();
} catch (PDOException $e) {
    // Hidden DB error handling
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.5rem; font-weight: 800; color: #1e293b; letter-spacing: -0.02em;">Memorandum of Understanding</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 4px;">Review and manage your active partnership agreements and company contracts.</p>
        </div>
        <div style="display: flex; gap: 12px;">
            <button style="background: white; border: 1px solid #e2e8f0; padding: 12px 24px; border-radius: 10px; font-weight: 700; color: #64748b; cursor: pointer;">Archive</button>
            <button class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; font-weight: 700;">Request Renewal</button>
        </div>
    </div>

    <?php if ($mou): ?>
    <!-- Top Grid Section -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 24px;">
        <!-- MOU Detail Card -->
        <div class="card" style="padding: 0; display: flex; overflow: hidden;">
            <div style="width: 220px; background: #f8fafc; display: flex; flex-direction: column; align-items: center; justify-content: center; border-right: 1px solid #f1f5f9;">
                <div style="width: 80px; height: 100px; background: white; border: 1px solid #e2e8f0; border-radius: 6px; display: flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                    <div style="color: #ef4444; font-weight: 900; font-size: 0.8rem; margin-bottom: 4px;">PDF</div>
                    <i data-lucide="file-text" style="color: #ef4444; width: 32px; height: 32px;"></i>
                </div>
                <p style="margin-top: 20px; font-size: 0.75rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em;">Preview Mode</p>
            </div>
            <div style="flex: 1; padding: 40px; background: white;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <span style="background: #deeafd; color: #2563eb; padding: 6px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase;">Active</span>
                    <span style="color: #94a3b8; font-size: 0.8rem; font-weight: 600;">ID: MOU-2024-<?php echo str_pad($mou['id'], 4, '0', STR_PAD_LEFT); ?></span>
                </div>
                <h2 style="font-size: 1.85rem; font-weight: 800; color: #1e293b; margin-bottom: 12px; line-height: 1.2;">Company Collaboration Agreement</h2>
                <p style="color: #64748b; font-size: 1rem; line-height: 1.6; margin-bottom: 32px;">Agreement between <?php echo htmlspecialchars($mou['college_name']); ?> and Regional Innovation Hub for Research & Development.</p>
                
                <div style="display: flex; gap: 20px; margin-bottom: 32px;">
                    <div style="background: #f1f5f9; padding: 12px 20px; border-radius: 12px; flex: 1;">
                        <p style="font-size: 0.65rem; font-weight: 800; color: #94a3b8; margin-bottom: 4px; text-transform: uppercase;">Start Date</p>
                        <p style="font-weight: 800; color: #1e293b;"><?php echo date('F d, Y', strtotime($mou['start_date'])); ?></p>
                    </div>
                    <div style="background: #f1f5f9; padding: 12px 20px; border-radius: 12px; flex: 1;">
                        <p style="font-size: 0.65rem; font-weight: 800; color: #94a3b8; margin-bottom: 4px; text-transform: uppercase;">End Date</p>
                        <p style="font-weight: 800; color: #1e293b;"><?php echo date('F d, Y', strtotime($mou['end_date'])); ?></p>
                    </div>
                </div>

                <div style="display: flex; gap: 16px;">
                    <a href="../uploads/mou_documents/<?php echo htmlspecialchars($mou['document_path']); ?>" target="_blank" class="btn-primary" style="width: auto; padding: 14px 28px; border-radius: 10px; display: flex; align-items: center; gap: 10px; text-decoration: none;">
                        <i data-lucide="eye" style="width: 18px;"></i> View Document
                    </a>
                    <a href="../uploads/mou_documents/<?php echo htmlspecialchars($mou['document_path']); ?>" download class="btn-secondary" style="background: #e2e8f0; color: #475569; border: none; padding: 14px 28px; border-radius: 10px; font-weight: 800; display: flex; align-items: center; gap: 10px; text-decoration: none;">
                        <i data-lucide="download" style="width: 18px;"></i> Download
                    </a>
                </div>
            </div>
        </div>

        <!-- Status Card -->
        <div class="card" style="background: #0052cc; color: white; padding: 40px; border: none; position: relative; overflow: hidden;">
            <div style="position: relative; z-index: 2;">
                <div style="width: 44px; height: 44px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 24px;">
                    <i data-lucide="info" style="color: white; width: 24px;"></i>
                </div>
                <h3 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 16px;">Agreement Status</h3>
                <p style="font-size: 1rem; line-height: 1.6; opacity: 0.9;">Your agreement is currently in good standing. No compliance actions are required at this time.</p>
                <div style="margin-top: 80px; display: flex; align-items: center; gap: 12px; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.1);">
                    <div style="width: 32px; height: 32px; background: white; color: #0052cc; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i data-lucide="shield-check" style="width: 18px;"></i>
                    </div>
                    <div>
                        <p style="font-size: 0.65rem; font-weight: 800; opacity: 0.7; text-transform: uppercase;">Verified By</p>
                        <p style="font-size: 0.85rem; font-weight: 700;">Office of Legal Counsel</p>
                    </div>
                </div>
            </div>
            <i data-lucide="landmark" style="position: absolute; right: -20px; top: -20px; width: 200px; height: 200px; opacity: 0.05;"></i>
        </div>
    </div>



    <?php else: ?>
    <div class="card" style="text-align: center; padding: 100px; background: white;">
        <i data-lucide="file-x-2" style="width: 64px; height: 64px; color: #cbd5e1; margin-bottom: 24px;"></i>
        <h3 style="font-size: 1.75rem; font-weight: 800; color: #1e293b;">No active MOU recorded</h3>
        <p style="color: #64748b; margin-top: 12px; font-size: 1.1rem;">Your company does not have a registered agreement at this time.</p>
        <button class="btn-primary" style="width: auto; margin-top: 32px; padding: 14px 32px;">Request Partnership</button>
    </div>
    <?php endif; ?>
</main>

<?php include '../includes/footer.php'; ?>
