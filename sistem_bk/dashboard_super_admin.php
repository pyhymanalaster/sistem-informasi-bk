<?php
require_once "auth.php";
wajibSuperAdmin();

$nama = htmlspecialchars(
    $_SESSION["nama"] ?? "Super Admin",
    ENT_QUOTES,
    "UTF-8"
);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Super Admin - Sistem BK</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
        }

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 255px;
            background: #17365D;
            color: white;
            padding: 25px 18px;
            flex-shrink: 0;
        }

        .sidebar-brand {
            padding: 10px 12px 28px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            margin-bottom: 25px;
        }

        .sidebar-brand h2 {
            color: white;
            font-size: 21px;
            margin: 0;
        }

        .sidebar-brand p {
            color: #CBD5E1;
            font-size: 12px;
            margin-top: 5px;
        }

        .sidebar-label {
            color: #94A3B8;
            font-size: 11px;
            font-weight: bold;
            padding: 10px 12px;
            text-transform: uppercase;
        }

        .sidebar a {
            display: block;
            color: #E2E8F0;
            padding: 13px 14px;
            margin: 5px 0;
            border-radius: 8px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563EB;
            color: white;
        }

        .sidebar a.logout {
            background: #DC3545;
            margin-top: 35px;
            color: white;
        }

        .main-content {
            flex: 1;
            min-width: 0;
        }

        .topbar {
            background: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .topbar h2 {
            margin: 0;
            font-size: 20px;
        }

        .user-info {
            color: #64748B;
            font-size: 13px;
            text-align: right;
        }

        .content {
            padding: 30px;
        }

        .welcome-card {
            background: linear-gradient(120deg, #17365D, #2563EB);
            padding: 30px;
            border-radius: 14px;
            color: white;
            margin-bottom: 25px;
            position: relative;
            overflow: hidden;
        }

        .welcome-card h1 {
            color: white;
            font-size: 25px;
            margin-bottom: 8px;
        }

        .welcome-card p {
            color: #DBEAFE;
        }

        .role-label {
            display: inline-block;
            background: #DC3545;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-top: 15px;
        }

        .section-title {
            margin-bottom: 18px;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .menu-card {
            background: white;
            padding: 25px;
            border-radius: 13px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            border-top: 4px solid #2563EB;
            transition: 0.2s;
        }

        .menu-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 22px rgba(0,0,0,0.09);
        }

        .menu-card.red {
            border-top-color: #DC3545;
        }

        .menu-icon {
            width: 48px;
            height: 48px;
            background: #DBEAFE;
            color: #2563EB;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 23px;
            margin-bottom: 15px;
        }

        .menu-card.red .menu-icon {
            background: #FEE2E2;
            color: #DC3545;
        }

        .menu-card h3 {
            margin-bottom: 8px;
        }

        .menu-card p {
            color: #64748B;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .menu-button {
            display: inline-block;
            background: #2563EB;
            color: white;
            padding: 9px 16px;
            border-radius: 7px;
            font-size: 13px;
        }

        .menu-card.red .menu-button {
            background: #DC3545;
        }

        .menu-button:hover {
            color: white;
            opacity: 0.9;
        }

        .dashboard-footer {
            margin-top: 35px;
            text-align: center;
            color: #94A3B8;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .dashboard {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .sidebar-brand {
                padding-bottom: 15px;
            }

            .sidebar a {
                display: inline-block;
                margin: 4px;
            }

            .sidebar-label {
                padding-top: 15px;
            }

            .sidebar a.logout {
                margin-top: 10px;
            }

            .topbar {
                padding: 17px;
            }

            .content {
                padding: 18px;
            }

            .menu-grid {
                grid-template-columns: 1fr;
            }

            .welcome-card {
                padding: 23px;
            }

            .welcome-card h1 {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-brand">
            <h2>BK SYSTEM</h2>
            <p>School Management System</p>
        </div>

        <div class="sidebar-label">
            Menu Utama
        </div>

        <a href="dashboard_super_admin.php" class="active">
            🏠 Dashboard
        </a>

        <a href="kelola_admin.php">
            👤 Kelola Akun Admin
        </a>

        <a href="kelola_organisasi.php">
            🏢 Kelola Organisasi
        </a>

        <a href="logout.php" class="logout">
            ↪ Logout
        </a>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">

            <h2>Dashboard</h2>

            <div class="user-info">
                <strong><?= $nama ?></strong>
                <br>
                Super Administrator
            </div>

        </header>


        <section class="content">

            <div class="welcome-card">

                <h1>Selamat Datang, <?= $nama ?>!</h1>

                <p>
                    Selamat bekerja di Sistem Informasi
                    Layanan Bimbingan Konseling dan
                    Pelanggaran Siswa.
                </p>

                <span class="role-label">
                    SUPER ADMINISTRATOR
                </span>

            </div>


            <div class="section-title">
                <h2>Menu Pengelolaan Sistem</h2>

                <p>
                    Pilih menu berikut untuk mengelola
                    sistem informasi BK.
                </p>
            </div>


            <div class="menu-grid">

                <div class="menu-card">

                    <div class="menu-icon">
                        👤
                    </div>

                    <h3>Kelola Akun Admin</h3>

                    <p>
                        Mengelola akun Admin yang diberikan
                        akses untuk organisasi tertentu.
                    </p>

                    <a href="kelola_admin.php"
                       class="menu-button">
                        Buka Pengelolaan →
                    </a>

                </div>


                <div class="menu-card red">

                    <div class="menu-icon">
                        🏢
                    </div>

                    <h3>Kelola Organisasi</h3>

                    <p>
                        Menambahkan dan mengelola organisasi
                        yang menggunakan sistem BK.
                    </p>

                    <a href="kelola_organisasi.php"
                       class="menu-button">
                        Buka Pengelolaan →
                    </a>

                </div>

            </div>


            <div class="dashboard-footer">
                Sistem Informasi Layanan BK & Pelanggaran Siswa
                <br>
                Modern School Management System
            </div>

        </section>

    </main>

</div>

</body>
</html>