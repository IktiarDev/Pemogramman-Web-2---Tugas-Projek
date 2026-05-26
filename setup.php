<?php

require_once 'config/database.php';

$steps = [
    'connection' => ['status' => 'pending', 'message' => 'Menghubungkan ke server MySQL...'],
    'database' => ['status' => 'pending', 'message' => 'Membuat database jika belum ada...'],
    'table' => ['status' => 'pending', 'message' => 'Membuat tabel mahasiswa...'],
    'seeding' => ['status' => 'pending', 'message' => 'Mengisi data dummy mahasiswa...']
];

$error_message = '';
$db = new Database();

try {
    $conn = $db->getBaseConnection();
    $steps['connection']['status'] = 'success';
    $steps['connection']['message'] = 'Berhasil terhubung ke server MySQL.';

    $db_name = $db->getDatabaseName();
    $sql_db = "CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($conn->query($sql_db) === TRUE) {
        $steps['database']['status'] = 'success';
        $steps['database']['message'] = "Database `$db_name` siap.";
    } else {
        throw new Exception("Gagal membuat database: " . $conn->error);
    }

    $conn->select_db($db_name);

    $sql_table = "CREATE TABLE IF NOT EXISTS `mahasiswa` (
        `nim` VARCHAR(15) NOT NULL,
        `nama` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `jurusan` VARCHAR(50) NOT NULL,
        `angkatan` INT NOT NULL,
        `status` ENUM('Aktif', 'Cuti', 'Lulus') NOT NULL DEFAULT 'Aktif',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`nim`),
        UNIQUE KEY `unique_email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if ($conn->query($sql_table) === TRUE) {
        $steps['table']['status'] = 'success';
        $steps['table']['message'] = 'Tabel `mahasiswa` berhasil dibuat/ditemukan.';
    } else {
        throw new Exception("Gagal membuat tabel: " . $conn->error);
    }

    $check_query = "SELECT COUNT(*) as total FROM `mahasiswa`";
    $result = $conn->query($check_query);
    $row = $result->fetch_assoc();

    if ($row['total'] == 0) {
        $dummy_data = [
            ['240101001', 'Ahmad Hidayat', 'ahmad.hidayat@student.ac.id', 'Teknik Informatika', 2024, 'Aktif'],
            ['240101002', 'Clarissa Angelia', 'clarissa.a@student.ac.id', 'Sistem Informasi', 2024, 'Aktif'],
            ['230102015', 'Budi Prasetyo', 'budi.prasetyo@student.ac.id', 'Teknik Komputer', 2023, 'Lulus'],
            ['230102044', 'Diana Lestari', 'diana.lestari@student.ac.id', 'Teknik Informatika', 2023, 'Cuti'],
            ['220103099', 'Fajar Ramadhan', 'fajar.ramadhan@student.ac.id', 'Sistem Informasi', 2022, 'Lulus']
        ];

        $stmt = $conn->prepare("INSERT INTO `mahasiswa` (`nim`, `nama`, `email`, `jurusan`, `angkatan`, `status`) VALUES (?, ?, ?, ?, ?, ?)");

        if ($stmt) {
            foreach ($dummy_data as $data) {
                $stmt->bind_param("ssssis", $data[0], $data[1], $data[2], $data[3], $data[4], $data[5]);
                $stmt->execute();
            }
            $stmt->close();
            $steps['seeding']['status'] = 'success';
            $steps['seeding']['message'] = 'Berhasil memasukkan 5 data mahasiswa contoh ke database.';
        } else {
            throw new Exception("Gagal menyiapkan query data contoh: " . $conn->error);
        }
    } else {
        $steps['seeding']['status'] = 'success';
        $steps['seeding']['message'] = 'Tabel sudah memiliki data. Seeding dilewati.';
    }

    $conn->close();
} catch (Exception $e) {
    $error_message = $e->getMessage();
    foreach ($steps as $key => $val) {
        if ($steps[$key]['status'] == 'pending') {
            $steps[$key]['status'] = 'error';
            $steps[$key]['message'] = 'Gagal pada tahap ini.';
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inisialisasi Database - CRUD Mahasiswa OOP</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --bg-gradient-start: #0f172a;
            --bg-gradient-end: #1e1b4b;
            --glass-bg: rgba(30, 41, 59, 0.7);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --accent-purple: #818cf8;
            --accent-emerald: #10b981;
            --accent-rose: #f43f5e;
            --accent-amber: #f59e0b;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, var(--bg-gradient-start), var(--bg-gradient-end));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-main);
            padding: 2rem;
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0) 70%);
            top: 10%;
            left: 10%;
            z-index: 0;
        }

        body::after {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0) 70%);
            bottom: 5%;
            right: 5%;
            z-index: 0;
        }

        .container {
            max-width: 600px;
            width: 100%;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 2.5rem;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            z-index: 10;
            position: relative;
        }

        .header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .header h1 {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(to right, #c7d2fe, var(--accent-purple), #a7f3d0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }

        .header p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .step-list {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            margin-bottom: 2.5rem;
        }

        .step-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            border-radius: 16px;
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.03);
            transition: all 0.3s ease;
        }

        .step-item:hover {
            border-color: rgba(255, 255, 255, 0.08);
            transform: translateX(4px);
        }

        .step-icon {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .step-icon.pending {
            background: rgba(255, 255, 255, 0.05);
            border: 2px dashed var(--text-muted);
            color: var(--text-muted);
        }

        .step-icon.success {
            background: rgba(16, 185, 129, 0.15);
            border: 2px solid var(--accent-emerald);
            color: var(--accent-emerald);
        }

        .step-icon.error {
            background: rgba(244, 63, 94, 0.15);
            border: 2px solid var(--accent-rose);
            color: var(--accent-rose);
        }

        .step-content {
            flex-grow: 1;
        }

        .step-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-main);
        }

        .step-desc {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 0.15rem;
        }

        .error-alert {
            background: rgba(244, 63, 94, 0.1);
            border: 1px solid rgba(244, 63, 94, 0.2);
            padding: 1.25rem;
            border-radius: 16px;
            color: var(--accent-rose);
            font-size: 0.9rem;
            margin-bottom: 2rem;
            line-height: 1.5;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .error-alert strong {
            font-weight: 700;
            font-size: 0.95rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 1rem;
            font-size: 1rem;
            font-weight: 700;
            border-radius: 14px;
            border: none;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            gap: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-purple), #6366f1);
            color: white;
            box-shadow: 0 10px 20px -10px rgba(99, 102, 241, 0.5);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -8px rgba(99, 102, 241, 0.6);
            background: linear-gradient(135deg, #919bff, #4f46e5);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            color: var(--text-main);
            margin-top: 1rem;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .status-badge {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            text-transform: uppercase;
        }

        .status-badge.success {
            background: rgba(16, 185, 129, 0.15);
            color: var(--accent-emerald);
        }

        .status-badge.error {
            background: rgba(244, 63, 94, 0.15);
            color: var(--accent-rose);
        }

        .status-badge.pending {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-muted);
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="header">
            <h1>Inisialisasi Database</h1>
            <p>Konfigurasi awal Sistem Informasi CRUD Mahasiswa OOP Style</p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="error-alert">
                <strong>⚠️ Proses Terhenti Karena Error:</strong>
                <span><?= htmlspecialchars($error_message); ?></span>
            </div>
        <?php endif; ?>

        <div class="step-list">
            <div class="step-item">
                <div class="step-icon <?= $steps['connection']['status']; ?>">
                    <?php if ($steps['connection']['status'] === 'success'): ?>✓<?php elseif ($steps['connection']['status'] === 'error'): ?>✗<?php else: ?>1<?php endif; ?>
                </div>
                <div class="step-content">
                    <div class="step-title">Koneksi Server Database</div>
                    <div class="step-desc"><?= $steps['connection']['message']; ?></div>
                </div>
                <span
                    class="status-badge <?= $steps['connection']['status']; ?>"><?= $steps['connection']['status']; ?></span>
            </div>

            <div class="step-item">
                <div class="step-icon <?= $steps['database']['status']; ?>">
                    <?php if ($steps['database']['status'] === 'success'): ?>✓<?php elseif ($steps['database']['status'] === 'error'): ?>✗<?php else: ?>2<?php endif; ?>
                </div>
                <div class="step-content">
                    <div class="step-title">Database `<?= htmlspecialchars($db_name ?? 'tugas_pw2_crud'); ?>`</div>
                    <div class="step-desc"><?= $steps['database']['message']; ?></div>
                </div>
                <span
                    class="status-badge <?= $steps['database']['status']; ?>"><?= $steps['database']['status']; ?></span>
            </div>

            <div class="step-item">
                <div class="step-icon <?= $steps['table']['status']; ?>">
                    <?php if ($steps['table']['status'] === 'success'): ?>✓<?php elseif ($steps['table']['status'] === 'error'): ?>✗<?php else: ?>3<?php endif; ?>
                </div>
                <div class="step-content">
                    <div class="step-title">Pembuatan Struktur Tabel</div>
                    <div class="step-desc"><?= $steps['table']['message']; ?></div>
                </div>
                <span class="status-badge <?= $steps['table']['status']; ?>"><?= $steps['table']['status']; ?></span>
            </div>

            <div class="step-item">
                <div class="step-icon <?= $steps['seeding']['status']; ?>">
                    <?php if ($steps['seeding']['status'] === 'success'): ?>✓<?php elseif ($steps['seeding']['status'] === 'error'): ?>✗<?php else: ?>4<?php endif; ?>
                </div>
                <div class="step-content">
                    <div class="step-title">Penyediaan Data Awal (Dummy Data)</div>
                    <div class="step-desc"><?= $steps['seeding']['message']; ?></div>
                </div>
                <span
                    class="status-badge <?= $steps['seeding']['status']; ?>"><?= $steps['seeding']['status']; ?></span>
            </div>
        </div>

        <?php if (empty($error_message)): ?>
            <a href="index.php" class="btn btn-primary">
                Buka Dashboard Aplikasi CRUD ➔
            </a>
        <?php else: ?>
            <button onclick="window.location.reload();" class="btn btn-primary">
                🔄 Coba Inisialisasi Ulang
            </button>
            <a href="index.php" class="btn btn-secondary btn">
                Buka Halaman Utama (Abaikan Error)
            </a>
        <?php endif; ?>
    </div>

</body>

</html>