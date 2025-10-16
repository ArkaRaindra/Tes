<?php
// api/heroes.php
header('Content-Type: application/json');

// Include file konfigurasi database
require_once '../config.php';

// Ambil parameter dari URL
 $searchTerm = isset($_GET['search']) ? $_GET['search'] : '';
 $selectedRoles = isset($_GET['roles']) ? explode(',', $_GET['roles']) : [];
 $selectedLanes = isset($_GET['lanes']) ? explode(',', $_GET['lanes']) : [];

// Bangun query dasar
 $query = "
    SELECT
        h.id,
        h.name,
        h.image_url,
        GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS role,
        GROUP_CONCAT(DISTINCT l.name ORDER BY l.name SEPARATOR ', ') AS lane
    FROM heroes h
    LEFT JOIN hero_roles hr ON h.id = hr.hero_id
    LEFT JOIN roles r ON hr.role_id = r.id
    LEFT JOIN hero_lanes hl ON h.id = hl.hero_id
    LEFT JOIN lanes l ON hl.lane_id = l.id
    WHERE 1=1
";
 $params = [];
 $types = '';

// Tambahkan kondisi pencarian
if (!empty($searchTerm)) {
    $query .= " AND h.name LIKE ?";
    $params[] = "%$searchTerm%";
    $types .= 's';
}

// Tambahkan filter role
if (!empty($selectedRoles)) {
    $placeholders = implode(',', array_fill(0, count($selectedRoles), '?'));
    $query .= " AND r.name IN ($placeholders)";
    foreach ($selectedRoles as $role) {
        $params[] = $role;
        $types .= 's';
    }
}

// Tambahkan filter lane
if (!empty($selectedLanes)) {
    $placeholders = implode(',', array_fill(0, count($selectedLanes), '?'));
    $query .= " AND l.name IN ($placeholders)";
    foreach ($selectedLanes as $lane) {
        $params[] = $lane;
        $types .= 's';
    }
}

 $query .= " GROUP BY h.id, h.name, h.image_url";

// Siapkan dan eksekusi statement
 $stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
 $stmt->execute();
 $result = $stmt->get_result();

// Ambil data hero
 $heroes = [];
while ($row = $result->fetch_assoc()) {
    $heroes[] = $row;
}

// Ambil data role dan lane untuk filter (opsional, tapi baik untuk dimiliki)
 $rolesResult = $conn->query("SELECT name FROM roles ORDER BY name");
 $roles = [];
while ($row = $rolesResult->fetch_assoc()) {
    $roles[] = $row;
}

 $lanesResult = $conn->query("SELECT name FROM lanes ORDER BY name");
 $lanes = [];
while ($row = $lanesResult->fetch_assoc()) {
    $lanes[] = $row;
}

// Kirim response dalam format JSON
echo json_encode([
    'heroes' => $heroes,
    'roles' => $roles,
    'lanes' => $lanes
]);

 $stmt->close();
 $conn->close();
?>