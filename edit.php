<?php

require_once 'config/database.php';

$db = new Database();
$error_message = "";
$success_message = "";
$mhs = null;

$current_year = intval(date('Y'));

$nim_get = isset($_GET['nim']) ? trim($_GET['nim']) : '';

if (empty($nim_get) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header("Location: index.php?status=error&message=" . urlencode("NIM tidak valid untuk proses edit!"));
    exit();
}

try {
    $conn = $db->getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $select_sql = "SELECT * FROM `mahasiswa` WHERE `nim` = ?";
        $stmt_select = $conn->prepare($select_sql);

        if ($stmt_select) {
            $stmt_select->bind_param("s", $nim_get);
            $stmt_select->execute();
            $result = $stmt_select->get_result();

            if ($result->num_rows === 0) {
                $stmt_select->close();
                $conn->close();
                header("Location: index.php?status=error&message=" . urlencode("Mahasiswa dengan NIM '$nim_get' tidak ditemukan!"));
                exit();
            }

            $mhs = $result->fetch_assoc();
            $stmt_select->close();
        } else {
            throw new Exception("Gagal mengambil data mahasiswa: " . $conn->error);
        }
    }
} catch (Exception $e) {
    $error_message = "Koneksi database bermasalah: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = isset($_POST['nim']) ? trim($_POST['nim']) : '';
    $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $jurusan = isset($_POST['jurusan']) ? trim($_POST['jurusan']) : '';
    $angkatan = isset($_POST['angkatan']) ? intval($_POST['angkatan']) : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'Aktif';

    $mhs = [
        'nim' => $nim,
        'nama' => $nama,
        'email' => $email,
        'jurusan' => $jurusan,
        'angkatan' => $angkatan,
        'status' => $status
    ];

    // Validasi input
    if (empty($nama) || empty($email) || empty($jurusan) || empty($angkatan) || empty($status)) {
        $error_message = "Semua bidang input wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid!";
    } elseif ($angkatan < 2015 || $angkatan > $current_year + 1) {
        $error_message = "Tahun angkatan tidak realistis (rentang valid: 2015 - " . ($current_year + 1) . ")!";
    } else {
        try {
            $conn = $db->getConnection();

            $check_email_sql = "SELECT `nim` FROM `mahasiswa` WHERE `email` = ? AND `nim` != ?";
            $stmt_check = $conn->prepare($check_email_sql);

            if ($stmt_check) {
                $stmt_check->bind_param("ss", $email, $nim);
                $stmt_check->execute();
                $stmt_check->store_result();

                if ($stmt_check->num_rows > 0) {
                    $error_message = "Email '<strong>$email</strong>' sudah digunakan oleh mahasiswa lain!";
                }
                $stmt_check->close();
            } else {
                throw new Exception("Gagal menyiapkan validasi silang Email: " . $conn->error);
            }

            if (empty($error_message)) {
                $update_sql = "UPDATE `mahasiswa` SET `nama` = ?, `email` = ?, `jurusan` = ?, `angkatan` = ?, `status` = ? WHERE `nim` = ?";
                $stmt_update = $conn->prepare($update_sql);

                if ($stmt_update) {
                    $stmt_update->bind_param("sssiss", $nama, $email, $jurusan, $angkatan, $status, $nim);

                    if ($stmt_update->execute()) {
                        $stmt_update->close();
                        $conn->close();
                        header("Location: index.php?status=success&message=" . urlencode("Data mahasiswa '$nama' berhasil diperbarui!"));
                        exit();
                    } else {
                        throw new Exception("Gagal mengeksekusi pembaruan data: " . $stmt_update->error);
                    }
                } else {
                    throw new Exception("Gagal menyiapkan query pembaruan: " . $conn->error);
                }
            }
        } catch (Exception $e) {
            $error_message = "Terjadi kegagalan database: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Mahasiswa - CRUD mysqli OOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <div class="container" style="max-width: 800px;">
        <header class="app-header">
            <div class="brand-section">
                <div class="brand-icon">
                    <i class="fa-solid fa-user-pen"></i>
                </div>
                <div class="brand-title">
                    <h1>Edit Data Mahasiswa</h1>
                    <p>Ubah Informasi & Perbarui Data Secara Real-Time</p>
                </div>
            </div>
            <div>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left-long"></i> Kembali
                </a>
            </div>
        </header>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" id="errorAlert">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?= $error_message; ?></span>
                <button class="alert-dismiss"
                    onclick="document.getElementById('errorAlert').style.display='none';">×</button>
            </div>
        <?php endif; ?>

        <?php if ($mhs): ?>
            <div class="panel">
                <div class="panel-header"
                    style="border-bottom: 1px solid var(--panel-border); padding-bottom: 1rem; margin-bottom: 2rem;">
                    <h2 class="panel-title">
                        <i class="fa-regular fa-id-card" style="color: var(--accent-indigo);"></i>
                        Formulir Pembaruan NIM: <span
                            style="font-family: monospace; color: var(--accent-cyan);"><?= htmlspecialchars($mhs['nim']); ?></span>
                    </h2>
                </div>

                <form action="edit.php?nim=<?= urlencode($mhs['nim']); ?>" method="POST">
                    <input type="hidden" name="nim" value="<?= htmlspecialchars($mhs['nim']); ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Nomor Induk Mahasiswa (NIM)</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($mhs['nim']); ?>" disabled
                                style="opacity: 0.65; cursor: not-allowed; background-color: rgba(15, 23, 42, 0.8); border-color: rgba(255,255,255,0.03);">
                        </div>

                        <div class="form-group">
                            <label for="nama" class="form-label">Nama Lengkap *</label>
                            <input type="text" id="nama" name="nama" class="form-control"
                                placeholder="Contoh: Ahmad Hidayat" required value="<?= htmlspecialchars($mhs['nama']); ?>">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="email" class="form-label">Email Student *</label>
                            <input type="email" id="email" name="email" class="form-control"
                                placeholder="Contoh: ahmad@student.ac.id" required
                                value="<?= htmlspecialchars($mhs['email']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="jurusan" class="form-label">Program Studi / Jurusan *</label>
                            <select id="jurusan" name="jurusan" class="form-control" required>
                                <option value="">-- Pilih Jurusan --</option>
                                <option value="Teknik Informatika" <?= ($mhs['jurusan'] === 'Teknik Informatika') ? 'selected' : ''; ?>>Teknik Informatika</option>
                                <option value="Sistem Informasi" <?= ($mhs['jurusan'] === 'Sistem Informasi') ? 'selected' : ''; ?>>Sistem Informasi</option>
                                <option value="Teknik Komputer" <?= ($mhs['jurusan'] === 'Teknik Komputer') ? 'selected' : ''; ?>>Teknik Komputer</option>
                                <option value="Teknik Elektro" <?= ($mhs['jurusan'] === 'Teknik Elektro') ? 'selected' : ''; ?>>Teknik Elektro</option>
                                <option value="Desain Komunikasi Visual" <?= ($mhs['jurusan'] === 'Desain Komunikasi Visual') ? 'selected' : ''; ?>>Desain Komunikasi Visual</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="angkatan" class="form-label">Tahun Angkatan *</label>
                            <input type="number" id="angkatan" name="angkatan" class="form-control" min="2015"
                                max="<?= $current_year + 1; ?>" placeholder="Contoh: 2024" required
                                value="<?= htmlspecialchars($mhs['angkatan']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="status" class="form-label">Status Akademik *</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="Aktif" <?= ($mhs['status'] === 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                                <option value="Cuti" <?= ($mhs['status'] === 'Cuti') ? 'selected' : ''; ?>>Cuti</option>
                                <option value="Lulus" <?= ($mhs['status'] === 'Lulus') ? 'selected' : ''; ?>>Lulus</option>
                            </select>
                        </div>
                    </div>

                    <div
                        style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem; border-top: 1px solid var(--panel-border); padding-top: 1.5rem;">
                        <a href="index.php" class="btn btn-secondary">
                            Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="panel" style="border-color: rgba(244, 63, 94, 0.3);">
                <div class="empty-state">
                    <div class="empty-state-icon" style="color: var(--accent-rose);">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>
                    <h3>Kesalahan Memuat Data</h3>
                    <p>Terjadi kegagalan memproses form edit atau data tidak ter-load dari database.</p>
                    <div style="margin-top: 1.5rem;">
                        <a href="index.php" class="btn btn-primary">Kembali ke Dashboard</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

</body>

</html>