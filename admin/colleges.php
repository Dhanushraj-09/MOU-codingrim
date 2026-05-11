<?php
// admin/colleges.php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Handle Add College
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_college'])) {
    $name = $_POST['college_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    
    $pdo->beginTransaction();
    try {
        // 1. Insert College
        $stmt = $pdo->prepare("INSERT INTO colleges (college_name, email, phone, address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $address]);
        $college_id = $pdo->lastInsertId();

        // 2. Handle Faculty Details
        $faculty_names = $_POST['faculty_name'] ?? [];
        $faculty_emails = $_POST['faculty_email'] ?? [];
        $faculty_phones = $_POST['faculty_phone'] ?? [];
        $faculty_designations = $_POST['faculty_designation'] ?? [];
        $faculty_departments = $_POST['faculty_department'] ?? [];
        $generated_credentials = [];

        for ($i = 0; $i < count($faculty_names); $i++) {
            if (!empty($faculty_names[$i]) && !empty($faculty_emails[$i])) {
                $f_name = $faculty_names[$i];
                $f_email = $faculty_emails[$i];
                $f_phone = $faculty_phones[$i] ?? '';
                $f_designation = $faculty_designations[$i] ?? '';
                $f_department = $faculty_departments[$i] ?? '';
                
                // Auto-generate password
                $plain_pass = "Coll" . rand(1000, 9999) . "@" . substr($name, 0, 3);
                $hashed_pass = password_hash($plain_pass, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, college_id, phone, designation, department) VALUES (?, ?, ?, 'college', ?, ?, ?, ?)");
                $stmt->execute([$f_name, $f_email, $hashed_pass, $college_id, $f_phone, $f_designation, $f_department]);
                
                $generated_credentials[] = [
                    'name' => $f_name,
                    'email' => $f_email,
                    'pass' => $plain_pass
                ];
            }
        }

        // 3. Handle Agreement Upload
        if (isset($_FILES['agreement']) && $_FILES['agreement']['error'] === 0) {
            $upload_dir = '../uploads/mou/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_ext = pathinfo($_FILES['agreement']['name'], PATHINFO_EXTENSION);
            $filename = "mou_" . $college_id . "_" . time() . "." . $file_ext;
            $target_file = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['agreement']['tmp_name'], $target_file)) {
                $stmt = $pdo->prepare("INSERT INTO mou (college_id, document_path, start_date, end_date, status) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'Active')");
                $stmt->execute([$college_id, $filename]);
            }
        }

        $pdo->commit();
        $_SESSION['new_credentials'] = $generated_credentials;
        header("Location: colleges.php?success=1");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: colleges.php?error=" . urlencode($e->getMessage()));
        exit();
    }
}

$colleges = $pdo->query("SELECT c.*, m.document_path as agreement 
                        FROM colleges c 
                        LEFT JOIN mou m ON c.id = m.college_id 
                        ORDER BY c.id DESC")->fetchAll();
$page_title = "College Management";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div style="position: relative;">
            <i data-lucide="search" style="position: absolute; left: 14px; top: 10px; width: 18px; color: var(--text-muted);"></i>
            <input type="text" placeholder="Search institutions..." class="search-input">
        </div>
        <div style="display: flex; align-items: center; gap: 24px;">
            <i data-lucide="bell" style="width: 20px; color: var(--text-muted);"></i>
            <div style="height: 24px; width: 1px; background: var(--border-color);"></div>
            <div style="display: flex; align-items: center; gap: 12px; border-left: 1px solid var(--border-color); padding-left: 24px;">
                <div style="text-align: right;">
                    <p style="font-weight: 700; font-size: 0.85rem;">System Admin</p>
                    <p style="font-size: 0.75rem; color: var(--text-muted);">Master Control</p>
                </div>
                <div style="width: 36px; height: 36px; border-radius: 50%; background: #eee url('https://i.pravatar.cc/150?u=admin') no-repeat center center; background-size: cover;"></div>
            </div>
        </div>
    </header>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">College Management</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Register and manage partner institutions and their contact details.</p>
        </div>
        <button onclick="document.getElementById('addCollegeForm').style.display='block'" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="plus" style="width: 20px;"></i> Add Institution
        </button>
    </div>

    <?php if (isset($_SESSION['new_credentials'])): ?>
    <div class="card" style="margin-bottom: 32px; border: 2px solid #10b981; background: #f0fdf4;">
        <h3 style="color: #065f46; margin-bottom: 12px; font-weight: 800;">Auto-generated Faculty Credentials</h3>
        <p style="color: #047857; margin-bottom: 16px; font-size: 0.9rem;">Copy these credentials and share them with the faculty members.</p>
        <table style="width: 100%; border-collapse: collapse;">
            <tr style="text-align: left; border-bottom: 1px solid #b7e4c7;">
                <th style="padding: 10px;">Name</th>
                <th style="padding: 10px;">Email (Username)</th>
                <th style="padding: 10px;">Password</th>
            </tr>
            <?php foreach($_SESSION['new_credentials'] as $cred): ?>
            <tr style="border-bottom: 1px solid #d1fae5;">
                <td style="padding: 10px; font-weight: 600;"><?php echo htmlspecialchars($cred['name']); ?></td>
                <td style="padding: 10px;"><?php echo htmlspecialchars($cred['email']); ?></td>
                <td style="padding: 10px;"><code style="background: #fff; padding: 4px 8px; border-radius: 4px; border: 1px solid #b7e4c7;"><?php echo htmlspecialchars($cred['pass']); ?></code></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <button onclick="this.parentElement.remove()" class="btn-primary" style="margin-top: 16px; width: auto; background: #059669; border: none; padding: 8px 16px;">Dismiss</button>
    </div>
    <?php unset($_SESSION['new_credentials']); endif; ?>

    <!-- Add College Form -->
    <div id="addCollegeForm" style="display: none; margin-bottom: 32px;" class="animate-fade-in">
        <div class="card" style="padding: 32px; border: 2px solid var(--primary-color);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Add New Institution</h3>
                <button onclick="document.getElementById('addCollegeForm').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form action="colleges.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="add_college" value="1">
                
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 24px;">
                    <div class="form-group">
                        <label>Institution Name</label>
                        <div class="input-wrapper"><input type="text" name="college_name" placeholder="e.g. Stanford University" required></div>
                    </div>
                    <div class="form-group">
                        <label>Official Email</label>
                        <div class="input-wrapper"><input type="email" name="email" placeholder="admin@univ.edu" required></div>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <div class="input-wrapper"><input type="text" name="phone" placeholder="+1 (555) 000-0000"></div>
                    </div>
                    <div class="form-group">
                        <label>Physical Address</label>
                        <div class="input-wrapper"><input type="text" name="address" placeholder="City, State, Country"></div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label>Inatitution Agreement (PDF/Doc)</label>
                    <div class="input-wrapper" style="padding: 8px;">
                        <input type="file" name="agreement" accept=".pdf,.doc,.docx" required>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 24px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #e2e8f0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                        <h4 style="font-size: 1rem; font-weight: 700; color: #1e293b;">Faculty Details</h4>
                        <button type="button" onclick="addFacultyRow()" class="btn-secondary" style="width: auto; padding: 6px 12px; font-size: 0.8rem; background: #fff; border: 1px solid #cbd5e1;">
                            <i data-lucide="plus" style="width: 14px; margin-right: 4px; display: inline-block; vertical-align: -2px;"></i> Add More Faculty
                        </button>
                    </div>
                    <div id="facultyContainer">
                        <div class="faculty-row" style="background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 16px;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                                <div class="form-group">
                                    <label style="font-size: 0.75rem;">Faculty Name</label>
                                    <div class="input-wrapper"><input type="text" name="faculty_name[]" placeholder="e.g. Dr. John Doe" required></div>
                                </div>
                                <div class="form-group">
                                    <label style="font-size: 0.75rem;">Faculty Email</label>
                                    <div class="input-wrapper"><input type="email" name="faculty_email[]" placeholder="john@univ.edu" required></div>
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                                <div class="form-group">
                                    <label style="font-size: 0.75rem;">Phone No</label>
                                    <div class="input-wrapper"><input type="text" name="faculty_phone[]" placeholder="+1 (555) 000-0000"></div>
                                </div>
                                <div class="form-group">
                                    <label style="font-size: 0.75rem;">Role / Designation</label>
                                    <div class="input-wrapper"><input type="text" name="faculty_designation[]" placeholder="HOD, Professor etc."></div>
                                </div>
                                <div class="form-group">
                                    <label style="font-size: 0.75rem;">Department</label>
                                    <div class="input-wrapper"><input type="text" name="faculty_department[]" placeholder="e.g. Computer Science"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px;">
                    <button type="button" onclick="document.getElementById('addCollegeForm').style.display='none'" class="btn-secondary" style="background: #f1f5f9; color: #475569; width: auto; padding: 10px 24px;">Cancel</button>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 10px 32px;">Save Institution</button>
                </div>
            </form>
        </div>
    </div>

    <!-- College List Table -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Institution Name</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Contact info</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Agreement</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Status</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($colleges as $c): ?>
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='#fcfdfe'" onmouseout="this.style.background='white'">
                    <td style="padding: 20px 24px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 36px; height: 36px; background: #eff6ff; color: #2563eb; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.8rem;">
                                <?php echo substr($c['college_name'], 0, 2); ?>
                            </div>
                            <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($c['college_name']); ?></span>
                        </div>
                    </td>
                    <td style="padding: 20px 24px;">
                        <div style="font-size: 0.9rem; font-weight: 600; color: #1e293b;"><?php echo htmlspecialchars($c['email']); ?></div>
                        <div style="font-size: 0.75rem; color: #94a3b8;"><?php echo htmlspecialchars($c['phone']); ?></div>
                    </td>
                    <td style="padding: 20px 24px;">
                        <?php if ($c['agreement']): ?>
                            <a href="../uploads/mou/<?php echo $c['agreement']; ?>" target="_blank" style="color: #2563eb; font-weight: 600; font-size: 0.85rem; text-decoration: none; display: flex; align-items: center; gap: 6px;">
                                <i data-lucide="file-text" style="width: 16px;"></i> View Details
                            </a>
                        <?php else: ?>
                            <span style="color: #94a3b8; font-size: 0.85rem;">No Agreement</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 20px 24px;">
                        <span style="background: #f0fdf4; color: #16a34a; padding: 4px 10px; border-radius: 99px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">Active</span>
                    </td>
                    <td style="padding: 20px 24px;">
                        <div style="display: flex; gap: 10px;">
                            <button title="Edit" style="background: none; border: none; cursor: pointer; color: #64748b;"><i data-lucide="edit-3" style="width: 18px;"></i></button>
                            <button title="Delete" style="background: none; border: none; cursor: pointer; color: #ef4444;"><i data-lucide="trash-2" style="width: 18px;"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<script>
function addFacultyRow() {
    const container = document.getElementById('facultyContainer');
    const row = document.createElement('div');
    row.className = 'faculty-row';
    row.style = 'background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 16px; position: relative;';
    row.innerHTML = `
        <button type="button" onclick="this.parentElement.remove()" style="position: absolute; top: -10px; right: -10px; width: 28px; height: 28px; border-radius: 50%; background: #fee2e2; border: 1px solid #fca5a5; color: #ef4444; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 10;">
            <i data-lucide="x" style="width: 14px;"></i>
        </button>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div class="form-group">
                <label style="font-size: 0.75rem;">Faculty Name</label>
                <div class="input-wrapper"><input type="text" name="faculty_name[]" placeholder="e.g. Dr. John Doe" required></div>
            </div>
            <div class="form-group">
                <label style="font-size: 0.75rem;">Faculty Email</label>
                <div class="input-wrapper"><input type="email" name="faculty_email[]" placeholder="john@univ.edu" required></div>
            </div>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label style="font-size: 0.75rem;">Phone No</label>
                <div class="input-wrapper"><input type="text" name="faculty_phone[]" placeholder="+1 (555) 000-0000"></div>
            </div>
            <div class="form-group">
                <label style="font-size: 0.75rem;">Role / Designation</label>
                <div class="input-wrapper"><input type="text" name="faculty_designation[]" placeholder="HOD, Professor etc."></div>
            </div>
            <div class="form-group">
                <label style="font-size: 0.75rem;">Department</label>
                <div class="input-wrapper"><input type="text" name="faculty_department[]" placeholder="e.g. Computer Science"></div>
            </div>
        </div>
    `;
    container.appendChild(row);
    lucide.createIcons();
}
</script>

<?php include '../includes/footer.php'; ?>
