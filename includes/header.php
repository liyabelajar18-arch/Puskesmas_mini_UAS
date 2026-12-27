<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = $pageTitle ?? 'Dashboard';
$pageBreadcrumb = $pageBreadcrumb ?? 'Ringkasan Utama';
$userName = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin';
$userRole = ucfirst($_SESSION['role'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - Puskesmas Mini</title>
    <!-- Bootstrap 5 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sky-start: #57C9FC;
            --sky-end: #38B2F6;
            --bg-main: #F4F7FB;
            --text-dark: #1E293B;
            --text-muted: #64748B;
        }
        body {
            background-color: var(--bg-main);
            color: var(--text-dark);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        /* Sidebar */
        .sidebar {
            width: 245px;
            min-height: 100vh;
            background: linear-gradient(180deg, var(--sky-start) 0%, var(--sky-end) 100%);
            color: #ffffff;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            padding: 1.25rem 0.9rem;
            z-index: 100;
        }
        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 1.05rem;
            padding: 0 0.5rem 1.5rem 0.5rem;
            color: #ffffff;
            text-decoration: none;
        }
        .brand-icon {
            width: 34px;
            height: 34px;
            background: #ffffff;
            color: #38B2F6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: bold;
        }
        .sidebar-nav .nav-link {
            color: rgba(255, 255, 255, 0.92);
            border-radius: 10px;
            padding: 0.65rem 0.9rem;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.92rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .sidebar-nav .nav-link:hover {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        .sidebar-nav .nav-link.active {
            background: #ffffff;
            color: #2B9DE3;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .sidebar-footer {
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.25);
        }
        /* Main Wrapper */
        .main-wrapper {
            margin-left: 245px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #E2E8F0;
            padding: 0.85rem 1.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-soft {
            background: #ffffff;
            border: 1px solid #E9EFF6;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        }
        .stat-icon-box {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #E0F2FE;
            color: #2B9DE3;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        .quick-action-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.8rem 1rem;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            background: #F8FAFC;
            color: var(--text-dark);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .quick-action-btn:hover {
            background: #E0F2FE;
            border-color: #7DD3FC;
            color: #0284C7;
        }
        .badge-menunggu { background: #FEF3C7; color: #B45309; }
        .badge-diperiksa { background: #E0F2FE; color: #0369A1; }
        .badge-selesai { background: #DCFCE7; color: #15803D; }
    </style>
</head>
<body>