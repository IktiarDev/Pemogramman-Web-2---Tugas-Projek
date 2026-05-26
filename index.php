<?php

require_once 'config/database.php';

$db = new Database();
$conn = null;
$db_error = false;
$db_not_found = false;
$error_message = "";

try {
    $conn = $db->getConnection();
} catch (Exception $e) {
    $db_error = true;
    $error_message = $e->getMessage();
    
    if ($e->getCode() == 1049) {
        $db_not_found = true;
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$jurusan_filter = isset($_GET['jurusan']) ? trim($_GET['jurusan']) : '';

$mahasiswa_list = [];
$jurusan_list = [];

if (!$db_error && $conn) {
    try {
        $sql_jurusan = "SELECT DISTINCT `jurusan` FROM `mahasiswa` ORDER BY `jurusan` ASC";
        $res_jurusan = $conn->query($sql_jurusan);
        if ($res_jurusan) {
            while ($row = $res_jurusan->fetch_assoc()) {
                $jurusan_list[] = $row['jurusan'];
            }
        }
        $sql_main = "SELECT * FROM `mahasiswa` WHERE 1=1";
        $params = [];
        $types = "";

        if ($search !== "") {
            $sql_main .= " AND (`nama` LIKE ? OR `nim` LIKE ?)";
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
            $types .= "ss";
        }

        if ($jurusan_filter !== "") {
            $sql_main .= " AND `jurusan` = ?";
            $params[] = $jurusan_filter;
            $types .= "s";
        }

        $sql_main .= " ORDER BY `created_at` DESC";

        $stmt = $conn->prepare($sql_main);
        
        if ($stmt) {
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $mahasiswa_list[] = $row;
            }
            $stmt->close();
        } else {
            throw new Exception("Gagal mempersiapkan query pencarian: " . $conn->error);
        }
    } catch (Exception $e) {
        $db_error = true;
        $error_message = "Query bermasalah: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Informasi Mahasiswa - CRUD mysqli OOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="container">
        <header class="app-header">
            <div class="brand-section">
                <div class="brand-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div class="brand-title">
                    <h1>Sistem Data Mahasiswa</h1>
                    <p>CRUD mysqli OOP Style - Tugas PW 2 | Muhammad Ikctiar Saputra (250401020169)</p>
                </div>
            </div>
            
            <div>
                <?php if (!$db_error): ?>
                    <a href="create.php" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i> Tambah Mahasiswa
                    </a>
                <?php else: ?>
                    <a href="setup.php" class="btn btn-primary">
                        <i class="fa-solid fa-gears"></i> Setup Database
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($db_error): ?>
            <div class="panel" style="border-color: rgba(244, 63, 94, 0.3);">
                <div class="empty-state">
                    <div class="empty-state-icon" style="color: var(--accent-rose);">
                        <i class="fa-solid fa-database-slash"></i>
                    </div>
                    <?php if ($db_not_found): ?>
                        <h3>Database Belum Terinisialisasi</h3>
                        <p>Database untuk aplikasi ini (`tugas_pw2_crud`) belum terbuat atau server MySQL tidak dapat dihubungi dengan kredensial default.</p>
                        <div style="margin-top: 1.5rem; display: flex; justify-content: center; gap: 1rem;">
                            <a href="setup.php" class="btn btn-primary">
                                <i class="fa-solid fa-rocket"></i> Mulai Inisialisasi Otomatis
                            </a>
                        </div>
                    <?php else: ?>
                        <h3>Koneksi/Query Database Gagal</h3>
                        <p><?= htmlspecialchars($error_message); ?></p>
                        <div style="margin-top: 1.5rem; display: flex; justify-content: center; gap: 1rem;">
                            <button onclick="window.location.reload();" class="btn btn-primary">
                                <i class="fa-solid fa-rotate-right"></i> Coba Lagi
                            </button>
                            <a href="setup.php" class="btn btn-secondary">
                                <i class="fa-solid fa-gears"></i> Buka Halaman Setup
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>

            <?php if (isset($_GET['status']) && isset($_GET['message'])): ?>
                <?php 
                    $alert_class = ($_GET['status'] === 'success') ? 'alert-success' : 'alert-danger';
                    $alert_icon = ($_GET['status'] === 'success') ? 'fa-circle-check' : 'fa-circle-exclamation';
                ?>
                <div class="alert <?= $alert_class; ?>" id="statusAlert">
                    <i class="fa-solid <?= $alert_icon; ?>"></i>
                    <span><?= htmlspecialchars($_GET['message']); ?></span>
                    <button class="alert-dismiss" onclick="document.getElementById('statusAlert').style.display='none';">×</button>
                </div>
            <?php endif; ?>

            <div class="filter-card">
                <form action="index.php" method="GET" style="display: flex; flex-wrap: wrap; gap: 1rem; width: 100%;">
                    
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass search-icon"></i>
                        <input type="text" name="search" class="form-control" placeholder="Cari nama atau NIM..." value="<?= htmlspecialchars($search); ?>">
                    </div>

                    <div class="filter-select">
                        <select name="jurusan" class="form-control" onchange="this.form.submit()">
                            <option value="">Semua Jurusan</option>
                            <?php foreach ($jurusan_list as $jur): ?>
                                <option value="<?= htmlspecialchars($jur); ?>" <?= ($jurusan_filter === $jur) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($jur); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="display: flex; gap: 0.5rem;">
                        <button type="submit" class="btn btn-secondary">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                        <?php if ($search !== "" || $jurusan_filter !== ""): ?>
                            <a href="index.php" class="btn btn-secondary" style="background: rgba(244, 63, 94, 0.1); border-color: rgba(244, 63, 94, 0.2); color: var(--accent-rose);">
                                <i class="fa-solid fa-xmark"></i> Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">
                        <i class="fa-solid fa-users-viewfinder" style="color: var(--accent-indigo);"></i> 
                        Daftar Mahasiswa Terdaftar
                    </h2>
                    <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: var(--accent-indigo); border: 1px solid rgba(99, 102, 241, 0.2);">
                        Total: <?= count($mahasiswa_list); ?>
                    </span>
                </div>

                <?php if (empty($mahasiswa_list)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <h3>Tidak Ada Data Mahasiswa</h3>
                        <p>
                            <?php if ($search !== "" || $jurusan_filter !== ""): ?>
                                Hasil pencarian kata kunci "<strong><?= htmlspecialchars($search); ?></strong>" <?= $jurusan_filter !== "" ? "dengan filter jurusan <strong>" . htmlspecialchars($jurusan_filter) . "</strong>" : "" ?> tidak ditemukan.
                            <?php else: ?>
                                Belum ada mahasiswa terdaftar di database. Silakan klik tombol di bawah untuk mengisi data.
                            <?php endif; ?>
                        </p>
                        <div style="margin-top: 1.5rem;">
                            <?php if ($search !== "" || $jurusan_filter !== ""): ?>
                                <a href="index.php" class="btn btn-primary">
                                    <i class="fa-solid fa-rotate-left"></i> Tampilkan Semua Data
                                </a>
                            <?php else: ?>
                                <a href="create.php" class="btn btn-primary">
                                    <i class="fa-solid fa-plus"></i> Tambah Data Baru
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Tabel Data -->
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>NIM</th>
                                    <th>Nama Lengkap</th>
                                    <th>Email</th>
                                    <th>Jurusan</th>
                                    <th>Angkatan</th>
                                    <th>Status</th>
                                    <th style="width: 150px; text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mahasiswa_list as $mhs): ?>
                                    <tr>
                                        <td style="font-family: monospace; font-weight: 700; color: var(--accent-cyan);">
                                            <?= htmlspecialchars($mhs['nim']); ?>
                                        </td>
                                        <td style="font-weight: 600; color: var(--text-primary);">
                                            <?= htmlspecialchars($mhs['nama']); ?>
                                        </td>
                                        <td>
                                            <a href="mailto:<?= htmlspecialchars($mhs['email']); ?>" style="color: var(--text-secondary); font-size: 0.875rem;">
                                                <i class="fa-regular fa-envelope" style="margin-right: 0.25rem;"></i>
                                                <?= htmlspecialchars($mhs['email']); ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars($mhs['jurusan']); ?></td>
                                        <td style="font-weight: 500;"><?= htmlspecialchars($mhs['angkatan']); ?></td>
                                        <td>
                                            <?php 
                                                $status_lower = strtolower($mhs['status']); 
                                                $badge_class = "badge-" . $status_lower;
                                            ?>
                                            <span class="badge <?= $badge_class; ?>">
                                                <span class="badge-dot"></span>
                                                <?= htmlspecialchars($mhs['status']); ?>
                                            </span>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="actions-cell" style="justify-content: center;">
                                                <a href="edit.php?nim=<?= urlencode($mhs['nim']); ?>" class="btn btn-secondary btn-sm" title="Edit Data">
                                                    <i class="fa-solid fa-pen-to-square" style="color: var(--accent-indigo);"></i> Edit
                                                </a>
                                                <a href="javascript:void(0);" onclick="confirmDelete('<?= htmlspecialchars($mhs['nim']); ?>', '<?= htmlspecialchars(addslashes($mhs['nama'])); ?>')" class="btn btn-secondary btn-sm" style="border-color: rgba(244, 63, 94, 0.15);" title="Hapus Data">
                                                    <i class="fa-solid fa-trash-can" style="color: var(--accent-rose);"></i> Hapus
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>

        <footer class="app-footer">
            <p>Muhammad Ikctiar Saputra&copy; 2026 - Aplikasi CRUD Mahasiswa (mysqli OOP Style). Semua Hak Cipta Dilindungi.</p>
            <p style="margin-top: 0.5rem; font-size: 0.75rem;">
                Status Koneksi: 
                <?php if (!$db_error && $conn): ?>
                    <span style="color: var(--accent-emerald); font-weight: bold;"><i class="fa-solid fa-circle-check"></i> Terhubung ke MySQL</span>
                    | <a href="setup.php" style="color: var(--text-muted); text-decoration: underline;"><i class="fa-solid fa-rotate-right"></i> Reset DB</a>
                <?php else: ?>
                    <span style="color: var(--accent-rose); font-weight: bold;"><i class="fa-solid fa-circle-xmark"></i> Terputus</span>
                <?php endif; ?>
            </p>
        </footer>
    </div>

    <script>
        function confirmDelete(nim, nama) {
            if (confirm("Apakah Anda yakin ingin menghapus data mahasiswa berikut?\n\nNama: " + nama + "\nNIM: " + nim + "\n\nTindakan ini tidak dapat dibatalkan!")) {
                window.location.href = "delete.php?nim=" + encodeURIComponent(nim);
            }
        }

        const alertBox = document.getElementById('statusAlert');
        if (alertBox) {
            setTimeout(() => {
                alertBox.style.transition = "opacity 0.5s ease";
                alertBox.style.opacity = "0";
                setTimeout(() => {
                    alertBox.style.display = "none";
                }, 500);
            }, 5000);
        }
    </script>
</body>
</html>
