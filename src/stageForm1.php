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

// Fonction pour calculer l'ancienneté
function calculerAnciennete($date_debut) {
    $date_debut = new DateTime($date_debut);
    $date_actuelle = new DateTime();
    $difference = $date_debut->diff($date_actuelle);
    
    $annees = $difference->y;
    $mois = $difference->m;
    
    return "$annees ans et $mois mois";
}

// Récupérer toutes les formations avec leurs services
$query = "SELECT f.id_formation, f.nom_formation, s.nom_service, s.id_service 
          FROM FORMATION f 
          JOIN SERVICE s ON f.id_service = s.id_service 
          ORDER BY f.nom_formation";
$stmt = $conn->prepare($query);
$stmt->execute();
$formations = $stmt->fetchAll();

// Récupérer toutes les villes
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

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Stages de Formation</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Ajout de SheetJS pour l'export Excel -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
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
        
        /* Styles pour les types de stage */
        .qualification {
            background-color: #fecaca; /* Rouge clair */
            color: #7f1d1d;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .recyclage {
            background-color: #bbf7d0; /* Vert clair */
            color: #166534;
            padding: 4px 8px;
            border-radius: 4px;
        }
   
        /* Styles supplémentaires */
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
        
        /* Style pour la liste des formations */
        .formation-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 12px;
        }
        .formation-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
            background-color: rgba(8, 100, 131, 0.05);
        }
        .formation-card:hover {
            border-color: rgb(8, 100, 131);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            background-color: rgba(8, 100, 131, 0.1);
        }
        .formation-card.selected {
            background-color: rgba(8, 100, 131, 0.2);
            border: 2px solid rgb(8, 100, 131);
        }
        .formation-card h3 {
            color: rgb(8, 100, 131);
            font-size: 0.95rem;
        }
        
        /* Styles pour DataTables */
        table.dataTable thead th, table.dataTable thead td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        .dataTables_wrapper .dataTables_filter input {
            margin-left: 0.5em;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 5px;
        }
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 5px;
        }
        .dataTables_info {
            padding-top: 10px;
        }
        
        /* Styles pour les cases à cocher */
        .checkbox-container {
            display: block;
            position: relative;
            padding-left: 30px;
            margin-bottom: 12px;
            cursor: pointer;
            font-size: 16px;
            user-select: none;
        }

        .checkbox-container input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            height: 0;
            width: 0;
        }

        .checkmark {
            position: absolute;
            top: 0;
            left: 0;
            height: 20px;
            width: 20px;
            background-color: #eee;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        .checkbox-container:hover input ~ .checkmark {
            background-color: #ddd;
        }

        .checkbox-container input:checked ~ .checkmark {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .checkmark:after {
            content: "";
            position: absolute;
            display: none;
        }

        .checkbox-container input:checked ~ .checkmark:after {
            display: block;
        }

        .checkbox-container .checkmark:after {
            left: 7px;
            top: 3px;
            width: 6px;
            height: 12px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }
        
        /* Style pour les employés sélectionnés */
        .selected-employees {
            background-color: #f3f4f6;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            border: 1px solid #e5e7eb;
        }
        
        .selected-employees h3 {
            margin-bottom: 12px;
            font-size: 18px;
            color: var(--primary-color);
        }
        
        .selected-employee {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 10px 16px;
            border-radius: 6px;
            margin-bottom: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .selected-employee .btn-remove {
            color: #ef4444;
            cursor: pointer;
            font-size: 18px;
        }
        
        .selected-count {
            background-color: var(--primary-color);
            color: white;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 14px;
            margin-left: 8px;
        }
        
        .employee-selected {
            background-color: rgba(8, 100, 131, 0.1) !important;
        }
        
        .actions-container {
            display: flex;
            gap: 12px;
            margin-top: 16px;
        }
        
        .selected-employee-info {
            display: flex;
            flex-direction: column;
        }
        
        .employee-name {
            font-weight: 600;
        }
        
        .employee-details {
            font-size: 14px;
            color: #6b7280;
        }
        
        /* Style pour le champ de recherche de matricule */
        .matricule-search {
            margin-bottom: 16px;
        }
        
        .matricule-search label {
            display: block;
            margin-bottom: 4px;
            font-weight: 500;
        }
        
        .search-input-group {
            display: flex;
        }
        
        .search-input-group input {
            flex-grow: 1;
            border: 1px solid #d1d5db;
            border-right: none;
            border-radius: 4px 0 0 4px;
            padding: 8px 12px;
        }
        
        .search-input-group button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            padding: 0 16px;
            cursor: pointer;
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
            <a href="gestion_messages.php" >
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
          <a href="stageForm.php" class="active">
            <i class="fas fa-certificate"></i>
            <span class="links_name">Stage</span>
          </a>
        </li>
        <li>
            <a href="formations_statut.php" >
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
            <span class="dashboard">Gestion stages </span>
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
        <h1 class="text-3xl font-bold text-center mb-8 primary-text dark:text-blue-400">Maintenanciers éligibles à un stage de formation</h1>
        
        <!-- Section de sélection de formation -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-semibold mb-4 text-gray-800 dark:text-gray-200">Liste des formations disponibles</h2>
            
            <!-- Barre de recherche pour filtrer les formations -->
            <div class="mb-6">
                <div class="relative">
                    <input type="text" id="formation-search" class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base" placeholder="Rechercher une formation...">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>
            
            <!-- Grille des formations disponibles -->
            <div class="formation-container" id="formations-list">
                <?php foreach ($formations as $formation): ?>
                <div class="formation-card" 
                     data-id="<?= htmlspecialchars($formation['id_formation']) ?>" 
                     data-name="<?= htmlspecialchars($formation['nom_formation']) ?>"
                     data-service="<?= htmlspecialchars($formation['id_service']) ?>">
                    <h3 class="font-semibold"><?= htmlspecialchars($formation['nom_formation']) ?></h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Service: <?= htmlspecialchars($formation['nom_service']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Section des employés sélectionnés -->
        <div id="selected-employees-section" class="selected-employees mb-8 hidden">
            <h3>
                Employés sélectionnés pour la formation
                <span class="selected-count" id="selected-count">0</span>
                <span class="text-sm text-gray-500 ml-2">(Maximum 5)</span>
            </h3>
            <div id="selected-employees-list" class="mt-4">
                <!-- Les employés sélectionnés seront ajoutés ici dynamiquement -->
                <p id="no-selection-message" class="text-gray-500 italic">Aucun employé sélectionné</p>
            </div>
            <div class="actions-container">
                <button id="generate-pdf-btn" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition-colors duration-200 flex items-center" disabled>
                    <i class="fas fa-file-pdf mr-2"></i> Imprimer PDF
                </button>
                <button id="send-notifications-btn" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 transition-colors duration-200 flex items-center" disabled>
                    <i class="fas fa-bell mr-2"></i> Envoyer notifications
                </button>
                <button id="clear-selection-btn" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-colors duration-200 flex items-center" disabled>
                    <i class="fas fa-trash-alt mr-2"></i> Effacer sélection
                </button>
            </div>
        </div>
        
        <!-- Section du tableau des employés éligibles (initialement caché) -->
        <div id="eligible-employees-section" class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8 hidden">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                    <span id="selected-formation-name"></span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">(Cliquez sur une autre formation pour changer)</span>
                </h2>
                <div id="loading-indicator" class="loading-spinner hidden"></div>
            </div>
            
            <!-- Légende pour les types de stage -->
            <div class="mb-6 flex flex-wrap gap-3">
                <div class="qualification">
                    <i class="fas fa-certificate mr-1"></i> Qualification
                </div>
                <div class="recyclage">
                    <i class="fas fa-sync-alt mr-1"></i> Recyclage
                </div>
            </div>
            
            <!-- Recherche par matricule -->
            <div class="matricule-search">
                <label for="matricule-search-input">Rechercher un employé par matricule:</label>
                <div class="search-input-group">
                    <input 
                        type="text" 
                        id="matricule-search-input" 
                        placeholder="Entrez le matricule..."
                        class="focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                    <button id="matricule-search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            
            <!-- Filtres -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div>
                    <label for="ville_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par ville</label>
                    <select id="ville_filter" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                        <option value="">Toutes les villes</option>
                        <?php foreach ($villes as $ville): ?>
                            <option value="<?= htmlspecialchars($ville['nom_ville']) ?>">
                                <?= htmlspecialchars($ville['nom_ville']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="grade_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par grade</label>
                    <input type="text" id="grade_filter" placeholder="Saisir un grade" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                </div>
                
                <div>
                    <label for="genre_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par genre</label>
                    <select id="genre_filter" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                        <option value="">Tous les genres</option>
                        <option value="M">Masculin</option>
                        <option value="F">Féminin</option>
                    </select>
                </div>
                
                <div>
                    <label for="type_stage_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par type de stage</label>
                    <select id="type_stage_filter" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                        <option value="">Tous les types</option>
                        <option value="Qualification">Qualification</option>
                        <option value="Recyclage">Recyclage</option>
                    </select>
                </div>
            </div>
            
            <!-- Boutons d'exportation -->
            <div class="flex flex-wrap gap-2 mb-6">
                <button id="pdf_button" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition-colors duration-200 flex items-center">
                    <i class="fas fa-file-pdf mr-2"></i> Générer PDF
                </button>
                <button id="excel_button" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 transition-colors duration-200 flex items-center">
                    <i class="fas fa-file-excel mr-2"></i> Générer Excel
                </button>
                <button id="pdf_download_button" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200 flex items-center">
                    <i class="fas fa-download mr-2"></i> Télécharger PDF
                </button>
                <button id="reset_button" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-colors duration-200 flex items-center">
                    <i class="fas fa-undo mr-2"></i> Réinitialiser
                </button>
            </div>
            
            <!-- Tableau des employés éligibles -->
            <div class="overflow-x-auto">
                <table id="employees-table" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <thead>
                        <tr>
                            <th width="40px">Sélection</th>
                            <th>Matricule</th>
                            <th>Nom & Prénom</th>
                            <th>Grade</th>
                            <th>Ville</th>
                            <th>Type de Stage</th>
                            <th>Ancienneté Formation</th>
                            <th>Ancienneté Entreprise</th>
                            <th>Genre</th>
                            <th>Nationalité</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Les données seront chargées dynamiquement par AJAX -->
                    </tbody>
                </table>
            </div>
            
            <div id="no_results" class="py-8 text-center hidden">
                <p class="text-gray-600 dark:text-gray-400">Aucun employé correspondant aux critères de filtrage.</p>
            </div>
            
            <div class="mt-6 text-right">
                <p class="text-sm text-gray-600 dark:text-gray-400" id="count_display">Nombre total d'employés éligibles: 0</p>
            </div>
        </div>
    </div>
    </div>

    <!-- Modal pour l'envoi des notifications -->
   <!-- Modal pour l'envoi des notifications -->
<div class="modal fade" id="notification-modal" tabindex="-1" aria-labelledby="notification-modal-label" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="notification-modal-label">Notification de formation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Vous allez envoyer une notification à <strong><span id="nb-employes-notif">0</span> employés</strong> pour la formation <strong><span id="formation-name-notif"></span></strong>.
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="date-debut-formation" class="form-label">Date de début de la formation:</label>
                        <input type="date" class="form-control" id="date-debut-formation" min="<?=date('Y-m-d');?>"required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="date-fin-formation" class="form-label">Date de fin de la formation:</label>
                        <input type="date" class="form-control" id="date-fin-formation" min="<?=date('Y-m-d');?>"required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="lieu-formation" class="form-label">Lieu de la formation:</label>
                    <input type="text" class="form-control" id="lieu-formation" placeholder="Entrez le lieu de la formation" required>
                </div>
                
                <div class="mb-3">
                    <label for="message-notification" class="form-label">Message de notification:</label>
                    <textarea class="form-control" id="message-notification" rows="5" placeholder="Saisissez le message à envoyer aux employés sélectionnés"></textarea>
                    <small class="text-muted">Note: Les dates de début et de fin seront automatiquement incluses dans le message.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="send-notification-btn">
                    <i class="fas fa-paper-plane me-2"></i> Envoyer
                </button>
            </div>
        </div>
    </div>
</div>

    <!-- JavaScript pour DataTables -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
document.getElementById('send-notification-btn').addEventListener('click', function () {
    const dateDebut = new Date(document.getElementById('date-debut-formation').value);
    const dateFin = new Date(document.getElementById('date-fin-formation').value);

    if (dateDebut > dateFin) {
        alert("Erreur : La date de début ne peut pas être postérieure à la date de fin.");
        return; // Ne pas continuer
    }

    // Ici tu peux déclencher l'envoi de la notification
    // Par exemple, via un formulaire ou une requête AJAX
    // Si tu veux envoyer automatiquement, tu peux appeler une fonction ici
    console.log("Les dates sont valides. Envoi de la notification...");
});
</script>

<script>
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
    
    $(document).ready(function() {
        console.log("Document prêt - Initialisation des événements");
        
        // Toggle de la sidebar
        let sidebar = document.querySelector(".sidebar");
        let sidebarBtn = document.querySelector(".sidebarBtn");
        
        sidebarBtn.onclick = function() {
            console.log("Clic sur le bouton sidebar");
            sidebar.classList.toggle("active");
            if(sidebar.classList.contains("active")) {
                sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
            } else {
                sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
            }
        }
        
        // Toggle des notifications
       
        
        // Recherche de formations - avec délégation d'événement pour s'assurer qu'il fonctionne
        $(document).on('keyup', '#formation-search', function() {
            console.log("Recherche de formation:", $(this).val());
            let value = $(this).val().toLowerCase();
            $('.formation-card').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });
        
        let dataTable = null;
        let selectedFormationId = null;
        let selectedFormationName = '';
        let selectedServiceId = null;
        
        // Map pour stocker les employés sélectionnés
        const selectedEmployees = new Map();
        
        // Fonction pour mettre à jour l'affichage des employés sélectionnés
        function updateSelectedEmployeesDisplay() {
            console.log("Mise à jour de l'affichage des employés sélectionnés");
            const count = selectedEmployees.size;
            
            // Mettre à jour le compteur
            $('#selected-count').text(count);
            
            // Activer/désactiver les boutons d'action
            const shouldEnable = count > 0;
            $('#generate-pdf-btn, #send-notifications-btn, #clear-selection-btn').prop('disabled', !shouldEnable);
            
            // Mettre à jour la liste des employés sélectionnés
            const $list = $('#selected-employees-list');
            $list.empty();
            
            if (count === 0) {
                $list.append('<p id="no-selection-message" class="text-gray-500 italic">Aucun employé sélectionné</p>');
            } else {
                selectedEmployees.forEach((employee, id) => {
                    const $item = $(`
                        <div class="selected-employee" data-id="${id}">
                            <div class="selected-employee-info">
                                <span class="employee-name">${employee.nom_complet}</span>
                                <span class="employee-details">
                                    ${employee.matricule} - ${employee.grade} - ${employee.ville}
                                    <span class="${employee.type_stage.toLowerCase()}">${employee.type_stage}</span>
                                </span>
                            </div>
                            <div class="btn-remove" data-id="${id}">
                                <i class="fas fa-times-circle"></i>
                            </div>
                        </div>
                    `);
                    $list.append($item);
                });
            }
            
            // Afficher/masquer la section des employés sélectionnés
            if (count > 0 || $('#selected-employees-section').is(':visible')) {
                $('#selected-employees-section').removeClass('hidden');
            }
        }
        
        // Clic sur une formation - avec délégation d'événement
        $(document).on('click', '.formation-card', function() {
            console.log("Clic sur une formation");
            $('.formation-card').removeClass('selected');
            $(this).addClass('selected');
            
            selectedFormationId = $(this).data('id');
            selectedFormationName = $(this).data('name');
            selectedServiceId = $(this).data('service');
            
            console.log("Formation sélectionnée:", selectedFormationId, selectedFormationName);
            
            $('#selected-formation-name').text(selectedFormationName);
            $('#eligible-employees-section').removeClass('hidden');
            $('#loading-indicator').removeClass('hidden');
            
            // Réinitialiser les filtres
            $('#ville_filter').val('');
            $('#grade_filter').val('');
            $('#genre_filter').val('');
            $('#type_stage_filter').val('');
            $('#matricule-search-input').val('');
            
            // Réinitialiser la sélection d'employés
            selectedEmployees.clear();
            updateSelectedEmployeesDisplay();
            
            // Détruire la DataTable existante si elle existe
            if (dataTable !== null) {
                dataTable.destroy();
                $('#employees-table tbody').empty();
            }
            
            // Charger les employés éligibles via AJAX
            loadEligibleEmployees();
        });
        
        // Fonction pour charger les employés éligibles
        function loadEligibleEmployees() {
            console.log("Chargement des employés éligibles...");
            $.ajax({
                url: 'get_eligible_employees_with_matricule.php',
                type: 'POST',
                data: {
                    formation_id: selectedFormationId,
                    service_id: selectedServiceId
                },
                success: function(response) {
                    $('#loading-indicator').addClass('hidden');
                    
                    try {
                        console.log("Réponse AJAX reçue pour les employés éligibles");
                        const data = JSON.parse(response);
                        
                        // Mettre à jour le compteur
                        $('#count_display').text(`Nombre total d'employés éligibles: ${data.length}`);
                        
                        // Initialiser DataTable avec les données
                        dataTable = $('#employees-table').DataTable({
                            data: data,
                            columns: [
                                { 
                                    data: null,
                                    render: function(data, type, row) {
                                        const isChecked = selectedEmployees.has(row.id_empl) ? 'checked' : '';
                                        return `
                                            <label class="checkbox-container">
                                                <input type="checkbox" class="select-employee" data-id="${row.id_empl}" ${isChecked}>
                                                <span class="checkmark"></span>
                                            </label>
                                        `;
                                    },
                                    orderable: false
                                },
                                { data: 'matricule' }, // Matricule
                                { data: 'nom_complet' },
                                { data: 'grade' },
                                { data: 'ville' },
                                { 
                                    data: 'type_stage',
                                    render: function(data) {
                                        if (data === 'Qualification') {
                                            return '<span class="qualification"><i class="fas fa-certificate mr-1"></i> Qualification</span>';
                                        } else {
                                            return '<span class="recyclage"><i class="fas fa-sync-alt mr-1"></i> Recyclage</span>';
                                        }
                                    }
                                },
                                { data: 'anciennete_formation' },
                                { data: 'anciennete_entreprise' },
                                { data: 'genre' },
                                { data: 'nationalite' }
                            ],
                            language: {
                                url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
                            },
                            responsive: true,
                            pageLength: 10,
                            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]]
                        });
                        
                        console.log("DataTable initialisé avec succès");
                        
                        // Scroll vers la section des employés
                        $('html, body').animate({
                            scrollTop: $("#eligible-employees-section").offset().top - 20
                        }, 500);
                        
                        // Afficher ou masquer le message "Aucun résultat"
                        if (data.length === 0) {
                            $('#no_results').removeClass('hidden');
                        } else {
                            $('#no_results').addClass('hidden');
                        }
                        
                        // Mettre à jour l'apparence des lignes sélectionnées
                        highlightSelectedRows();
                    } catch (e) {
                        console.error("Erreur lors du parsing JSON:", e);
                        console.log("Réponse brute:", response);
                        alert("Une erreur est survenue lors du chargement des données.");
                    }
                },
                error: function(xhr, status, error) {
                    $('#loading-indicator').addClass('hidden');
                    console.error("Erreur AJAX:", error);
                    console.log("Statut:", status);
                    console.log("Réponse XHR:", xhr.responseText);
                    alert("Une erreur est survenue lors de la communication avec le serveur.");
                }
            });
        }
        
        // Fonction pour mettre en évidence les lignes sélectionnées
        function highlightSelectedRows() {
            console.log("Mise en évidence des lignes sélectionnées");
            $('#employees-table tbody tr').each(function() {
                const $row = $(this);
                const id = $row.find('.select-employee').data('id');
                
                if (selectedEmployees.has(id)) {
                    $row.addClass('employee-selected');
                    $row.find('.select-employee').prop('checked', true);
                } else {
                    $row.removeClass('employee-selected');
                    $row.find('.select-employee').prop('checked', false);
                }
            });
        }
        
        // Gérer la sélection d'un employé (case à cocher) - avec délégation d'événement
        $(document).on('change', '.select-employee', function() {
            console.log("Changement de sélection d'employé");
            const $checkbox = $(this);
            const id = $checkbox.data('id');
            const isChecked = $checkbox.prop('checked');
            const $row = $checkbox.closest('tr');
            
            if (isChecked) {
                // Vérifier si on n'a pas déjà atteint le maximum de 5 employés
                if (selectedEmployees.size >= 5 && !selectedEmployees.has(id)) {
                    alert("Vous ne pouvez pas sélectionner plus de 5 employés.");
                    $checkbox.prop('checked', false);
                    return;
                }
                
                // Ajouter l'employé à la sélection
                if (!selectedEmployees.has(id)) {
                    const rowData = dataTable.row($row).data();
                    selectedEmployees.set(id, rowData);
                    $row.addClass('employee-selected');
                }
            } else {
                // Retirer l'employé de la sélection
                selectedEmployees.delete(id);
                $row.removeClass('employee-selected');
            }
            
            updateSelectedEmployeesDisplay();
        });
        
        // Clic sur une ligne pour sélectionner/désélectionner - avec délégation d'événement
        $(document).on('click', '#employees-table tbody tr', function(e) {
            // Ne pas déclencher si on clique sur la case à cocher elle-même
            if ($(e.target).is('.select-employee') || $(e.target).closest('.checkbox-container').length) {
                return;
            }
            
            const $checkbox = $(this).find('.select-employee');
            $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
        });
        
        // Recherche dynamique par matricule - avec délégation d'événement
        $(document).on('input', '#matricule-search-input', function() {
            console.log("Recherche par matricule:", $(this).val());
            const matricule = $(this).val().trim();
            
            if (matricule.length >= 2 && dataTable) {
                dataTable.search(matricule).draw();
            } else if (matricule.length === 0 && dataTable) {
                dataTable.search('').draw();
            }
        });

        // Bouton de recherche matricule - avec délégation d'événement
        $(document).on('click', '#matricule-search-btn', function() {
            console.log("Clic sur le bouton de recherche matricule");
            const matricule = $('#matricule-search-input').val().trim();
            if (dataTable) {
                dataTable.search(matricule).draw();
            }
        });
        
        // Touche Entrée pour la recherche par matricule
        $(document).on('keypress', '#matricule-search-input', function(e) {
            if (e.which === 13) {
                $('#matricule-search-btn').click();
                e.preventDefault();
            }
        });
        
        // Supprimer un employé sélectionné - avec délégation d'événement
        $(document).on('click', '.btn-remove', function() {
            console.log("Suppression d'un employé sélectionné");
            const id = $(this).data('id');
            selectedEmployees.delete(id);
            highlightSelectedRows();
            updateSelectedEmployeesDisplay();
        });
        
        // Effacer la sélection - avec délégation d'événement
        $(document).on('click', '#clear-selection-btn', function() {
            console.log("Effacement de la sélection");
            selectedEmployees.clear();
            highlightSelectedRows();
            updateSelectedEmployeesDisplay();
        });
        
        // Générer le PDF des employés sélectionnés - avec délégation d'événement
        $(document).on('click', '#generate-pdf-btn', function() {
            console.log("Clic sur le bouton de génération de PDF pour les employés sélectionnés");
            if (selectedEmployees.size === 0) {
                alert("Veuillez sélectionner au moins un employé");
                return;
            }
            
            // Construire l'URL pour le PDF des employés sélectionnés
            const employeeIds = Array.from(selectedEmployees.keys()).join(',');
            const url = `export_selected_employees_pdf.php?formation_id=${selectedFormationId}&employee_ids=${employeeIds}`;
            
            console.log("URL de génération PDF:", url);
            
            // Ouvrir dans un nouvel onglet
            window.open(url, '_blank');
        });
        
        // Ouvrir le modal de notification - avec délégation d'événement
// Ouvrir le modal de notification
$(document).on('click', '#send-notifications-btn', function() {
    console.log("Clic sur le bouton d'envoi de notifications");
    if (selectedEmployees.size === 0) {
        alert("Veuillez sélectionner au moins un employé");
        return;
    }
    
    // Préparer le contenu du modal
    $('#nb-employes-notif').text(selectedEmployees.size);
    $('#formation-name-notif').text(selectedFormationName);
    
    // Date par défaut pour le début (dans 2 semaines)
    const defaultDateDebut = new Date();
    defaultDateDebut.setDate(defaultDateDebut.getDate() + 14);
    const formattedDateDebut = defaultDateDebut.toISOString().slice(0, 10);
    $('#date-debut-formation').val(formattedDateDebut);
    
    // Date par défaut pour la fin (début + 5 jours)
    const defaultDateFin = new Date(defaultDateDebut);
    defaultDateFin.setDate(defaultDateFin.getDate() + 5);
    const formattedDateFin = defaultDateFin.toISOString().slice(0, 10);
    $('#date-fin-formation').val(formattedDateFin);
    
    // Message par défaut
    const defaultMessage = `Veuillez-vous préparer en conséquence. N'oubliez pas de prendre vos documents nécessaires.`;
    $('#message-notification').val(defaultMessage);
    
    // Afficher le modal
    const modal = new bootstrap.Modal(document.getElementById('notification-modal'));
    modal.show();
});

// Envoyer les notifications
$(document).on('click', '#send-notification-btn', function() {
    console.log("Clic sur le bouton d'envoi de notifications dans le modal");
    const dateDebut = $('#date-debut-formation').val();
    const dateFin = $('#date-fin-formation').val();
    const lieuFormation = $('#lieu-formation').val();
    const messageNotification = $('#message-notification').val();
    
    // Validation des dates
    if (!dateDebut || !dateFin) {
        alert("Veuillez sélectionner les dates de début et de fin pour la formation");
        return;
    }
    
    // Vérifier que la date de fin est après la date de début
    if (new Date(dateFin) < new Date(dateDebut)) {
        alert("La date de fin doit être postérieure à la date de début");
        return;
    }
    
    if (!lieuFormation) {
        alert("Veuillez spécifier un lieu pour la formation");
        return;
    }
    
    // Récupérer les IDs des employés sélectionnés
    const employeeIds = Array.from(selectedEmployees.keys());
    
    // Désactiver le bouton pendant l'envoi
    const $btn = $(this);
    const originalText = $btn.html();
    $btn.html('<i class="fas fa-spinner fa-spin me-2"></i> Envoi en cours...').prop('disabled', true);
    
    // Envoyer les notifications
    $.ajax({
        url: 'send_formation_notifications.php',
        type: 'POST',
        data: {
            formation_id: selectedFormationId,
            employee_ids: employeeIds,
            date_debut_formation: dateDebut,
            date_fin_formation: dateFin,
            lieu_formation: lieuFormation,
            message: messageNotification
        },
        success: function(response) {
            try {
                console.log("Réponse de l'envoi de notifications:", response);
                const result = JSON.parse(response);
                
                if (result.success) {
                    // Fermer le modal
                    bootstrap.Modal.getInstance(document.getElementById('notification-modal')).hide();
                    
                    // Vider la sélection d'employés
                    selectedEmployees.clear();
                    updateSelectedEmployeesDisplay();
                    highlightSelectedRows();
                    
                    // Afficher une alerte de succès
                    alert(`Notifications envoyées avec succès à ${result.count} employés.`);
                } else {
                    alert(`Erreur: ${result.message || "Une erreur est survenue lors de l'envoi des notifications."}`);
                }
            } catch (e) {
                console.error("Erreur JSON:", e);
                console.log("Réponse brute:", response);
                alert("Une erreur est survenue lors de l'envoi des notifications.");
            }
            
            // Réactiver le bouton
            $btn.html(originalText).prop('disabled', false);
        },
        error: function(xhr, status, error) {
            console.error("Erreur AJAX:", error);
            console.log("Statut:", status);
            console.log("Réponse XHR:", xhr.responseText);
            alert("Une erreur est survenue lors de la communication avec le serveur.");
            $btn.html(originalText).prop('disabled', false);
        }
    });
});
        
        // Filtrage du tableau - avec délégation d'événement
        $(document).on('change keyup', '#ville_filter, #grade_filter, #genre_filter, #type_stage_filter', function() {
            console.log("Changement de filtre sur:", $(this).attr('id'));
            if (dataTable) {
                dataTable.draw();
            }
        });
        
        // Fonction de filtrage personnalisé pour DataTables - définition générale
        if (!$.fn.dataTable.ext.search.length) {
            console.log("Initialisation du filtrage personnalisé pour DataTables");
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                // Si ce n'est pas notre table, ignorer
                if (settings.nTable.id !== 'employees-table') {
                    return true;
                }

                const ville = $('#ville_filter').val().toLowerCase();
                const grade = $('#grade_filter').val().toLowerCase();
                const genre = $('#genre_filter').val();
                const typeStage = $('#type_stage_filter').val();
                
                // Colonnes: 0=Checkbox, 1=Matricule, 2=Nom, 3=Grade, 4=Ville, 5=Type Stage...
                const rowVille = data[4].toLowerCase();
                const rowGrade = data[3].toLowerCase();
                const rowGenre = data[8]; // M ou F
                const rowTypeStage = data[5].toLowerCase();
                
                // Filtrer par ville
                if (ville && rowVille.indexOf(ville) === -1) {
                    return false;
                }
                
                // Filtrer par grade
                if (grade && rowGrade.indexOf(grade) === -1) {
                    return false;
                }
                
                // Filtrer par genre
                if (genre && rowGenre !== genre) {
                    return false;
                }
                
                // Filtrer par type de stage
                if (typeStage && !rowTypeStage.includes(typeStage.toLowerCase())) {
                    return false;
                }
                
                return true;
            });
        }
        
        // Exportation PDF complète - avec délégation d'événement
        $(document).on('click', '#pdf_button', function() {
            console.log("Clic sur le bouton d'exportation PDF complète");
            if (!selectedFormationId) {
                alert("Veuillez d'abord sélectionner une formation");
                return;
            }
            
            // Construire l'URL pour l'export PDF
            let url = 'export_pdf_formation.php?formation_id=' + selectedFormationId;
            
            // Ajouter les filtres s'ils sont définis
            const ville = $('#ville_filter').val();
            const grade = $('#grade_filter').val();
            const genre = $('#genre_filter').val();
            const typeStage = $('#type_stage_filter').val();
            
            if (ville) url += '&ville=' + encodeURIComponent(ville);
            if (grade) url += '&grade=' + encodeURIComponent(grade);
            if (genre) url += '&genre=' + encodeURIComponent(genre);
            if (typeStage) url += '&type_stage=' + encodeURIComponent(typeStage);
            
            console.log("URL d'exportation PDF:", url);
            
            // Ouvrir dans un nouvel onglet
            window.open(url, '_blank');
        });
        
        // Exportation Excel - avec délégation d'événement
        $(document).on('click', '#excel_button', function() {
            console.log("Clic sur le bouton d'exportation Excel");
            if (!selectedFormationId) {
                alert("Veuillez d'abord sélectionner une formation");
                return;
            }
            
            // Récupérer les données du tableau exactement comme affichées
            const headers = [];
            $('#employees-table thead th').each(function(index) {
                if (index > 0) { // Ignorer la colonne de case à cocher
                    headers.push($(this).text().trim());
                }
            });
            
            // Récupérer toutes les lignes visibles du tableau (après filtrage)
            const rows = [];
            $('#employees-table tbody tr:visible').each(function() {
                const row = [];
                $(this).find('td').each(function(index) {
                    if (index > 0) { // Ignorer la colonne de case à cocher
                        // Obtenir le texte sans HTML
                        row.push($(this).text().trim());
                    }
                });
                rows.push(row);
            });
            
            // Préparer les données Excel avec les en-têtes et les lignes
            const excelData = [headers, ...rows];
            
            // Créer un classeur Excel avec SheetJS
            const wb = XLSX.utils.book_new();
            
            // Ajouter les données à une feuille
            const ws = XLSX.utils.aoa_to_sheet(excelData);
            
            // Configurer les largeurs de colonnes
            const colWidths = [
                { wch: 15 }, // Matricule
                { wch: 30 }, // Nom & Prénom
                { wch: 15 }, // Grade
                { wch: 15 }, // Ville
                { wch: 15 }, // Type de Stage
                { wch: 20 }, // Ancienneté Formation
                { wch: 20 }, // Ancienneté Entreprise
                { wch: 10 }, // Genre
                { wch: 15 }  // Nationalité
            ];
            
            // S'assurer qu'il y a assez de colonnes définies
            ws['!cols'] = colWidths.slice(0, headers.length);
            
            // Ajouter la feuille au classeur
            XLSX.utils.book_append_sheet(wb, ws, "Liste des Employés");
            
            // Générer le nom du fichier
            const fileName = `Stage_${selectedFormationName.replace(/[^a-zA-Z0-9]/g, '_')}_${new Date().toISOString().slice(0, 10)}.xlsx`;
            
            console.log("Génération du fichier Excel:", fileName);
            
            // Télécharger le fichier Excel
            XLSX.writeFile(wb, fileName);
        });
        
        // Téléchargement direct du PDF - avec délégation d'événement
        $(document).on('click', '#pdf_download_button', function() {
            console.log("Clic sur le bouton de téléchargement direct du PDF");
            if (!selectedFormationId) {
                alert("Veuillez d'abord sélectionner une formation");
                return;
            }
            
            // Construire l'URL pour le téléchargement PDF
            let url = 'download_pdf_formation.php?formation_id=' + selectedFormationId;
            
            // Ajouter les filtres s'ils sont définis
            const ville = $('#ville_filter').val();
            const grade = $('#grade_filter').val();
            const genre = $('#genre_filter').val();
            const typeStage = $('#type_stage_filter').val();
            
            if (ville) url += '&ville=' + encodeURIComponent(ville);
            if (grade) url += '&grade=' + encodeURIComponent(grade);
            if (genre) url += '&genre=' + encodeURIComponent(genre);
            if (typeStage) url += '&type_stage=' + encodeURIComponent(typeStage);
            
            console.log("URL de téléchargement PDF:", url);
            
            // Rediriger vers l'URL de téléchargement
            window.location.href = url;
        });
        
        // Réinitialiser les filtres - avec délégation d'événement
        $(document).on('click', '#reset_button', function() {
            console.log("Clic sur le bouton de réinitialisation des filtres");
            // Réinitialiser tous les filtres
            $('#ville_filter').val('');
            $('#grade_filter').val('');
            $('#genre_filter').val('');
            $('#type_stage_filter').val('');
            $('#matricule-search-input').val('');
            
            // Rafraîchir le tableau
            if (dataTable) {
                dataTable.search('').columns().search('').draw();
            }
        });
        
        // Vérification initiale de l'interface
        console.log("Vérification des éléments d'interface:");
        console.log("- Bouton PDF présent:", $('#pdf_button').length > 0);
        console.log("- Bouton Excel présent:", $('#excel_button').length > 0);
        console.log("- Bouton téléchargement PDF présent:", $('#pdf_download_button').length > 0);
        console.log("- Filtres présents:", $('#ville_filter, #grade_filter, #genre_filter, #type_stage_filter').length);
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
</section>
</body>
</html>