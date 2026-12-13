<?php
require_once "auth.php";
wajibSuperAdmin();
require_once "koneksi.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$pesan = "";
$jenis_pesan = "error";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Permintaan tidak valid. Silakan muat ulang halaman.");
    }

    $nama = trim($_POST["nama"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $organisasi_pilihan = $_POST["organisasi"] ?? [];

    if (!is_array($organisasi_pilihan)) {
        $organisasi_pilihan = [];
    }

    $organisasi_pilihan = array_values(array_unique(
        array_filter(
            array_map('intval', $organisasi_pilihan),
            fn($id) => $id > 0
        )
    ));

    if ($nama === "" || $username === "" || $password === "") {
        $pesan = "Semua data wajib diisi.";
    } elseif (strlen($username) > 50) {
        $pesan = "Username maksimal 50 karakter.";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } elseif (count($organisasi_pilihan) === 0) {
        $pesan = "Pilih minimal satu organisasi.";
    } else {
        $stmt = $pdo->query(
            "SELECT id_organisasi
             FROM organisasi
             WHERE status = 'aktif'"
        );

        $organisasi_aktif = array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        $valid = count(array_diff(
            $organisasi_pilihan,
            $organisasi_aktif
        )) === 0;

        if (!$valid) {
            $pesan = "Pilihan organisasi tidak valid.";
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                     (nama, username, password, role, status)
                     VALUES (?, ?, ?, 'admin', 'aktif')"
                );

                $stmt->execute([
                    $nama,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

                $id_admin = (int) $pdo->lastInsertId();

                $stmt_relasi = $pdo->prepare(
                    "INSERT INTO admin_organisasi
                     (id_admin, id_organisasi)
                     VALUES (?, ?)"
                );

                foreach ($organisasi_pilihan as $id_organisasi) {
                    $stmt_relasi->execute([
                        $id_admin,
                        $id_organisasi
                    ]);
                }

                $pdo->commit();

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                header("Location: kelola_admin.php?berhasil=1");
                exit;

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($e->getCode() === "23000") {
                    $pesan = "Username sudah digunakan. Gunakan username lain.";
                } else {
                    error_log($e->getMessage());
                    $pesan = "Akun gagal dibuat. Periksa konfigurasi database.";
                }
            }
        }
    }
}

if (isset($_GET["berhasil"])) {
    $pesan = "Akun Admin berhasil dibuat.";
    $jenis_pesan = "sukses";
}

$stmt = $pdo->query(
    "SELECT id_organisasi, nama_organisasi
     FROM organisasi
     WHERE status = 'aktif'
     ORDER BY nama_organisasi"
);
$organisasi = $stmt->fetchAll();

$stmt = $pdo->query(
    "SELECT u.id_user, u.nama, u.username, u.status,
            GROUP_CONCAT(o.nama_organisasi
                         ORDER BY o.nama_organisasi
                         SEPARATOR ', ') AS daftar_organisasi
     FROM users u
     LEFT JOIN admin_organisasi ao
        ON ao.id_admin = u.id_user
     LEFT JOIN organisasi o
        ON o.id_organisasi = ao.id_organisasi
     WHERE u.role = 'admin'
     GROUP BY u.id_user, u.nama, u.username, u.status
     ORDER BY u.id_user DESC"
);
$daftar_admin = $stmt->fetchAll();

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
    <title>Kelola Admin - Sistem BK</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
        }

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

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            font-size: 14px;
        }

        .organization-box {
            background: #F8FAFC;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0 20px;
        }

        .organization-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .organization-item:last-child {
            margin-bottom: 0;
        }

        .organization-item input {
            width: auto;
            margin: 0;
        }

        .organization-item label {
            margin: 0;
            font-weight: normal;
            cursor: pointer;
        }

        .btn-submit {
            background: var(--blue);
            padding: 12px 22px;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 22px;
        }

        .alert-success {
            color: #166534;
            background: #DCFCE7;
            border-left: 4px solid var(--green);
        }

        .alert-error {
            color: #991B1B;
            background: #FEE2E2;
            border-left: 4px solid var(--red);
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

            .form-grid {
                grid-template-columns: 1fr;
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

        <a href="kelola_admin.php" class="active">
            Kelola Akun Admin
        </a>

        <a href="kelola_organisasi.php">
            Kelola Organisasi
        </a>

        <a href="logout.php" class="logout">
            Logout
        </a>
    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <strong>Kelola Akun Admin</strong><br>
                <small>Manajemen akun administrator</small>
            </div>

            <div>
                <strong><?= $nama_super_admin ?></strong><br>
                <small>Super Admin</small>
            </div>
        </header>

        <div class="content">

            <div class="page-heading">
                <h1>Kelola Akun Admin</h1>
                <p>Buat dan lihat akun Admin yang terdaftar pada organisasi.</p>
            </div>

            <?php if ($pesan !== ""): ?>
                <div class="alert <?= $jenis_pesan === "sukses" ? "alert-success" : "alert-error" ?>">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <section class="section-card">
                <h2>Buat Akun Admin Baru</h2>

                <?php if (count($organisasi) === 0): ?>

                    <div class="empty-message">
                        Belum ada organisasi aktif. Tambahkan organisasi terlebih dahulu.
                    </div>

                <?php else: ?>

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

                        <div class="form-grid">

                            <div class="form-group">
                                <label for="nama">Nama Admin</label>
                                <input
                                    type="text"
                                    id="nama"
                                    name="nama"
                                    maxlength="100"
                                    placeholder="Masukkan nama admin"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="username">Username</label>
                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    maxlength="50"
                                    autocomplete="username"
                                    placeholder="Masukkan username"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="password">Password</label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter"
                                    required
                                >
                            </div>

                        </div>

                        <p><strong>Pilih organisasi yang boleh dikelola:</strong></p>

                        <div class="organization-box">

                            <?php foreach ($organisasi as $item): ?>

                                <div class="organization-item">
                                    <input
                                        type="checkbox"
                                        id="org_<?= (int) $item["id_organisasi"] ?>"
                                        name="organisasi[]"
                                        value="<?= (int) $item["id_organisasi"] ?>"
                                    >

                                    <label for="org_<?= (int) $item["id_organisasi"] ?>">
                                        <?= htmlspecialchars(
                                            $item["nama_organisasi"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </label>
                                </div>

                            <?php endforeach; ?>

                        </div>

                        <button type="submit" class="btn-submit">
                            + Buat Akun Admin
                        </button>

                    </form>

                <?php endif; ?>

            </section>

            <section class="section-card">

                <h2>Daftar Admin Terdaftar</h2>

                <?php if (count($daftar_admin) === 0): ?>

                    <div class="empty-message">
                        Belum ada akun Admin.
                    </div>

                <?php else: ?>

                    <div class="table-wrapper">

                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama</th>
                                    <th>Username</th>
                                    <th>Organisasi</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($daftar_admin as $admin): ?>

                                    <tr>
                                        <td><?= (int) $admin["id_user"] ?></td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $admin["nama"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $admin["username"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $admin["daftar_organisasi"] ?? "-",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="status">
                                                <?= htmlspecialchars(
                                                    $admin["status"],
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