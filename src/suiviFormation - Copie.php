<?php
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

// Récupération des données pour les filtres
$sql_grades = "SELECT DISTINCT grade FROM employe ORDER BY grade";
$stmt_grades = $conn->prepare($sql_grades);
$stmt_grades->execute();
$result_grades = $stmt_grades->fetchAll(PDO::FETCH_ASSOC);

$sql_villes = "SELECT DISTINCT id_ville, nom_ville FROM ville ORDER BY nom_ville";
$stmt_villes = $conn->prepare($sql_villes);
$stmt_villes->execute();
$result_villes = $stmt_villes->fetchAll(PDO::FETCH_ASSOC);

$sql_services = "SELECT DISTINCT id_service, nom_service FROM service ORDER BY nom_service";
$stmt_services = $conn->prepare($sql_services);
$stmt_services->execute();
$result_services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);

$sql_formations = "SELECT DISTINCT id_formation, nom_formation FROM formation ORDER BY nom_formation";
$stmt_formations = $conn->prepare($sql_formations);
$stmt_formations->execute();
$result_formations = $stmt_formations->fetchAll(PDO::FETCH_ASSOC);

// Récupération de tous les employés avec leurs informations
$sql = "SELECT e.id_empl, e.matricule, e.nom_empl, e.grade, v.nom_ville, s.nom_service, 
               f.id_formation, f.nom_formation, 
               lf.date_deroulement, lf.lieu, lf.numero_formation
        FROM employe e
        LEFT JOIN ville v ON e.id_ville = v.id_ville
        LEFT JOIN service s ON e.id_service = s.id_service
        LEFT JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
        LEFT JOIN formation f ON lf.id_formation = f.id_formation
        ORDER BY e.nom_empl";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result_all = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter le nombre de notifications non lues
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION WHERE est_lu = 0 AND id_empl = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['id_empl']);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];

// Récupérer toutes les notifications
$query = "SELECT n.*, d.nom_doc, e.nom_empl, e.prenom_empl, e.id_empl 
          FROM NOTIFICATION n
          LEFT JOIN DOCUMENT d ON n.id_doc = d.id_doc
          LEFT JOIN EMPLOYE e ON n.id_empl = e.id_empl
          WHERE n.id_empl = :user_id
          ORDER BY n.est_lu ASC, n.date_creation DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['id_empl']);
$stmt->execute();
$notifications = $stmt->fetchAll();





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
<html lang="fr" dir="ltr">
  <head>
    <meta charset="UTF-8" />
    <title>Suivi des Formations</title>
    <link rel="stylesheet" href="style.css" />
    <!-- Boxicons CDN Link -->
    <link
      href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css"
      rel="stylesheet"
    />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Ajout du CDN de SheetJS pour l'export Excel -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    

<style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            color: #333;
        }

        h1 {
            color: rgb(8, 100, 131);
            font-size: 2.5em;
            text-align: center;
            margin-bottom: 20px;
        }

        h2 {
            color: #333;
            font-size: 1.8em;
            text-align: center;
            margin-top: 40px;
        }

        table {
            width: 100%;
            margin: 20px auto;
            border-collapse: collapse;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            background-color: #fff;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f2f2f2;
            font-size: 1.1em;
            position: sticky;
            top: 0;
        }

        td {
            font-size: 1em;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        .btnfiche{
            padding-right: 15px;
        }
        
        .table-container {
            overflow-x: auto;
            max-width: 100%;
            margin-top: 20px;
        }
        
        .text-center {
            text-align: center;
        }
        
        .empty-cell {
            color: #999;
            font-style: italic;
        }
        
        .filter-form {
            background-color: #fff;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .filter-group input, .filter-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 15px;
        }
        
        .filter-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .filter-btn-apply {
            background-color: rgb(8, 100, 131);
            color: white;
        }
        
        .filter-btn-reset {
            background-color: #f2f2f2;
            color: #333;
        }
        
        .filter-btn-pdf {
            background-color: #d9534f;
            color: white;
        }
        
        .filter-btn-excel {
            background-color: #28a745;
            color: white;
        }
        
        .filter-btn:hover {
            opacity: 0.9;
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
        .notification-tabs {
    display: flex;
    border-bottom: 1px solid #eee;
}


</style>

  </head>
  <body>
  <div class="sidebar">
      <div class="logo-details">
        <img src="asecna-logo.png" alt="Logo" class="sidebar-logo" />
      </div>
      <ul class="nav-links">
        <li>
          <a href="dashboard.php" >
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
            <a href="gestion_messages.php">
                <i class='bx bx-message-square-detail'></i>
                <span class="links_name">Messages</span>
            </a>
        </li>
        <li>
          <a href="suiviFormation.php"class="active">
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
          <span class="dashboard">Suivi des Formations</span>
        </div>
        <div class="search-box">
          <input type="text" id="searchInput" onkeyup="filtrerTableau()" placeholder="Recherche..." />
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
        <h1>Suivi des Formations</h1>
        
        <!-- Formulaire de filtrage -->
        <div class="filter-form">
            <form id="filterForm">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="filter_nom">Nom Employé</label>
                        <input type="text" id="filter_nom" placeholder="Filtrer par nom...">
                    </div>
                    <div class="filter-group">
                        <label for="filter_matricule">Matricule</label>
                        <input type="text" id="filter_matricule" placeholder="Filtrer par matricule...">
                    </div>
                    <div class="filter-group">
                        <label for="filter_grade">Grade</label>
                        <select id="filter_grade">
                            <option value="">Tous les grades</option>
                            <?php foreach($result_grades as $grade): ?>
                                <option value="<?php echo $grade['grade']; ?>"><?php echo $grade['grade']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="filter_ville">Ville</label>
                        <select id="filter_ville">
                            <option value="">Toutes les villes</option>
                            <?php foreach($result_villes as $ville): ?>
                                <option value="<?php echo $ville['nom_ville']; ?>"><?php echo $ville['nom_ville']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="filter_service">Service</label>
                        <select id="filter_service">
                            <option value="">Tous les services</option>
                            <?php foreach($result_services as $service): ?>
                                <option value="<?php echo $service['nom_service']; ?>"><?php echo $service['nom_service']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="filter_formation">Formation</label>
                        <select id="filter_formation">
                            <option value="">Toutes les formations</option>
                            <option value="AUCUNE_FORMATION">Aucune formation</option>
                            <option value="AVEC_FORMATION">Avec formation</option>
                            <?php foreach($result_formations as $formation): ?>
                                <option value="<?php echo $formation['nom_formation']; ?>"><?php echo $formation['nom_formation']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="filter_date">Date de déroulement</label>
                        <input type="date" id="filter_date">
                    </div>
                    <div class="filter-group">
                        <label for="filter_lieu">Lieu</label>
                        <input type="text" id="filter_lieu" placeholder="Filtrer par lieu...">
                    </div>
                    <div class="filter-group">
                        <label for="filter_numero">Numéro Formation</label>
                        <input type="text" id="filter_numero" placeholder="Filtrer par numéro...">
                    </div>
                </div>
                <div class="filter-buttons">
                    <button type="button" id="resetFilters" class="filter-btn filter-btn-reset">Réinitialiser</button>
                    <button type="button" id="generatePDF" class="filter-btn filter-btn-pdf">
                        <i class="fas fa-file-pdf"></i> Générer PDF
                    </button>
                    <button type="button" id="generateExcel" class="filter-btn filter-btn-excel">
                        <i class="fas fa-file-excel"></i> Générer Excel
                    </button>
                </div>
            </form>
        </div>
        
        <div class="table-container">
            <table id="dataTable">
                <thead>
                    <tr>
                        <th>Nom Employé</th>
                        <th>Matricule</th>
                        <th>Grade</th>
                        <th>Ville</th>
                        <th>Service</th>
                        <th>Formation</th>
                        <th>Date de déroulement</th>
                        <th>Lieu</th>
                        <th>Numéro Formation</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                if (count($result_all) > 0) {
                    foreach ($result_all as $row) {
                        echo "<tr>";
                        echo "<td>" . $row['nom_empl'] . "</td>";
                        echo "<td>" . $row['matricule'] . "</td>";
                        echo "<td>" . $row['grade'] . "</td>";
                        echo "<td>" . $row['nom_ville'] . "</td>";
                        echo "<td>" . $row['nom_service'] . "</td>";
                        
                        // Gestion des cas où l'employé n'a pas de formation
                        if ($row['nom_formation']) {
                            echo "<td>" . $row['nom_formation'] . "</td>";
                            echo "<td>" . ($row['date_deroulement'] ? $row['date_deroulement'] : "<span class='empty-cell'>Non défini</span>") . "</td>";
                            echo "<td>" . ($row['lieu'] ? $row['lieu'] : "<span class='empty-cell'>Non défini</span>") . "</td>";
                            echo "<td>" . ($row['numero_formation'] ? $row['numero_formation'] : "<span class='empty-cell'>Non défini</span>") . "</td>";
                            echo "<td class='text-center'>";
                            echo "<a class='btnfiche' href='get_ficheSuivie.php?id_empl=" . $row['id_empl'] . "'>";
                            echo "<i class='fas fa-file-alt'></i>";
                            echo "</a>";
                            echo "</td>";
                        } else {
                            echo "<td><span class='empty-cell'>Aucune formation</span></td>";
                            echo "<td><span class='empty-cell'>Non défini</span></td>";
                            echo "<td><span class='empty-cell'>Non défini</span></td>";
                            echo "<td><span class='empty-cell'>Non défini</span></td>";
                            echo "<td class='text-center'>";
                            echo "<a class='btnfiche'  href='get_ficheSuivie.php?id_empl=" . $row['id_empl'] . "' target='_blank'>";
                            echo "<i class='fas fa-file-alt'></i>";
                            echo "</a>";
                            echo "</td>";
                        }
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='10' class='text-center'>Aucune donnée disponible</td></tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
      </div>
    </section>

<script>
    // Fonction pour filtrer le tableau selon les critères sélectionnés
    function appliquerFiltres() {
        const nom = document.getElementById("filter_nom").value.toUpperCase();
        const matricule = document.getElementById("filter_matricule").value.toUpperCase();
        const grade = document.getElementById("filter_grade").value.toUpperCase();
        const ville = document.getElementById("filter_ville").value.toUpperCase();
        const service = document.getElementById("filter_service").value.toUpperCase();
        const formation = document.getElementById("filter_formation").value.toUpperCase();
        const date = document.getElementById("filter_date").value;
        const lieu = document.getElementById("filter_lieu").value.toUpperCase();
        const numero = document.getElementById("filter_numero").value.toUpperCase();
        
        const table = document.getElementById("dataTable");
        const rows = table.getElementsByTagName("tr");
        
        // Parcourir toutes les lignes sauf l'en-tête
        for (let i = 1; i < rows.length; i++) {
            let displayRow = true;
            const cells = rows[i].getElementsByTagName("td");
            
            if (cells.length > 0) {
                // Vérifier chaque critère de filtre
                if (nom && cells[0].textContent.toUpperCase().indexOf(nom) === -1) {
                    displayRow = false;
                }
                if (matricule && cells[1].textContent.toUpperCase().indexOf(matricule) === -1) {
                    displayRow = false;
                }
                if (grade && cells[2].textContent.toUpperCase() !== grade && grade !== "") {
                    displayRow = false;
                }
                if (ville && cells[3].textContent.toUpperCase() !== ville && ville !== "") {
                    displayRow = false;
                }
                if (service && cells[4].textContent.toUpperCase() !== service && service !== "") {
                    displayRow = false;
                }
                
                // Gestion spéciale pour le filtre formation
                if (formation && formation !== "") {
                    if (formation === "AUCUNE_FORMATION") {
                        // Afficher uniquement les lignes où la formation est "Aucune formation"
                        if (!cells[5].textContent.toUpperCase().includes("AUCUNE FORMATION") && 
                            !cells[5].innerHTML.includes("empty-cell")) {
                            displayRow = false;
                        }
                    } else if (formation === "AVEC_FORMATION") {
                        // Afficher uniquement les lignes où l'employé a une formation
                        if (cells[5].textContent.toUpperCase().includes("AUCUNE FORMATION") || 
                            cells[5].innerHTML.includes("empty-cell")) {
                            displayRow = false;
                        }
                    } else if (cells[5].textContent.toUpperCase() !== formation) {
                        // Filtrer normalement pour les autres formations
                        displayRow = false;
                    }
                }
                
                if (date) {
                    // Convertir la date affichée en format comparable (si au format JJ/MM/AAAA)
                    const cellDate = cells[6].textContent.trim();
                    if (cellDate === "Non défini") {
                        displayRow = false;
                    } else {
                        let formattedDate;
                        if (cellDate.includes('/')) {
                            const parts = cellDate.split('/');
                            formattedDate = `${parts[2]}-${parts[1]}-${parts[0]}`; // AAAA-MM-JJ
                        } else {
                            formattedDate = cellDate;
                        }
                        
                        if (formattedDate !== date) {
                            displayRow = false;
                        }
                    }
                }
                if (lieu && cells[7].textContent.toUpperCase().indexOf(lieu) === -1) {
                    displayRow = false;
                }
                if (numero && cells[8].textContent.toUpperCase().indexOf(numero) === -1) {
                    displayRow = false;
                }
                
                // Afficher ou masquer la ligne selon le résultat
                rows[i].style.display = displayRow ? "" : "none";
            }
        }
        
        // Mettre à jour le compteur de lignes visibles
        updateVisibleRowsCount();
    }
    
    // Fonction pour réinitialiser tous les filtres
    function resetFiltres() {
        document.getElementById("filter_nom").value = "";
        document.getElementById("filter_matricule").value = "";
        document.getElementById("filter_grade").value = "";
        document.getElementById("filter_ville").value = "";
        document.getElementById("filter_service").value = "";
        document.getElementById("filter_formation").value = "";
        document.getElementById("filter_date").value = "";
        document.getElementById("filter_lieu").value = "";
        document.getElementById("filter_numero").value = "";
        
        // Afficher toutes les lignes
        const table = document.getElementById("dataTable");
        const rows = table.getElementsByTagName("tr");
        for (let i = 1; i < rows.length; i++) {
            rows[i].style.display = "";
        }
        
        // Réinitialiser le compteur
        updateVisibleRowsCount();
    }
    
    // Fonction pour compter les lignes visibles
    function updateVisibleRowsCount() {
        const table = document.getElementById("dataTable");
        const rows = table.getElementsByTagName("tr");
        let visibleCount = 0;
        
        for (let i = 1; i < rows.length; i++) {
            if (rows[i].style.display !== "none") {
                visibleCount++;
            }
        }
        
        // Afficher le compteur si nécessaire
        console.log(`${visibleCount} enregistrements affichés`);
    }
    
    // Fonction pour générer un titre basé sur les filtres appliqués
    function generateTitle() {
        let title = "ÉTAT";
        const filters = [];
        const specificTitle = [];
        
        const nom = document.getElementById("filter_nom").value;
        const matricule = document.getElementById("filter_matricule").value;
        const grade = document.getElementById("filter_grade").value;
        const ville = document.getElementById("filter_ville").value;
        const service = document.getElementById("filter_service").value;
        const formation = document.getElementById("filter_formation").value;
        const date = document.getElementById("filter_date").value;
        const lieu = document.getElementById("filter_lieu").value;
        const numero = document.getElementById("filter_numero").value;
        
        // Création du titre spécifique en fonction des filtres remplis
        if (formation) {
            if (formation === "AUCUNE_FORMATION") {
                specificTitle.push("DES EMPLOYÉS SANS FORMATION");
            } else if (formation === "AVEC_FORMATION") {
                specificTitle.push("DES EMPLOYÉS AYANT FAIT UNE FORMATION");
            } else {
                specificTitle.push(`DE LA FORMATION "${formation}"`);
            }
        } else {
            specificTitle.push("DES FORMATIONS");
        }
        
        if (matricule) {
            specificTitle.push(`POUR LE MATRICULE ${matricule.toUpperCase()}`);
        }
        
        if (grade) {
            specificTitle.push(`POUR LES ${grade.toUpperCase()}`);
        }
        
        if (service) {
            specificTitle.push(`DU SERVICE ${service.toUpperCase()}`);
        }
        
        if (ville) {
            specificTitle.push(`À ${ville.toUpperCase()}`);
        }
        
        if (nom) {
            specificTitle.push(`POUR L'EMPLOYÉ "${nom.toUpperCase()}"`);
        }
        
        if (date) {
            const dateObj = new Date(date);
            const formattedDate = dateObj.toLocaleDateString('fr-FR', {day: '2-digit', month: '2-digit', year: 'numeric'});
            specificTitle.push(`EN DATE DU ${formattedDate}`);
        }
        
        if (lieu) {
            specificTitle.push(`À ${lieu.toUpperCase()}`);
        }
        
        if (numero) {
            specificTitle.push(`NUMÉRO ${numero}`);
        }
        
        // Construire le titre final
        if (specificTitle.length > 0) {
            title += " " + specificTitle.join(" ");
        } else {
            title = "ÉTAT DES FORMATIONS";
        }
        
        // Ajouter également les filtres sous forme de liste pour le bas du PDF
        if (matricule) filters.push(`Matricule: ${matricule}`);
        if (grade) filters.push(`Grade: ${grade}`);
        if (ville) filters.push(`Ville: ${ville}`);
        if (service) filters.push(`Service: ${service}`);
        if (formation === "AUCUNE_FORMATION") {
            filters.push("Formation: Aucune formation");
        } else if (formation === "AVEC_FORMATION") {
            filters.push("Formation: Avec formation");
        } else if (formation) {
            filters.push(`Formation: ${formation}`);
        }
        if (nom) filters.push(`Employé: ${nom}`);
        if (date) {
            const dateObj = new Date(date);
            filters.push(`Date: ${dateObj.toLocaleDateString('fr-FR')}`);
        }
        if (lieu) filters.push(`Lieu: ${lieu}`);
        if (numero) filters.push(`Numéro: ${numero}`);
        
        return {
            title: title,
            filters: filters.length > 0 ? filters.join(" | ") : ""
        };
    }
    
    // Fonction pour générer le PDF
    function generatePDF() {
        const titleObj = generateTitle();
        
        // Récupérer uniquement les lignes visibles
        const table = document.getElementById("dataTable");
        const rows = table.getElementsByTagName("tr");
        let visibleRows = [];
        
        // Ajouter l'en-tête
        visibleRows.push(Array.from(rows[0].cells).map(cell => cell.textContent.trim()));
        
        // Ajouter les lignes visibles
        for (let i = 1; i < rows.length; i++) {
            if (rows[i].style.display !== "none") {
                const rowData = Array.from(rows[i].cells).map(cell => {
                    // Exclure le contenu HTML (comme les icônes) et ne garder que le texte
                    const text = cell.textContent.trim();
                    return text === "Non défini" ? "" : text;
                });
                // Supprimer la dernière colonne (Action)
                rowData.pop();
                visibleRows.push(rowData);
            }
        }
        
        // Compter les lignes visibles
        const visibleCount = visibleRows.length - 1; // -1 pour l'en-tête
        
        // Créer un formulaire caché pour envoyer les données au script de génération PDF
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'generate_pdf.php';
        form.target = '_blank'; // Ouvrir dans un nouvel onglet
        
        // Ajouter les données du tableau
        const tableDataInput = document.createElement('input');
        tableDataInput.type = 'hidden';
        tableDataInput.name = 'tableData';
        tableDataInput.value = JSON.stringify(visibleRows);
        form.appendChild(tableDataInput);
        
        // Ajouter le titre
        const titleInput = document.createElement('input');
        titleInput.type = 'hidden';
        titleInput.name = 'title';
        titleInput.value = titleObj.title;
        form.appendChild(titleInput);
        
        // Ajouter les filtres utilisés
        const filtersInput = document.createElement('input');
        filtersInput.type = 'hidden';
        filtersInput.name = 'filters';
        filtersInput.value = titleObj.filters;
        form.appendChild(filtersInput);
        
        // Ajouter le nombre de résultats
        const countInput = document.createElement('input');
        countInput.type = 'hidden';
        countInput.name = 'count';
        countInput.value = visibleCount;
        form.appendChild(countInput);
        
        // Ajouter le formulaire au document et le soumettre
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }
    
    // Fonction pour générer et télécharger un fichier Excel
    function generateExcel() {
        const titleObj = generateTitle();
        
        // Récupérer le tableau et les lignes visibles
        const table = document.getElementById("dataTable");
        const rows = table.getElementsByTagName("tr");
        let excelData = [];
        
        // Ajouter l'en-tête (sans la colonne Action)
        const headers = Array.from(rows[0].cells).map(cell => cell.textContent.trim());
        headers.pop(); // Retirer la colonne Action
        excelData.push(headers);
        
        // Ajouter les lignes visibles
        for (let i = 1; i < rows.length; i++) {
            if (rows[i].style.display !== "none") {
                const rowData = Array.from(rows[i].cells).map(cell => {
                    // Nettoyer le texte des cellules
                    let text = cell.textContent.trim();
                    return text === "Non défini" ? "" : text;
                });
                // Supprimer la dernière colonne (Action)
                rowData.pop();
                excelData.push(rowData);
            }
        }
        
        // Créer un classeur Excel
        const wb = XLSX.utils.book_new();
        
        // Ajouter une feuille avec les données
        const ws = XLSX.utils.aoa_to_sheet(excelData);
        
        // Ajouter des informations sur les filtres dans une autre feuille
        let filterInfo = [
            ["Titre du rapport", titleObj.title],
            ["Filtres appliqués", titleObj.filters],
            ["Nombre d'enregistrements", excelData.length - 1], // -1 pour l'en-tête
            ["Date d'extraction", new Date().toLocaleString('fr-FR')]
        ];
        const wsInfo = XLSX.utils.aoa_to_sheet(filterInfo);
        
        // Ajouter les feuilles au classeur
        XLSX.utils.book_append_sheet(wb, ws, "Données");
        XLSX.utils.book_append_sheet(wb, wsInfo, "Informations");
        
        // Générer le nom du fichier basé sur les filtres
        let fileName = "suivi_formations";
        if (document.getElementById("filter_formation").value) {
            if (document.getElementById("filter_formation").value === "AUCUNE_FORMATION") {
                fileName += "_sans_formation";
            } else if (document.getElementById("filter_formation").value === "AVEC_FORMATION") {
                fileName += "_avec_formation";
            } else {
                fileName += "_" + document.getElementById("filter_formation").value.toLowerCase().replace(/\s+/g, '_');
            }
        }
        if (document.getElementById("filter_grade").value) {
            fileName += "_" + document.getElementById("filter_grade").value.toLowerCase().replace(/\s+/g, '_');
        }
        fileName += "_" + new Date().toISOString().slice(0, 10);
        fileName += ".xlsx";
        
        // Télécharger le fichier Excel
        XLSX.writeFile(wb, fileName);
    }
    
    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
        // Ajouter les événements pour le filtrage en temps réel
        const filterInputs = document.querySelectorAll('#filterForm input, #filterForm select');
        filterInputs.forEach(input => {
            input.addEventListener('input', appliquerFiltres);
        });
        
        // Bouton de réinitialisation
        document.getElementById('resetFilters').addEventListener('click', resetFiltres);
        
        // Bouton de génération PDF
        document.getElementById('generatePDF').addEventListener('click', generatePDF);
        
        // Bouton de génération Excel
        document.getElementById('generateExcel').addEventListener('click', generateExcel);
        
        // Fonction pour la recherche globale
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toUpperCase();
            const table = document.getElementById("dataTable");
            const rows = table.getElementsByTagName("tr");
            
            for (let i = 1; i < rows.length; i++) {
                let match = false;
                const cells = rows[i].getElementsByTagName("td");
                
                for (let j = 0; j < cells.length; j++) {
                    const cell = cells[j];
                    if (cell) {
                        const text = cell.textContent || cell.innerText;
                        if (text.toUpperCase().indexOf(searchTerm) > -1) {
                            match = true;
                            break;
                        }
                    }
                }
                
                rows[i].style.display = match ? "" : "none";
            }
            
            updateVisibleRowsCount();
        });
    });
    
    // Script pour le menu latéral
    let sidebar = document.querySelector(".sidebar");
    let sidebarBtn = document.querySelector(".sidebarBtn");
    sidebarBtn.onclick = function() {
        sidebar.classList.toggle("active");
        if(sidebar.classList.contains("active")){
            sidebarBtn.classList.replace("bx-menu" ,"bx-menu-alt-right");
        } else {
            sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
        }
    }
   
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<script>
      let sidebar = document.querySelector(".sidebar");
      let sidebarBtn = document.querySelector(".sidebarBtn");
      sidebarBtn.onclick = function () {
        sidebar.classList.toggle("active");
        if (sidebar.classList.contains("active")) {
          sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
        } else sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
      };

// changement de titre lors du clic
      document.addEventListener("DOMContentLoaded", function () {
  const sidebarLinks = document.querySelectorAll(".nav-links li a");
  const dashboardTitle = document.querySelector(".dashboard");

  sidebarLinks.forEach((link) => {
    link.addEventListener("click", function () {
      const linkName = this.querySelector(".links_name").textContent;
      dashboardTitle.textContent = linkName;
    });
  });
});

// Fonction de recherche dynamique
function filtrerTableau() {
    let filter = document.getElementById("searchInput").value.toUpperCase();
    let table = document.getElementById("dataTable");
    let tr = table.getElementsByTagName("tr");

    for (let i = 1; i < tr.length; i++) {
        let rowVisible = false;
        let td = tr[i].getElementsByTagName("td");

        for (let j = 0; j < td.length; j++) {
            let txtValue = td[j].textContent || td[j].innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                rowVisible = true;
                break;
            }
        }

        tr[i].style.display = rowVisible ? "" : "none";
    }
}

    </script>
    
  </body>
</html>


<?php $conn = null; ?>