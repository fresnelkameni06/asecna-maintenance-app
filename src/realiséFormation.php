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





// STATISTIQUES DES FORMATIONS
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

// Récupérer la liste des formations réalisées
$query = "SELECT f.id_formation, f.nom_formation, s.nom_service, 
          MAX(lf.date_deroulement) as date_deroulement
          FROM FORMATION f
          JOIN SERVICE s ON f.id_service = s.id_service
          JOIN LIGNE_FORMATION lf ON f.id_formation = lf.id_formation
          GROUP BY f.id_formation, f.nom_formation, s.nom_service
          ORDER BY f.nom_formation";
$stmt = $conn->prepare($query);
$stmt->execute();
$formationsRealisees = $stmt->fetchAll();

// Récupérer la liste des formations non réalisées
$query = "SELECT f.id_formation, f.nom_formation, s.nom_service
          FROM FORMATION f
          JOIN SERVICE s ON f.id_service = s.id_service
          WHERE f.id_formation NOT IN (
              SELECT DISTINCT id_formation FROM LIGNE_FORMATION
          )
          ORDER BY f.nom_formation";
$stmt = $conn->prepare($query);
$stmt->execute();
$formationsNonRealisees = $stmt->fetchAll();

// Calculer le pourcentage de formations réalisées
$pourcentageRealisees = ($nbFormationsFaites > 0 && $nbFormations > 0) ? round(($nbFormationsFaites / $nbFormations) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Formations Réalisées et Non Réalisées - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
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
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.3s, transform 0.3s;
        }
        
        .custom-toast.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Styles pour les formations */
        .overview-boxes {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            padding: 0 20px;
            margin-bottom: 26px;
        }
        
        .box {
            display: flex;
            align-items: center;
            justify-content: center;
            width: calc(100% / 3 - 15px);
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 5px 10px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }
        
        .box-topic {
            font-size: 18px;
            font-weight: 500;
            color: #0a2558;
        }
        
        .number {
            font-size: 32px;
            font-weight: 500;
            margin-top: 5px;
            color: #333;
        }
        
        .indicator {
            display: flex;
            align-items: center;
            margin-top: 5px;
        }
        
        .indicator i {
            font-size: 16px;
            margin-right: 5px;
        }
        
        .text {
            font-size: 14px;
            color: #666;
        }
        
        .formation-progress {
            height: 30px;
            background-color: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 10px;
        }
        
        .progress-bar {
            height: 100%;
            background-color: #5D5CDE;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: width 0.5s ease-in-out;
        }
        
        .chart-container {
            margin-top: 20px;
            height: 300px;
            position: relative;
        }
        
        .formation-item {
            padding: 12px 15px;
            border-bottom: 1px solid #e9ecef;
            transition: background-color 0.3s;
        }
        
        .formation-item:hover {
            background-color: #f8f9fa;
        }
        
        .formation-item:last-child {
            border-bottom: none;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-complete {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            .box {
                width: calc(100% / 2 - 15px);
            }
        }
        
        @media (max-width: 560px) {
            .overview-boxes .box {
                width: 100%;
            }
        }

        /* Nouveaux styles pour l'affichage amélioré */
        .main-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #0a2558;
            margin-bottom: 1.5rem;
            text-align: center;
            padding-top: 1rem;
        }

        .formation-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .formation-table th,
        .formation-table td {
            padding: 1rem;
            vertical-align: middle;
        }

        .formation-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
        }

        .formation-table tbody tr {
            border-bottom: 1px solid #e9ecef;
            transition: background-color 0.2s;
        }

        .formation-table tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
        }

        .highlight-search {
            background-color: #ffff99;
            padding: 2px 0;
        }

        .search-info {
            display: none;
            margin-bottom: 1rem;
            padding: 0.5rem 1rem;
            background-color: #e8f4fd;
            border-radius: 4px;
        }

        .card {
            margin-bottom: 2rem;
            border: none;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            border-radius: 0.5rem;
        }

        .card-header {
            font-weight: 600;
            border-bottom: 1px solid rgba(0, 0, 0, 0.125);
            background-color: #f8f9fa;
            padding: 1rem 1.25rem;
        }

        .table-responsive {
            max-height: 600px;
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
          <a href="formationEmpl.php" class="active">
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
                <span class="dashboard">Gestion formations</span>
            </div>
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Rechercher une formation..." />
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
            <!-- Titre principal -->
            <div class="container-fluid py-4">
                <h1 class="main-title">Suivi des Formations ASECNA</h1>
                <div class="alert alert-info text-center" id="search-info" style="display: none;">
                    <i class="fas fa-info-circle"></i> <span id="search-results-count"></span>
                </div>
            </div>

            <!-- Vue d'ensemble avec statistiques -->
            <div class="container-fluid mb-5">
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card bg-light border-0 h-100 shadow-sm">
                            <div class="card-body text-center">
                                <div class="display-4 text-primary mb-2"><?php echo $nbFormations; ?></div>
                                <div class="h5">Total des Formations</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card bg-light border-0 h-100 shadow-sm">
                            <div class="card-body text-center">
                                <div class="display-4 text-success mb-2"><?php echo $nbFormationsFaites; ?></div>
                                <div class="h5">Formations Réalisées</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card bg-light border-0 h-100 shadow-sm">
                            <div class="card-body text-center">
                                <div class="display-4 text-warning mb-2"><?php echo $nbFormationsPasFaites; ?></div>
                                <div class="h5">Formations Non Réalisées</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sections des formations dans des tableaux plus grands -->
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center py-3">
                                <h3 class="h4 mb-0">Formations Réalisées</h3>
                                <span class="badge bg-light text-success fw-bold"><?php echo count($formationsRealisees); ?> formations</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 formation-table">
                                        <thead>
                                            <tr>
                                                <th scope="col" width="50%">Nom de la formation</th>
                                                <th scope="col">Service</th>
                                                <th scope="col">Date de réalisation</th>
                                            </tr>
                                        </thead>
                                        <tbody id="formations-realisees">
                                            <?php if (count($formationsRealisees) > 0): ?>
                                                <?php foreach ($formationsRealisees as $formation): ?>
                                                    <tr class="formation-item">
                                                        <td class="fw-bold formation-name"><?php echo htmlspecialchars($formation['nom_formation']); ?></td>
                                                        <td><?php echo htmlspecialchars($formation['nom_service']); ?></td>
                                                        <td>
                                                            <span class="badge bg-success-subtle text-success px-3 py-2">
                                                                <?php echo date('d/m/Y', strtotime($formation['date_deroulement'])); ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="3" class="text-center py-4 text-muted">Aucune formation réalisée</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center py-3">
                                <h3 class="h4 mb-0">Formations Non Réalisées</h3>
                                <span class="badge bg-light text-warning fw-bold"><?php echo count($formationsNonRealisees); ?> formations</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 formation-table">
                                        <thead>
                                            <tr>
                                                <th scope="col" width="50%">Nom de la formation</th>
                                                <th scope="col">Service</th>
                                                <th scope="col">Statut</th>
                                            </tr>
                                        </thead>
                                        <tbody id="formations-non-realisees">
                                            <?php if (count($formationsNonRealisees) > 0): ?>
                                                <?php foreach ($formationsNonRealisees as $formation): ?>
                                                    <tr class="formation-item">
                                                        <td class="fw-bold formation-name"><?php echo htmlspecialchars($formation['nom_formation']); ?></td>
                                                        <td><?php echo htmlspecialchars($formation['nom_service']); ?></td>
                                                        <td>
                                                            <span class="badge bg-warning-subtle text-warning px-3 py-2">
                                                                En attente
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="3" class="text-center py-4 text-muted">Toutes les formations ont été réalisées</td>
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
    </section>

    <div class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Basculer la sidebar
            $('.sidebarBtn').click(function() {
                $('.sidebar').toggleClass("active");
            });
            
            
            
            // Fonction pour afficher un toast
            window.showToast = function(message, type = 'success') {
                const toastContainer = $('.toast-container');
                
                let bgColor = 'bg-success';
                let icon = '<i class="fas fa-check-circle"></i>';
                
                if (type === 'error') {
                    bgColor = 'bg-danger';
                    icon = '<i class="fas fa-exclamation-circle"></i>';
                } else if (type === 'warning') {
                    bgColor = 'bg-warning';
                    icon = '<i class="fas fa-exclamation-triangle"></i>';
                }
                
                const toast = `
                    <div class="custom-toast">
                        <div class="d-flex">
                            <div class="${bgColor} text-white p-3">
                                ${icon}
                            </div>
                            <div class="p-3 flex-grow-1">
                                ${message}
                            </div>
                            <button type="button" class="btn-close m-2" onclick="$(this).parent().parent().fadeOut(function() { $(this).remove(); })"></button>
                        </div>
                    </div>
                `;
                
                const $toast = $(toast);
                toastContainer.append($toast);
                
                // Ajouter la classe show après un court délai pour permettre l'animation
                setTimeout(function() {
                    $toast.addClass('show');
                }, 10);
                
                // Supprimer le toast après 5 secondes
                setTimeout(function() {
                    $toast.removeClass('show');
                    setTimeout(function() {
                        $toast.remove();
                    }, 300);
                }, 5000);
            };
            
            // Fonction pour mettre en surbrillance les termes de recherche
            function highlightText(text, searchTerm) {
                if (!searchTerm) return text;
                const regex = new RegExp('(' + searchTerm + ')', 'gi');
                return text.replace(regex, '<span class="highlight-search">$1</span>');
            }
            
            // Recherche améliorée de formations
            $('#searchInput').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                let totalResults = 0;
                let visibleRealized = 0;
                let visiblePending = 0;
                
                if (searchTerm.length > 0) {
                    // Afficher l'info de recherche
                    $('#search-info').show();
                } else {
                    // Cacher l'info de recherche si vide
                    $('#search-info').hide();
                }
                
                // Fonction pour rechercher et mettre en évidence dans une table
                function searchInTable(tableId, countVariable) {
                    $(`#${tableId} tr.formation-item`).each(function() {
                        const formationName = $(this).find('.formation-name').text().toLowerCase();
                        const service = $(this).find('td:nth-child(2)').text().toLowerCase();
                        
                        const matchesName = formationName.includes(searchTerm);
                        const matchesService = service.includes(searchTerm);
                        
                        if (matchesName || matchesService) {
                            $(this).show();
                            totalResults++;
                            
                            // Mise à jour du compteur pour ce tableau
                            if (tableId === 'formations-realisees') {
                                visibleRealized++;
                            } else {
                                visiblePending++;
                            }
                            
                            // Mettre en surbrillance le texte correspondant
                            if (matchesName) {
                                const originalText = $(this).find('.formation-name').text();
                                $(this).find('.formation-name').html(highlightText(originalText, searchTerm));
                            }
                            
                            if (matchesService) {
                                const originalText = $(this).find('td:nth-child(2)').text();
                                $(this).find('td:nth-child(2)').html(highlightText(originalText, searchTerm));
                            }
                        } else {
                            $(this).hide();
                        }
                    });
                }
                
                // Rechercher dans les deux tableaux
                searchInTable('formations-realisees', visibleRealized);
                searchInTable('formations-non-realisees', visiblePending);
                
                // Mettre à jour le message de résultats
                if (searchTerm.length > 0) {
                    if (totalResults === 0) {
                        $('#search-results-count').html(`Aucune formation trouvée pour "<strong>${searchTerm}</strong>"`);
                    } else {
                        $('#search-results-count').html(`${totalResults} formation(s) trouvée(s) pour "<strong>${searchTerm}</strong>" (${visibleRealized} réalisées, ${visiblePending} en attente)`);
                    }
                }
                
                // Vérifier s'il faut afficher un message "Aucun résultat"
                $('.formation-table tbody').each(function() {
                    const visibleItems = $(this).find('tr:visible').length;
                    const noResultsMsgExists = $(this).find('.no-results-message').length > 0;
                    
                    if (visibleItems === 0 && !noResultsMsgExists && searchTerm.length > 0) {
                        $(this).append(`<tr class="no-results-message"><td colspan="3" class="text-center py-4 text-muted">Aucune formation correspondant à "${searchTerm}"</td></tr>`);
                    } else if ((visibleItems > 0 || searchTerm.length === 0) && noResultsMsgExists) {
                        $(this).find('.no-results-message').remove();
                    }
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