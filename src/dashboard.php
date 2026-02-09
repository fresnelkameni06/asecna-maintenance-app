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

// Fonction pour formater une date
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}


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









// STATISTIQUES SUR LES STAGES

// Compter les employés pouvant être soumis à un stage de qualification
// Un employé est soumis à un stage de qualification s'il a déjà fait 1 an en entreprise et n'a aucune formation
$query = "SELECT COUNT(DISTINCT e.id_empl) AS nb_stage_qualifs
          FROM EMPLOYE e
          LEFT JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
          WHERE DATEDIFF(CURDATE(), e.date_recrutement) >= 365
          AND lf.id_empl IS NULL";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbStageQualifs = $stmt->fetch()['nb_stage_qualifs'];

// Compter les formations nécessitant un recyclage
// Une formation nécessite un recyclage si elle a été suivie il y a plus d'1 an
$query = "SELECT COUNT(*) AS nb_stage_recyclage
          FROM LIGNE_FORMATION
          WHERE DATEDIFF(CURDATE(), date_deroulement) >= 365";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbStageRecyclage = $stmt->fetch()['nb_stage_recyclage'];

// Nombre total de personnes pouvant être soumises à un stage
$nbTotalStage = $nbStageQualifs + $nbStageRecyclage;

// STATISTIQUES SUR LES EMPLOYÉS

// Compter le nombre total d'employés
$query = "SELECT COUNT(*) AS nb_employes FROM EMPLOYE";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbEmployes = $stmt->fetch()['nb_employes'];

// Compter les employés ayant au moins une formation
$query = "SELECT COUNT(DISTINCT id_empl) AS nb_employes_formes FROM LIGNE_FORMATION";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbEmployesFormes = $stmt->fetch()['nb_employes_formes'];

// Calculer le nombre d'employés sans aucune formation
$nbEmployesSansFormation = $nbEmployes - $nbEmployesFormes;

// STATISTIQUES SUR LES FORMATIONS

// Compter le nombre total de formations
$query = "SELECT COUNT(*) AS nb_formations FROM FORMATION";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbFormations = $stmt->fetch()['nb_formations'];

// Compter les formations déjà faites (au moins une fois)
$query = "SELECT COUNT(DISTINCT id_formation) AS nb_formations_faites FROM LIGNE_FORMATION";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbFormationsFaites = $stmt->fetch()['nb_formations_faites'];

// Calculer le nombre de formations pas encore faites
$nbFormationsPasFaites = $nbFormations - $nbFormationsFaites;

// STATISTIQUES SUR LES DOCUMENTS

// Compter le nombre total de documents
$query = "SELECT COUNT(*) AS nb_documents FROM DOCUMENT";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbDocuments = $stmt->fetch()['nb_documents'];

// Compter les documents valides (qui n'expirent pas dans l'année)
$query = "SELECT COUNT(*) AS nb_documents_valides FROM DOCUMENT 
          WHERE date_expiration > DATE_ADD(CURDATE(), INTERVAL 1 YEAR)";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbDocumentsValides = $stmt->fetch()['nb_documents_valides'];

// Compter les documents qui expirent bientôt (dans l'année)
$query = "SELECT COUNT(*) AS nb_expirations FROM DOCUMENT 
          WHERE date_expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 YEAR)";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbDocumentsExpiration = $stmt->fetch()['nb_expirations'];

// Récupérer les documents qui expirent bientôt avec les infos des employés
$query = "SELECT d.id_doc, d.nom_doc, d.date_expiration, e.id_empl, e.nom_empl, e.prenom_empl 
          FROM DOCUMENT d 
          JOIN EMPLOYE e ON d.id_empl = e.id_empl 
          WHERE d.date_expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 YEAR)
          ORDER BY d.date_expiration ASC LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->execute();
$documentsExpiration = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Dashboard - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
        :root {
            --primary-color: rgb(8, 100, 131);
            --primary-lighter: rgb(11, 127, 165);
            --primary-lightest: rgb(14, 154, 200);
            --primary-darker: rgb(6, 76, 99);
            --primary-darkest: rgb(4, 50, 66);
        }
        
        /* Styles pour les cartes */
        .dashboard-card {
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            height: 100%;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        
        .card-icon {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-top-left-radius: 10px !important;
            border-top-right-radius: 10px !important;
        }
        
        .detail-link {
            display: block;
            text-align: center;
            color: var(--primary-color);
            text-decoration: none;
            padding: 8px 0;
            border-top: 1px solid #e9e9e9;
            transition: background-color 0.3s;
        }
        
        .detail-link:hover {
            background-color: #f5f5f5;
            color: var(--primary-darker);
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
        
        .numbers-row {
            font-size: 13px;
            margin-top: 10px;
            display: flex;
            justify-content: space-between;
            color: #666;
        }
        
        .card-body .number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .bg-primary-custom {
            background-color: var(--primary-color);
            color: white;
        }
        
        .bg-primary-light {
            background-color: rgba(8, 100, 131, 0.1);
        }
        
        .text-primary-custom {
            color: var(--primary-color);
        }
        
        /* Animation pour les badges */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .badge-animated {
            animation: pulse 1.5s infinite;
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
            <a href="gestion_messages.php">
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
            <a href="formations_statut.php">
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
                <span class="dashboard">Tableau de Bord</span>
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
            <div class="content-section p-4">
                <!-- Titre du Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <h2 class="mb-4">Tableau de Bord Principal</h2>
                    </div>
                </div>

                <!-- Première ligne de cartes: Stages et Employés -->
                <div class="row mb-4">
                    <!-- Carte des Stages -->
                    <div class="col-md-6 mb-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-certificate me-2"></i> Stages</h5>
                                </div>
                            </div>
                            <div class="card-body text-center py-4">
                                <div class="card-icon mx-auto bg-primary-light text-primary-custom">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <h3 class="number"><?php echo $nbTotalStage; ?></h3>
                                <p class="text-muted">Employés à former</p>
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Qualification</p>
                                        <h5><?php echo $nbStageQualifs; ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Recyclage</p>
                                        <h5><?php echo $nbStageRecyclage; ?></h5>
                                    </div>
                                </div>
                            </div>
                            <a href="stageForm.php" class="detail-link">
                                <i class="fas fa-arrow-right me-1"></i> Voir en détail
                            </a>
                        </div>
                    </div>

                    <!-- Carte des Employés -->
                    <div class="col-md-6 mb-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bx bx-user me-2"></i> Employés</h5>
                                </div>
                            </div>
                            <div class="card-body text-center py-4">
                                <div class="card-icon mx-auto bg-primary-light text-primary-custom">
                                    <i class="bx bx-group"></i>
                                </div>
                                <h3 class="number"><?php echo $nbEmployes; ?></h3>
                                <p class="text-muted">Employés au total</p>
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Avec formation</p>
                                        <h5><?php echo $nbEmployesFormes; ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Sans formation</p>
                                        <h5><?php echo $nbEmployesSansFormation; ?></h5>
                                    </div>
                                </div>
                            </div>
                            <a href="suiviFormation.php" class="detail-link">
                                <i class="fas fa-arrow-right me-1"></i> Voir en détail
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Deuxième ligne de cartes: Formations, Notifications et Documents -->
                <div class="row mb-4">
                    <!-- Carte des Formations -->
                    <div class="col-md-4 mb-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bx bx-book-alt me-2"></i> Formations</h5>
                                </div>
                            </div>
                            <div class="card-body text-center py-4">
                                <div class="card-icon mx-auto bg-primary-light text-primary-custom">
                                    <i class="bx bx-book-open"></i>
                                </div>
                                <h3 class="number"><?php echo $nbFormations; ?></h3>
                                <p class="text-muted">Formations disponibles</p>
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Réalisées</p>
                                        <h5><?php echo $nbFormationsFaites; ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Non réalisées</p>
                                        <h5><?php echo $nbFormationsPasFaites; ?></h5>
                                    </div>
                                </div>
                            </div>
                            <a href="formationEmpl.php" class="detail-link">
                                <i class="fas fa-arrow-right me-1"></i> Voir en détail
                            </a>
                        </div>
                    </div>

                    <!-- Carte des Notifications -->
                    <div class="col-md-4 mb-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bx bx-bell me-2"></i> Notifications</h5>
                                </div>
                            </div>
                            <div class="card-body text-center py-4">
                                <div class="card-icon mx-auto bg-primary-light text-primary-custom">
                                    <i class="bx bx-bell"></i>
                                </div>
                                <h3 class="number">
                                    <?php echo $totalNotificationsNonLues; ?>
                                    <?php if ($totalNotificationsNonLues > 0): ?>
                                    <span class="badge bg-danger badge-animated">Nouveau</span>
                                    <?php endif; ?>
                                </h3>
                                <p class="text-muted">Notifications non lues</p>
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Système</p>
                                        <h5><?php echo $nbNotifications; ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Messages</p>
                                        <h5><?php echo $nbMessagesNonLus; ?></h5>
                                    </div>
                                </div>
                            </div>
                            <a href="gestion_notifications.php" class="detail-link">
                                <i class="fas fa-arrow-right me-1"></i> Voir en détail
                            </a>
                        </div>
                    </div>

                    <!-- Carte des Documents -->
                    <div class="col-md-4 mb-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bx bx-file me-2"></i> Documents</h5>
                                </div>
                            </div>
                            <div class="card-body text-center py-4">
                                <div class="card-icon mx-auto bg-primary-light text-primary-custom">
                                    <i class="bx bx-folder-open"></i>
                                </div>
                                <h3 class="number"><?php echo $nbDocuments; ?></h3>
                                <p class="text-muted">Documents au total</p>
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <p class="text-muted mb-1">Valides</p>
                                        <h5><?php echo $nbDocumentsValides; ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <p class="text-muted mb-1">En expiration</p>
                                        <h5 class="<?php echo $nbDocumentsExpiration > 0 ? 'text-danger' : ''; ?>">
                                            <?php echo $nbDocumentsExpiration; ?>
                                        </h5>
                                    </div>
                                </div>
                            </div>
                            <a href="gestion_documents.php" class="detail-link">
                                <i class="fas fa-arrow-right me-1"></i> Voir en détail
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tableau des documents en expiration -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header bg-primary-custom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i> Documents en expiration</h5>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Document</th>
                                                <th>Employé</th>
                                                <th>Date d'expiration</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (count($documentsExpiration) > 0): ?>
                                                <?php foreach ($documentsExpiration as $doc): ?>
                                                    <?php 
                                                    $dateExpiration = new DateTime($doc['date_expiration']);
                                                    $aujourdhui = new DateTime();
                                                    $difference = $aujourdhui->diff($dateExpiration);
                                                    
                                                    // Déterminer le statut et la classe du badge
                                                    if ($dateExpiration < $aujourdhui) {
                                                        $statut = 'Expiré';
                                                        $badgeClass = 'bg-danger';
                                                    } elseif ($difference->days <= 30) {
                                                        $statut = 'Critique';
                                                        $badgeClass = 'bg-danger';
                                                    } elseif ($difference->days <= 90) {
                                                        $statut = 'Urgent';
                                                        $badgeClass = 'bg-warning text-dark';
                                                    } else {
                                                        $statut = 'À renouveler';
                                                        $badgeClass = 'bg-info';
                                                    }
                                                    ?>
                                                    <tr>
                                                        <td><i class="fas fa-file-pdf text-danger me-2"></i> <?php echo htmlspecialchars($doc['nom_doc']); ?></td>
                                                        <td><?php echo htmlspecialchars($doc['prenom_empl'] . ' ' . $doc['nom_empl']); ?></td>
                                                        <td><?php echo formatDate($doc['date_expiration']); ?></td>
                                                        <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $statut; ?></span></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-primary send-notification-btn" 
                                                                    data-empl-id="<?php echo $doc['id_empl']; ?>"
                                                                    data-doc-id="<?php echo $doc['id_doc']; ?>"
                                                                    data-doc-name="<?php echo htmlspecialchars($doc['nom_doc']); ?>"
                                                                    data-exp-date="<?php echo formatDate($doc['date_expiration']); ?>">
                                                                <i class="fas fa-envelope me-1"></i> Notifier
                                                            </button>
                                                            <a href="visualiser_document.php?id=<?php echo $doc['id_doc']; ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center">Aucun document en expiration</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal pour envoyer une notification -->
        <div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-primary-custom text-white">
                        <h5 class="modal-title" id="notificationModalLabel">Envoyer une notification</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="notification-form" action="envoyer_message.php" method="post">
                            <input type="hidden" id="employee-id" name="employee_id" value="">
                            <input type="hidden" id="document-id" name="document_id" value="">
                            
                            <div class="mb-3">
                                <label class="form-label">Employé:</label>
                                <p id="employee-name" class="form-control-static"></p>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Document:</label>
                                <p id="document-name" class="form-control-static"></p>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message-content" class="form-label">Message:</label>
                                <textarea class="form-control" id="message-content" name="message_content" rows="4" required></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="button" class="btn btn-primary" id="send-notification-btn">Envoyer</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Toast pour les notifications -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Basculer la sidebar
            $('.sidebarBtn').click(function() {
                $('.sidebar').toggleClass("active");
            });
            
           
            
            // Bouton pour envoyer une notification
            $('.send-notification-btn').click(function() {
                const emplId = $(this).data('empl-id');
                const docId = $(this).data('doc-id');
                const docName = $(this).data('doc-name');
                const expDate = $(this).data('exp-date');
                const emplName = $(this).closest('tr').find('td:nth-child(2)').text();
                
                // Mettre à jour le modal
                $('#employee-id').val(emplId);
                $('#document-id').val(docId);
                $('#employee-name').text(emplName);
                $('#document-name').text(docName);
                
                // Préremplir le message
                const messageContent = `Bonjour,\n\nNous vous informons que votre document "${docName}" expire le ${expDate}.\n\nVeuillez procéder à son renouvellement dans les meilleurs délais.\n\nCordialement,\nLe service des ressources humaines`;
                $('#message-content').val(messageContent);
                
                // Afficher le modal
                var notificationModal = new bootstrap.Modal(document.getElementById('notificationModal'));
                notificationModal.show();
            });
            
            // Envoyer la notification
            $('#send-notification-btn').click(function() {
                const form = $('#notification-form');
                const formData = form.serialize();
                
                // Désactiver le bouton et afficher l'indicateur de chargement
                $(this).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Envoi en cours...').prop('disabled', true);
                
                $.ajax({
                    url: 'envoyer_message.php',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        // Fermer le modal
                        bootstrap.Modal.getInstance(document.getElementById('notificationModal')).hide();
                        
                        // Afficher une notification de succès
                        showToast('Notification envoyée avec succès', 'success');
                        
                        // Réinitialiser le formulaire et le bouton
                        form[0].reset();
                        $('#send-notification-btn').html('Envoyer').prop('disabled', false);
                    },
                    error: function() {
                        // Afficher une notification d'erreur
                        showToast('Erreur lors de l\'envoi de la notification', 'error');
                        
                        // Réinitialiser le bouton
                        $('#send-notification-btn').html('Envoyer').prop('disabled', false);
                    }
                });
            });
            
            // Fonction pour afficher un toast
            function showToast(message, type = 'success') {
                const iconClass = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle';
                const bgClass = type === 'success' ? 'text-bg-success' : 'text-bg-danger';
                
                const toastHtml = `
                    <div class="toast align-items-center ${bgClass} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="d-flex">
                            <div class="toast-body">
                                <i class="${iconClass} me-2"></i> ${message}
                            </div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                `;
                
                const toastContainer = $('.toast-container');
                const toast = $(toastHtml);
                toastContainer.append(toast);
                
                const bsToast = new bootstrap.Toast(toast[0], {
                    delay: 5000
                });
                bsToast.show();
                
                // Supprimer le toast après sa disparition
                toast.on('hidden.bs.toast', function() {
                    $(this).remove();
                });
            }
            
            // Filtre de recherche
            $('#searchInput').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                
                // Filtrer le tableau des documents en expiration
                $('table tbody tr').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(searchTerm) > -1);
                });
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