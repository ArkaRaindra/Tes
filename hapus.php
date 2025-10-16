<?php
// delete_hero.php
require_once 'config.php';

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $hero_id = (int)$_GET['id']; // Pastikan ID adalah integer

    // Ambil URL gambar hero berdasarkan ID
    $stmt_select = $conn->prepare("SELECT image_url FROM heroes WHERE id = ?");
    $stmt_select->bind_param("i", $hero_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $image_path = $row['image_url'];

        // Hapus data hero dari database.
        // Karena ON DELETE CASCADE, entri di hero_roles dan hero_lanes akan terhapus otomatis.
        $stmt_delete = $conn->prepare("DELETE FROM heroes WHERE id = ?");
        $stmt_delete->bind_param("i", $hero_id);
        
        if ($stmt_delete->execute()) {
            // Hapus file gambar dari server
            if (file_exists($image_path)) {
                unlink($image_path);
            }
            header("Location: admin.php?status=deleted");
            exit();
        } else {
            header("Location: admin.php?status=error");
            exit();
        }
        $stmt_delete->close();
    } else {
        header("Location: admin.php?status=error");
        exit();
    }
    $stmt_select->close();
} else {
    header("Location: admin.php?status=error");
    exit();
}

 $conn->close();
?>