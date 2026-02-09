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

// Récupérer les services pour le filtrage
$query = "SELECT id_service, nom_service FROM SERVICE ORDER BY nom_service";
$stmt = $conn->prepare($query);
$stmt->execute();
$services = $stmt->fetchAll();

// Récupérer les villes pour le filtrage
$query = "SELECT id_ville, nom_ville FROM VILLE ORDER BY nom_ville";
$stmt = $conn->prepare($query);
$stmt->execute();
$villes = $stmt->fetchAll();

// Récupérer les formations pour le filtrage
$query = "SELECT id_formation, nom_formation FROM FORMATION ORDER BY nom_formation";
$stmt = $conn->prepare($query);
$stmt->execute();
$formations = $stmt->fetchAll();

// Compter le nombre de maintenanciers dont la formation va bientôt se terminer
$query = "SELECT COUNT(*) AS nb_en_cours FROM LIGNE_FORMATION 
          WHERE statut = 'en cours' AND date_deroulement <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->fetch();
$nbFinProche = $result['nb_en_cours'];

// Compter le nombre de maintenanciers en attente de validation
$query = "SELECT COUNT(*) AS nb_en_attente FROM LIGNE_FORMATION WHERE statut = 'en attente'";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->fetch();
$nbEnAttente = $result['nb_en_attente'];
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Formations des Maintenanciers - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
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
        
        /* Styles pour les statuts */
        .status-badge {
            padding: 0.35em 0.65em;
            border-radius: 0.25rem;
            font-size: 0.75em;
            font-weight: 700;
            display: inline-block;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
        }
        
        .status-en-cours {
            background-color: #cfe2ff;
            color: #084298;
        }
        
        .status-en-attente {
            background-color: #fff3cd;
            color: #664d03;
        }
        
        .status-termine {
            background-color: #d1e7dd;
            color: #0f5132;
        }
        
        /* Style pour la carte de statistiques */
        .stats-card {
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }
        
        .stats-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stats-text {
            font-size: 1rem;
            color: #6c757d;
        }
        
        /* Styles pour la notification */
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
        
        /* Transition pour les onglets */
        .tab-pane.fade {
            transition: opacity 0.3s ease-in-out;
        }
        
        /* Style pour les lignes de tableau au survol */
        .table-hover tbody tr:hover {
            background-color: rgba(8, 100, 131, 0.05);
        }
        
        /* Style pour les boutons d'action */
        .btn-action {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            border-radius: 0.2rem;
            margin-right: 0.25rem;
        }
        
        /* Style pour datatable */
        .dataTables_wrapper .dataTables_filter input {
            margin-left: 0.5em;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            padding: 0.375rem 0.75rem;
        }
        
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            padding: 0.375rem 0.75rem;
        }
        
        .dataTables_info {
            padding-top: 0.85em;
        }
        
        /* Style pour les labels de filtres */
        .filter-label {
            font-weight: 500;
            margin-bottom: 0.25rem;
            display: block;
        }
        
        /* Animation des cartes */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animated-card {
            animation: fadeIn 0.5s ease-out forwards;
        }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
    </style>
</head>
<body>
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
          <a href="maintenanciers_formations.php" class="active">
            <i class="fas fa-tools"></i>
            <span class="links_name">Maintenanciers</span>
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
            <span class="dashboard">Formations des Maintenanciers</span>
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
                              WHERE n.id_empl = :user_id
                              ORDER BY n.est_lu ASC, n.date_creation DESC
                              LIMIT 5";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':user_id', $_SESSION['id_empl']);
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
        <div class="container-fluid py-4">
            <!-- Cartes des statistiques -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stats-card bg-white animated-card delay-1">
                        <div class="stats-icon text-primary">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-number text-primary">
                            <?php
                            // Nombre total de maintenanciers en formation
                            $query = "SELECT COUNT(DISTINCT id_empl) AS total FROM LIGNE_FORMATION WHERE statut IN ('en cours', 'en attente')";
                            $stmt = $conn->prepare($query);
                            $stmt->execute();
                            $result = $stmt->fetch();
                            echo $result['total'];
                            ?>
                        </div>
                        <div class="stats-text">Maintenanciers en formation</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card bg-white animated-card delay-2">
                        <div class="stats-icon text-warning">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                        <div class="stats-number text-warning">
                            <?php echo $nbEnAttente; ?>
                        </div>
                        <div class="stats-text">En attente de validation</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card bg-white animated-card delay-3">
                        <div class="stats-icon text-danger">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stats-number text-danger">
                            <?php echo $nbFinProche; ?>
                        </div>
                        <div class="stats-text">Formations bientôt terminées</div>
                    </div>
                </div>
            </div>
            
            <!-- Onglets -->
            <div class="card mb-4">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" id="formationsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="current-tab" data-bs-toggle="tab" data-bs-target="#current" type="button" role="tab" aria-controls="current" aria-selected="true">
                                <i class="fas fa-play-circle me-2"></i>En cours
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab" aria-controls="pending" aria-selected="false">
                                <i class="fas fa-clock me-2"></i>En attente
                                <?php if ($nbEnAttente > 0): ?>
                                <span class="badge bg-warning rounded-pill ms-1"><?php echo $nbEnAttente; ?></span>
                                <?php endif; ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="completed-tab" data-bs-toggle="tab" data-bs-target="#completed" type="button" role="tab" aria-controls="completed" aria-selected="false">
                                <i class="fas fa-check-circle me-2"></i>Terminées
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="formationsTabsContent">
                        <!-- Onglet: Formations en cours -->
                        <div class="tab-pane fade show active" id="current" role="tabpanel" aria-labelledby="current-tab">
                            <!-- Filtres pour formations en cours -->
                            <div class="row mb-4">
                                <div class="col-md-3 mb-3">
                                    <label for="matricule-filter-current" class="filter-label">Matricule</label>
                                    <input type="text" class="form-control" id="matricule-filter-current" placeholder="Rechercher par matricule">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="ville-filter-current" class="filter-label">Ville</label>
                                    <select class="form-select" id="ville-filter-current">
                                        <option value="">Toutes les villes</option>
                                        <?php foreach ($villes as $ville): ?>
                                        <option value="<?php echo $ville['id_ville']; ?>"><?php echo htmlspecialchars($ville['nom_ville']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="service-filter-current" class="filter-label">Service</label>
                                    <select class="form-select" id="service-filter-current">
                                        <option value="">Tous les services</option>
                                        <?php foreach ($services as $service): ?>
                                        <option value="<?php echo $service['id_service']; ?>"><?php echo htmlspecialchars($service['nom_service']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="formation-filter-current" class="filter-label">Formation</label>
                                    <select class="form-select" id="formation-filter-current">
                                        <option value="">Toutes les formations</option>
                                        <?php foreach ($formations as $formation): ?>
                                        <option value="<?php echo $formation['id_formation']; ?>"><?php echo htmlspecialchars($formation['nom_formation']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Tableau des formations en cours -->
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" id="current-formations-table">
                                    <thead>
                                        <tr>
                                            <th>Matricule</th>
                                            <th>Nom</th>
                                            <th>Prénom</th>
                                            <th>Formation</th>
                                            <th>Service</th>
                                            <th>Ville</th>
                                            <th>Date début</th>
                                            <th>Date fin</th>
                                            <th>Lieu</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Les données seront chargées dynamiquement par AJAX -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Onglet: Formations en attente -->
                        <div class="tab-pane fade" id="pending" role="tabpanel" aria-labelledby="pending-tab">
                            <!-- Filtres pour formations en attente -->
                            <div class="row mb-4">
                                <div class="col-md-3 mb-3">
                                    <label for="matricule-filter-pending" class="filter-label">Matricule</label>
                                    <input type="text" class="form-control" id="matricule-filter-pending" placeholder="Rechercher par matricule">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="ville-filter-pending" class="filter-label">Ville</label>
                                    <select class="form-select" id="ville-filter-pending">
                                        <option value="">Toutes les villes</option>
                                        <?php foreach ($villes as $ville): ?>
                                        <option value="<?php echo $ville['id_ville']; ?>"><?php echo htmlspecialchars($ville['nom_ville']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="service-filter-pending" class="filter-label">Service</label>
                                    <select class="form-select" id="service-filter-pending">
                                        <option value="">Tous les services</option>
                                        <?php foreach ($services as $service): ?>
                                        <option value="<?php echo $service['id_service']; ?>"><?php echo htmlspecialchars($service['nom_service']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="formation-filter-pending" class="filter-label">Formation</label>
                                    <select class="form-select" id="formation-filter-pending">
                                        <option value="">Toutes les formations</option>
                                        <?php foreach ($formations as $formation): ?>
                                        <option value="<?php echo $formation['id_formation']; ?>"><?php echo htmlspecialchars($formation['nom_formation']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Tableau des formations en attente -->
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" id="pending-formations-table">
                                    <thead>
                                        <tr>
                                            <th>Matricule</th>
                                            <th>Nom</th>
                                            <th>Prénom</th>
                                            <th>Formation</th>
                                            <th>Service</th>
                                            <th>Ville</th>
                                            <th>Date début</th>
                                            <th>Date fin</th>
                                            <th>Lieu</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Les données seront chargées dynamiquement par AJAX -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Onglet: Formations terminées -->
                        <div class="tab-pane fade" id="completed" role="tabpanel" aria-labelledby="completed-tab">
                            <!-- Filtres pour formations terminées -->
                            <div class="row mb-4">
                                <div class="col-md-3 mb-3">
                                    <label for="matricule-filter-completed" class="filter-label">Matricule</label>
                                    <input type="text" class="form-control" id="matricule-filter-completed" placeholder="Rechercher par matricule">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="ville-filter-completed" class="filter-label">Ville</label>
                                    <select class="form-select" id="ville-filter-completed">
                                        <option value="">Toutes les villes</option>
                                        <?php foreach ($villes as $ville): ?>
                                        <option value="<?php echo $ville['id_ville']; ?>"><?php echo htmlspecialchars($ville['nom_ville']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="service-filter-completed" class="filter-label">Service</label>
                                    <select class="form-select" id="service-filter-completed">
                                        <option value="">Tous les services</option>
                                        <?php foreach ($services as $service): ?>
                                        <option value="<?php echo $service['id_service']; ?>"><?php echo htmlspecialchars($service['nom_service']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="formation-filter-completed" class="filter-label">Formation</label>
                                    <select class="form-select" id="formation-filter-completed">
                                        <option value="">Toutes les formations</option>
                                        <?php foreach ($formations as $formation): ?>
                                        <option value="<?php echo $formation['id_formation']; ?>"><?php echo htmlspecialchars($formation['nom_formation']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Tableau des formations terminées -->
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" id="completed-formations-table">
                                    <thead>
                                        <tr>
                                            <th>Matricule</th>
                                            <th>Nom</th>
                                            <th>Prénom</th>
                                            <th>Formation</th>
                                            <th>Service</th>
                                            <th>Ville</th>
                                            <th>Date début</th>
                                            <th>Date fin</th>
                                            <th>Lieu</th>
                                            <th>Numéro formation</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Les données seront chargées dynamiquement par AJAX -->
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

<!-- Modal de confirmation de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirmation de suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer cette formation pour <span id="employee-name"></span> ?</p>
                <p>Cette action est irréversible.</p>
                <input type="hidden" id="delete-employee-id">
                <input type="hidden" id="delete-formation-id">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-danger" id="confirm-delete">Supprimer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour l'envoi de notification -->
<div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="notificationModalLabel">Notification de formation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="notification-employee" class="form-label">Maintenancier</label>
                    <input type="text" class="form-control" id="notification-employee" readonly>
                    <input type="hidden" id="notification-employee-id">
                    <input type="hidden" id="notification-formation-id">
                </div>
                <div class="mb-3">
                    <label for="notification-formation" class="form-label">Formation</label>
                    <input type="text" class="form-control" id="notification-formation" readonly>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="date-debut" class="form-label">Date de début</label>
                        <input type="date" class="form-control" id="date-debut" required>
                    </div>
                    <div class="col-md-6">
                        <label for="date-deroulement" class="form-label">Date de fin</label>
                        <input type="date" class="form-control" id="date-deroulement" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="lieu-formation" class="form-label">Lieu de la formation</label>
                    <input type="text" class="form-control" id="lieu-formation" placeholder="Entrez le lieu de la formation" required>
                </div>
                <div class="mb-3">
                    <label for="message-notification" class="form-label">Message</label>
                    <textarea class="form-control" id="message-notification" rows="3" placeholder="Entrez le message pour le maintenancier"></textarea>
                    <div class="d-flex justify-content-end mt-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="insert-dates-button">
                            <i class="fas fa-calendar-alt me-1"></i> Insérer les dates
                        </button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="send-notification">
                    <i class="fas fa-paper-plane me-1"></i> Envoyer
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Toggle de la sidebar
    $('.sidebarBtn').on('click', function() {
        $('.sidebar').toggleClass("active");
        if($('.sidebar').hasClass("active")) {
            $('.sidebarBtn').removeClass("bx-menu").addClass("bx-menu-alt-right");
        } else {
            $('.sidebarBtn').removeClass("bx-menu-alt-right").addClass("bx-menu");
        }
    });
    
    // Toggle des notifications
    $('.notification-icon').on('click', function(e) {
        $('#notification-dropdown').toggleClass('show');
        e.stopPropagation();
    });
    
    // Fermer les notifications si on clique ailleurs
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#notification-container').length) {
            $('#notification-dropdown').removeClass('show');
        }
    });
    
    // Initialisation des tableaux
    let currentTable = $('#current-formations-table').DataTable({
        ajax: {
            url: 'get_maintenanciers_formations.php',
            type: 'POST',
            data: function(d) {
                d.statut = 'en cours';
                d.matricule = $('#matricule-filter-current').val();
                d.ville = $('#ville-filter-current').val();
                d.service = $('#service-filter-current').val();
                d.formation = $('#formation-filter-current').val();
            }
        },
        columns: [
            { data: 'matricule' },
            { data: 'nom_empl' },
            { data: 'prenom_empl' },
            { data: 'nom_formation' },
            { data: 'nom_service' },
            { data: 'nom_ville' },
            { data: 'date_debut', render: function(data) { return data ? new Date(data).toLocaleDateString() : ''; } },
            { data: 'date_deroulement', render: function(data) { return data ? new Date(data).toLocaleDateString() : ''; } },
            { data: 'lieu' },
            { 
                data: null,
                render: function(data, type, row) {
                    return `
                        <button class="btn btn-sm btn-info btn-action view-details" data-id="${row.id_empl}" data-formation="${row.id_formation}">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-primary btn-action send-notification" 
                            data-id="${row.id_empl}" 
                            data-formation="${row.id_formation}"
                            data-nom="${row.nom_empl} ${row.prenom_empl}" 
                            data-formation-nom="${row.nom_formation}">
                            <i class="fas fa-bell"></i>
                        </button>
                    `;
                }
            }
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        responsive: true,
        dom: 'Bfrtip',
        buttons: [
            'copy', 'excel', 'pdf', 'print'
        ]
    });
    
    let pendingTable = $('#pending-formations-table').DataTable({
        ajax: {
            url: 'get_maintenanciers_formations.php',
            type: 'POST',
            data: function(d) {
                d.statut = 'en attente';
                d.matricule = $('#matricule-filter-pending').val();
                d.ville = $('#ville-filter-pending').val();
                d.service = $('#service-filter-pending').val();
                d.formation = $('#formation-filter-pending').val();
            }
        },
        columns: [
            { data: 'matricule' },
            { data: 'nom_empl' },
            { data: 'prenom_empl' },
            { data: 'nom_formation' },
            { data: 'nom_service' },
            { data: 'nom_ville' },
            { data: 'date_debut', render: function(data) { return data ? new Date(data).toLocaleDateString() : ''; } },
            { data: 'date_deroulement', render: function(data) { return data ? new Date(data).toLocaleDateString() : ''; } },
            { data: 'lieu' },
            { 
                data: null,
                render: function(data, type, row) {
                    return `
                        <button class="btn btn-sm btn-success btn-action validate-formation" 
                            data-id="${row.id_empl}" 
                            data-formation="${row.id_formation}"
                            data-grade="${row.grade}"
                            data-ville="${row.id_ville}"
                            data-ville-nom="${row.nom_ville}"
                            data-service="${row.id_service}"
                            data-service-nom="${row.nom_service}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="btn btn-sm btn-danger btn-action delete-formation" 
                            data-id="${row.id_empl}" 
                            data-formation="${row.id_formation}"
                            data-nom="${row.nom_empl} ${row.prenom_empl}">
                            <i class="fas fa-trash"></i>
                        </button>
                    `;
                }
            }
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        responsive: true,
        dom: 'Bfrtip',
        buttons: [
            'copy', 'excel', 'pdf', 'print'
        ]
    });
    
    let completedTable = $('#completed-formations-table').DataTable({
        ajax: {
            url: 'get_maintenanciers_formations.php',
            type: 'POST',
            data: function(d) {
                d.statut = 'termine';
                d.matricule = $('#matricule-filter-completed').val();
                d.ville = $('#ville-filter-completed').val();
                d.service = $('#service-filter-completed').val();
                d.formation = $('#formation-filter-completed').val();
            }
        },
        columns: [
            { data: 'matricule' },
            { data: 'nom_empl' },
            { data: 'prenom_empl' },
            { data: 'nom_formation' },
            { data: 'nom_service' },
            { data: 'nom_ville' },
            { data: 'date_debut', render: function(data) { return data ? new Date(data).toLocaleDateString() : ''; } },
            { data: 'date_deroulement', render: function(data) { return data ? new Date(data).toLocaleDateString() : ''; } },
            { data: 'lieu' },
            { data: 'numero_formation' }
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
        },
        responsive: true,
        dom: 'Bfrtip',
        buttons: [
            'copy', 'excel', 'pdf', 'print'
        ]
    });
    
    // Appliquer les filtres au changement
    $('#matricule-filter-current, #ville-filter-current, #service-filter-current, #formation-filter-current').on('change keyup', function() {
        currentTable.ajax.reload();
    });
    
    $('#matricule-filter-pending, #ville-filter-pending, #service-filter-pending, #formation-filter-pending').on('change keyup', function() {
        pendingTable.ajax.reload();
    });
    
    $('#matricule-filter-completed, #ville-filter-completed, #service-filter-completed, #formation-filter-completed').on('change keyup', function() {
        completedTable.ajax.reload();
    });
    
    // Rafraîchir les tableaux quand on change d'onglet
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        const target = $(e.target).data('bs-target');
        if (target === '#current') {
            currentTable.ajax.reload();
        } else if (target === '#pending') {
            pendingTable.ajax.reload();
        } else if (target === '#completed') {
            completedTable.ajax.reload();
        }
    });
    
    // Envoi d'une notification
    $(document).on('click', '.send-notification', function() {
        const employeeId = $(this).data('id');
        const formationId = $(this).data('formation');
        const employeeName = $(this).data('nom');
        const formationName = $(this).data('formation-nom');
        
        $('#notification-employee').val(employeeName);
        $('#notification-employee-id').val(employeeId);
        $('#notification-formation').val(formationName);
        $('#notification-formation-id').val(formationId);
        
        // Réinitialiser les champs de date et lieu
        const today = new Date().toISOString().split('T')[0];
        $('#date-debut').val(today);
        
        // Date par défaut pour la fin (aujourd'hui + 30 jours)
        const endDate = new Date();
        endDate.setDate(endDate.getDate() + 30);
        $('#date-deroulement').val(endDate.toISOString().split('T')[0]);
        
        $('#lieu-formation').val('');
        $('#message-notification').val('');
        
        // Afficher le modal
        new bootstrap.Modal(document.getElementById('notificationModal')).show();
    });
    
    // Insérer les dates dans le message
    $('#insert-dates-button').on('click', function() {
        const dateDebut = $('#date-debut').val();
        const dateDeroulement = $('#date-deroulement').val();
        const lieu = $('#lieu-formation').val();
        
        if (!dateDebut || !dateDeroulement) {
            alert('Veuillez sélectionner les dates de début et de fin.');
            return;
        }
        
        // Formater les dates pour l'affichage
        const formatDate = (dateStr) => {
            const date = new Date(dateStr);
            return date.toLocaleDateString('fr-FR');
        };
        
        const formattedDateDebut = formatDate(dateDebut);
        const formattedDateFin = formatDate(dateDeroulement);
        const formationName = $('#notification-formation').val();
        
        let messageTemplate = `Bonjour,\n\nVous êtes inscrit(e) à la formation "${formationName}" qui se déroulera du ${formattedDateDebut} au ${formattedDateFin}`;
        
        if (lieu) {
            messageTemplate += ` à ${lieu}`;
        }
        
        messageTemplate += '.\n\nMerci de vous préparer en conséquence.\n\nCordialement,\nLe service formation';
        
        $('#message-notification').val(messageTemplate);
    });
    
    // Envoyer la notification
    $('#send-notification').on('click', function() {
        const employeeId = $('#notification-employee-id').val();
        const formationId = $('#notification-formation-id').val();
        const dateDebut = $('#date-debut').val();
        const dateDeroulement = $('#date-deroulement').val();
        const lieu = $('#lieu-formation').val();
        const message = $('#message-notification').val();
        
        // Validation des champs obligatoires
        if (!dateDebut || !dateDeroulement || !lieu) {
            alert('Veuillez remplir tous les champs obligatoires (dates et lieu).');
            return;
        }
        
        // Vérifier que la date de fin est après la date de début
        if (new Date(dateDebut) >= new Date(dateDeroulement)) {
            alert('La date de fin doit être postérieure à la date de début.');
            return;
        }
        
        // Désactiver le bouton pendant l'envoi
        const button = $(this);
        const originalText = button.html();
        button.html('<i class="fas fa-spinner fa-spin me-1"></i> Envoi en cours...').prop('disabled', true);
        
        // Envoyer la requête AJAX
        $.ajax({
            url: 'send_notification_formation.php',
            type: 'POST',
            data: {
                employee_id: employeeId,
                formation_id: formationId,
                date_debut: dateDebut,
                date_deroulement: dateDeroulement,
                lieu: lieu,
                message: message
            },
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.success) {
                        alert('Notification envoyée avec succès!');
                        $('#notificationModal').modal('hide');
                        // Recharger le tableau des formations en cours
                        currentTable.ajax.reload();
                    } else {
                        alert('Erreur: ' + result.message);
                    }
                } catch (e) {
                    alert('Une erreur est survenue lors de l\'envoi de la notification.');
                    console.error(e);
                }
            },
            error: function() {
                alert('Erreur de communication avec le serveur.');
            },
            complete: function() {
                // Réactiver le bouton
                button.html(originalText).prop('disabled', false);
            }
        });
    });
    
    // Supprimer une formation
    $(document).on('click', '.delete-formation', function() {
        const employeeId = $(this).data('id');
        const formationId = $(this).data('formation');
        const employeeName = $(this).data('nom');
        
        $('#employee-name').text(employeeName);
        $('#delete-employee-id').val(employeeId);
        $('#delete-formation-id').val(formationId);
        
        // Afficher le modal de confirmation
        new bootstrap.Modal(document.getElementById('deleteModal')).show();
    });
    
    // Confirmer la suppression
    $('#confirm-delete').on('click', function() {
        const employeeId = $('#delete-employee-id').val();
        const formationId = $('#delete-formation-id').val();
        
        // Désactiver le bouton pendant la suppression
        const button = $(this);
        const originalText = button.html();
        button.html('<i class="fas fa-spinner fa-spin me-1"></i> Suppression...').prop('disabled', true);
        
        // Envoyer la requête AJAX
        $.ajax({
            url: 'delete_formation.php',
            type: 'POST',
            data: {
                employee_id: employeeId,
                formation_id: formationId
            },
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.success) {
                        alert('Formation supprimée avec succès!');
                        $('#deleteModal').modal('hide');
                        // Recharger le tableau des formations en attente
                        pendingTable.ajax.reload();
                    } else {
                        alert('Erreur: ' + result.message);
                    }
                } catch (e) {
                    alert('Une erreur est survenue lors de la suppression de la formation.');
                    console.error(e);
                }
            },
            error: function() {
                alert('Erreur de communication avec le serveur.');
            },
            complete: function() {
                // Réactiver le bouton
                button.html(originalText).prop('disabled', false);
            }
        });
    });
    
    // Rediriger vers la page de validation de formation
    $(document).on('click', '.validate-formation', function() {
        const employeeId = $(this).data('id');
        const formationId = $(this).data('formation');
        const grade = $(this).data('grade');
        const villeId = $(this).data('ville');
        const villeName = $(this).data('ville-nom');
        const serviceId = $(this).data('service');
        const serviceName = $(this).data('service-nom');
        
        // Rediriger vers la page de validation avec les paramètres
        window.location.href = `validate_formation.php?id_empl=${employeeId}&id_formation=${formationId}&grade=${encodeURIComponent(grade)}&id_ville=${villeId}&nom_ville=${encodeURIComponent(villeName)}&id_service=${serviceId}&nom_service=${encodeURIComponent(serviceName)}`;
    });
    
    // Afficher les détails d'une formation
    $(document).on('click', '.view-details', function() {
        const employeeId = $(this).data('id');
        const formationId = $(this).data('formation');
        
        // Rediriger vers une page de détails ou ouvrir un modal avec les détails
        window.open(`formation_details.php?id_empl=${employeeId}&id_formation=${formationId}`, '_blank');
    });
    
    // Recherche globale
    $('#searchInput').on('keyup', function() {
        const value = $(this).val().toLowerCase();
        
        // Appliquer la recherche au tableau actif
        const activeTab = $('.nav-link.active').attr('id');
        
        if (activeTab === 'current-tab') {
            $('#matricule-filter-current').val(value);
            currentTable.ajax.reload();
        } else if (activeTab === 'pending-tab') {
            $('#matricule-filter-pending').val(value);
            pendingTable.ajax.reload();
        } else if (activeTab === 'completed-tab') {
            $('#matricule-filter-completed').val(value);
            completedTable.ajax.reload();
        }
    });
    
    // Vérification automatique des formations terminées
    checkCompletedFormations();
    
    // Fonction pour vérifier les formations qui sont terminées mais pas encore en statut "en attente"
    function checkCompletedFormations() {
        $.ajax({
            url: 'check_completed_formations.php',
            type: 'GET',
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.success && result.updated > 0) {
                        console.log(`${result.updated} formation(s) mise(s) à jour automatiquement.`);
                        // Recharger les tableaux si nécessaire
                        currentTable.ajax.reload();
                        pendingTable.ajax.reload();
                    }
                } catch (e) {
                    console.error('Erreur lors de la vérification des formations terminées:', e);
                }
            },
            error: function() {
                console.error('Erreur de communication avec le serveur.');
            }
        });
    }
    
    // Vérifier périodiquement (toutes les 5 minutes)
    setInterval(checkCompletedFormations, 300000);
});
</script>

</body>
</html>