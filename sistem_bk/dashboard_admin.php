<?php
require_once "auth.php";
wajibLogin();

if ($_SESSION["role"] !== "admin") {
    http_response_code(403);
    exit("Akses ditolak. Halaman ini khusus Admin.");
}

$nama = htmlspecialchars(
    $_SESSION["nama"] ?? "Admin",
    ENT_QUOTES,
    "UTF-8"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem BK</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: var(--navy);
            color: white;
            padding: 25px 18px;
            flex-shrink: 0;
        }

        .brand {
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 35px;
        }

        .brand span {
            color: #60A5FA;
        }

        .sidebar p {
            color: #CBD5E1;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .sidebar a {
            display: block;
            color: #E2E8F0;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .sidebar a:hover {
            background: var(--blue);
            color: white;
        }

        .sidebar .logout {
            background: var(--red);
            margin-top: 25px;
            text-align: center;
        }

        .main {
            flex: 1;
            min-width: 0;
        }

        .topbar {
            background: white;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            box-shadow: var(--shadow);
        }

        .topbar small {
            color: var(--gray);
        }

        .content {
            padding: 30px;
        }

        .welcome-card {
            background: linear-gradient(120deg, #17365D, #2563EB);
            color: white;
            padding: 30px;
            border-radius: var(--radius);
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .welcome-card h1 {
            color: white;
            margin-bottom: 8px;
        }

        .welcome-card p {
            color: #DBEAFE;
        }

        .role-label {
            display: inline-block;
            background: var(--red);
            color: white;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            margin-top: 15px;
        }

        .section-heading {
            margin-bottom: 20px;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .menu-card {
            display: block;
            background: white;
            padding: 24px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border-top: 4px solid var(--blue);
            transition: transform .2s, box-shadow .2s;
        }

        .menu-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,.10);
        }

        .menu-icon {
            width: 48px;
            height: 48px;
            background: #DBEAFE;
            color: var(--blue);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
            margin-bottom: 16px;
        }

        .menu-card h3 {
            margin-bottom: 7px;
        }

        .menu-card p {
            color: var(--gray);
            font-size: 13px;
        }

        .menu-card.red {
            border-top-color: var(--red);
        }

        .menu-card.red .menu-icon {
            background: #FEE2E2;
            color: var(--red);
        }

        .menu-card.green {
            border-top-color: var(--green);
        }

        .menu-card.green .menu-icon {
            background: #D1FAE5;
            color: var(--green);
        }

        @media(max-width: 1000px) {
            .menu-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width: 768px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .topbar {
                padding: 15px 20px;
            }

            .content {
                padding: 18px;
            }

            .welcome-card {
                padding: 22px;
            }

            .menu-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">SISTEM <span>BK</span></div>

        <p>MENU ADMIN</p>

        <a href="dashboard_admin.php">
            Dashboard
        </a>

        <a href="data_siswa.php">
            Data Siswa
        </a>

        <a href="data_kelas.php">
            Data Kelas
        </a>

        <a href="data_pelanggaran.php">
            Data Pelanggaran
        </a>

        <a href="data_prestasi.php">
            Data Prestasi
        </a>

        <a href="data_konseling.php">
            Jadwal Konseling
        </a>

        <a href="logout.php" class="logout">
            Logout
        </a>

    </aside>

    <main class="main">

        <header class="topbar">

            <div>
                <strong>Dashboard Admin</strong><br>
                <small>Sistem Informasi Layanan BK</small>
            </div>

            <div>
                <strong><?= $nama ?></strong><br>
                <small>Administrator</small>
            </div>

        </header>

        <div class="content">

            <section class="welcome-card">

                <h1>Selamat Datang, <?= $nama ?>!</h1>

                <p>
                    Selamat bekerja. Kelola data siswa,
                    kelas, pelanggaran, prestasi, dan layanan konseling
                    melalui dashboard ini.
                </p>

                <span class="role-label">
                    ADMINISTRATOR
                </span>

            </section>

            <div class="section-heading">
                <h2>Menu Utama</h2>
                <p>Pilih menu untuk mengelola data Sistem BK.</p>
            </div>

            <div class="menu-grid">

                <a href="data_siswa.php" class="menu-card">
                    <div class="menu-icon">👨‍🎓</div>
                    <h3>Data Siswa</h3>
                    <p>Melihat dan mengelola informasi data siswa.</p>
                </a>

                <a href="data_kelas.php" class="menu-card green">
                    <div class="menu-icon">🏫</div>
                    <h3>Data Kelas</h3>
                    <p>Mengelola informasi kelas dan rombongan belajar.</p>
                </a>

                <a href="data_pelanggaran.php" class="menu-card red">
                    <div class="menu-icon">📋</div>
                    <h3>Data Pelanggaran</h3>
                    <p>Mencatat dan mengelola data pelanggaran siswa.</p>
                </a>

                <a href="data_prestasi.php" class="menu-card green">
                    <div class="menu-icon">🏆</div>
                    <h3>Data Prestasi</h3>
                    <p>Mengelola catatan prestasi siswa.</p>
                </a>

                <a href="data_konseling.php" class="menu-card">
                    <div class="menu-icon">📅</div>
                    <h3>Jadwal Konseling</h3>
                    <p>Mengelola jadwal layanan bimbingan konseling.</p>
                </a>

            </div>

        </div>

    </main>

</div>

</body>
</html>