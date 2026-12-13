<?php
require_once "auth.php";
wajibLogin();

if ($_SESSION["role"] !== "admin") {
    http_response_code(403);
    exit("Akses ditolak. Halaman ini khusus Admin.");
}

require_once "koneksi.php";

$id_admin = (int) $_SESSION["id_user"];
$pesan = "";
$jenis_pesan = "error";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Proses tambah siswa
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Permintaan tidak valid. Muat ulang halaman.");
    }

    $nis = trim($_POST["nis"] ?? "");
    $nama = trim($_POST["nama_siswa"] ?? "");
    $jenis_kelamin = $_POST["jenis_kelamin"] ?? "";
    $tanggal_lahir = trim($_POST["tanggal_lahir"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");
    $no_telepon = trim($_POST["no_telepon"] ?? "");

    $id_kelas = filter_var(
        $_POST["id_kelas"] ?? null,
        FILTER_VALIDATE_INT
    );

    $tanggal_valid = true;

    if ($tanggal_lahir !== "") {
        $date = DateTime::createFromFormat(
            "!Y-m-d",
            $tanggal_lahir
        );

        $tanggal_valid = $date &&
            $date->format("Y-m-d") === $tanggal_lahir;
    }

    if (
        $nis === "" ||
        strlen($nis) > 30 ||
        $nama === "" ||
        !in_array($jenis_kelamin, ["L", "P"], true) ||
        !$id_kelas ||
        !$tanggal_valid
    ) {
        $pesan = "Periksa kembali data siswa. Pastikan semua data wajib valid.";

    } else {

        $cek = $pdo->prepare(
            "SELECT k.id_kelas
             FROM kelas k
             INNER JOIN organisasi o
                ON o.id_organisasi = k.id_organisasi
             INNER JOIN admin_organisasi ao
                ON ao.id_organisasi = k.id_organisasi
             WHERE k.id_kelas = ?
               AND ao.id_admin = ?
               AND o.status = 'aktif'
             LIMIT 1"
        );

        $cek->execute([$id_kelas, $id_admin]);

        if (!$cek->fetch()) {

            $pesan = "Kelas tidak ditemukan atau berada di luar organisasi Anda.";

        } else {

            $cek_nis = $pdo->prepare(
                "SELECT id_siswa
                 FROM siswa
                 WHERE nis = ?
                 LIMIT 1"
            );

            $cek_nis->execute([$nis]);

            if ($cek_nis->fetch()) {

                $pesan = "NIS sudah terdaftar.";

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO siswa
                    (nis, nama_siswa, jenis_kelamin,
                     tanggal_lahir, alamat, no_telepon, id_kelas)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $nis,
                    $nama,
                    $jenis_kelamin,
                    $tanggal_lahir !== "" ? $tanggal_lahir : null,
                    $alamat !== "" ? $alamat : null,
                    $no_telepon !== "" ? $no_telepon : null,
                    $id_kelas
                ]);

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: data_siswa.php?berhasil=1");
                exit;
            }
        }
    }
}

// Pesan berhasil
if (isset($_GET["berhasil"])) {
    $pesan = "Data siswa berhasil ditambahkan.";
    $jenis_pesan = "sukses";
}

// Ambil daftar kelas sesuai organisasi Admin
$stmt = $pdo->prepare(
    "SELECT k.id_kelas, k.nama_kelas,
            k.tingkat, k.jurusan
     FROM kelas k
     INNER JOIN organisasi o
        ON o.id_organisasi = k.id_organisasi
     INNER JOIN admin_organisasi ao
        ON ao.id_organisasi = k.id_organisasi
     WHERE ao.id_admin = ?
       AND o.status = 'aktif'
     ORDER BY k.tingkat, k.nama_kelas"
);

$stmt->execute([$id_admin]);
$kelas = $stmt->fetchAll();

// Ambil daftar siswa
$stmt = $pdo->prepare(
    "SELECT s.id_siswa, s.nis, s.nama_siswa,
            s.jenis_kelamin, s.tanggal_lahir,
            s.alamat, s.no_telepon,
            k.nama_kelas, k.tingkat, k.jurusan
     FROM siswa s
     INNER JOIN kelas k
        ON k.id_kelas = s.id_kelas
     INNER JOIN organisasi o
        ON o.id_organisasi = k.id_organisasi
     INNER JOIN admin_organisasi ao
        ON ao.id_organisasi = k.id_organisasi
     WHERE ao.id_admin = ?
       AND o.status = 'aktif'
     ORDER BY s.nama_siswa ASC"
);

$stmt->execute([$id_admin]);
$daftar = $stmt->fetchAll();

$nama_admin = htmlspecialchars(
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

    <title>Data Siswa - Sistem BK</title>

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

        .form-group textarea {
            resize: vertical;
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

        .empty-message {
            padding: 20px;
            background: #F8FAFC;
            border-radius: 8px;
            color: var(--gray);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .table-wrapper table {
            min-width: 950px;
        }

        .gender-label {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            background: #DBEAFE;
            color: #1D4ED8;
            font-size: 12px;
            font-weight: bold;
        }

        .gender-label.female {
            background: #FCE7F3;
            color: #BE185D;
        }

        .student-count {
            color: var(--gray);
            font-size: 13px;
            margin-bottom: 15px;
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

            .form-grid {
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

        <a href="data_siswa.php" class="active">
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
                <strong>Data Siswa</strong><br>
                <small>Manajemen informasi siswa</small>
            </div>

            <div>
                <strong><?= $nama_admin ?></strong><br>
                <small>Administrator</small>
            </div>

        </header>

        <div class="content">

            <div class="page-heading">
                <h1>Data Siswa</h1>
                <p>Kelola informasi siswa berdasarkan organisasi yang Anda kelola.</p>
            </div>

            <?php if ($pesan !== ""): ?>

                <div class="alert <?= $jenis_pesan === "sukses" ? "alert-success" : "alert-error" ?>">
                    <?= htmlspecialchars(
                        $pesan,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </div>

            <?php endif; ?>

            <section class="section-card">

                <h2>Tambah Data Siswa</h2>

                <?php if (count($kelas) === 0): ?>

                    <div class="empty-message">
                        Belum ada kelas pada organisasi Anda.
                        Tambahkan kelas terlebih dahulu.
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

                                <label for="nis">NIS</label>

                                <input
                                    type="text"
                                    id="nis"
                                    name="nis"
                                    maxlength="30"
                                    placeholder="Masukkan NIS siswa"
                                    required
                                >

                            </div>

                            <div class="form-group">

                                <label for="nama_siswa">Nama Siswa</label>

                                <input
                                    type="text"
                                    id="nama_siswa"
                                    name="nama_siswa"
                                    maxlength="150"
                                    placeholder="Masukkan nama lengkap"
                                    required
                                >

                            </div>

                            <div class="form-group">

                                <label for="jenis_kelamin">Jenis Kelamin</label>

                                <select
                                    id="jenis_kelamin"
                                    name="jenis_kelamin"
                                    required
                                >
                                    <option value="">
                                        -- Pilih Jenis Kelamin --
                                    </option>

                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>

                            </div>

                            <div class="form-group">

                                <label for="tanggal_lahir">Tanggal Lahir</label>

                                <input
                                    type="date"
                                    id="tanggal_lahir"
                                    name="tanggal_lahir"
                                >

                            </div>

                            <div class="form-group">

                                <label for="no_telepon">Nomor Telepon</label>

                                <input
                                    type="text"
                                    id="no_telepon"
                                    name="no_telepon"
                                    maxlength="20"
                                    placeholder="Masukkan nomor telepon"
                                >

                            </div>

                            <div class="form-group">

                                <label for="id_kelas">Kelas</label>

                                <select
                                    id="id_kelas"
                                    name="id_kelas"
                                    required
                                >

                                    <option value="">
                                        -- Pilih Kelas --
                                    </option>

                                    <?php foreach ($kelas as $item): ?>

                                        <option value="<?= (int) $item["id_kelas"] ?>">

                                            <?= htmlspecialchars(
                                                $item["tingkat"] . " - " .
                                                $item["nama_kelas"] . " (" .
                                                $item["jurusan"] . ")",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                        </div>

                        <div class="form-group">

                            <label for="alamat">Alamat</label>

                            <textarea
                                id="alamat"
                                name="alamat"
                                rows="3"
                                placeholder="Masukkan alamat siswa"
                            ></textarea>

                        </div>

                        <button type="submit" class="btn-submit">
                            + Simpan Data Siswa
                        </button>

                    </form>

                <?php endif; ?>

            </section>

            <section class="section-card">

                <h2>Daftar Siswa</h2>

                <p class="student-count">
                    Total siswa: <?= count($daftar) ?> orang
                </p>

                <?php if (count($daftar) === 0): ?>

                    <div class="empty-message">
                        Belum ada data siswa pada organisasi Anda.
                    </div>

                <?php else: ?>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Jenis Kelamin</th>
                                    <th>Kelas</th>
                                    <th>Jurusan</th>
                                    <th>Tanggal Lahir</th>
                                    <th>Alamat</th>
                                    <th>No. Telepon</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($daftar as $item): ?>

                                    <tr>

                                        <td>
                                            <?= (int) $item["id_siswa"] ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item["nis"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= htmlspecialchars(
                                                    $item["nama_siswa"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </strong>
                                        </td>

                                        <td>

                                            <?php if ($item["jenis_kelamin"] === "L"): ?>

                                                <span class="gender-label">
                                                    Laki-laki
                                                </span>

                                            <?php else: ?>

                                                <span class="gender-label female">
                                                    Perempuan
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item["tingkat"] . " " .
                                                $item["nama_kelas"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item["jurusan"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item["tanggal_lahir"] ?? "-",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item["alamat"] ?? "-",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $item["no_telepon"] ?? "-",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </section>

            <a href="dashboard_admin.php" class="back-link">
                ← Kembali ke Dashboard
            </a>

        </div>

    </main>

</div>

</body>
</html>