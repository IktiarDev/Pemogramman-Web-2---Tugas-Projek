<?php
require_once 'config/database.php';

$nim = isset($_GET['nim']) ? trim($_GET['nim']) : '';

if (empty($nim)) {
    header("Location: index.php?status=error&message=" . urlencode("NIM tidak valid atau kosong!"));
    exit();
}

$db = new Database();

try {
    $conn = $db->getConnection();
    $name_sql = "SELECT `nama` FROM `mahasiswa` WHERE `nim` = ?";
    $stmt_name = $conn->prepare($name_sql);
    $nama_mahasiswa = "";
    
    if ($stmt_name) {
        $stmt_name->bind_param("s", $nim);
        $stmt_name->execute();
        $result = $stmt_name->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $nama_mahasiswa = $row['nama'];
        } else {
            $stmt_name->close();
            $conn->close();
            header("Location: index.php?status=error&message=" . urlencode("Mahasiswa dengan NIM '$nim' tidak ditemukan di database!"));
            exit();
        }
        $stmt_name->close();
    } else {
        throw new Exception("Gagal menyiapkan data verifikasi: " . $conn->error);
    }

    $delete_sql = "DELETE FROM `mahasiswa` WHERE `nim` = ?";
    $stmt_delete = $conn->prepare($delete_sql);
    
    if ($stmt_delete) {
        $stmt_delete->bind_param("s", $nim);
        
        if ($stmt_delete->execute()) {
            $stmt_delete->close();
            $conn->close();
            
            $success_msg = "Mahasiswa bernama '$nama_mahasiswa' (NIM: $nim) berhasil dihapus secara permanen.";
            header("Location: index.php?status=success&message=" . urlencode($success_msg));
            exit();
        } else {
            throw new Exception("Gagal melakukan penghapusan data: " . $stmt_delete->error);
        }
    } else {
        throw new Exception("Gagal menyiapkan query penghapusan: " . $conn->error);
    }
} catch (Exception $e) {
    $conn_close_safe = isset($conn) && $conn instanceof mysqli ? $conn->close() : null;
    header("Location: index.php?status=error&message=" . urlencode("Gagal Menghapus: " . $e->getMessage()));
    exit();
}
?>
