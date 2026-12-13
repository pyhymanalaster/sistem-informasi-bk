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

// Proses tambah pelanggaran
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

    $jenis = trim($_POST["jenis_pelanggaran"] ?? "");
    $tanggal = trim($_POST["tanggal_pelanggaran"] ?? "");
    $keterangan = trim($_POST["keterangan"] ?? "");

    $poin = filter_var(
        $_POST["poin"] ?? null,
        FILTER_VALIDATE_INT
    );

    $sanksi = $_POST["sanksi"] ?? "";
    $tindak_lanjut = trim($_POST["tindak_lanjut"] ?? "");

    $guruBK_id = $id_admin;

    // Validasi tanggal
    $date = DateTime::createFromFormat("!Y-m-d", $tanggal);

    $tanggal_valid = $date &&
        $date->format("Y-m-d") === $tanggal;

    // Validasi input
    if (
        !$id_siswa ||
        $jenis === "" ||
        strlen($jenis) > 150 ||
        !$tanggal_valid ||
        $poin === false ||
        $poin < 0 ||
        $poin > 1000 ||
        !in_array($sanksi, ["Ringan", "Sedang", "Berat"], true)
    ) {

        $pesan = "Periksa kembali data pelanggaran. Pastikan semua data valid.";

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

            // Simpan data pelanggaran
            $stmt = $pdo->prepare(
                "INSERT INTO pelanggaran
                (
                    id_siswa,
                    id_admin,
                    guruBK_id,
                    jenis_pelanggaran,
                    tanggal_pelanggaran,
                    keterangan,
                    poin,
                    sanksi,
                    tindak_lanjut
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $id_siswa,
                $id_admin,
                $guruBK_id,
                $jenis,
                $tanggal,
                $keterangan !== "" ? $keterangan : null,
                $poin,
                $sanksi,
                $tindak_lanjut !== "" ? $tindak_lanjut : null
            ]);

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            header("Location: data_pelanggaran.php?berhasil=1");
            exit;
        }
    }
}

// Pesan berhasil
if (isset($_GET["berhasil"])) {
    $pesan = "Data pelanggaran berhasil ditambahkan.";
    $jenis_pesan = "sukses";
}

// Mengambil daftar siswa
$stmt = $pdo->prepare(
    "SELECT s.id_siswa, s.nis, s.nama_siswa, k.nama_kelas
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

// Mengambil daftar pelanggaran
$stmt = $pdo->prepare(
    "SELECT
        p.id_pelanggaran,
        p.id_admin,
        p.guruBK_id,
        p.jenis_pelanggaran,
        p.tanggal_pelanggaran,
        p.keterangan,
        p.poin,
        p.sanksi,
        p.tindak_lanjut,
        s.nis,
        s.nama_siswa,
        k.nama_kelas,
        u.nama AS nama_guru_bk
     FROM pelanggaran p
     INNER JOIN siswa s
        ON s.id_siswa = p.id_siswa
     INNER JOIN kelas k
        ON k.id_kelas = s.id_kelas
     INNER JOIN organisasi o
        ON o.id_organisasi = k.id_organisasi
     INNER JOIN admin_organisasi ao
        ON ao.id_organisasi = k.id_organisasi
     LEFT JOIN `users` u
        ON u.id_user = p.guruBK_id
     WHERE ao.id_admin = ?
       AND o.status = 'aktif'
     ORDER BY p.id_pelanggaran DESC"
);

$stmt->execute([$id_admin]);
$daftar = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pelanggaran - Sistem BK</title>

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
            max-width: 1250px;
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
            min-width: 1200px;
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

        /* BADGE SANKSI */

        .sanksi {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .ringan {
            background: #dbeafe;
            color: #1e40af;
        }

        .sedang {
            background: #fef3c7;
            color: #92400e;
        }

        .berat {
            background: #fee2e2;
            color: #991b1b;
        }

        /* POIN */

        .poin {
            display: inline-block;
            background: #f3f4f6;
            color: #374151;
            padding: 6px 10px;
            border-radius: 6px;
            font-weight: bold;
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

        <h1>Data Pelanggaran Siswa</h1>

        <p>
            Catat, kelola, dan pantau informasi pelanggaran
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


    <!-- FORM PELANGGARAN -->

    <div class="section-title">

        <h2>Menu Pengelolaan Pelanggaran</h2>

        <p>
            Masukkan informasi pelanggaran siswa melalui formulir berikut.
        </p>

    </div>


    <div class="card">

        <h3>+ Tambah Pelanggaran</h3>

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
                        Pilih Siswa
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

                    <label for="jenis_pelanggaran">
                        Jenis Pelanggaran
                    </label>

                    <input
                        type="text"
                        id="jenis_pelanggaran"
                        name="jenis_pelanggaran"
                        maxlength="150"
                        placeholder="Contoh: Terlambat masuk sekolah"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="tanggal_pelanggaran">
                        Tanggal Pelanggaran
                    </label>

                    <input
                        type="date"
                        id="tanggal_pelanggaran"
                        name="tanggal_pelanggaran"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="poin">
                        Poin Pelanggaran
                    </label>

                    <input
                        type="number"
                        id="poin"
                        name="poin"
                        min="0"
                        max="1000"
                        value="0"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="sanksi">
                        Tingkat Sanksi
                    </label>

                    <select
                        id="sanksi"
                        name="sanksi"
                        required
                    >

                        <option value="">
                            -- Pilih Tingkat Sanksi --
                        </option>

                        <option value="Ringan">
                            Ringan
                        </option>

                        <option value="Sedang">
                            Sedang
                        </option>

                        <option value="Berat">
                            Berat
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label for="keterangan">
                        Keterangan
                    </label>

                    <textarea
                        id="keterangan"
                        name="keterangan"
                        rows="3"
                        placeholder="Masukkan keterangan pelanggaran..."
                    ></textarea>

                </div>


                <div class="form-group">

                    <label for="tindak_lanjut">
                        Tindak Lanjut
                    </label>

                    <textarea
                        id="tindak_lanjut"
                        name="tindak_lanjut"
                        rows="3"
                        placeholder="Masukkan tindakan atau tindak lanjut..."
                    ></textarea>

                </div>


                <button type="submit">
                    Simpan Pelanggaran
                </button>

            </form>

        <?php endif; ?>

    </div>


    <!-- DAFTAR PELANGGARAN -->

    <div class="section-title">

        <h2>Daftar Pelanggaran</h2>

        <p>
            Riwayat pelanggaran siswa yang tercatat
            pada organisasi Anda.
        </p>

    </div>


    <div class="card">

        <h3>Data Pelanggaran Terdaftar</h3>

        <?php if (count($daftar) === 0): ?>

            <div class="kosong">
                Belum ada data pelanggaran.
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
                            <th>Jenis Pelanggaran</th>
                            <th>Tanggal</th>
                            <th>Poin</th>
                            <th>Sanksi</th>
                            <th>Keterangan</th>
                            <th>Tindak Lanjut</th>
                            <th>Nama Guru BK</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($daftar as $item): ?>

                            <tr>

                                <td>
                                    <?= (int) $item["id_pelanggaran"] ?>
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
                                        $item["jenis_pelanggaran"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $item["tanggal_pelanggaran"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <span class="poin">
                                        <?= (int) $item["poin"] ?>
                                    </span>
                                </td>

                                <td>

                                    <?php
                                    $kelas_sanksi = strtolower(
                                        $item["sanksi"] ?? ""
                                    );
                                    ?>

                                    <span class="sanksi <?= htmlspecialchars(
                                        $kelas_sanksi,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>">

                                        <?= htmlspecialchars(
                                            $item["sanksi"] ?? "-",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </span>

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
                                        $item["tindak_lanjut"] ?? "-",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $item["nama_guru_bk"] ?? "-",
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