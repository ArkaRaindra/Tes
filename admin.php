<?php
// admin.php
require_once 'config.php';

// Ambil semua role dan lane untuk checkbox
 $roles_result = $conn->query("SELECT id, name FROM roles ORDER BY name");
 $lanes_result = $conn->query("SELECT id, name FROM lanes ORDER BY name");

// Query untuk menampilkan hero dengan role dan lane yang digabung
 $heroes_query = "
    SELECT
        h.id,
        h.name,
        h.image_url,
        GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS roles,
        GROUP_CONCAT(DISTINCT l.name ORDER BY l.name SEPARATOR ', ') AS lanes
    FROM heroes h
    LEFT JOIN hero_roles hr ON h.id = hr.hero_id
    LEFT JOIN roles r ON hr.role_id = r.id
    LEFT JOIN hero_lanes hl ON h.id = hl.hero_id
    LEFT JOIN lanes l ON hl.lane_id = l.id
    GROUP BY h.id, h.name, h.image_url
    ORDER BY h.id ASC
";
 $heroes_result = $conn->query($heroes_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f9; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1, h2 { text-align: center; color: #0056b3; }
        .form-section, .list-section { margin-bottom: 40px; }
        .form-container { max-width: 500px; margin: auto; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        input[type="file"] { border: 1px solid #ccc; padding: 5px; }
        .checkbox-group { border: 1px solid #ddd; padding: 10px; border-radius: 4px; }
        .checkbox-group label { font-weight: normal; display: inline-block; margin-right: 15px; }
        .btn { display: inline-block; padding: 10px 20px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 16px; }
        .btn:hover { background-color: #0056b3; }
        .btn-danger { background-color: #dc3545; }
        .btn-danger:hover { background-color: #c82333; }
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; text-align: center; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .hero-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .hero-table th, .hero-table td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        .hero-table th { background-color: #f2f2f2; }
        .hero-table img { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; }
        .hero-table tr:nth-child(even) { background-color: #f9f9f9; }
    </style>
</head>
<body>

    <div class="container">
        <h1>Panel Admin</h1>

        <!-- Pesan Sukses atau Error -->
        <?php
        if (isset($_GET['status'])) {
            if ($_GET['status'] == 'success') {
                echo '<div class="message success">Hero berhasil ditambahkan!</div>';
            } elseif ($_GET['status'] == 'deleted') {
                echo '<div class="message success">Hero berhasil dihapus!</div>';
            } elseif ($_GET['status'] == 'error') {
                echo '<div class="message error">Terjadi kesalahan. Coba lagi.</div>';
            }
        }
        ?>

        <!-- Form Tambah Hero -->
        <div class="form-section">
            <h2>Tambah Hero Baru</h2>
            <div class="form-container">
                <form action="tambah.php" method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="name">Nama Hero</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Role (Bisa pilih lebih dari satu)</label>
                        <div class="checkbox-group">
                            <?php while($row = $roles_result->fetch_assoc()) { ?>
                                <label>
                                    <input type="checkbox" name="roles[]" value="<?php echo $row['id']; ?>">
                                    <?php echo htmlspecialchars($row['name']); ?>
                                </label>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Lane (Bisa pilih lebih dari satu)</label>
                        <div class="checkbox-group">
                            <?php while($row = $lanes_result->fetch_assoc()) { ?>
                                <label>
                                    <input type="checkbox" name="lanes[]" value="<?php echo $row['id']; ?>">
                                    <?php echo htmlspecialchars($row['name']); ?>
                                </label>
                            <?php } ?>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Gambar Hero</label>
                        <input type="file" id="image" name="hero_image" accept="image/*" required>
                    </div>
                    
                    <button type="submit" class="btn">Tambah Hero</button>
                </form>
            </div>
        </div>

        <!-- Daftar Hero -->
        <div class="list-section">
            <h2>Daftar Hero</h2>
            <table class="hero-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Gambar</th>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Lane</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($heroes_result->num_rows > 0) {
                        while($row = $heroes_result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . $row["id"] . "</td>";
                            echo "<td><img src='" . $row["image_url"] . "' alt='" . $row["name"] . "'></td>";
                            echo "<td>" . htmlspecialchars($row["name"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["roles"] ?? '-') . "</td>";
                            echo "<td>" . htmlspecialchars($row["lanes"] ?? '-') . "</td>";
                            echo "<td>
                             <a href='" . strtolower(str_replace(' ', '-', $row['name'])) . ".html' class='btn' style='background-color: #17a2b8; margin-right: 5px;'>Detail</a>
                             <a href='hapus.php?id=" . $row["id"] . "' class='btn btn-danger' onclick='return confirm(\"Apakah Anda yakin ingin menghapus hero " . htmlspecialchars($row["name"]) . "?\");'>Hapus</a>
                             </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6'>Belum ada hero yang ditambahkan.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>

<?php
 $conn->close();
?>