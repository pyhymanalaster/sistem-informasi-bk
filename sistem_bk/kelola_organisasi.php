<?php
require_once "auth.php";
wajibSuperAdmin();
require_once "koneksi.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $nama = trim($_POST["nama_organisasi"] ?? "");
    $keterangan = trim($_POST["keterangan"] ?? "");

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Permintaan tidak valid. Muat ulang halaman.");
    }

    if ($nama === "") {
        $pesan = "Nama organisasi wajib diisi.";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO organisasi (nama_organisasi, keterangan)
             VALUES (?, ?)"
        );

        $stmt->execute([
            $nama,
            $keterangan !== "" ? $keterangan : null
        ]);

        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        header("Location: kelola_organisasi.php?berhasil=1");
        exit;
    }
}

if (isset($_GET["berhasil"])) {
    $pesan = "Organisasi berhasil ditambahkan.";
}

$stmt = $pdo->query(
    "SELECT id_organisasi, nama_organisasi, keterangan, status
     FROM organisasi
     ORDER BY id_organisasi DESC"
);
$organisasi = $stmt->fetchAll();

$nama_super_admin = htmlspecialchars(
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
    <title>Kelola Organisasi - Sistem BK</title>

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

        .sidebar a:hover,
        .sidebar a.active {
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

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading p {
            color: var(--gray);
        }

        .section-card {
            background: white;
            padding: 25px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 25px;
        }

        .section-card h2 {
            font-size: 19px;
            border-bottom: 2px solid var(--border);
            padding-bottom: 12px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            font-size: 14px;
        }

        .btn-submit {
            background: var(--blue);
            padding: 12px 22px;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 22px;
            color: #166534;
            background: #DCFCE7;
            border-left: 4px solid var(--green);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .status {
            display: inline-block;
            padding: 5px 11px;
            border-radius: 20px;
            background: #DCFCE7;
            color: #166534;
            font-size: 12px;
            font-weight: bold;
        }

        .empty-message {
            padding: 20px;
            background: #F8FAFC;
            border-radius: 8px;
            color: var(--gray);
        }

        .back-link {
            display: inline-block;
            margin-top: 5px;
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

            .section-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">SISTEM <span>BK</span></div>

        <p>MENU SUPER ADMIN</p>

        <a href="dashboard_super_admin.php">
            Dashboard
        </a>

        <a href="kelola_admin.php">
            Kelola Akun Admin
        </a>

        <a href="kelola_organisasi.php" class="active">
            Kelola Organisasi
        </a>

        <a href="logout.php" class="logout">
            Logout
        </a>

    </aside>

    <main class="main">

        <header class="topbar">

            <div>
                <strong>Kelola Organisasi</strong><br>
                <small>Manajemen organisasi dan unit sekolah</small>
            </div>

            <div>
                <strong><?= $nama_super_admin ?></strong><br>
                <small>Super Admin</small>
            </div>

        </header>

        <div class="content">

            <div class="page-heading">
                <h1>Kelola Organisasi</h1>
                <p>Tambahkan dan lihat organisasi yang terdaftar dalam sistem BK.</p>
            </div>

            <?php if ($pesan !== ""): ?>
                <div class="alert">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <section class="section-card">

                <h2>Tambah Organisasi Baru</h2>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION["csrf_token"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <div class="form-group">

                        <label for="nama_organisasi">
                            Nama Organisasi atau Unit
                        </label>

                        <input
                            type="text"
                            id="nama_organisasi"
                            name="nama_organisasi"
                            maxlength="100"
                            placeholder="Contoh: Organisasi BK"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="keterangan">
                            Keterangan
                        </label>

                        <textarea
                            id="keterangan"
                            name="keterangan"
                            rows="4"
                            placeholder="Masukkan keterangan organisasi..."
                        ></textarea>

                    </div>

                    <button type="submit" class="btn-submit">
                        + Tambah Organisasi
                    </button>

                </form>

            </section>

            <section class="section-card">

                <h2>Daftar Organisasi</h2>

                <?php if (count($organisasi) === 0): ?>

                    <div class="empty-message">
                        Belum ada organisasi yang ditambahkan.
                    </div>

                <?php else: ?>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Organisasi</th>
                                    <th>Keterangan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($organisasi as $item): ?>

                                    <tr>

                                        <td>
                                            <?= (int) $item["id_organisasi"] ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item["nama_organisasi"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item["keterangan"] ?? "",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="status">
                                                <?= htmlspecialchars(
                                                    $item["status"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </section>

            <a href="dashboard_super_admin.php" class="back-link">
                ← Kembali ke Dashboard
            </a>

        </div>

    </main>

</div>

</body>
</html>