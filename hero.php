<?php
require_once 'config.php';

// Query untuk mengambil semua hero dengan role dan lane yang digabung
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
    <title>Heroes</title>
    <link rel="stylesheet" href="hero.css">
</head>
<body>

    <header class="navbar">
        <div class="logo"><img src="g/900px-MPL_Indonesia_2025_allmode.png" width="35" alt="Mobile Legends Logo"></div>
        <nav class="nav-menu">
            <a href="index.html">HOME</a>
            <a href="hero.php" class="active">HERO</a>
            <a href="tournament.php">TOURNAMENT</a>
            <a href="fanaet.php">FANART</a>
        </nav>
        <div class="hamburger">&#9776;</div>
    </header>

    <div class="main-container">
        <aside class="sidebar">
            <h3>Filter</h3>
            <div class="search-container">
            <input type="text" id="search-input" class="search-bar" placeholder="Cari hero...">
        </div>
            <div class="filter-group">
                <h4>Role</h4>
                <label><input type="checkbox" name="role" value="Tank"> <img src="g/Tank_Icon.png" alt="Tank" class="filter-icon"> Tank</label>
                <label><input type="checkbox" name="role" value="Fighter"> <img src="g/Fighter_Icon.png" alt="Fighter" class="filter-icon"> Fighter</label>
                <label><input type="checkbox" name="role" value="Assassin"> <img src="g/Assassin_Icon.png" alt="Assassin" class="filter-icon"> Assassin</label>
                <label><input type="checkbox" name="role" value="Mage"> <img src="g/Mage_Icon.png" alt="Mage" class="filter-icon"> Mage</label>
                <label><input type="checkbox" name="role" value="Marksman"> <img src="g/Marksman_Icon.png" alt="Marksman" class="filter-icon"> Marksman</label>
                <label><input type="checkbox" name="role" value="Support"> <img src="g/Support_Icon.png" alt="Support" class="filter-icon"> Support</label>
            </div>
            
            <div class="filter-group">
                <h4>Lane</h4>
                <label><input type="checkbox" name="lane" value="Gold Lane"> <img src="g/gold lane.png" alt="Gold Lane" class="filter-icon"> Gold Lane</label>
                <label><input type="checkbox" name="lane" value="Mid Lane"> <img src="g/mid lane.png" alt="Mid Lane" class="filter-icon"> Mid Lane</label>
                <label><input type="checkbox" name="lane" value="EXP Lane"> <img src="g/Exp Lane.png" alt="EXP Lane" class="filter-icon"> EXP Lane</label>
                <label><input type="checkbox" name="lane" value="Roam"> <img src="g/roam.png" alt="Roam" class="filter-icon"> Roam</label>
                <label><input type="checkbox" name="lane" value="Jungle"> <img src="g/jungle.png" alt="Jungle" class="filter-icon"> Jungle</label>
            </div>
        </aside>

        <main class="content-area">
            <div id="hero-grid" class="hero-grid">
                <?php
                // =========================================================
                // KARTU HERO AKAN MUNCUL SECARA OTOMATIS DARI SINI
                // =========================================================
                if ($heroes_result->num_rows > 0) {
                    while($row = $heroes_result->fetch_assoc()) {
                        // Buat link ke halaman detail hero
                        $hero_detail_link = strtolower(str_replace(' ', '-', $row['name'])) . '.html';
                        
                        echo '<a href="' . $hero_detail_link . '" 
                               class="hero-card-link" 
                               data-role="' . htmlspecialchars($row['roles']) . '" 
                               data-lane="' . htmlspecialchars($row['lanes']) . '">
                                <div class="hero-card">
                                    <img src="' . htmlspecialchars($row['image_url']) . '" alt="' . htmlspecialchars($row['name']) . '">
                                    <h4>' . htmlspecialchars($row['name']) . '</h4>
                                    <div class="hero-info">
                                        <span>' . htmlspecialchars($row['roles']) . '</span>
                                    </div>
                                </div>
                            </a>';
                    }
                } else {
                    echo "<p>Belum ada hero yang ditambahkan.</p>";
                }
                ?>
            </div>
        </main>
    </div>

    <script>
        const heroGrid = document.getElementById('hero-grid');
        const searchInput = document.getElementById('search-input');
        const filterCheckboxes = document.querySelectorAll('.sidebar input[type="checkbox"]');
        const allHeroCards = document.querySelectorAll('.hero-card-link');

        function applyFilters() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedRoles = Array.from(document.querySelectorAll('input[name="role"]:checked')).map(cb => cb.value);
            const selectedLanes = Array.from(document.querySelectorAll('input[name="lane"]:checked')).map(cb => cb.value);

            allHeroCards.forEach(card => {
                const heroName = card.querySelector('h4').textContent.toLowerCase();
                const matchesSearch = heroName.includes(searchTerm);
                const cardRoles = card.dataset.role.split(',').map(r => r.trim());
                const cardLanes = card.dataset.lane.split(',').map(l => l.trim());

                const matchesRole = selectedRoles.length === 0 || selectedRoles.some(role => cardRoles.includes(role));
                const matchesLane = selectedLanes.length === 0 || selectedLanes.some(lane => cardLanes.includes(lane));
                
                if (matchesSearch && matchesRole && matchesLane) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        searchInput.addEventListener('input', applyFilters);
        filterCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', applyFilters);
        });
    </script>
</body>
</html>

<?php
 $conn->close();
?>