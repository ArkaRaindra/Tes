<?php
// tambah.php

// Cek apakah form telah disubmit dengan metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    require_once 'config.php';

    // Ambil data dari form
    $name = $_POST['name'];
    $roles = $_POST['roles'] ?? []; // Gunakan null coalescing operator untuk keamanan
    $lanes = $_POST['lanes'] ?? [];

    // Validasi: pastikan setidaknya satu role dan satu lane dipilih
    if (empty($name) || empty($roles) || empty($lanes)) {
        // Redirect dengan pesan error
        header("Location: admin.php?status=error");
        exit();
    }

    // --- PROSES UPLOAD GAMBAR ---
    $target_dir = "uploads/";
    
    // Cek apakah folder uploads ada, jika tidak ada, coba buat
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    // Cek apakah folder bisa ditulisi
    if (!is_writable($target_dir)) {
        // Jika tidak bisa, hentikan proses dan tampilkan pesan error
        die("Error: Folder 'uploads' tidak dapat ditulisi. Silakan ubah permissions folder tersebut.");
    }

    $imageFileType = strtolower(pathinfo(basename($_FILES["hero_image"]["name"]), PATHINFO_EXTENSION));
    $newFileName = uniqid() . '.' . $imageFileType;
    $target_file = $target_dir . $newFileName;
    
    $uploadOk = 1;

    // Cek apakah file benar-benar gambar
    $check = getimagesize($_FILES["hero_image"]["tmp_name"]);
    if ($check === false) {
        $uploadOk = 0;
    }

    // Batasi ukuran file (contoh: 5MB)
    if ($_FILES["hero_image"]["size"] > 5000000) {
        $uploadOk = 0;
    }

    // Izinkan format file tertentu
    $allowed_types = ["jpg", "png", "jpeg", "gif", "webp"];
    if (!in_array($imageFileType, $allowed_types)) {
        $uploadOk = 0;
    }

    // Cek jika $uploadOk bernilai 0 karena ada error
    if ($uploadOk == 0) {
        header("Location: admin.php?status=error");
        exit();
    } else {
        // Jika semua cek lolos, coba upload file
        if (!move_uploaded_file($_FILES["hero_image"]["tmp_name"], $target_file)) {
            header("Location: admin.php?status=error");
            exit();
        }

        // --- SIMPAN KE DATABASE MENGGUNAKAN TRANSAKSI ---
        $conn->begin_transaction();

        try {
            // 1. Insert data hero ke tabel 'heroes'
            $stmt_hero = $conn->prepare("INSERT INTO heroes (name, image_url) VALUES (?, ?)");
            $stmt_hero->bind_param("ss", $name, $target_file);
            if (!$stmt_hero->execute()) {
                throw new Exception("Gagal menambah hero.");
            }
            $hero_id = $stmt_hero->insert_id; // Dapatkan ID hero yang baru dibuat
            $stmt_hero->close();

            // 2. Insert ke tabel 'hero_roles'
            $stmt_role = $conn->prepare("INSERT INTO hero_roles (hero_id, role_id) VALUES (?, ?)");
            foreach ($roles as $role_id) {
                $stmt_role->bind_param("ii", $hero_id, $role_id);
                if (!$stmt_role->execute()) {
                    throw new Exception("Gagal menambah role.");
                }
            }
            $stmt_role->close();

            // 3. Insert ke tabel 'hero_lanes'
            $stmt_lane = $conn->prepare("INSERT INTO hero_lanes (hero_id, lane_id) VALUES (?, ?)");
            foreach ($lanes as $lane_id) {
                $stmt_lane->bind_param("ii", $hero_id, $lane_id);
                if (!$stmt_lane->execute()) {
                    throw new Exception("Gagal menambah lane.");
                }
            }
            $stmt_lane->close();

            // Jika semua berhasil, komit transaksi
            $conn->commit();
            header("Location: admin.php?status=success");
            exit();

        } catch (Exception $e) {
            // Jika ada error, rollback semua perubahan
            $conn->rollback();
            // Hapus file yang sudah diupload jika ada error database
            if (file_exists($target_file)) {
                unlink($target_file);
            }
            // Anda bisa log error untuk debugging: error_log($e->getMessage());
            header("Location: admin.php?status=error");
            exit();
        }

        $conn->close();
    }

} else {
    // Jika akses langsung ke file ini tanpa submit form, redirect ke halaman admin
    header("Location: admin.php");
    exit();
}
?>