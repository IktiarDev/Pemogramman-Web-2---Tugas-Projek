<?php

require_once 'config/database.php';

$db = new Database();
$error_message = "";
$success_message = "";

$current_year = intval(date('Y'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = isset($_POST['nim']) ? trim($_POST['nim']) : '';
    $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $jurusan = isset($_POST['jurusan']) ? trim($_POST['jurusan']) : '';
    $angkatan = isset($_POST['angkatan']) ? intval($_POST['angkatan']) : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : 'Aktif';

    if (empty($nim) || empty($nama) || empty($email) || empty($jurusan) || empty($angkatan) || empty($status)) {
        $error_message = "Semua bidang input wajib diisi!";
    } elseif (!preg_match("/^[0-9]+$/", $nim)) {
        $error_message = "NIM hanya boleh berisi angka saja!";
    } elseif (strlen($nim) < 5 || strlen($nim) > 15) {
        $error_message = "Panjang NIM harus berkisar antara 5 hingga 15 karakter!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid!";
    } elseif ($angkatan < 2015 || $angkatan > $current_year + 1) {
        $error_message = "Tahun angkatan tidak realistis (rentang valid: 2015 - " . ($current_year + 1) . ")!";
    } else {
        try {
            $conn = $db->getConnection();

            $check_nim_sql = "SELECT `nim` FROM `mahasiswa` WHERE `nim` = ?";
            $stmt_check = $conn->prepare($check_nim_sql);
            if ($stmt_check) {
                $stmt_check->bind_param("s", $nim);
                $stmt_check->execute();
                $stmt_check->store_result();
                
                if ($stmt_check->num_rows > 0) {
                    $error_message = "NIM '<strong>$nim</strong>' sudah terdaftar dalam sistem!";
                }
                $stmt_check->close();
            } else {
                throw new Exception("Gagal menyiapkan validasi NIM: " . $conn->error);
            }

            if (empty($error_message)) {
                $check_email_sql = "SELECT `email` FROM `mahasiswa` WHERE `email` = ?";
                $stmt_check_email = $conn->prepare($check_email_sql);
                if ($stmt_check_email) {
                    $stmt_check_email->bind_param("s", $email);
                    $stmt_check_email->execute();
                    $stmt_check_email->store_result();
                    
                    if ($stmt_check_email->num_rows > 0) {
                        $error_message = "Email '<strong>$email</strong>' sudah terdaftar dalam sistem!";
                    }
                    $stmt_check_email->close();
                } else {
                    throw new Exception("Gagal menyiapkan validasi Email: " . $conn->error);
                }
            }

            if (empty($error_message)) {
                $insert_sql = "INSERT INTO `mahasiswa` (`nim`, `nama`, `email`, `jurusan`, `angkatan`, `status`) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt_insert = $conn->prepare($insert_sql);
                
                if ($stmt_insert) {
                    $stmt_insert->bind_param("ssssis", $nim, $nama, $email, $jurusan, $angkatan, $status);
                    
                    if ($stmt_insert->execute()) {
                        $stmt_insert->close();
                        $conn->close();
                        header("Location: index.php?status=success&message=" . urlencode("Mahasiswa bernama '$nama' berhasil ditambahkan!"));
                        exit();
                    } else {
                        throw new Exception("Eksekusi query insert gagal: " . $stmt_insert->error);
                    }
                } else {
                    throw new Exception("Gagal mempersiapkan query penambahan data: " . $conn->error);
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
    <title>Tambah Mahasiswa Baru - CRUD mysqli OOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="container" style="max-width: 800px;">
        <header class="app-header">
            <div class="brand-section">
                <div class="brand-icon">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <div class="brand-title">
                    <h1>Tambah Mahasiswa Baru</h1>
                    <p>Formulir Input Data Aman & Terpola</p>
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
                <button class="alert-dismiss" onclick="document.getElementById('errorAlert').style.display='none';">×</button>
            </div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-header" style="border-bottom: 1px solid var(--panel-border); padding-bottom: 1rem; margin-bottom: 2rem;">
                <h2 class="panel-title">
                    <i class="fa-regular fa-file-lines" style="color: var(--accent-indigo);"></i>
                    Informasi Data Mahasiswa
                </h2>
                <span style="font-size: 0.8rem; color: var(--text-secondary);">* Wajib diisi</span>
            </div>

            <form action="create.php" method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nim" class="form-label">Nomor Induk Mahasiswa (NIM) *</label>
                        <input type="text" id="nim" name="nim" class="form-control" placeholder="Contoh: 240101001" required value="<?= isset($_POST['nim']) ? htmlspecialchars($_POST['nim']) : ''; ?>" autofocus>
                    </div>

                    <div class="form-group">
                        <label for="nama" class="form-label">Nama Lengkap *</label>
                        <input type="text" id="nama" name="nama" class="form-control" placeholder="Contoh: Ahmad Hidayat" required value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="email" class="form-label">Email Student *</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="Contoh: ahmad@student.ac.id" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="jurusan" class="form-label">Program Studi / Jurusan *</label>
                        <select id="jurusan" name="jurusan" class="form-control" required>
                            <option value="">-- Pilih Jurusan --</option>
                            <option value="Teknik Informatika" <?= (isset($_POST['jurusan']) && $_POST['jurusan'] === 'Teknik Informatika') ? 'selected' : ''; ?>>Teknik Informatika</option>
                            <option value="Sistem Informasi" <?= (isset($_POST['jurusan']) && $_POST['jurusan'] === 'Sistem Informasi') ? 'selected' : ''; ?>>Sistem Informasi</option>
                            <option value="Teknik Komputer" <?= (isset($_POST['jurusan']) && $_POST['jurusan'] === 'Teknik Komputer') ? 'selected' : ''; ?>>Teknik Komputer</option>
                            <option value="Teknik Elektro" <?= (isset($_POST['jurusan']) && $_POST['jurusan'] === 'Teknik Elektro') ? 'selected' : ''; ?>>Teknik Elektro</option>
                            <option value="Desain Komunikasi Visual" <?= (isset($_POST['jurusan']) && $_POST['jurusan'] === 'Desain Komunikasi Visual') ? 'selected' : ''; ?>>Desain Komunikasi Visual</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="angkatan" class="form-label">Tahun Angkatan *</label>
                        <input type="number" id="angkatan" name="angkatan" class="form-control" min="2015" max="<?= $current_year + 1; ?>" placeholder="Contoh: 2024" required value="<?= isset($_POST['angkatan']) ? htmlspecialchars($_POST['angkatan']) : $current_year; ?>">
                    </div>
                    <div class="form-group">
                        <label for="status" class="form-label">Status Akademik *</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="Aktif" <?= (isset($_POST['status']) && $_POST['status'] === 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                            <option value="Cuti" <?= (isset($_POST['status']) && $_POST['status'] === 'Cuti') ? 'selected' : ''; ?>>Cuti</option>
                            <option value="Lulus" <?= (isset($_POST['status']) && $_POST['status'] === 'Lulus') ? 'selected' : ''; ?>>Lulus</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem; border-top: 1px solid var(--panel-border); padding-top: 1.5rem;">
                    <a href="index.php" class="btn btn-secondary">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
