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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Permintaan tidak valid. Muat ulang halaman.");
    }

    $nama_kelas = trim($_POST["nama_kelas"] ?? "");
    $tingkat = trim($_POST["tingkat"] ?? "");
    $jurusan = trim($_POST["jurusan"] ?? "");
    $id_organisasi = filter_var(
        $_POST["id_organisasi"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $nama_kelas === "" ||
        $tingkat === "" ||
        !$id_organisasi ||
        strlen($nama_kelas) > 50 ||
        strlen($tingkat) > 20 ||
        strlen($jurusan) > 100
    ) {
        $pesan = "Data tidak valid. Periksa kembali formulir.";
    } else {
        $cek = $pdo->prepare(
            "SELECT o.id_organisasi
             FROM organisasi o
             INNER JOIN admin_organisasi ao
                ON ao.id_organisasi = o.id_organisasi
             WHERE ao.id_admin = ?
               AND o.id_organisasi = ?
               AND o.status = 'aktif'
             LIMIT 1"
        );

        $cek->execute([$id_admin, $id_organisasi]);

        if (!$cek->fetch()) {
            $pesan = "Anda tidak memiliki akses ke organisasi tersebut.";
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO kelas
                 (nama_kelas, tingkat, jurusan, id_organisasi)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $nama_kelas,
                $tingkat,
                $jurusan !== "" ? $jurusan : null,
                $id_organisasi
            ]);

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            header("Location: data_kelas.php?berhasil=1");
            exit;
        }
    }
}

if (isset($_GET["berhasil"])) {
    $pesan = "Data kelas berhasil ditambahkan.";
    $jenis_pesan = "sukses";
}

$stmt = $pdo->prepare(
    "SELECT o.id_organisasi, o.nama_organisasi
     FROM organisasi o
     INNER JOIN admin_organisasi ao
        ON ao.id_organisasi = o.id_organisasi
     WHERE ao.id_admin = ?
       AND o.status = 'aktif'
     ORDER BY o.nama_organisasi"
);

$stmt->execute([$id_admin]);
$organisasi = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT k.id_kelas, k.nama_kelas, k.tingkat,
            k.jurusan, o.nama_organisasi
     FROM kelas k
     INNER JOIN organisasi o
        ON o.id_organisasi = k.id_organisasi
     INNER JOIN admin_organisasi ao
        ON ao.id_organisasi = k.id_organisasi
     WHERE ao.id_admin = ?
     ORDER BY k.id_kelas DESC"
);

$stmt->execute([$id_admin]);
$daftar_kelas = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Kelas - Sistem BK</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            color: #374151;
            padding: 25px;
        }

        .container {
            max-width: 1150px;
            margin: auto;
        }

        /* HEADER */

        .header {
            background: linear-gradient(120deg, #1e3a8a, #2563eb);
            color: white;
            padding: 35px;
            border-radius: 16px;
            margin-bottom: 28px;
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.15);
        }

        .header h1 {
            font-size: 30px;
            margin-bottom: 12px;
        }

        .header p {
            font-size: 14px;
            line-height: 1.7;
            color: #e5e7eb;
        }

        .badge-admin {
            display: inline-block;
            margin-top: 18px;
            padding: 8px 16px;
            background: #dc3545;
            color: white;
            border-radius: 30px;
            font-size: 12px;
            font-weight: bold;
        }

        /* JUDUL */

        .section-title {
            margin-bottom: 18px;
        }

        .section-title h2 {
            color: #1e3a8a;
            font-size: 22px;
            margin-bottom: 7px;
        }

        .section-title p {
            color: #6b7280;
            font-size: 14px;
        }

        /* CARD */

        .card {
            background: white;
            padding: 25px;
            border-radius: 13px;
            margin-bottom: 25px;
            border: 1px solid #e5e7eb;
            border-top: 4px solid #2563eb;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .card h3 {
            color: #1e3a8a;
            font-size: 19px;
            margin-bottom: 22px;
        }

        /* FORM */

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 8px;
            color: #374151;
        }

        input, select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
            color: #374151;
            outline: none;
            transition: 0.2s;
        }

        input:focus, select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
        }

        /* BUTTON */

        button {
            background: #2563eb;
            color: white;
            padding: 12px 22px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: 0.2s;
        }

        button:hover {
            background: #1e40af;
        }

        /* ALERT */

        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .alert.sukses {
            background: #dcfce7;
            color: #166534;
            border-left: 4px solid #16a34a;
        }

        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #dc2626;
        }

        .peringatan {
            background: #f3f4f6;
            border-left: 4px solid #dc3545;
            padding: 16px;
            border-radius: 8px;
            color: #4b5563;
            font-size: 14px;
        }

        /* TABLE */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        thead {
            background: #1e3a8a;
            color: white;
        }

        th {
            padding: 15px 13px;
            text-align: left;
            font-size: 13px;
        }

        td {
            padding: 14px 13px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        tbody tr:hover {
            background: #eff6ff;
        }

        .tingkat {
            display: inline-block;
            background: #dbeafe;
            color: #1e40af;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
        }

        .kosong {
            text-align: center;
            padding: 25px;
            color: #6b7280;
        }

        /* FOOTER */

        .footer {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
            padding-bottom: 20px;
        }

        .footer a {
            display: inline-block;
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-kembali {
            background: #2563eb;
            color: white;
        }

        .btn-logout {
            background: #dc3545;
            color: white;
        }

        .footer a:hover {
            opacity: 0.85;
        }

        /* RESPONSIVE */

        @media (max-width: 600px) {
            body {
                padding: 13px;
            }

            .header {
                padding: 25px 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            .card {
                padding: 18px;
            }

            .footer {
                flex-direction: column;
            }

            .footer a {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- HEADER -->
    <div class="header">
        <h1>Data Kelas</h1>

        <p>
            Kelola informasi kelas, tingkat pendidikan,
            jurusan, dan organisasi pada Sistem Informasi BK.
        </p>

        <span class="badge-admin">ADMINISTRATOR</span>
    </div>

    <!-- NOTIFIKASI -->
    <?php if ($pesan !== ""): ?>
        <div class="alert <?= $jenis_pesan ?>">
            <?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <!-- FORM TAMBAH KELAS -->
    <div class="section-title">
        <h2>Menu Pengelolaan Kelas</h2>
        <p>Tambahkan informasi kelas baru melalui formulir berikut.</p>
    </div>

    <div class="card">

        <h3>+ Tambah Kelas</h3>

        <?php if (count($organisasi) === 0): ?>

            <div class="peringatan">
                Akun Anda belum ditugaskan ke organisasi aktif.
                Silakan hubungi Super Admin.
            </div>

        <?php else: ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                >

                <div class="form-group">
                    <label for="nama_kelas">Nama Kelas</label>

                    <input
                        type="text"
                        id="nama_kelas"
                        name="nama_kelas"
                        maxlength="50"
                        placeholder="Contoh: XI PPLG 1"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="tingkat">Tingkat Pendidikan</label>

                    <select id="tingkat" name="tingkat" required>
                        <option value="">-- Pilih Tingkat --</option>
                        <option value="X">X</option>
                        <option value="XI">XI</option>
                        <option value="XII">XII</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jurusan">Jurusan</label>

                    <input
                        type="text"
                        id="jurusan"
                        name="jurusan"
                        maxlength="100"
                        placeholder="Contoh: PPLG"
                    >
                </div>

                <div class="form-group">
                    <label for="id_organisasi">Organisasi</label>

                    <select
                        id="id_organisasi"
                        name="id_organisasi"
                        required
                    >
                        <option value="">-- Pilih Organisasi --</option>

                        <?php foreach ($organisasi as $item): ?>
                            <option value="<?= (int) $item["id_organisasi"] ?>">
                                <?= htmlspecialchars(
                                    $item["nama_organisasi"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <button type="submit">
                    Simpan Kelas
                </button>

            </form>

        <?php endif; ?>

    </div>

    <!-- DAFTAR KELAS -->
    <div class="section-title">
        <h2>Daftar Kelas</h2>
        <p>Informasi seluruh kelas dari organisasi yang ditugaskan kepada Anda.</p>
    </div>

    <div class="card">

        <h3>Data Kelas Terdaftar</h3>

        <?php if (count($daftar_kelas) === 0): ?>

            <div class="kosong">
                Belum ada data kelas untuk organisasi Anda.
            </div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Kelas</th>
                            <th>Tingkat</th>
                            <th>Jurusan</th>
                            <th>Organisasi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($daftar_kelas as $item): ?>

                            <tr>

                                <td>
                                    <?= (int) $item["id_kelas"] ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $item["nama_kelas"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="tingkat">
                                        <?= htmlspecialchars(
                                            $item["tingkat"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $item["jurusan"] ?? "",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $item["nama_organisasi"],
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

    </div>

    <!-- FOOTER -->
    <div class="footer">

        <a href="dashboard_admin.php" class="btn-kembali">
            ← Kembali ke Dashboard
        </a>

        <a href="logout.php" class="btn-logout">
            Logout
        </a>

    </div>

</div>

</body>
</html>