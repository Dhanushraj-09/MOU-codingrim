<?php
// admin/mou.php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Handle MOU Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_mou'])) {
    $college_id = $_POST['college_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'];
    
    // File upload
    $target_dir = "../uploads/mou_documents/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
    
    $file_name = time() . "_" . basename($_FILES["mou_file"]["name"]);
    $target_file = $target_dir . $file_name;
    
    if (move_uploaded_file($_FILES["mou_file"]["tmp_name"], $target_file)) {
        $stmt = $pdo->prepare("INSERT INTO mou (college_id, start_date, end_date, document_path, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$college_id, $start_date, $end_date, $file_name, $status]);
        header("Location: mou.php?success=1");
        exit();
    }
}

$mous = $pdo->query("SELECT m.*, c.college_name 
                    FROM mou m 
                    JOIN colleges c ON m.college_id = c.id 
                    ORDER BY m.created_at DESC")->fetchAll();
$colleges = $pdo->query("SELECT id, college_name FROM colleges")->fetchAll();

$page_title = "MOU Management";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">MOU Management</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Upload, track, and verify institutional collaboration agreements.</p>
        </div>
        <button onclick="document.getElementById('uploadMOU').style.display='block'" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="upload-cloud" style="width: 20px;"></i> Register New MOU
        </button>
    </div>

    <!-- Upload Form -->
    <div id="uploadMOU" style="display: none; margin-bottom: 32px;" class="animate-fade-in">
        <div class="card" style="padding: 32px; border: 2px solid var(--primary-color);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Upload Institutional Agreement</h3>
                <button onclick="document.getElementById('uploadMOU').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form action="mou.php" method="POST" enctype="multipart/form-data" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                <input type="hidden" name="upload_mou" value="1">
                <div class="form-group" style="grid-column: span 2;">
                    <label>Partner Institution</label>
                    <div class="input-wrapper">
                        <select name="college_id" required style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 600;">
                            <option value="">Select an institution...</option>
                            <?php foreach($colleges as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['college_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Start Date</label>
                    <div class="input-wrapper"><input type="date" name="start_date" required></div>
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <div class="input-wrapper"><input type="date" name="end_date" required></div>
                </div>
                <div class="form-group">
                    <label>Agreement Status</label>
                    <div class="input-wrapper">
                         <select name="status" style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 600;">
                            <option value="Active">Active</option>
                            <option value="Pending">Pending</option>
                            <option value="Expired">Expired</option>
                         </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Upload Signed PDF</label>
                    <div class="input-wrapper"><input type="file" name="mou_file" accept=".pdf" required style="padding: 8px;"></div>
                </div>
                <div style="grid-column: span 2; display: flex; justify-content: flex-end; gap: 12px; margin-top: 10px;">
                    <button type="button" onclick="document.getElementById('uploadMOU').style.display='none'" class="btn-secondary" style="background: #f1f5f9; color: #475569; width: auto; padding: 10px 24px;">Cancel</button>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 10px 32px;">Finalize Upload</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MOU List -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Institution</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Duration</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Status</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($mous as $m): ?>
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='#fcfdfe'" onmouseout="this.style.background='white'">
                    <td style="padding: 20px 24px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 36px; height: 36px; background: #fef2f2; color: #ef4444; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i data-lucide="file-text" style="width: 18px;"></i>
                            </div>
                            <div>
                                <span style="font-weight: 700; color: #1e293b; display: block;"><?php echo htmlspecialchars($m['college_name']); ?></span>
                                <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;">ID: MOU-<?php echo str_pad($m['id'], 4, '0', STR_PAD_LEFT); ?></span>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 20px 24px;">
                        <div style="font-size: 0.85rem; font-weight: 700; color: #1e293b;">
                            <?php echo date('M d, Y', strtotime($m['start_date'])); ?> - <?php echo date('M d, Y', strtotime($m['end_date'])); ?>
                        </div>
                        <div style="font-size: 0.7rem; color: #94a3b8; font-weight: 600; text-transform: uppercase; margin-top: 4px;">2 Year Agreement</div>
                    </td>
                    <td style="padding: 20px 24px;">
                        <?php 
                        $status_class = "background: #f0fdf4; color: #16a34a;";
                        if ($m['status'] === 'Pending') $status_class = "background: #fffbeb; color: #d97706;";
                        if ($m['status'] === 'Expired') $status_class = "background: #fef2f2; color: #991b1b;";
                        ?>
                        <span style="<?php echo $status_class; ?> padding: 4px 10px; border-radius: 99px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">
                            <?php echo $m['status']; ?>
                        </span>
                    </td>
                    <td style="padding: 20px 24px;">
                        <div style="display: flex; gap: 10px;">
                            <a href="../uploads/mou_documents/<?php echo $m['document_path']; ?>" target="_blank" title="View" style="color: #64748b;"><i data-lucide="eye" style="width: 18px;"></i></a>
                            <a href="../uploads/mou_documents/<?php echo $m['document_path']; ?>" download title="Download" style="color: #2563eb;"><i data-lucide="download" style="width: 18px;"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
