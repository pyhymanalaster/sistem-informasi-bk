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

$status_valid = [
    "dijadwalkan",
    "selesai",
    "dibatalkan"
];

// Proses form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Permintaan tidak valid. Muat ulang halaman.");
    }

    $aksi = $_POST["aksi"] ?? "";

    // Mengubah status konseling
    if ($aksi === "ubah_status") {

        $id_konseling = filter_var(
            $_POST["id_konseling"] ?? null,
            FILTER_VALIDATE_INT
        );

        $status = $_POST["status"] ?? "";

        if (
            !$id_konseling ||
            !in_array($status, $status_valid, true)
        ) {
            $pesan = "Data perubahan status tidak valid.";
        } else {

            $cek = $pdo->prepare(
                "SELECT jk.id_konseling
                 FROM jadwal_konseling jk
                 INNER JOIN siswa s
                    ON s.id_siswa = jk.id_siswa
                 INNER JOIN kelas k
                    ON k.id_kelas = s.id_kelas
                 INNER JOIN organisasi o
                    ON o.id_organisasi = k.id_organisasi
                 INNER JOIN admin_organisasi ao
                    ON ao.id_organisasi = k.id_organisasi
                 WHERE jk.id_konseling = ?
                   AND ao.id_admin = ?
                   AND o.status = 'aktif'
                 LIMIT 1"
            );

            $cek->execute([$id_konseling, $id_admin]);

            if (!$cek->fetch()) {
                $pesan = "Jadwal tidak ditemukan atau bukan milik organisasi Anda.";
            } else {

                $update = $pdo->prepare(
                    "UPDATE jadwal_konseling
                     SET status = ?
                     WHERE id_konseling = ?"
                );

                $update->execute([
                    $status,
                    $id_konseling
                ]);

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: data_konseling.php?status_berhasil=1");
                exit;
            }
        }

    } else {

        // Proses tambah jadwal konseling
        $id_siswa = filter_var(
            $_POST["id_siswa"] ?? null,
            FILTER_VALIDATE_INT
        );

        $tanggal = trim($_POST["tanggal_konseling"] ?? "");
        $waktu = trim($_POST["waktu_konseling"] ?? "");
        $topik = trim($_POST["topik"] ?? "");
        $catatan = trim($_POST["catatan"] ?? "");

        // Validasi tanggal
        $date = DateTime::createFromFormat("!Y-m-d", $tanggal);

        $tanggal_valid = $date &&
            $date->format("Y-m-d") === $tanggal;

        // Validasi waktu
        $waktu_valid = preg_match(
            '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
            $waktu
        );

        if (
            !$id_siswa ||
            !$tanggal_valid ||
            !$waktu_valid ||
            $topik === ""
        ) {
            $pesan = "Periksa kembali data jadwal konseling.";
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

                // Menyimpan jadwal konseling
                $stmt = $pdo->prepare(
                    "INSERT INTO jadwal_konseling
                    (
                        id_siswa,
                        id_admin,
                        tanggal_konseling,
                        waktu_konseling,
                        topik,
                        catatan,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $id_siswa,
                    $id_admin,
                    $tanggal,
                    $waktu,
                    $topik,
                    $catatan !== "" ? $catatan : null,
                    "dijadwalkan"
                ]);

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: data_konseling.php?berhasil=1");
                exit;
            }
        }
    }
}

// Pesan berhasil
if (isset($_GET["berhasil"])) {
    $pesan = "Jadwal konseling berhasil ditambahkan.";
    $jenis_pesan = "sukses";
}

if (isset($_GET["status_berhasil"])) {
    $pesan = "Status konseling berhasil diperbarui.";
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

// Mengambil daftar jadwal konseling
$stmt = $pdo->prepare(
    "SELECT
        jk.id_konseling,
        jk.tanggal_konseling,
        jk.waktu_konseling,
        jk.topik,
        jk.catatan,
        jk.status,
        s.nis,
        s.nama_siswa,
        k.nama_kelas,
        u.nama AS nama_admin
     FROM jadwal_konseling jk
     INNER JOIN siswa s
        ON s.id_siswa = jk.id_siswa
     INNER JOIN kelas k
        ON k.id_kelas = s.id_kelas
     INNER JOIN organisasi o
        ON o.id_organisasi = k.id_organisasi
     INNER JOIN admin_organisasi ao
        ON ao.id_organisasi = k.id_organisasi
     LEFT JOIN `users` u
        ON u.id_user = jk.id_admin
     WHERE ao.id_admin = ?
       AND o.status = 'aktif'
     ORDER BY jk.tanggal_konseling DESC,
              jk.waktu_konseling DESC"
);

$stmt->execute([$id_admin]);
$daftar = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Jadwal Konseling - Sistem BK</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f4f9;
            color: #333;
            padding: 25px;
        }

        .container {
            max-width: 1250px;
            margin: auto;
        }

        .header {
            background: linear-gradient(135deg, #174a8b, #2878c7);
            color: white;
            padding: 30px;
            border-radius: 14px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .header h1 {
            font-size: 27px;
            margin-bottom: 10px;
        }

        .header p {
            color: #e4efff;
            line-height: 1.6;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 13px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .card h2 {
            color: #174a8b;
            font-size: 21px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e8edf5;
        }

        .pesan {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .pesan.sukses {
            background: #e4f7ec;
            color: #16743b;
            border-left: 5px solid #28a45a;
        }

        .pesan.error {
            background: #ffe8e8;
            color: #bd2525;
            border-left: 5px solid #d93636;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            font-weight: bold;
            margin-bottom: 8px;
            color: #444;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #ccd4df;
            border-radius: 7px;
            font-size: 14px;
            background: #fff;
            outline: none;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #2878c7;
            box-shadow: 0 0 0 3px rgba(40, 120, 199, 0.12);
        }

        textarea {
            resize: vertical;
            min-height: 85px;
        }

        button {
            border: none;
            border-radius: 7px;
            padding: 11px 18px;
            background: #1762ad;
            color: white;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        button:hover {
            background: #10477f;
        }

        .btn-simpan {
            margin-top: 20px;
            background: #1762ad;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
            font-size: 13px;
        }

        thead {
            background: #174a8b;
            color: white;
        }

        th,
        td {
            padding: 13px 11px;
            border: 1px solid #e1e6ed;
            text-align: left;
            vertical-align: top;
        }

        tbody tr:nth-child(even) {
            background: #f6f8fb;
        }

        tbody tr:hover {
            background: #edf4fc;
        }

        td form {
            display: flex;
            gap: 7px;
            min-width: 190px;
        }

        td form select {
            min-width: 115px;
            padding: 8px;
        }

        td form button {
            padding: 8px 12px;
            background: #d93636;
        }

        td form button:hover {
            background: #b92323;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status.dijadwalkan {
            background: #e1efff;
            color: #15569a;
        }

        .status.selesai {
            background: #ddf5e6;
            color: #18733b;
        }

        .status.dibatalkan {
            background: #ffe1e1;
            color: #b32626;
        }

        .kosong {
            padding: 18px;
            background: #f4f6f9;
            border-radius: 8px;
            color: #666;
            text-align: center;
        }

        .footer-link {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin: 20px 0;
        }

        .footer-link a {
            text-decoration: none;
            padding: 11px 17px;
            border-radius: 7px;
            color: white;
            background: #1762ad;
            font-weight: bold;
        }

        .footer-link a.logout {
            background: #d93636;
        }

        .footer-link a:hover {
            opacity: 0.85;
        }

        @media (max-width: 700px) {
            body {
                padding: 13px;
            }

            .header {
                padding: 22px;
            }

            .header h1 {
                font-size: 22px;
            }

            .card {
                padding: 17px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Jadwal Konseling Siswa</h1>
        <p>
            Pengelolaan jadwal konseling berdasarkan
            organisasi yang ditugaskan kepada Admin.
        </p>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="pesan <?= $jenis_pesan ?>">
            <?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <h2>Tambah Jadwal Konseling</h2>

        <?php if (count($siswa) === 0): ?>

            <div class="kosong">
                Belum ada siswa pada organisasi Anda.
                Tambahkan siswa terlebih dahulu.
            </div>

        <?php else: ?>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                <input type="hidden"
                       name="aksi"
                       value="tambah">

                <div class="form-grid">

                    <div class="form-group full">
                        <label for="id_siswa">Nama Siswa</label>

                        <select id="id_siswa" name="id_siswa" required>
                            <option value="">-- Pilih Siswa --</option>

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
                        <label for="tanggal_konseling">Tanggal Konseling</label>
                        <input type="date"
                               id="tanggal_konseling"
                               name="tanggal_konseling"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="waktu_konseling">Waktu Konseling</label>
                        <input type="time"
                               id="waktu_konseling"
                               name="waktu_konseling"
                               required>
                    </div>

                    <div class="form-group full">
                        <label for="topik">Topik Konseling</label>
                        <textarea id="topik"
                                  name="topik"
                                  rows="3"
                                  placeholder="Masukkan topik konseling..."
                                  required></textarea>
                    </div>

                    <div class="form-group full">
                        <label for="catatan">Catatan Konseling</label>
                        <textarea id="catatan"
                                  name="catatan"
                                  rows="4"
                                  placeholder="Masukkan catatan tambahan..."></textarea>
                    </div>

                </div>

                <button type="submit" class="btn-simpan">
                    Simpan Jadwal
                </button>

            </form>

        <?php endif; ?>

    </div>

    <div class="card">

        <h2>Daftar Jadwal Konseling</h2>

        <?php if (count($daftar) === 0): ?>

            <div class="kosong">
                Belum ada jadwal konseling.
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
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Topik</th>
                            <th>Catatan</th>
                            <th>Admin</th>
                            <th>Status</th>
                            <th>Ubah Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($daftar as $item): ?>

                            <tr>

                                <td>
                                    <?= (int) $item["id_konseling"] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item["nis"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item["nama_siswa"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item["nama_kelas"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item["tanggal_konseling"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($item["waktu_konseling"], 0, 5), ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= nl2br(htmlspecialchars($item["topik"], ENT_QUOTES, "UTF-8")) ?>
                                </td>

                                <td>
                                    <?= nl2br(htmlspecialchars($item["catatan"] ?? "-", ENT_QUOTES, "UTF-8")) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item["nama_admin"] ?? "-", ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <span class="status <?= htmlspecialchars($item["status"], ENT_QUOTES, "UTF-8") ?>">
                                        <?= htmlspecialchars($item["status"], ENT_QUOTES, "UTF-8") ?>
                                    </span>
                                </td>

                                <td>

                                    <form method="POST">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                                        <input type="hidden"
                                               name="aksi"
                                               value="ubah_status">

                                        <input type="hidden"
                                               name="id_konseling"
                                               value="<?= (int) $item["id_konseling"] ?>">

                                        <select name="status" required>

                                            <option value="dijadwalkan"
                                                <?= $item["status"] === "dijadwalkan" ? "selected" : "" ?>>
                                                Dijadwalkan
                                            </option>

                                            <option value="selesai"
                                                <?= $item["status"] === "selesai" ? "selected" : "" ?>>
                                                Selesai
                                            </option>

                                            <option value="dibatalkan"
                                                <?= $item["status"] === "dibatalkan" ? "selected" : "" ?>>
                                                Dibatalkan
                                            </option>

                                        </select>

                                        <button type="submit">Simpan</button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

    <div class="footer-link">
        <a href="dashboard_admin.php">Kembali ke Dashboard</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>

</div>

</body>
</html>