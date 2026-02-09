<?php
session_start();

// Connexion à la base de données
// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "gestion_qualifs");
if ($conn->connect_error) {
    die("Échec de connexion: " . $conn->connect_error);
}

// Récupération des données pour les filtres
$sql_formations = "SELECT DISTINCT f.id_formation, f.nom_formation 
                   FROM formation f 
                   JOIN LIGNE_FORMATION lf ON f.id_formation = lf.id_formation 
                   ORDER BY f.nom_formation";
$result_formations = $conn->query($sql_formations);

$sql_villes = "SELECT DISTINCT id_ville, nom_ville FROM ville ORDER BY nom_ville";
$result_villes = $conn->query($sql_villes);

$sql_services = "SELECT DISTINCT id_service, nom_service FROM service ORDER BY nom_service";
$result_services = $conn->query($sql_services);

$sql_grades = "SELECT DISTINCT grade FROM employe WHERE grade IS NOT NULL ORDER BY grade";
$result_grades = $conn->query($sql_grades);

// Construction de la requête de base
$baseQuery = "SELECT e.id_empl, e.nom_empl, e.prenom_empl, e.date_recrutement, e.grade, 
                     e.nationalité, e.genre_empl, e.date_naissance,
                     v.nom_ville, s.nom_service, f.nom_formation, lf.date_deroulement
              FROM employe e
              JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
              JOIN formation f ON lf.id_formation = f.id_formation
              JOIN ville v ON e.id_ville = v.id_ville
              JOIN service s ON e.id_service = s.id_service
              WHERE DATEDIFF(CURRENT_DATE, lf.date_deroulement) > 3650  -- Plus de 10 ans depuis la formation
                    AND (YEAR(CURRENT_DATE) - YEAR(e.date_naissance)) < 57";  

// Appliquer les filtres si fournis
$whereConditions = [];
$filterParams = [];

if (isset($_GET['formation']) && !empty($_GET['formation'])) {
    $whereConditions[] = "f.id_formation = " . $conn->real_escape_string($_GET['formation']);
}

if (isset($_GET['ville']) && !empty($_GET['ville'])) {
    $whereConditions[] = "v.id_ville = " . $conn->real_escape_string($_GET['ville']);
}

if (isset($_GET['service']) && !empty($_GET['service'])) {
    $whereConditions[] = "s.id_service = " . $conn->real_escape_string($_GET['service']);
}

if (isset($_GET['grade']) && !empty($_GET['grade'])) {
    $whereConditions[] = "e.grade = '" . $conn->real_escape_string($_GET['grade']) . "'";
}

if (isset($_GET['sexe']) && !empty($_GET['sexe'])) {
    $whereConditions[] = "e.genre_empl = '" . $conn->real_escape_string($_GET['sexe']) . "'";
}

// Ajouter les conditions WHERE si nécessaire
if (!empty($whereConditions)) {
    $baseQuery .= " AND " . implode(" AND ", $whereConditions);
}

$baseQuery .= " ORDER BY e.nom_empl, e.prenom_empl";

// Exécuter la requête
$result = $conn->query($baseQuery);

// Compter le nombre total d'employés soumis à un stage de perfectionnement (sans filtres)
$count_query = "SELECT COUNT(*) as total FROM employe e
                JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
                WHERE DATEDIFF(CURRENT_DATE, lf.date_deroulement) > 3650
                      AND (YEAR(CURRENT_DATE) - YEAR(e.date_naissance)) < 57";
                      
$count_result = $conn->query($count_query);
$count_row = $count_result->fetch_assoc();
$total_employees = $count_row['total'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employés soumis à un stage de perfectionnement</title>
    
    <!-- Liens CSS externes -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: rgb(8, 100, 131);
            --text-color: #333;
            --bg-color: #ffffff;
            --border-color: #dee2e6;
            --hover-color: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f9;
            color: var(--text-color);
        }
        
        .sidebar {
            position: fixed;
            height: 100%;
            width: 260px;
            background: #0a2558;
            z-index: 100;
            transition: all 0.5s ease;
        }
        
        .sidebar.active {
            width: 78px;
        }
        
        .sidebar .logo-details {
            height: 80px;
            display: flex;
            align-items: center;
        }
        
        .sidebar .logo-details i {
            font-size: 28px;
            font-weight: 500;
            color: #fff;
            min-width: 60px;
            text-align: center;
        }
        
        .sidebar .logo-details .logo-name {
            color: #fff;
            font-size: 24px;
            font-weight: 500;
        }
        
        .sidebar .nav-links {
            margin-top: 10px;
            padding-left: 0;
        }
        
        .sidebar .nav-links li {
            position: relative;
            list-style: none;
            height: 50px;
        }
        
        .sidebar .nav-links li a {
            height: 100%;
            width: 100%;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.4s ease;
        }
        
        .sidebar .nav-links li a.active {
            background: #081D45;
        }
        
        .sidebar .nav-links li a:hover {
            background: #081D45;
        }
        
        .sidebar .nav-links li i {
            min-width: 60px;
            text-align: center;
            font-size: 18px;
            color: #fff;
        }
        
        .sidebar .nav-links li a .links_name {
            color: #fff;
            font-size: 15px;
            font-weight: 400;
            white-space: nowrap;
        }
        
        .sidebar .nav-links .log_out {
            position: absolute;
            bottom: 0;
            width: 100%;
        }
        
        .home-section {
            position: relative;
            background: #f5f5f5;
            min-height: 100vh;
            width: calc(100% - 260px);
            left: 260px;
            transition: all 0.5s ease;
        }
        
        .sidebar.active ~ .home-section {
            width: calc(100% - 78px);
            left: 78px;
        }
        
        .home-section nav {
            display: flex;
            justify-content: space-between;
            height: 80px;
            background: #fff;
            display: flex;
            align-items: center;
            position: fixed;
            width: calc(100% - 260px);
            left: 260px;
            z-index: 100;
            padding: 0 20px;
            box-shadow: 0 1px 1px rgba(0, 0, 0, 0.1);
            transition: all 0.5s ease;
        }
        
        .sidebar.active ~ .home-section nav {
            left: 78px;
            width: calc(100% - 78px);
        }
        
        .home-section nav .sidebar-button {
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: 500;
        }
        
        .home-section nav .sidebar-button i {
            font-size: 35px;
            margin-right: 10px;
        }
        
        .home-section nav .search-box {
            position: relative;
            height: 50px;
            max-width: 550px;
            width: 100%;
            margin: 0 20px;
        }
        
        nav .search-box input {
            height: 100%;
            width: 100%;
            outline: none;
            background: #F5F6FA;
            border: 2px solid #EFEEF1;
            border-radius: 6px;
            font-size: 18px;
            padding: 0 15px;
        }
        
        nav .search-box .bx-search {
            position: absolute;
            height: 40px;
            width: 40px;
            background: var(--primary-color);
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            border-radius: 4px;
            line-height: 40px;
            text-align: center;
            color: #fff;
            font-size: 22px;
            transition: all 0.4s ease;
        }
        
        .home-section nav .profile-details {
            display: flex;
            align-items: center;
            background: #F5F6FA;
            border: 2px solid #EFEEF1;
            border-radius: 6px;
            height: 50px;
            min-width: 190px;
            padding: 0 15px 0 2px;
        }
        
        nav .profile-details img {
            height: 40px;
            width: 40px;
            border-radius: 6px;
            object-fit: cover;
        }
        
        nav .profile-details .admin_name {
            font-size: 15px;
            font-weight: 500;
            color: #333;
            margin: 0 10px;
            white-space: nowrap;
        }
        
        nav .profile-details i {
            font-size: 25px;
            color: #333;
        }
        
        .home-section .home-content {
            position: relative;
            padding-top: 104px;
            padding-left: 20px;
            padding-right: 20px;
        }
        
        .home-content .page-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 26px;
        }
        
        .home-content .page-title .title {
            font-size: 28px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .filter-form {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }
        
        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .filter-header h3 {
            color: var(--primary-color);
            margin: 0;
            font-size: 20px;
        }
        
        .filter-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-item {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: rgb(6, 82, 108);
            border-color: rgb(6, 82, 108);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .results-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 25px;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 15px;
            font-weight: 500;
        }
        
        .table tbody tr:hover {
            background-color: var(--hover-color);
        }
        
        .table td {
            padding: 12px 15px;
            vertical-align: middle;
        }
        
        .results-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }
        
        .results-count {
            font-weight: 500;
            color: #6c757d;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        /* Responsive design */
        @media (max-width: 1200px) {
            .sidebar {
                width: 78px;
            }
            .sidebar.active {
                width: 220px;
            }
            .home-section {
                width: calc(100% - 78px);
                left: 78px;
            }
            .sidebar.active ~ .home-section {
                width: calc(100% - 220px);
                left: 220px;
            }
            .home-section nav {
                width: calc(100% - 78px);
                left: 78px;
            }
            .sidebar.active ~ .home-section nav {
                width: calc(100% - 220px);
                left: 220px;
            }
        }
        
        @media (max-width: 1000px) {
            .filter-item {
                min-width: 45%;
            }
        }
        
        @media (max-width: 700px) {
            .filter-item {
                min-width: 100%;
            }
            .home-section nav .profile-details {
                min-width: 150px;
            }
            .home-content .page-title {
                flex-direction: column;
                align-items: flex-start;
            }
            .home-content .page-title .action-buttons {
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo-details">
            <i class='bx bx-layer-plus'></i>
            <span class="logo-name">ASECNA</span>
        </div>
        <ul class="nav-links">
            <li>
                <a href="dashboard.php">
                    <i class='bx bx-grid-alt'></i>
                    <span class="links_name">Dashboard</span>
                </a>
            </li>
            <li>
                <a href="employe.php">
                    <i class='bx bx-user'></i>
                    <span class="links_name">Employés</span>
                </a>
            </li>
            <li>
                <a href="formationEmpl.php">
                    <i class='bx bx-book-alt'></i>
                    <span class="links_name">Formations</span>
                </a>
            </li>
            <li>
                <a href="perfectionnement.php" class="active">
                    <i class='bx bx-certification'></i>
                    <span class="links_name">Perfectionnement</span>
                </a>
            </li>
            <li>
                <a href="suiviFormation.php">
                    <i class='bx bx-line-chart'></i>
                    <span class="links_name">Suivi Formation</span>
                </a>
            </li>
            <li>
                <a href="gestion_documents.php">
                    <i class='bx bx-file'></i>
                    <span class="links_name">Documents</span>
                </a>
            </li>
            <li>
                <a href="gestion_notifications.php">
                    <i class='bx bx-bell'></i>
                    <span class="links_name">Notifications</span>
                </a>
            </li>
            <li>
                <a href="configurationAdmin.php">
                    <i class='bx bx-cog'></i>
                    <span class="links_name">Configuration</span>
                </a>
            </li>
            <li class="log_out">
                <a href="logoutAdmin.php">
                    <i class='bx bx-log-out'></i>
                    <span class="links_name">Déconnexion</span>
                </a>
            </li>
        </ul>
    </div>
    
    <section class="home-section">
        <nav>
            <div class="sidebar-button">
                <i class='bx bx-menu sidebarBtn'></i>
                <span class="dashboard">Gestion des Formations</span>
            </div>
            <div class="search-box">
                <input type="text" id="searchGlobal" placeholder="Rechercher...">
                <i class='bx bx-search'></i>
            </div>
            <div class="profile-details">
                <span class="admin_name">Admin</span>
                <i class='bx bx-chevron-down'></i>
            </div>
        </nav>
        
        <div class="home-content">
            <div class="page-title">
                <div class="title">
                    <h1>Employés soumis à un stage de perfectionnement</h1>
                    <p class="text-muted">Employés ayant besoin d'un stage après 10 ans depuis leur dernière formation</p>
                </div>
            </div>
            
            <!-- Formulaire de filtre -->
            <div class="filter-form">
                <div class="filter-header">
                    <h3><i class="fas fa-filter"></i> Filtres</h3>
                </div>
                <form method="get" action="perfectionnement.php">
                    <div class="filter-container">
                        <div class="filter-item">
                            <label for="formation" class="form-label">Formation</label>
                            <select name="formation" id="formation" class="form-select">
                                <option value="">Toutes les formations</option>
                                <?php while ($formation = $result_formations->fetch_assoc()): ?>
                                    <option value="<?= $formation['id_formation'] ?>" <?= (isset($_GET['formation']) && $_GET['formation'] == $formation['id_formation']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($formation['nom_formation']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="ville" class="form-label">Ville</label>
                            <select name="ville" id="ville" class="form-select">
                                <option value="">Toutes les villes</option>
                                <?php while ($ville = $result_villes->fetch_assoc()): ?>
                                    <option value="<?= $ville['id_ville'] ?>" <?= (isset($_GET['ville']) && $_GET['ville'] == $ville['id_ville']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ville['nom_ville']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="service" class="form-label">Service</label>
                            <select name="service" id="service" class="form-select">
                                <option value="">Tous les services</option>
                                <?php while ($service = $result_services->fetch_assoc()): ?>
                                    <option value="<?= $service['id_service'] ?>" <?= (isset($_GET['service']) && $_GET['service'] == $service['id_service']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($service['nom_service']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="grade" class="form-label">Grade</label>
                            <select name="grade" id="grade" class="form-select">
                                <option value="">Tous les grades</option>
                                <?php while ($grade = $result_grades->fetch_assoc()): ?>
                                    <option value="<?= $grade['grade'] ?>" <?= (isset($_GET['grade']) && $_GET['grade'] == $grade['grade']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($grade['grade']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="sexe" class="form-label">Sexe</label>
                            <select name="sexe" id="sexe" class="form-select">
                                <option value="">Tous</option>
                                <option value="M" <?= (isset($_GET['sexe']) && $_GET['sexe'] == 'M') ? 'selected' : '' ?>>Masculin</option>
                                <option value="F" <?= (isset($_GET['sexe']) && $_GET['sexe'] == 'F') ? 'selected' : '' ?>>Féminin</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="filter-buttons">
                        <a href="perfectionnement.php" class="btn btn-outline-secondary">
                            <i class="fas fa-redo"></i> Réinitialiser
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrer
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Tableau des résultats -->
            <div class="results-table">
                <div class="table-responsive">
                    <table class="table table-hover" id="perfectionnementTable">
                        <thead>
                            <tr>
                                <th>Nom et Prénom</th>
                                <th>Formation</th>
                                <th>Date de recrutement</th>
                                <th>Ville</th>
                                <th>Service</th>
                                <th>Grade</th>
                                <th>Sexe</th>
                                <th>Nationalité</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if ($result && $result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) { 
                                    $dateRecrutement = new DateTime($row['date_recrutement']);
                                    $formattedDateRecrutement = $dateRecrutement->format('d/m/Y');
                                    $sexe = ($row['genre_empl'] == 'M') ? 'Masculin' : 'Féminin';
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nom_empl'] . ' ' . $row['prenom_empl']) ?></td>
                                    <td><?= htmlspecialchars($row['nom_formation']) ?></td>
                                    <td><?= $formattedDateRecrutement ?></td>
                                    <td><?= htmlspecialchars($row['nom_ville']) ?></td>
                                    <td><?= htmlspecialchars($row['nom_service']) ?></td>
                                    <td><?= htmlspecialchars($row['grade']) ?></td>
                                    <td><?= $sexe ?></td>
                                    <td><?= htmlspecialchars($row['nationalité']) ?></td>
                                </tr>
                            <?php 
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="8" class="text-center">Aucun employé éligible trouvé</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="results-footer">
    <div class="results-count">
        <?= ($result && $result->num_rows) ? $result->num_rows : 0 ?> employé(s) sur <?= $total_employees ?> total
    </div>
    <div class="action-buttons">
        <a href="export_perfectionnement.php<?= isset($_SERVER['QUERY_STRING']) && !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '' ?>" class="btn btn-danger" target="_blank">
            <i class="fas fa-file-pdf"></i> Exporter en PDF
        </a>
        <a href="download_perfectionnement.php<?= isset($_SERVER['QUERY_STRING']) && !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '' ?>" class="btn btn-primary" target="_blank">
            <i class="fas fa-download"></i> Télécharger en PDF
        </a>
    </div>
</div>
            </div>
        </div>
    </section>
    
    <script>
        // Fonction pour contrôler le menu latéral
        let sidebar = document.querySelector(".sidebar");
        let sidebarBtn = document.querySelector(".sidebarBtn");
        
        sidebarBtn.onclick = function() {
            sidebar.classList.toggle("active");
            if (sidebar.classList.contains("active")) {
                sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
            } else {
                sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
            }
        };
        
        // Recherche globale
        document.getElementById('searchGlobal').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const table = document.getElementById('perfectionnementTable');
            const rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                let found = false;
                const cells = rows[i].getElementsByTagName('td');
                
                // Skip the row if it's the "No results" message
                if (cells.length === 1 && cells[0].getAttribute('colspan')) {
                    continue;
                }
                
                for (let j = 0; j < cells.length; j++) {
                    const cellText = cells[j].textContent.toLowerCase();
                    if (cellText.indexOf(searchValue) > -1) {
                        found = true;
                        break;
                    }
                }
                
                rows[i].style.display = found ? '' : 'none';
            }
        });
        
        // Fonction pour l'impression du tableau
        function printTable() {
            const printWindow = window.open('', '_blank');
            
            // Récupérer les filtres actifs pour le titre
            const formation = document.getElementById('formation');
            const ville = document.getElementById('ville');
            const service = document.getElementById('service');
            const grade = document.getElementById('grade');
            const sexe = document.getElementById('sexe');
            
            let formationText = formation.options[formation.selectedIndex].text;
            let villeText = ville.options[ville.selectedIndex].text;
            let serviceText = service.options[service.selectedIndex].text;
            let gradeText = grade.options[grade.selectedIndex].text;
            let sexeText = sexe.options[sexe.selectedIndex].text;
            
            let filterText = 'Filtres : ';
            let filterApplied = false;
            
            if (formation.value) {
                filterText += 'Formation: ' + formationText + ', ';
                filterApplied = true;
            }
            
            if (ville.value) {
                filterText += 'Ville: ' + villeText + ', ';
                filterApplied = true;
            }
            
            if (service.value) {
                filterText += 'Service: ' + serviceText + ', ';
                filterApplied = true;
            }
            
            if (grade.value) {
                filterText += 'Grade: ' + gradeText + ', ';
                filterApplied = true;
            }
            
            if (sexe.value) {
                filterText += 'Sexe: ' + sexeText + ', ';
                filterApplied = true;
            }
            
            if (filterApplied) {
                filterText = filterText.slice(0, -2); // Enlever la dernière virgule et espace
            } else {
                filterText += 'Aucun';
            }
            
            // Date d'impression
            const today = new Date();
            const formattedDate = today.toLocaleDateString('fr-FR');
            
            // CSS pour l'impression
            const printStyle = `
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        margin: 20px;
                    }
                    h1 {
                        color: rgb(8, 100, 131);
                        text-align: center;
                    }
                    .filters, .date {
                        margin-bottom: 20px;
                    }
                    .date {
                        text-align: right;
                    }
                    table {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 20px;
                    }
                    th {
                        background-color: rgb(8, 100, 131);
                        color: white;
                        padding: 10px;
                        text-align: left;
                    }
                    td {
                        padding: 8px;
                        border-bottom: 1px solid #ddd;
                    }
                    tr:nth-child(even) {
                        background-color: #f2f2f2;
                    }
                    .footer {
                        text-align: center;
                        margin-top: 30px;
                        font-size: 12px;
                        color: #666;
                    }
                    @media print {
                        .no-print {
                            display: none;
                        }
                    }
                </style>
            `;
            
            // Contenu HTML pour l'impression
            let printContent = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Employés soumis à un stage de perfectionnement</title>
                    <meta charset="UTF-8">
                    ${printStyle}
                </head>
                <body>
                    <h1>Employés soumis à un stage de perfectionnement</h1>
                    <div class="date">Date d'impression: ${formattedDate}</div>
                    <div class="filters">${filterText}</div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Nom et Prénom</th>
                                <th>Formation</th>
                                <th>Date de recrutement</th>
                                <th>Ville</th>
                                <th>Service</th>
                                <th>Grade</th>
                                <th>Sexe</th>
                                <th>Nationalité</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            // Récupérer les données du tableau (uniquement les lignes visibles)
            const table = document.getElementById('perfectionnementTable');
            const rows = table.getElementsByTagName('tr');
            let visibleCount = 0;
            
            for (let i = 1; i < rows.length; i++) {
                if (rows[i].style.display !== 'none') {
                    const cells = rows[i].getElementsByTagName('td');
                    
                    // Ignorer la ligne "Aucun employé éligible trouvé"
                    if (cells.length === 1 && cells[0].getAttribute('colspan')) {
                        printContent += `
                            <tr>
                                <td colspan="8" style="text-align: center;">Aucun employé éligible trouvé</td>
                            </tr>
                        `;
                        continue;
                    }
                    
                    printContent += '<tr>';
                    for (let j = 0; j < cells.length; j++) {
                        printContent += `<td>${cells[j].textContent}</td>`;
                    }
                    printContent += '</tr>';
                    visibleCount++;
                }
            }
            
            // Finaliser le contenu HTML
            printContent += `
                        </tbody>
                    </table>
                    
                    <div class="footer">
                        ${visibleCount} employé(s) affiché(s)
                    </div>
                    
                    <div class="no-print" style="text-align: center; margin-top: 20px;">
                        <button onclick="window.print();" style="padding: 10px 20px; background-color: rgb(8, 100, 131); color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Imprimer cette page
                        </button>
                    </div>
                </body>
                </html>
            `;
            
            // Écrire dans la fenêtre d'impression
            printWindow.document.open();
            printWindow.document.write(printContent);
            printWindow.document.close();
        }
    </script>
</body>
</html>