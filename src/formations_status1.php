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

// Définir la date actuelle
$currentDate = date('Y-m-d');

// 1. Mettre à jour les formations futures comme "Planifiée"
$query = "UPDATE LIGNE_FORMATION 
          SET statut = 'Planifiée' 
          WHERE (statut IS NULL OR statut = '') 
          AND date_debut > :current_date";
$stmt = $conn->prepare($query);
$stmt->bindParam(':current_date', $currentDate);
$stmt->execute();

// 2. Mettre à jour les formations planifiées qui démarrent aujourd'hui (passage à "en cours")
$query = "UPDATE LIGNE_FORMATION 
          SET statut = 'en cours' 
          WHERE (statut = 'Planifiée' OR statut = 'planifiée') 
          AND date_debut = :current_date";
$stmt = $conn->prepare($query);
$stmt->bindParam(':current_date', $currentDate);
$stmt->execute();

// 3. Mettre à jour les formations qui terminent aujourd'hui (passage à "en attente")
$query = "UPDATE LIGNE_FORMATION 
          SET statut = 'en attente' 
          WHERE statut = 'en cours' 
          AND date_deroulement = :current_date";
$stmt = $conn->prepare($query);
$stmt->bindParam(':current_date', $currentDate);
$stmt->execute();

// 4. Créer des notifications pour les formations qui débutent aujourd'hui
$query = "SELECT lf.id_empl, lf.id_formation, f.nom_formation, e.nom_empl, e.prenom_empl, lf.date_debut, lf.lieu
          FROM LIGNE_FORMATION lf
          JOIN FORMATION f ON lf.id_formation = f.id_formation 
          JOIN EMPLOYE e ON lf.id_empl = e.id_empl
          WHERE lf.statut = 'en cours' 
          AND lf.date_debut = :current_date
          AND NOT EXISTS (
              SELECT 1 FROM NOTIFICATION n 
              WHERE n.id_empl = lf.id_empl 
              AND n.type_notif = 'debut_formation' 
              AND n.message LIKE CONCAT('%', f.nom_formation, '%', DATE_FORMAT(lf.date_debut, '%d/%m/%Y'), '%')
          )";
$stmt = $conn->prepare($query);
$stmt->bindParam(':current_date', $currentDate);
$stmt->execute();
$formations_debutees = $stmt->fetchAll();

// Créer les notifications pour les formations qui viennent de débuter
foreach ($formations_debutees as $formation) {
    $date_formattee = date('d/m/Y', strtotime($formation['date_debut']));
    $message = "La formation \"{$formation['nom_formation']}\" de {$formation['prenom_empl']} {$formation['nom_empl']} a débuté le {$date_formattee}.";
    
    // Notification pour l'administrateur
    $admin_id = $_SESSION['id_empl']; // Variable séparée pour bindParam
    $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
              VALUES (:message, NOW(), 0, 'debut_formation', :admin_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':message', $message);
    $stmt->bindParam(':admin_id', $admin_id);
    $stmt->execute();
    
    // Notification pour l'employé
    $message_employe = "Votre formation \"{$formation['nom_formation']}\" a débuté le {$date_formattee}.";
    $employe_id = $formation['id_empl']; // Variable séparée pour bindParam
    $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
              VALUES (:message, NOW(), 0, 'debut_formation', :employe_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':message', $message_employe);
    $stmt->bindParam(':employe_id', $employe_id);
    $stmt->execute();
}

// 5. Créer des notifications pour les formations qui viennent de se terminer
$query = "SELECT lf.id_empl, lf.id_formation, f.nom_formation, e.nom_empl, e.prenom_empl, lf.date_deroulement, lf.lieu
          FROM LIGNE_FORMATION lf
          JOIN FORMATION f ON lf.id_formation = f.id_formation 
          JOIN EMPLOYE e ON lf.id_empl = e.id_empl
          WHERE lf.statut = 'en attente' 
          AND lf.date_deroulement = :current_date
          AND NOT EXISTS (
              SELECT 1 FROM NOTIFICATION n 
              WHERE n.id_empl = lf.id_empl 
              AND n.type_notif = 'fin_formation' 
              AND n.message LIKE CONCAT('%', f.nom_formation, '%', DATE_FORMAT(lf.date_deroulement, '%d/%m/%Y'), '%')
          )";
$stmt = $conn->prepare($query);
$stmt->bindParam(':current_date', $currentDate);
$stmt->execute();
$formations_terminees = $stmt->fetchAll();

// Créer les notifications pour les formations terminées
foreach ($formations_terminees as $formation) {
    $date_formattee = date('d/m/Y', strtotime($formation['date_deroulement']));
    $message = "La formation \"{$formation['nom_formation']}\" de {$formation['prenom_empl']} {$formation['nom_empl']} s'est terminée le {$date_formattee}. Veuillez valider cette formation.";
    
    // Notification pour l'administrateur
    $admin_id = $_SESSION['id_empl']; // Variable séparée pour bindParam
    $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
              VALUES (:message, NOW(), 0, 'fin_formation', :admin_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':message', $message);
    $stmt->bindParam(':admin_id', $admin_id);
    $stmt->execute();
    
    // Notification pour l'employé
    $message_employe = "Votre formation \"{$formation['nom_formation']}\" est terminée depuis le {$date_formattee}. Elle est en attente de validation.";
    $employe_id = $formation['id_empl']; // Variable séparée pour bindParam
    $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
              VALUES (:message, NOW(), 0, 'fin_formation', :employe_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':message', $message_employe);
    $stmt->bindParam(':employe_id', $employe_id);
    $stmt->execute();
}

// Récupérer les services pour le filtre
$query = "SELECT id_service, nom_service FROM SERVICE ORDER BY nom_service";
$stmt = $conn->prepare($query);
$stmt->execute();
$services = $stmt->fetchAll();

// Récupérer les villes pour le filtre
$query = "SELECT id_ville, nom_ville FROM VILLE ORDER BY nom_ville";
$stmt = $conn->prepare($query);
$stmt->execute();
$villes = $stmt->fetchAll();


// Compter le nombre de notifications non lues
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION WHERE est_lu = 0 AND id_empl = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['id_empl']);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];

// Compter les messages non lus
$query = "SELECT COUNT(*) AS nb_messages FROM MESSAGE 
          WHERE id_empl_destinataire = :admin_id 
          AND id_empl_expediteur IN (SELECT id_empl FROM EMPLOYE WHERE type_compte <> 'Admin')
          AND est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':admin_id', $_SESSION['id_empl']);
$stmt->execute();
$result = $stmt->fetch();
$nbMessagesNonLus = $result['nb_messages'];

// Total des notifications non lues (notifications + messages)
$totalNotificationsNonLues = $nbNotifications + $nbMessagesNonLus;

// Récupérer les notifications récentes non lues (limité à 5)
$query = "SELECT n.id_notif, n.message, n.date_creation, n.est_lu, e.prenom_empl, e.nom_empl, n.type_notif
          FROM NOTIFICATION n
          JOIN EMPLOYE e ON n.id_empl = e.id_empl
          WHERE n.id_empl = :user_id
          ORDER BY n.est_lu ASC, n.date_creation DESC
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['id_empl']);
$stmt->execute();
$recentNotifications = $stmt->fetchAll();

// Récupérer les messages récents non lus (limité à 5)
$query = "SELECT m.id_message, m.contenu, m.date_envoi, m.est_lu, 
          e.prenom_empl as expediteur_prenom, e.nom_empl as expediteur_nom, e.id_empl as expediteur_id
          FROM MESSAGE m
          JOIN EMPLOYE e ON m.id_empl_expediteur = e.id_empl
          WHERE m.id_empl_destinataire = :user_id
          AND e.type_compte <> 'Admin'
          ORDER BY m.est_lu ASC, m.date_envoi DESC
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['id_empl']);
$stmt->execute();
$recentMessages = $stmt->fetchAll();


// Récupérer les formations avec les employés selon les filtres
$whereClause = "";
$params = [];

if (isset($_GET['matricule']) && !empty($_GET['matricule'])) {
    $whereClause .= " AND e.matricule LIKE :matricule";
    $params[':matricule'] = '%' . $_GET['matricule'] . '%';
}

if (isset($_GET['id_ville']) && !empty($_GET['id_ville'])) {
    $whereClause .= " AND e.id_ville = :id_ville";
    $params[':id_ville'] = $_GET['id_ville'];
}

if (isset($_GET['id_service']) && !empty($_GET['id_service'])) {
    $whereClause .= " AND e.id_service = :id_service";
    $params[':id_service'] = $_GET['id_service'];
}

if (isset($_GET['statut']) && !empty($_GET['statut'])) {
    $whereClause .= " AND LOWER(lf.statut) LIKE LOWER(:statut)";
    $params[':statut'] = '%' . $_GET['statut'] . '%';
}

$query = "SELECT lf.id_empl, lf.id_formation, e.matricule, e.nom_empl, e.prenom_empl, e.grade, 
                 v.id_ville, v.nom_ville, s.id_service, s.nom_service, f.nom_formation, lf.date_debut, 
                 lf.date_deroulement, lf.lieu, lf.numero_formation, lf.statut
          FROM LIGNE_FORMATION lf
          JOIN EMPLOYE e ON lf.id_empl = e.id_empl
          JOIN VILLE v ON e.id_ville = v.id_ville
          JOIN SERVICE s ON e.id_service = s.id_service
          JOIN FORMATION f ON lf.id_formation = f.id_formation
          WHERE 1=1 " . $whereClause . "
          ORDER BY lf.statut, lf.date_deroulement DESC";

$stmt = $conn->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value); // bindValue au lieu de bindParam pour les valeurs de filtre
}
$stmt->execute();
$formations = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi des Formations - ASECNA</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css">
    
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
        /* Styles pour la cloche de notification */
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

.notification-tabs {
    display: flex;
    border-bottom: 1px solid #eee;
}

.notification-tab {
    flex: 1;
    text-align: center;
    padding: 10px;
    font-weight: 500;
    cursor: pointer;
    position: relative;
}

.notification-tab.active {
    color: #5D5CDE;
    border-bottom: 2px solid #5D5CDE;
}

.notification-tab-badge {
    position: absolute;
    top: 5px;
    right: 10px;
    background: #f44336;
    color: white;
    border-radius: 50%;
    width: 16px;
    height: 16px;
    font-size: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-content {
    display: none;
}

.notification-content.active {
    display: block;
}
        
        .en-cours-badge {
            background-color: #ffa500; /* Orange */
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .en-attente-badge {
            background-color: #3498db; /* Bleu */
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .termine-badge {
            background-color: #2ecc71; /* Vert */
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .planifiee-badge {
            background-color: #9b59b6; /* Violet */
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
        }
        /* Styles pour assurer la visibilité des boutons */
.btn-group {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    justify-content: center;
}

.btn {
    margin-bottom: 5px;
    white-space: nowrap;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    border-radius: 0.2rem;
}

.en-cours-badge, .en-attente-badge, .termine-badge, .badge {
    display: inline-block;
    padding: 0.25em 0.6em;
    font-size: 0.75em;
    font-weight: 700;
    white-space: nowrap;
    border-radius: 0.25rem;
    text-align: center;
}

/* Assurer un contraste suffisant */
.dark .btn-success, .dark .btn-danger, .dark .btn-info {
    color: white !important;
}

.dark .btn-success:hover, .dark .btn-danger:hover, .dark .btn-info:hover {
    filter: brightness(1.1);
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
            <span class="links_name">Notifications</span>
          </a>
        </li>
        <li>
            <a href="gestion_messages.php" class="active">
                <i class='bx bx-message-square-detail'></i>
                <span class="links_name">Messages</span>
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
            <a href="formations_statut.php" class="active">
                <i class="fas fa-tasks"></i>
                <span class="links_name">Statut</span>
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
            <span class="dashboard">Statuts Formation</span>
        </div>
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Recherche..." />
            <i class="bx bx-search" style="background:rgb(8, 100, 131);"></i>
        </div>
        
        <div class="notification position-relative" id="notification-container">
    <i class="bx bx-bell notification-icon"></i>
    <?php if ($totalNotificationsNonLues > 0): ?>
    <span class="notification-badge"><?php echo $totalNotificationsNonLues; ?></span>
    <?php endif; ?>
    <!-- Menu déroulant de notifications -->
    <div class="notification-dropdown" id="notification-dropdown">
        <div class="notification-tabs">
            <div class="notification-tab active" data-tab="notifications">
                Notifications
                <?php if ($nbNotifications > 0): ?>
                <span class="notification-tab-badge"><?php echo $nbNotifications; ?></span>
                <?php endif; ?>
            </div>
            <div class="notification-tab" data-tab="messages">
                Messages
                <?php if ($nbMessagesNonLus > 0): ?>
                <span class="notification-tab-badge"><?php echo $nbMessagesNonLus; ?></span>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Contenu de l'onglet Notifications -->
        <div class="notification-content active" id="notifications-content">
            <div class="notification-header">
                <span>Notifications récentes</span>
                <a href="marquer_notifications_lues.php">Tout marquer comme lu</a>
            </div>
            <div id="notification-list">
                <?php if (count($recentNotifications) > 0): ?>
                    <?php foreach ($recentNotifications as $notif): ?>
                        <?php $unreadClass = $notif['est_lu'] ? '' : 'unread'; ?>
                        <div class="notification-item <?php echo $unreadClass; ?>" data-id="<?php echo $notif['id_notif']; ?>" data-type="notification">
                            <div class="d-flex">
                                <div class="me-3">
                                    <i class="fas fa-exclamation-triangle text-warning"></i>
                                </div>
                                <div>
                                    <div class="<?php echo $notif['est_lu'] ? '' : 'fw-bold'; ?>"><?php echo $notif['message']; ?></div>
                                    <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($notif['date_creation'])); ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="notification-item">
                        <span>Aucune notification disponible.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Contenu de l'onglet Messages -->
        <div class="notification-content" id="messages-content">
            <div class="notification-header">
                <span>Messages récents</span>
                <a href="marquer_tous_messages_lus.php">Tout marquer comme lu</a>
            </div>
            <div id="messages-list">
                <?php if (count($recentMessages) > 0): ?>
                    <?php foreach ($recentMessages as $message): ?>
                        <?php $unreadClass = $message['est_lu'] ? '' : 'unread'; ?>
                        <div class="notification-item <?php echo $unreadClass; ?>" data-id="<?php echo $message['id_message']; ?>" data-type="message" data-empl="<?php echo $message['expediteur_id']; ?>">
                            <div class="d-flex">
                                <div class="me-3">
                                    <i class="fas fa-envelope text-primary"></i>
                                </div>
                                <div>
                                    <div class="<?php echo $message['est_lu'] ? '' : 'fw-bold'; ?>">
                                        <strong><?php echo $message['expediteur_prenom'] . ' ' . $message['expediteur_nom']; ?></strong>
                                    </div>
                                    <div class="text-truncate" style="max-width: 230px;"><?php echo $message['contenu']; ?></div>
                                    <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($message['date_envoi'])); ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="notification-item">
                        <span>Aucun message disponible.</span>
                    </div>
                <?php endif; ?>
            </div>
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
            <h1 class="text-3xl font-bold text-center mb-8 primary-text dark:text-blue-400">Statut des Formations</h1>
            
            <!-- Filtres -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
                <h2 class="text-xl font-semibold mb-4 text-gray-800 dark:text-gray-200">Filtres</h2>
                <form action="" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label for="matricule" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Matricule</label>
                        <input type="text" id="matricule" name="matricule" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base" placeholder="Matricule employé" value="<?php echo isset($_GET['matricule']) ? htmlspecialchars($_GET['matricule']) : ''; ?>">
                    </div>
                    
                    <div>
                        <label for="id_ville" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ville</label>
                        <select id="id_ville" name="id_ville" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                            <option value="">Toutes les villes</option>
                            <?php foreach ($villes as $ville): ?>
                                <option value="<?= htmlspecialchars($ville['id_ville']) ?>" <?= isset($_GET['id_ville']) && $_GET['id_ville'] == $ville['id_ville'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ville['nom_ville']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="id_service" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Service</label>
                        <select id="id_service" name="id_service" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                            <option value="">Tous les services</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?= htmlspecialchars($service['id_service']) ?>" <?= isset($_GET['id_service']) && $_GET['id_service'] == $service['id_service'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($service['nom_service']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="statut" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Statut</label>
                        <select id="statut" name="statut" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                            <option value="">Tous les statuts</option>
                            <option value="Planifiée" <?= isset($_GET['statut']) && $_GET['statut'] == 'Planifiée' ? 'selected' : '' ?>>Planifiée</option>
                            <option value="en cours" <?= isset($_GET['statut']) && $_GET['statut'] == 'en cours' ? 'selected' : '' ?>>En cours</option>
                            <option value="en attente" <?= isset($_GET['statut']) && $_GET['statut'] == 'en attente' ? 'selected' : '' ?>>En attente</option>
                            <option value="terminé" <?= isset($_GET['statut']) && $_GET['statut'] == 'terminé' ? 'selected' : '' ?>>Terminé</option>
                        </select>
                    </div>
                    
                    <div class="md:col-span-4 flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200">
                            <i class="fas fa-filter mr-2"></i> Filtrer
                        </button>
                        <a href="formations_statut.php" class="ml-4 px-6 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-400 transition-colors duration-200">
                            <i class="fas fa-sync-alt mr-2"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Statistiques -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-100 text-purple-500 mr-4">
                            <i class="fas fa-calendar-alt text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Formations planifiées</p>
                            <?php
                            $query = "SELECT COUNT(*) as count FROM LIGNE_FORMATION WHERE statut = 'Planifiée' OR statut = 'planifiée'";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            $planifiees = $stmt->fetch();
                            ?>
                            <p class="text-2xl font-semibold text-gray-700 dark:text-gray-200"><?= $planifiees['count'] ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-orange-100 text-orange-500 mr-4">
                            <i class="fas fa-spinner text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Formations en cours</p>
                            <?php
                            $query = "SELECT COUNT(*) as count FROM LIGNE_FORMATION WHERE statut = 'En cours'";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            $enCours = $stmt->fetch();
                            ?>
                            <p class="text-2xl font-semibold text-gray-700 dark:text-gray-200"><?= $enCours['count'] ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 text-blue-500 mr-4">
                            <i class="fas fa-clock text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Formations en attente</p>
                            <?php
                            $query = "SELECT COUNT(*) as count FROM LIGNE_FORMATION WHERE statut = 'En attente'";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            $enAttente = $stmt->fetch();
                            ?>
                            <p class="text-2xl font-semibold text-gray-700 dark:text-gray-200"><?= $enAttente['count'] ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100 text-green-500 mr-4">
                            <i class="fas fa-check text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Formations terminées</p>
                            <?php
                            // Modification pour prendre en compte toutes les variations possibles de "terminé"
                            $query = "SELECT COUNT(*) as count FROM LIGNE_FORMATION 
                                      WHERE statut = 'Terminée' OR statut = 'terminée' OR statut = 'Terminé' OR statut = 'terminé'";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            $terminees = $stmt->fetch();
                            ?>
                            <p class="text-2xl font-semibold text-gray-700 dark:text-gray-200"><?= $terminees['count'] ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Liste des formations -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 text-gray-800 dark:text-gray-200">Liste des formations</h2>
                
                <div class="overflow-x-auto">
                    <table id="formations-table" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                        <thead>
                            <tr>
                                <th>Matricule</th>
                                <th>Nom & Prénom</th>
                                <th>Formation</th>
                                <th>Date début</th>
                                <th>Date fin</th>
                                <th>Lieu</th>
                                <th>Ville</th>
                                <th>Service</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($formations) > 0): ?>
                                <?php foreach ($formations as $formation): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($formation['matricule']) ?></td>
                                        <td><?= htmlspecialchars($formation['nom_empl'] . ' ' . $formation['prenom_empl']) ?></td>
                                        <td><?= htmlspecialchars($formation['nom_formation']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($formation['date_debut'])) ?></td>
                                        <td><?= date('d/m/Y', strtotime($formation['date_deroulement'])) ?></td>
                                        <td><?= htmlspecialchars($formation['lieu']) ?></td>
                                        <td><?= htmlspecialchars($formation['nom_ville']) ?></td>
                                        <td><?= htmlspecialchars($formation['nom_service']) ?></td>
                                        <td>
                                            <?php 
                                            $statusBadge = '';
                                            // Normaliser la valeur du statut en minuscules et sans espaces supplémentaires
                                            $statusNormalized = trim(strtolower($formation['statut']));
                                            
                                            switch($statusNormalized) {
                                                case 'planifiée':
                                                case 'planifiee':
                                                    $statusBadge = '<span class="planifiee-badge">Planifiée</span>';
                                                    break;
                                                case 'en cours':
                                                    $statusBadge = '<span class="en-cours-badge">En cours</span>';
                                                    break;
                                                case 'en attente':
                                                    $statusBadge = '<span class="en-attente-badge">En attente</span>';
                                                    break;
                                                case 'terminée':
                                                case 'terminee':
                                                case 'terminé': 
                                                case 'termine':
                                                    $statusBadge = '<span class="termine-badge">Terminé</span>';
                                                    break;
                                                default:
                                                    // Afficher la valeur telle quelle avec un style générique
                                                    $statusBadge = '<span class="badge bg-secondary">' . htmlspecialchars($formation['statut']) . '</span>';
                                            }
                                            echo $statusBadge;
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                            // Réutiliser $statusNormalized pour la condition
                                            if ($statusNormalized == 'en attente'): 
                                            ?>
                                                <a href="yohan.php?grade=<?= htmlspecialchars($formation['grade']) ?>&id_service=<?= htmlspecialchars($formation['id_service']) ?>&id_ville=<?= htmlspecialchars($formation['id_ville']) ?>&nom_ville=<?= htmlspecialchars($formation['nom_ville']) ?>&nom_service=<?= htmlspecialchars($formation['nom_service']) ?>" class="btn btn-sm btn-success mb-1" title="Valider la formation">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                              
                                                <button class="btn btn-sm btn-danger mb-1 btn-delete" 
                                                        data-id-empl="<?= $formation['id_empl'] ?>" 
                                                        data-id-formation="<?= $formation['id_formation'] ?>"
                                                        data-nom-empl="<?= htmlspecialchars($formation['nom_empl'] . ' ' . $formation['prenom_empl']) ?>"
                                                        data-nom-formation="<?= htmlspecialchars($formation['nom_formation']) ?>"
                                                        title="Supprimer">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-info mb-1" title="Détails">
                                                    <i class="fas fa-info-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center py-4">Aucune formation trouvée</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal de confirmation de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirmation de suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer la formation <strong id="formation-name"></strong> pour l'employé <strong id="employee-name"></strong> ?</p>
                <p class="text-danger">Cette action est irréversible !</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">Supprimer</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript pour DataTables -->
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    $(document).ready(function() {
        // Initialisation du mode sombre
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
        
        // Toggle de la sidebar
        let sidebar = document.querySelector(".sidebar");
        let sidebarBtn = document.querySelector(".sidebarBtn");
        
        sidebarBtn.onclick = function() {
            sidebar.classList.toggle("active");
            if(sidebar.classList.contains("active")) {
                sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
            } else {
                sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
            }
        };
        
        // Toggle des notifications
        
        
        // Initialisation de DataTables
        $('#formations-table').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
            },
            responsive: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]]
        });
        
        // Modal de suppression
        let deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        let idEmplToDelete = null;
        let idFormationToDelete = null;
        
        $('.btn-delete').click(function() {
            idEmplToDelete = $(this).data('id-empl');
            idFormationToDelete = $(this).data('id-formation');
            const employeeName = $(this).data('nom-empl');
            const formationName = $(this).data('nom-formation');
            
            $('#employee-name').text(employeeName);
            $('#formation-name').text(formationName);
            
            deleteModal.show();
        });
        
        $('#confirmDelete').click(function() {
            if (idEmplToDelete && idFormationToDelete) {
                $.ajax({
                    url: 'delete_formation.php',
                    type: 'POST',
                    data: {
                        id_empl: idEmplToDelete,
                        id_formation: idFormationToDelete
                    },
                    success: function(response) {
                        try {
                            const result = JSON.parse(response);
                            if (result.success) {
                                // Recharger la page
                                window.location.reload();
                            } else {
                                alert('Erreur: ' + result.message);
                            }
                        } catch (e) {
                            console.error('Erreur de parsing JSON:', e);
                            window.location.reload();
                        }
                    },
                    error: function() {
                        alert('Erreur lors de la communication avec le serveur');
                    }
                });
            }
        });
    });
</script>
<script>
$(document).ready(function() {
    // Gestion des onglets de notification
    $('.notification-tab').click(function(e) {
        const tabId = $(this).data('tab');
        
        // Empêcher la fermeture du menu déroulant lors du changement d'onglet
        e.stopPropagation();
        
        // Changer l'onglet actif
        $('.notification-tab').removeClass('active');
        $(this).addClass('active');
        
        // Afficher le contenu correspondant
        $('.notification-content').removeClass('active');
        $(`#${tabId}-content`).addClass('active');
    });
    
    // Gérer le clic sur l'icône de notification
    $('#notification-container').click(function(e) {
        $('#notification-dropdown').toggleClass('show');
        e.stopPropagation();
    });
    
    // Fermer le dropdown de notifications au clic ailleurs
    $(document).click(function(e) {
        if (!$('#notification-dropdown').is(e.target) && $('#notification-dropdown').has(e.target).length === 0) {
            $('#notification-dropdown').removeClass('show');
        }
    });
    
    // Notification item click
    $('.notification-item').click(function() {
        const notifId = $(this).data('id');
        const notifType = $(this).data('type');
        const emplId = $(this).data('empl');
        
        if (notifType === 'notification') {
            // Marquer la notification comme lue
            $.ajax({
                url: 'marquer_notification_lue.php',
                type: 'POST',
                data: { notification_id: notifId },
                success: function(response) {
                    // Recharger la page avec l'ID de notification
                    window.location.href = 'gestion_notifications.php?notif=' + notifId;
                }
            });
        } else if (notifType === 'message') {
            // Marquer le message comme lu
            $.ajax({
                url: 'marquer_message_lu.php',
                type: 'POST',
                data: { message_id: notifId },
                success: function(response) {
                    // Rediriger vers la page de gestion des messages avec l'ID de l'expéditeur
                    window.location.href = 'gestion_messages.php?contact=' + emplId;
                }
            });
        }
    });
});
</script>
</body>
</html>