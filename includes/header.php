<?php
// includes/header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <title><?php echo $page_title ?? 'MOU System'; ?></title>
    <link rel="stylesheet" href="../assets/css/theme.css?v=2.1">
    <style>
        :root { color-scheme: light !important; }
        html, body { background-color: #f9fafb !important; color: #1f2937 !important; transition: background-color 0.3s, color 0.3s; }
        
        /* Dark Mode Overrides if session set */
        <?php if (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark'): ?>
        :root {
            --bg-main: #0f172a;
            --bg-white: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --sidebar-bg: #1e293b;
            color-scheme: dark !important;
        }
        html, body { background-color: #0f172a !important; color: #f8fafc !important; }
        .card { background: #1e293b !important; border-color: #334155 !important; }
        h1, h2, h3, h4, .sidebar-link { color: #f8fafc !important; }
        .sidebar-link:hover { background: rgba(255,255,255,0.05) !important; }
        input, textarea, select { background: #1e293b !important; color: #f8fafc !important; border-color: #334155 !important; }
        <?php endif; ?>
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body><div class="dashboard-wrapper">
