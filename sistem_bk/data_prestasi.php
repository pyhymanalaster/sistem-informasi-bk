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

// CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Proses tambah prestasi
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Permintaan tidak valid. Muat ulang halaman.");
    }

    $id_siswa = filter_var(
        $_POST["id_siswa"] ?? null,
        FILTER_VALIDATE_INT
    );

    $nama_prestasi = trim($_POST["nama_prestasi"] ?? "");
    $tingkat = trim($_POST["tingkat_prestasi"] ?? "");
    $tanggal = trim($_POST["tanggal_prestasi"] ?? "");
    $keterangan = trim($_POST["keterangan"] ?? "");

    // Validasi tanggal
    $date = DateTime::createFromFormat("!Y-m-d", $tanggal);

    $tanggal_valid = $date &&
        $date->format("Y-m-d") === $tanggal;

    // Pilihan tingkat prestasi
    $tingkat_valid = [
        "Sekolah",
        "Kecamatan",
        "Kabupaten/Kota",
        "Provinsi",
        "Nasional",
        "Internasional"
    ];

    // Validasi seluruh input
    if (
        !$id_siswa ||
        $nama_prestasi === "" ||
        strlen($nama_prestasi) > 150 ||
        !in_array($tingkat, $tingkat_valid, true) ||
        !$tanggal_valid
    ) {

        $pesan = "Periksa kembali data prestasi. Pastikan semua data valid.";

    } else {

        // Memastikan siswa berada dalam organisasi Admin
        $cek = $pdo->prepare(
            "SELECT s.id_siswa
             FROM siswa s
             INNER JOIN kelas k
                ON k.id_kelas = s.id_kelas
             INNER JOIN organisasi o
                ON o.id_organisasi = k.id_organisasi
             INNER JOIN admin_organisasi ao
                ON ao.id_organisasi = k.id_organisasi
             WHERE s.id_siswa = ?
               AND ao.id_admin = ?
               AND o.status = 'aktif'
             LIMIT 1"
        );

        $cek->execute([$id_siswa, $id_admin]);

        if (!$cek->fetch()) {

            $pesan = "Siswa tidak ditemukan atau berada di luar organisasi Anda.";

        } else {

            // Menyimpan data prestasi
            $stmt = $pdo->prepare(
                "INSERT INTO prestasi
                (
                    id_siswa,
                    id_admin,
                    nama_prestasi,
                    tingkat_prestasi,
                    tanggal_prestasi,
                    keterangan
                )
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $id_siswa,
                $id_admin,
                $nama_prestasi,
                $tingkat,
                $tanggal,
                $keterangan !== "" ? $keterangan : null
            ]);

            // Perbarui CSRF Token
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            header("Location: data_prestasi.php?berhasil=1");
            exit;
        }
    }
}

// Pesan berhasil
if (isset($_GET["berhasil"])) {
    $pesan = "Data prestasi berhasil ditambahkan.";
    $jenis_pesan = "sukses";
}

// Mengambil daftar siswa
$stmt = $pdo->prepare(
    "SELECT
        s.id_siswa,
        s.nis,
        s.nama_siswa,
        k.nama_kelas
     FROM siswa s
     INNER JOIN kelas k
        ON k.id_kelas = s.id_kelas
     INNER JOIN organisasi o
        ON o.id_organisasi = k.id_organisasi
     INNER JOIN admin_organisasi ao
        ON ao.id_organisasi = k.id_organisasi
     WHERE ao.id_admin = ?
       AND o.status = 'aktif'
     ORDER BY s.nama_siswa"
);

$stmt->execute([$id_admin]);
$siswa = $stmt->fetchAll();

// Mengambil daftar prestasi
$stmt = $pdo->prepare(
    "SELECT
        p.id_prestasi,
        p.id_admin,
        p.nama_prestasi,
        p.tingkat_prestasi,
        p.tanggal_prestasi,
        p.keterangan,
        s.nis,
        s.nama_siswa,
        k.nama_kelas,
        u.nama AS nama_admin
     FROM prestasi p
     INNER JOIN siswa s
        ON s.id_siswa = p.id_siswa
     INNER JOIN kelas k
        ON k.id_kelas = s.id_kelas
     INNER JOIN organisasi o
        ON o.id_organisasi = k.id_organisasi
     INNER JOIN admin_organisasi ao
        ON ao.id_organisasi = k.id_organisasi
     LEFT JOIN `users` u
        ON u.id_user = p.id_admin
     WHERE ao.id_admin = ?
       AND o.status = 'aktif'
     ORDER BY p.id_prestasi DESC"
);

$stmt->execute([$id_admin]);
$daftar = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Data Prestasi - Sistem BK</title>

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
            max-width: 1200px;
            margin: auto;
        }

        /* HEADER */

        .header {
            background: linear-gradient(120deg, #1e3a8a, #2563eb);
            color: white;
            padding: 35px;
            border-radius: 16px;
            margin-bottom: 28px;
            box-shadow: 0 5px 15px rgba(37,99,235,0.15);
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

        /* SECTION */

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

        input, select, textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            background: white;
            color: #374151;
            outline: none;
            transition: 0.2s;
        }

        textarea {
            resize: vertical;
            min-height: 90px;
        }

        input:focus,
        select:focus,
        textarea:focus {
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
            min-width: 1050px;
        }

        thead {
            background: #1e3a8a;
            color: white;
        }

        th {
            padding: 15px 13px;
            text-align: left;
            font-size: 13px;
            white-space: nowrap;
        }

        td {
            padding: 14px 13px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
            line-height: 1.5;
        }

        tbody tr:hover {
            background: #eff6ff;
        }

        /* BADGE TINGKAT PRESTASI */

        .tingkat {
            display: inline-block;
            background: #dbeafe;
            color: #1e40af;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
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

        <h1>Data Prestasi Siswa</h1>

        <p>
            Catat, kelola, dan pantau informasi prestasi
            siswa melalui Sistem Informasi Bimbingan Konseling.
        </p>

        <span class="badge-admin">
            ADMINISTRATOR
        </span>

    </div>


    <!-- NOTIFIKASI -->

    <?php if ($pesan !== ""): ?>

        <div class="alert <?= $jenis_pesan ?>">

            <?= htmlspecialchars(
                $pesan,
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>

    <?php endif; ?>


    <!-- FORM PRESTASI -->

    <div class="section-title">

        <h2>Menu Pengelolaan Prestasi</h2>

        <p>
            Masukkan informasi prestasi yang diperoleh siswa.
        </p>

    </div>


    <div class="card">

        <h3>+ Tambah Prestasi Siswa</h3>

        <?php if (count($siswa) === 0): ?>

            <div class="peringatan">

                Belum ada siswa pada organisasi Anda.
                Tambahkan siswa terlebih dahulu.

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

                <div class="form-group">

                    <label for="id_siswa">
                        Nama Siswa
                    </label>

                    <select
                        id="id_siswa"
                        name="id_siswa"
                        required
                    >

                        <option value="">
                            -- Pilih Siswa --
                        </option>

                        <?php foreach ($siswa as $item): ?>

                            <option value="<?= (int) $item["id_siswa"] ?>">

                                <?= htmlspecialchars(
                                    $item["nis"] . " - " .
                                    $item["nama_siswa"] . " (" .
                                    $item["nama_kelas"] . ")",
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="nama_prestasi">
                        Nama Prestasi
                    </label>

                    <input
                        type="text"
                        id="nama_prestasi"
                        name="nama_prestasi"
                        maxlength="150"
                        placeholder="Contoh: Juara 1 Lomba Pidato"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="tingkat_prestasi">
                        Tingkat Prestasi
                    </label>

                    <select
                        id="tingkat_prestasi"
                        name="tingkat_prestasi"
                        required
                    >

                        <option value="">
                            -- Pilih Tingkat Prestasi --
                        </option>

                        <option value="Sekolah">
                            Sekolah
                        </option>

                        <option value="Kecamatan">
                            Kecamatan
                        </option>

                        <option value="Kabupaten/Kota">
                            Kabupaten/Kota
                        </option>

                        <option value="Provinsi">
                            Provinsi
                        </option>

                        <option value="Nasional">
                            Nasional
                        </option>

                        <option value="Internasional">
                            Internasional
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label for="tanggal_prestasi">
                        Tanggal Prestasi
                    </label>

                    <input
                        type="date"
                        id="tanggal_prestasi"
                        name="tanggal_prestasi"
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
                        rows="3"
                        placeholder="Masukkan keterangan prestasi siswa..."
                    ></textarea>

                </div>


                <button type="submit">
                    Simpan Prestasi
                </button>

            </form>

        <?php endif; ?>

    </div>


    <!-- DAFTAR PRESTASI -->

    <div class="section-title">

        <h2>Daftar Prestasi Siswa</h2>

        <p>
            Informasi prestasi siswa yang telah tercatat.
        </p>

    </div>


    <div class="card">

        <h3>Data Prestasi Terdaftar</h3>

        <?php if (count($daftar) === 0): ?>

            <div class="kosong">
                Belum ada data prestasi.
            </div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Nama Prestasi</th>
                            <th>Tingkat</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Dicatat Oleh</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($daftar as $item): ?>

                            <tr>

                                <td>
                                    <?= (int) $item["id_prestasi"] ?>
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
                                    <?= htmlspecialchars(
                                        $item["nama_kelas"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $item["nama_prestasi"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <span class="tingkat">
                                        <?= htmlspecialchars(
                                            $item["tingkat_prestasi"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $item["tanggal_prestasi"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $item["keterangan"] ?? "-",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $item["nama_admin"] ?? "-",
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

        <a
            href="dashboard_admin.php"
            class="btn-kembali"
        >
            ← Kembali ke Dashboard
        </a>

        <a
            href="logout.php"
            class="btn-logout"
        >
            Logout
        </a>

    </div>

</div>

</body>
</html>