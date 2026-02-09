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

$query = "SELECT COUNT(*) AS nb_employes FROM EMPLOYE";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbEmployes = $stmt->fetch()['nb_employes'];

// Récupération des données pour les filtres
$sql_villes = "SELECT DISTINCT id_ville, nom_ville FROM ville ORDER BY nom_ville";
$stmt_villes = $conn->prepare($sql_villes);
$stmt_villes->execute();
$result_villes = $stmt_villes->fetchAll();

$sql_services = "SELECT DISTINCT id_service, nom_service FROM service ORDER BY nom_service";
$stmt_services = $conn->prepare($sql_services);
$stmt_services->execute();
$result_services = $stmt_services->fetchAll();

$sql_grades = "SELECT DISTINCT grade FROM employe WHERE grade IS NOT NULL ORDER BY grade";
$stmt_grades = $conn->prepare($sql_grades);
$stmt_grades->execute();
$result_grades = $stmt_grades->fetchAll();

// Construction de la requête de base pour les employés qui:
// 1. Ont plus de 1 an d'ancienneté
// 2. N'ont aucune formation enregistrée
$baseQuery = "SELECT e.id_empl, e.nom_empl, e.prenom_empl, e.date_recrutement, e.grade, 
                     e.nationalité, e.genre_empl, e.date_naissance,
                     v.nom_ville, s.nom_service
              FROM employe e
              LEFT JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
              JOIN ville v ON e.id_ville = v.id_ville
              JOIN service s ON e.id_service = s.id_service
              WHERE DATEDIFF(CURRENT_DATE, e.date_recrutement) > 365  -- Plus de 1 an dans l'entreprise
              AND lf.id_empl IS NULL";  
// Appliquer les filtres si fournis
$whereConditions = [];
$params = [];

if (isset($_GET['ville']) && !empty($_GET['ville'])) {
    $whereConditions[] = "v.id_ville = :ville";
    $params[':ville'] = $_GET['ville'];
}

if (isset($_GET['service']) && !empty($_GET['service'])) {
    $whereConditions[] = "s.id_service = :service";
    $params[':service'] = $_GET['service'];
}

if (isset($_GET['grade']) && !empty($_GET['grade'])) {
    $whereConditions[] = "e.grade = :grade";
    $params[':grade'] = $_GET['grade'];
}

if (isset($_GET['sexe']) && !empty($_GET['sexe'])) {
    $whereConditions[] = "e.genre_empl = :sexe";
    $params[':sexe'] = $_GET['sexe'];
}

// Ajouter les conditions WHERE si nécessaire
if (!empty($whereConditions)) {
    $baseQuery .= " AND " . implode(" AND ", $whereConditions);
}

$baseQuery .= " ORDER BY e.nom_empl, e.prenom_empl";

// Préparer et exécuter la requête
$stmt = $conn->prepare($baseQuery);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$result = $stmt->fetchAll();

// Compter le nombre total d'employés soumis à un stage de qualification (sans filtres)
$count_query = "SELECT COUNT(*) as total FROM employe e
                LEFT JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
                WHERE DATEDIFF(CURRENT_DATE, e.date_recrutement) > 365
                AND lf.id_empl IS NULL";
                                           
$stmt_count = $conn->prepare($count_query);
$stmt_count->execute();
$total_employees = $stmt_count->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Stage de Qualification - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="perfectionnement.css" />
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
                <span class="dashboard">Stage qualification</span>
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
            <div class="page-title">
                <div class="title">
                    <h1>Employés soumis à un stage de qualification</h1>
                    <p class="text-muted">Employés ayant 1 an d'ancienneté sans aucune formation enregistrée</p>
                </div>
            </div>
            
            <!-- Formulaire de filtre -->
            <div class="filter-form">
                <div class="filter-header">
                    <h3><i class="fas fa-filter"></i> Filtres</h3>
                </div>
                <form method="get" action="qualification.php">
                    <div class="filter-container">
                        <div class="filter-item">
                            <label for="ville" class="form-label">Ville</label>
                            <select name="ville" id="ville" class="form-select">
                                <option value="">Toutes les villes</option>
                                <?php foreach ($result_villes as $ville): ?>
                                    <option value="<?= $ville['id_ville'] ?>" <?= (isset($_GET['ville']) && $_GET['ville'] == $ville['id_ville']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ville['nom_ville']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="service" class="form-label">Service</label>
                            <select name="service" id="service" class="form-select">
                                <option value="">Tous les services</option>
                                <?php foreach ($result_services as $service): ?>
                                    <option value="<?= $service['id_service'] ?>" <?= (isset($_GET['service']) && $_GET['service'] == $service['id_service']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($service['nom_service']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="grade" class="form-label">Grade</label>
                            <select name="grade" id="grade" class="form-select">
                                <option value="">Tous les grades</option>
                                <?php foreach ($result_grades as $grade): ?>
                                    <option value="<?= $grade['grade'] ?>" <?= (isset($_GET['grade']) && $_GET['grade'] == $grade['grade']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($grade['grade']) ?>
                                    </option>
                                <?php endforeach; ?>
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
                        <a href="qualification.php" class="btn btn-outline-secondary">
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
                    <table class="table table-hover" id="qualificationTable">
                        <thead>
                            <tr>
                                <th>Nom et Prénom</th>
                                <th>Date de recrutement</th>
                                <th>Ancienneté</th>
                                <th>Ville</th>
                                <th>Service</th>
                                <th>Grade</th>
                                <th>Sexe</th>
                                <th>Nationalité</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if ($result && count($result) > 0) {
                                foreach ($result as $row) { 
                                    $dateRecrutement = new DateTime($row['date_recrutement']);
                                    $formattedDateRecrutement = $dateRecrutement->format('d/m/Y');
                                    
                                    // Calculer l'ancienneté
                                    $today = new DateTime();
                                    $diff = $dateRecrutement->diff($today);
                                    $anciennete = "";
                                    if ($diff->y > 0) {
                                        $anciennete .= $diff->y . " an" . ($diff->y > 1 ? "s" : "");
                                    }
                                    if ($diff->m > 0) {
                                        $anciennete .= ($anciennete ? ", " : "") . $diff->m . " mois";
                                    }
                                    
                                    $sexe = ($row['genre_empl'] == 'M') ? 'Masculin' : 'Féminin';
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['nom_empl'] . ' ' . $row['prenom_empl']) ?></td>
                                    <td><?= $formattedDateRecrutement ?></td>
                                    <td><?= $anciennete ?></td>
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
                        <?= ($result) ? count($result) : 0 ?> employé(s) sur <?= $total_employees ?> total
                    </div>
                    <div class="action-buttons">
                        <a href="export_qualification.php<?= isset($_SERVER['QUERY_STRING']) && !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '' ?>" class="btn btn-danger" target="_blank">
                            <i class="fas fa-file-pdf"></i> Exporter en PDF
                        </a>
                        <a href="download_qualification.php<?= isset($_SERVER['QUERY_STRING']) && !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '' ?>" class="btn btn-primary" target="_blank">
                            <i class="fas fa-download"></i> Télécharger en PDF
                        </a>
                        <button onclick="printTable()" class="btn btn-secondary">
                            <i class="fas fa-print"></i> Imprimer
                        </button>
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
        
        // Afficher/masquer le menu des notifications
        document.querySelector('.notification-icon').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('notification-dropdown').classList.toggle('show');
        });
        
        // Fermer le menu des notifications en cliquant ailleurs
        document.addEventListener('click', function() {
            document.getElementById('notification-dropdown').classList.remove('show');
        });
        
        // Recherche globale
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const table = document.getElementById('qualificationTable');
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
            const ville = document.getElementById('ville');
            const service = document.getElementById('service');
            const grade = document.getElementById('grade');
            const sexe = document.getElementById('sexe');
            
            let villeText = ville.options[ville.selectedIndex].text;
            let serviceText = service.options[service.selectedIndex].text;
            let gradeText = grade.options[grade.selectedIndex].text;
            let sexeText = sexe.options[sexe.selectedIndex].text;
            
            let filterText = 'Filtres : ';
            let filterApplied = false;
            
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
                    <title>Employés soumis à un stage de qualification</title>
                    <meta charset="UTF-8">
                    ${printStyle}
                </head>
                <body>
                    <h1>Employés soumis à un stage de qualification</h1>
                    <div class="date">Date d'impression: ${formattedDate}</div>
                    <div class="filters">${filterText}</div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Nom et Prénom</th>
                                <th>Date de recrutement</th>
                                <th>Ancienneté</th>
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
            const table = document.getElementById('qualificationTable');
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
                        ${visibleCount} employé(s) affiché(s) - Employés avec 1 an d'ancienneté sans formation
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
<?php 
   include('foot.php');
?>