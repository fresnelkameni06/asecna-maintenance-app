<?php
// Paramètres de connexion à la base de données
$host = "localhost"; // À modifier selon votre configuration
$dbname = "gestion_qualifs";
$username = "root"; // À modifier selon votre configuration
$password = ""; // À modifier selon votre configuration

try {
    // Connexion à la base de données avec PDO
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    // Configuration pour que PDO lance des exceptions en cas d'erreur
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Configuration pour récupérer les résultats sous forme de tableaux associatifs
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion à la base de données: " . $e->getMessage());
}

// Fonction pour récupérer toutes les formations
function getFormations($conn) {
    try {
        $sql = "SELECT f.id_formation, f.nom_formation, f.id_service, s.nom_service 
                FROM FORMATION f 
                JOIN SERVICE s ON f.id_service = s.id_service 
                ORDER BY f.nom_formation";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

// Fonction pour récupérer toutes les villes
function getVilles($conn) {
    try {
        $sql = "SELECT id_ville, nom_ville FROM VILLE ORDER BY nom_ville";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

// Fonction pour récupérer les employés éligibles à une formation
function getEligibleEmployees($conn, $formationId) {
    try {
        // Récupérer l'ID du service associé à la formation
        $sqlService = "SELECT id_service FROM FORMATION WHERE id_formation = :formationId";
        $stmtService = $conn->prepare($sqlService);
        $stmtService->bindParam(':formationId', $formationId, PDO::PARAM_INT);
        $stmtService->execute();
        $serviceResult = $stmtService->fetch();
        
        if (!$serviceResult) {
            return [];
        }
        
        $serviceId = $serviceResult['id_service'];
        $currentYear = date('Y');
        $currentDate = date('Y-m-d');
        
        // Requête pour trouver les employés éligibles
        $sql = "SELECT e.id_empl, e.nom_empl, e.prenom_empl, e.genre_empl, e.nationalité, 
                       e.date_naissance, e.date_recrutement, e.grade, v.nom_ville
                FROM EMPLOYE e
                JOIN VILLE v ON e.id_ville = v.id_ville
                WHERE 
                (
                    -- Critère 1: Employés avec 3+ ans d'ancienneté, qui n'ont pas fait la formation et dans le bon service
                    e.id_service = :serviceId 
                    AND DATEDIFF(:currentDate, e.date_recrutement) >= 1095 -- 3 ans en jours
                    AND e.id_empl NOT IN (
                        SELECT id_empl FROM LIGNE_FORMATION WHERE id_formation = :formationId
                    )
                )
                OR
                (
                    -- Critère 2: Employés ayant fait la formation il y a plus de 10 ans et avec plus de 3 ans avant retraite
                    e.id_empl IN (
                        SELECT id_empl FROM LIGNE_FORMATION 
                        WHERE id_formation = :formationId 
                        AND YEAR(:currentDate) - YEAR(date_deroulement) > 10
                    )
                    AND (YEAR(DATE_ADD(e.date_naissance, INTERVAL 65 YEAR)) - YEAR(:currentDate)) > 3
                )
                ORDER BY e.nom_empl, e.prenom_empl";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':serviceId', $serviceId, PDO::PARAM_INT);
        $stmt->bindParam(':formationId', $formationId, PDO::PARAM_INT);
        $stmt->bindParam(':currentDate', $currentDate);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        // En cas d'erreur, on peut logger l'erreur pour debugger
        error_log("Erreur SQL: " . $e->getMessage());
        return [];
    }
}

// Récupérer les formations pour le formulaire
$formations = getFormations($conn);
$villes = getVilles($conn);

// Informations de la formation sélectionnée (si une formation est sélectionnée)
$formationInfo = null;
$eligibleEmployees = [];

if (isset($_GET['formation']) && !empty($_GET['formation'])) {
    $formationId = intval($_GET['formation']);
    
    // Récupérer les informations de la formation
    $sqlFormation = "SELECT f.id_formation, f.nom_formation, f.id_service, s.nom_service 
                     FROM FORMATION f 
                     JOIN SERVICE s ON f.id_service = s.id_service 
                     WHERE f.id_formation = :formationId";
    $stmtFormation = $conn->prepare($sqlFormation);
    $stmtFormation->bindParam(':formationId', $formationId, PDO::PARAM_INT);
    $stmtFormation->execute();
    $formationInfo = $stmtFormation->fetch();
    
    if ($formationInfo) {
        $eligibleEmployees = getEligibleEmployees($conn, $formationId);
    }
}
?>
<?php
// Assurez-vous que la session est démarrée
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Définir le chemin de la photo de profil (utiliser celle de la session ou l'image par défaut)
$photoProfile = isset($_SESSION['photo_profile']) && !empty($_SESSION['photo_profile']) 
                ? $_SESSION['photo_profile'] 
                : 'assets/img/default.jpg';

// Vérifier si le fichier existe
if (!file_exists($photoProfile)) {
    $photoProfile = 'assets/img/default.jpg';
}

// Récupérer le nom complet de l'utilisateur
$nomUtilisateur = isset($_SESSION['nom_empl']) && isset($_SESSION['prenom_empl']) 
                  ? $_SESSION['nom_empl'] . ' ' . $_SESSION['prenom_empl']
                  : 'Utilisateur';

// Fonction pour vérifier si un document expire dans moins d'un an
function expirationProche($dateExpiration) {
    $aujourdhui = new DateTime();
    $dateExp = new DateTime($dateExpiration);
    $difference = $aujourdhui->diff($dateExp);
    
    // Si la date est déjà passée
    if ($dateExp < $aujourdhui) {
        return 'expiré';
    }
    
    // Si la date est dans moins d'un an
    if ($difference->y < 1) {
        return 'bientôt';
    }
    
    return 'valide';
}

// Fonction pour formater une date
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

// Compter le nombre de notifications non lues
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION WHERE est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];

// Récupérer les employés pour le sélecteur
$query = "SELECT id_empl, matricule, nom_empl, prenom_empl FROM EMPLOYE ORDER BY nom_empl, prenom_empl";
$stmt = $conn->prepare($query);
$stmt->execute();
$employes = $stmt->fetchAll();

// Compter le nombre total de documents et d'employés
$query = "SELECT COUNT(*) AS nb_documents FROM DOCUMENT";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbDocuments = $stmt->fetch()['nb_documents'];

$query = "SELECT COUNT(*) AS nb_employes FROM EMPLOYE";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbEmployes = $stmt->fetch()['nb_employes'];

// Compter les documents qui expirent bientôt
$query = "SELECT COUNT(*) AS nb_expirations FROM DOCUMENT 
          WHERE date_expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 YEAR)";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbExpirations = $stmt->fetch()['nb_expirations'];

// Récupérer les documents récents
$query = "SELECT d.id_doc, d.nom_doc, d.date_expiration, e.nom_empl, e.prenom_empl 
          FROM DOCUMENT d 
          JOIN EMPLOYE e ON d.id_empl = e.id_empl 
          ORDER BY d.date_upload DESC LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->execute();
$documentsRecents = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Qualifications - Éligibilité aux Formations</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
        :root {
            --primary-color: rgb(8, 100, 131);
        }
        
        .primary-bg {
            background-color: var(--primary-color);
        }
        
        .primary-text {
            color: var(--primary-color);
        }
        
        .dark {
            background-color: #181818;
            color: #e2e2e2;
        }
        .dark select, .dark input {
            background-color: #333333;
            color: #e2e2e2;
            border-color: #555555;
        }
        .dark th {
            background-color: #333333;
        }
        .dark tr:nth-child(even) {
            background-color: #2a2a2a;
        }
        .dark tr:hover {
            background-color: #3a3a3a;
        }
        .dark .bg-white {
            background-color: #222222;
        }
        .dark .border-gray-200 {
            border-color: #444444;
        }
        .dark .text-gray-700 {
            color: #d1d1d1;
        }
        .dark .shadow {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
        }
        .loading-spinner {
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top: 4px solid var(--primary-color);
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    
   
        /* Styles supplémentaires */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #f44336;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 4px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            width: 320px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        
        .notification-dropdown.show {
            display: block;
        }
        
        .notification-item {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        
        .notification-item:hover {
            background-color: #f9f9f9;
        }
        
        .notification-item.unread {
            background-color: #e6f7ff;
        }
        
        .notification-header {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .toast-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        .custom-toast {
            background: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 10px;
            min-width: 300px;
        }
        </style>
</head>
<body class="bg-gray-100 transition-colors duration-200">

<div class="sidebar">
      <div class="logo-details">
        <img src="asecna-logo.png" alt="Logo" class="sidebar-logo" />
      </div>
      <ul class="nav-links">
        <li>
          <a href="dashboard.php" class="active">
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
          <a href="gestion_documents.php">
          <i class='bx bx-file'></i>
            <span class="links_name">Documents</span>
          </a>
        </li>
        <li>
          <a href="gestion_notifications.php">
          <i class='bx bx-bell'></i>
            <span class="links_name">notifications</span>
          </a>
        </li>
        <li>
                <a href="suiviFormation.php">
                    <i class='bx bx-line-chart'></i>
                    <span class="links_name">Suivi Formation</span>
                </a>
            </li>
            <li>
          <a href="stageForm.php">
            <i class="fas fa-certificate"></i>
            <span class="links_name">Stage</span>
          </a>
        </li>
        <li>
          <a href="villeETservice1.php">
            <i class="bx bxs-map"></i>
            <span class="links_name">Villes et unités</span>
          </a>
        </li>
        <li>
          <a href="accountUser.php">
            <i class="bx bx-user"></i>
            <span class="links_name">Utilisateur</span>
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
            <i class="bx bx-log-out"></i>
            <span class="links_name">Déconnexion</span>
          </a>
        </li>
      </ul>
    </div>
    <section class="home-section">
        <nav>
            <div class="sidebar-button">
                <i class="bx bx-menu sidebarBtn"></i>
                <span class="dashboard">Gestion des Documents</span>
            </div>
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Recherche..." />
                <i class="bx bx-search" style="background:rgb(8, 100, 131);"></i>
            </div>
            
            <div class="notification position-relative" id="notification-container">
                <i class="bx bx-bell notification-icon"></i>
                <?php if ($nbNotifications > 0): ?>
                <span class="notification-badge"><?php echo $nbNotifications; ?></span>
                <?php endif; ?>
                <!-- Menu déroulant de notifications -->
                <div class="notification-dropdown" id="notification-dropdown">
                    <div class="notification-header">
                        <span>Notifications</span>
                        <a href="marquer_notifications_lues.php">Tout marquer comme lu</a>
                    </div>
                    <div id="notification-list">
                        <?php
                        // Récupérer les notifications récentes non lues
                        $query = "SELECT n.id_notif, n.message, n.date_creation, n.est_lu, e.prenom_empl, e.nom_empl 
                                  FROM NOTIFICATION n
                                  JOIN EMPLOYE e ON n.id_empl = e.id_empl
                                  ORDER BY n.est_lu ASC, n.date_creation DESC
                                  LIMIT 5";
                        $stmt = $conn->prepare($query);
                        $stmt->execute();
                        $notifications = $stmt->fetchAll();
                        
                        if (count($notifications) > 0) {
                            foreach ($notifications as $notif) {
                                $unreadClass = $notif['est_lu'] ? '' : 'unread';
                                echo '<div class="notification-item ' . $unreadClass . '" data-id="' . $notif['id_notif'] . '">';
                                echo '<div class="d-flex">';
                                echo '<div class="me-3">';
                                echo '<i class="fas fa-exclamation-triangle text-warning"></i>';
                                echo '</div>';
                                echo '<div>';
                                echo '<div class="' . ($notif['est_lu'] ? '' : 'fw-bold') . '">' . $notif['message'] . '</div>';
                                echo '<small class="text-muted">' . date('d/m/Y H:i', strtotime($notif['date_creation'])) . '</small>';
                                echo '</div>';
                                echo '</div>';
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="notification-item">';
                            echo '<span>Aucune notification disponible.</span>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
            <div class="profile-details">
                <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil">
                <span class="admin_name"><?php echo htmlspecialchars($nomUtilisateur); ?></span>
            </div>
        </nav>

        <div class="home-content">
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-center mb-8 primary-text dark:text-blue-400">Maintenancier soumis à un stage de formation</h1>
        
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-semibold mb-4 text-gray-800 dark:text-gray-200">Sélection de la Formation</h2>
            
            <form action="" method="GET" id="formation_form">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="formation_select" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Formation</label>
                        <select id="formation_select" name="formation" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                            <option value="">Sélectionnez une formation</option>
                            <?php foreach ($formations as $formation): ?>
                                <option value="<?= $formation['id_formation'] ?>" <?= (isset($_GET['formation']) && $_GET['formation'] == $formation['id_formation']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($formation['nom_formation']) ?> (<?= htmlspecialchars($formation['nom_service']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="px-4 py-2 primary-bg text-white rounded-md hover:bg-opacity-90 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200">
                            Charger les employés éligibles
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <?php if (isset($formationInfo) && $formationInfo): ?>
        <div id="employee_container" class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200 mb-4 md:mb-0">
                    Employés éligibles à la formation : <?= htmlspecialchars($formationInfo['nom_formation']) ?>
                </h2>
                
                <div class="flex flex-wrap gap-2">
                    <button id="pdf_button" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition-colors duration-200 flex items-center">
                        <i class="fas fa-file-pdf mr-2"></i> Générer PDF
                    </button>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div>
                    <label for="ville_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par ville</label>
                    <select id="ville_filter" name="ville" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                        <option value="">Toutes les villes</option>
                        <?php foreach ($villes as $ville): ?>
                            <option value="<?= htmlspecialchars($ville['nom_ville']) ?>" <?= (isset($_GET['ville']) && $_GET['ville'] == $ville['nom_ville']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ville['nom_ville']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="grade_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par grade</label>
                    <input type="text" id="grade_filter" name="grade" placeholder="Saisir un grade (ex: cadre, assistant)" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base" value="<?= isset($_GET['grade']) ? htmlspecialchars($_GET['grade']) : '' ?>">
                </div>
                <div>
                    <label for="genre_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par genre</label>
                    <select id="genre_filter" name="genre" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                        <option value="">Tous les genres</option>
                        <option value="M" <?= (isset($_GET['genre']) && $_GET['genre'] == 'M') ? 'selected' : '' ?>>Masculin</option>
                        <option value="F" <?= (isset($_GET['genre']) && $_GET['genre'] == 'F') ? 'selected' : '' ?>>Féminin</option>
                    </select>
                </div>
                
                <!-- Champs cachés pour conserver la formation sélectionnée -->
                <input type="hidden" name="formation" value="<?= htmlspecialchars($_GET['formation']) ?>" id="hidden_formation">
            </div>
            
            <div class="overflow-x-auto">
                <table id="employee_table" class="min-w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <thead>
                        <tr>
                            <th class="py-3 px-4 bg-gray-100 dark:bg-gray-700 text-left text-xs font-medium text-gray-600 dark:text-gray-300 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">Nom</th>
                            <th class="py-3 px-4 bg-gray-100 dark:bg-gray-700 text-left text-xs font-medium text-gray-600 dark:text-gray-300 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">Prénom</th>
                            <th class="py-3 px-4 bg-gray-100 dark:bg-gray-700 text-left text-xs font-medium text-gray-600 dark:text-gray-300 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">Ville</th>
                            <th class="py-3 px-4 bg-gray-100 dark:bg-gray-700 text-left text-xs font-medium text-gray-600 dark:text-gray-300 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">Grade</th>
                            <th class="py-3 px-4 bg-gray-100 dark:bg-gray-700 text-left text-xs font-medium text-gray-600 dark:text-gray-300 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">Genre</th>
                            <th class="py-3 px-4 bg-gray-100 dark:bg-gray-700 text-left text-xs font-medium text-gray-600 dark:text-gray-300 uppercase tracking-wider border-b border-gray-200 dark:border-gray-700">Nationalité</th>
                        </tr>
                    </thead>
                    <tbody id="employee_list">
                        <?php 
                        // Filtrage des employés selon les critères (le filtrage se fait dynamiquement via JavaScript)
                        if (count($eligibleEmployees) > 0):
                            foreach ($eligibleEmployees as $emp):
                        ?>
                                <tr class="employee-row hover:bg-gray-50 dark:hover:bg-gray-700" 
                                    data-ville="<?= htmlspecialchars($emp['nom_ville']) ?>" 
                                    data-grade="<?= htmlspecialchars($emp['grade']) ?>" 
                                    data-genre="<?= htmlspecialchars($emp['genre_empl']) ?>">
                                    <td class="py-3 px-4 border-b border-gray-200 dark:border-gray-700"><?= htmlspecialchars($emp['nom_empl']) ?></td>
                                    <td class="py-3 px-4 border-b border-gray-200 dark:border-gray-700"><?= htmlspecialchars($emp['prenom_empl']) ?></td>
                                    <td class="py-3 px-4 border-b border-gray-200 dark:border-gray-700"><?= htmlspecialchars($emp['nom_ville']) ?></td>
                                    <td class="py-3 px-4 border-b border-gray-200 dark:border-gray-700"><?= htmlspecialchars($emp['grade']) ?></td>
                                    <td class="py-3 px-4 border-b border-gray-200 dark:border-gray-700"><?= htmlspecialchars($emp['genre_empl']) ?></td>
                                    <td class="py-3 px-4 border-b border-gray-200 dark:border-gray-700"><?= htmlspecialchars($emp['nationalité']) ?></td>
                                </tr>
                        <?php 
                            endforeach;
                        else:
                        ?>
                            <tr>
                                <td colspan="6" class="py-4 px-4 text-center text-gray-500 dark:text-gray-400">Aucun employé éligible trouvé pour cette formation.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div id="no_results" class="py-8 text-center hidden">
                <p class="text-gray-600 dark:text-gray-400">Aucun employé correspondant aux critères de filtrage.</p>
            </div>
            
            <div class="mt-6 text-right">
                <p class="text-sm text-gray-600 dark:text-gray-400" id="count_display">Nombre total d'employés éligibles: <?= count($eligibleEmployees) ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Check for dark mode preference
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        }
        
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', event => {
            if (event.matches) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            const villeFilter = document.getElementById('ville_filter');
            const gradeFilter = document.getElementById('grade_filter');
            const genreFilter = document.getElementById('genre_filter');
            const employeeRows = document.querySelectorAll('.employee-row');
            const noResults = document.getElementById('no_results');
            const countDisplay = document.getElementById('count_display');
            
            // Appliquer les filtres sur changement
            if (villeFilter) villeFilter.addEventListener('change', applyFilters);
            if (gradeFilter) gradeFilter.addEventListener('input', applyFilters);
            if (genreFilter) genreFilter.addEventListener('change', applyFilters);
            
            // Fonction pour appliquer les filtres
            function applyFilters() {
                const selectedVille = villeFilter.value.toLowerCase();
                const selectedGrade = gradeFilter.value.toLowerCase();
                const selectedGenre = genreFilter.value;
                
                let visibleCount = 0;
                
                employeeRows.forEach(row => {
                    const ville = row.getAttribute('data-ville').toLowerCase();
                    const grade = row.getAttribute('data-grade').toLowerCase();
                    const genre = row.getAttribute('data-genre');
                    
                    const matchVille = !selectedVille || ville === selectedVille;
                    const matchGrade = !selectedGrade || grade.includes(selectedGrade);
                    const matchGenre = !selectedGenre || genre === selectedGenre;
                    
                    if (matchVille && matchGrade && matchGenre) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Afficher/masquer le message "Aucun résultat"
                if (visibleCount === 0 && employeeRows.length > 0) {
                    noResults.classList.remove('hidden');
                } else {
                    noResults.classList.add('hidden');
                }
                
                // Mettre à jour le compteur
                countDisplay.textContent = `Nombre d'employés correspondant aux critères: ${visibleCount}`;
            }
            
            // Appliquer les filtres au chargement de la page
            applyFilters();
            
            // Event listener pour le bouton PDF
            const pdfButton = document.getElementById('pdf_button');
            if (pdfButton) {
                pdfButton.addEventListener('click', generatePDF);
            }
            
            function generatePDF() {
                const formationId = document.getElementById('hidden_formation').value;
                const ville = villeFilter.value;
                const grade = gradeFilter.value;
                const genre = genreFilter.value;
                
                // Créer l'URL pour le fichier de génération PDF
                let pdfUrl = 'generate_pdf_formation.php?formation=' + formationId;
                
                if (ville) {
                    pdfUrl += '&ville=' + encodeURIComponent(ville);
                }
                
                if (grade) {
                    pdfUrl += '&grade=' + encodeURIComponent(grade);
                }
                
                if (genre) {
                    pdfUrl += '&genre=' + encodeURIComponent(genre);
                }
                
                // Ouvrir dans un nouvel onglet
                window.open(pdfUrl, '_blank');
            }
        });
    </script>
</script>

</div>
</section>
<?php 
       include('foot.php');
    ?>
