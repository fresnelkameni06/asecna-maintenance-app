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
                  ? $_SESSION['nom_empl'] 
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




// Récupérer les employés pour le sélecteur de message
$query = "SELECT id_empl, matricule, nom_empl, prenom_empl FROM EMPLOYE ORDER BY nom_empl, prenom_empl";
$stmt = $conn->prepare($query);
$stmt->execute();
$employes = $stmt->fetchAll();



?>


<!DOCTYPE html>
<html lang="fr" dir="ltr">
  <head>
    <meta charset="UTF-8" />
    <title>titre</title>
    <link rel="stylesheet" href="style.css" />
    <!-- Boxicons CDN Link -->
    <link
      href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css"
      rel="stylesheet"
    />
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
          <a href="villeETservice1.php" class="active">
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
          <span class="dashboard">Villes et Unités</span>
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
          <!-- Image de profil circulaire -->
          <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil">
          <span class="admin_name"><?php echo htmlspecialchars($nomUtilisateur); ?></span>
          
        </div>

      </nav>

<?php
// Correct include path for the database connection
include 'config/db_connect.php';

// Fonction pour vérifier si une ville existe déjà
function villeExiste($nom_ville) {
    global $conn;
    $sql = "SELECT COUNT(*) as count FROM VILLE WHERE nom_ville = :nom_ville";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nom_ville', $nom_ville, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] > 0;
}

// Fonction pour ville (using PDO instead of MySQLi)
function ajouterVille($nom_ville) {
    global $conn;
    
    // Vérifier si la ville existe déjà
    if (villeExiste($nom_ville)) {
        return "duplicate";
    }
    
    $sql = "INSERT INTO VILLE (nom_ville) VALUES (:nom_ville)";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nom_ville', $nom_ville, PDO::PARAM_STR);
    return $stmt->execute();
}

// Fonction pour modifier une ville
function modifierVille($id_ville, $nom_ville) {
    global $conn;
    
    // Vérifier si le nouveau nom existe déjà pour une autre ville
    $checkSql = "SELECT COUNT(*) as count FROM VILLE WHERE nom_ville = :nom_ville AND id_ville != :id_ville";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bindParam(':nom_ville', $nom_ville, PDO::PARAM_STR);
    $checkStmt->bindParam(':id_ville', $id_ville, PDO::PARAM_INT);
    $checkStmt->execute();
    $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        return "duplicate";
    }
    
    $sql = "UPDATE VILLE SET nom_ville = :nom_ville WHERE id_ville = :id_ville";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nom_ville', $nom_ville, PDO::PARAM_STR);
    $stmt->bindParam(':id_ville', $id_ville, PDO::PARAM_INT);
    return $stmt->execute();
}

// Fonction pour supprimer une ville - MODIFIÉE pour utiliser CASCADE
function supprimerVille($id_ville) {
    global $conn;
    
    // Suppression directe sans vérification préalable
    // Les contraintes CASCADE de la base de données s'occuperont des références
    $sql = "DELETE FROM VILLE WHERE id_ville = :id_ville";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id_ville', $id_ville, PDO::PARAM_INT);
    return $stmt->execute();
}

// Fonction pour vérifier si un service existe déjà
function serviceExiste($nom_service) {
    global $conn;
    $sql = "SELECT COUNT(*) as count FROM SERVICE WHERE nom_service = :nom_service";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nom_service', $nom_service, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] > 0;
}

// Fonction pour service 
function ajouterService($nom_service) {
    global $conn;
    
    // Vérifier si le service existe déjà
    if (serviceExiste($nom_service)) {
        return "duplicate";
    }
    
    $sql = "INSERT INTO SERVICE (nom_service) VALUES (:nom_service)";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nom_service', $nom_service, PDO::PARAM_STR);
    return $stmt->execute();
}

function modifierService($id_service, $nom_service) {
    global $conn;
    
    // Vérifier si le nouveau nom existe déjà pour un autre service
    $checkSql = "SELECT COUNT(*) as count FROM SERVICE WHERE nom_service = :nom_service AND id_service != :id_service";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bindParam(':nom_service', $nom_service, PDO::PARAM_STR);
    $checkStmt->bindParam(':id_service', $id_service, PDO::PARAM_INT);
    $checkStmt->execute();
    $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        return "duplicate";
    }
    
    $sql = "UPDATE SERVICE SET nom_service = :nom_service WHERE id_service = :id_service";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nom_service', $nom_service, PDO::PARAM_STR);
    $stmt->bindParam(':id_service', $id_service, PDO::PARAM_INT);
    return $stmt->execute();
}

// Fonction pour supprimer un service - MODIFIÉE pour utiliser CASCADE
function supprimerService($id_service) {
    global $conn;
    
    // Suppression directe sans vérification préalable
    // Les contraintes CASCADE de la base de données s'occuperont des références
    $sql = "DELETE FROM SERVICE WHERE id_service = :id_service";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id_service', $id_service, PDO::PARAM_INT);
    return $stmt->execute();
}

// Traitement des formulaires
$message = '';
$message_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ajout d'une ville
    if (isset($_POST['add_ville'])) {
        $result = ajouterVille($_POST['nom_ville']);
        if ($result === "duplicate") {
            $message = "Erreur: Une ville avec ce nom existe déjà.";
            $message_type = "danger";
        } elseif ($result) {
            $message = "Ville ajoutée avec succès!";
            $message_type = "success";
        } else {
            $message = "Erreur lors de l'ajout de la ville.";
            $message_type = "danger";
        }
    } 
    // Modification d'une ville
    elseif (isset($_POST['edit_ville'])) {
        $result = modifierVille($_POST['id_ville'], $_POST['edit_nom_ville']);
        if ($result === "duplicate") {
            $message = "Erreur: Une ville avec ce nom existe déjà.";
            $message_type = "danger";
        } elseif ($result) {
            $message = "Ville modifiée avec succès!";
            $message_type = "success";
        } else {
            $message = "Erreur lors de la modification de la ville.";
            $message_type = "danger";
        }
    } 
    // Suppression d'une ville - MODIFIÉ pour ignorer le cas "in_use"
    elseif (isset($_POST['delete_ville'])) {
        $result = supprimerVille($_POST['id_ville']);
        if ($result) {
            $message = "Ville supprimée avec succès!";
            $message_type = "success";
        } else {
            $message = "Erreur lors de la suppression de la ville.";
            $message_type = "danger";
        }
    }
    // Ajout d'un service
    elseif (isset($_POST['add_service'])) {
        $result = ajouterService($_POST['nom_service']);
        if ($result === "duplicate") {
            $message = "Erreur: Un service avec ce nom existe déjà.";
            $message_type = "danger";
        } elseif ($result) {
            $message = "Service ajouté avec succès!";
            $message_type = "success";
        } else {
            $message = "Erreur lors de l'ajout du service.";
            $message_type = "danger";
        }
    } 
    // Modification d'un service
    elseif (isset($_POST['edit_service'])) {
        $result = modifierService($_POST['id_service'], $_POST['edit_nom_service']);
        if ($result === "duplicate") {
            $message = "Erreur: Un service avec ce nom existe déjà.";
            $message_type = "danger";
        } elseif ($result) {
            $message = "Service modifié avec succès!";
            $message_type = "success";
        } else {
            $message = "Erreur lors de la modification du service.";
            $message_type = "danger";
        }
    } 
    // Suppression d'un service - MODIFIÉ pour ignorer le cas "in_use"
    elseif (isset($_POST['delete_service'])) {
        $result = supprimerService($_POST['id_service']);
        if ($result) {
            $message = "Service supprimé avec succès!";
            $message_type = "success";
        } else {
            $message = "Erreur lors de la suppression du service.";
            $message_type = "danger";
        }
    }
}
?>

<style>
    
    :root {
        --primary-color: rgb(8, 100, 131);
        --primary-light: rgb(10, 130, 170);
        --primary-dark: rgb(5, 70, 95);
        --primary-very-light: rgb(230, 240, 245);
    }
    
    .btn-primary, .btn-primary:active, .btn-primary:focus {
        background-color: var(--primary-color) !important;
        border-color: var(--primary-color) !important;
    }
    
    .btn-primary:hover {
        background-color: var(--primary-dark) !important;
        border-color: var(--primary-dark) !important;
    }
    
    .btn-outline-primary {
        color: var(--primary-color) !important;
        border-color: var(--primary-color) !important;
    }
    
    .btn-outline-primary:hover {
        background-color: var(--primary-color) !important;
        color: white !important;
    }
    
    .card {
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 25px;
        border: none;
    }
    
    .card-header {
        background-color: var(--primary-color);
        color: white;
        border-radius: 10px 10px 0 0 !important;
        font-weight: bold;
    }
    
    .table th {
        background-color: var(--primary-very-light);
        color: var(--primary-dark);
    }
    
    .table-hover tbody tr:hover {
        background-color: var(--primary-very-light);
    }
    
    .btn-edit {
        background-color: var(--primary-light);
        border-color: var(--primary-light);
        color: white;
    }
    
    .btn-edit:hover {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        color: white;
    }
    
    .modal-header {
        background-color: var(--primary-color);
        color: white;
    }
    
    .modal-header .close {
        color: white;
    }
    
    .alert-success {
        background-color: #d1e7dd;
        border-color: #badbcc;
        color: #0f5132;
    }
    
    .alert-danger {
        background-color: #f8d7da;
        border-color: #f5c2c7;
        color: #842029;
    }
</style>

<div class="home-content">
    <div class="container mt-4">
        <h2 class="text-center mb-4" style="color: var(--primary-color);">Gestion des Villes et Services</h2>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Formulaire d'ajout de Ville -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">Ajouter une Ville</div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                            <div class="mb-3">
                                <label for="nom_ville" class="form-label">Nom de la Ville</label>
                                <input type="text" class="form-control" id="nom_ville" name="nom_ville" placeholder="Entrez le nom de la ville" required>
                            </div>
                            <button type="submit" class="btn btn-primary" name="add_ville">Ajouter Ville</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Formulaire d'ajout de Service -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">Ajouter un Service</div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                            <div class="mb-3">
                                <label for="nom_service" class="form-label">Nom du Service</label>
                                <input type="text" class="form-control" id="nom_service" name="nom_service" placeholder="Entrez le nom du service" required>
                            </div>
                            <button type="submit" class="btn btn-primary" name="add_service">Ajouter Service</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Liste des Villes -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">Liste des Villes</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead>
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">Nom de la Ville</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Récupérer les villes depuis la base de données
                                    $sql = "SELECT * FROM VILLE ORDER BY nom_ville";
                                    $result = $conn->query($sql);

                                    if ($result && $result->rowCount() > 0) {
                                        while ($row = $result->fetch()) {
                                            echo "<tr>
                                                <td>{$row['id_ville']}</td>
                                                <td>{$row['nom_ville']}</td>
                                                <td>
                                                    <button type='button' class='btn btn-edit btn-sm me-1' data-bs-toggle='modal' data-bs-target='#editVilleModal{$row['id_ville']}'>
                                                        <i class='fas fa-edit'></i> Modifier
                                                    </button>
                                                    <button type='button' class='btn btn-danger btn-sm' data-bs-toggle='modal' data-bs-target='#deleteVilleModal{$row['id_ville']}'>
                                                        <i class='fas fa-trash'></i> Supprimer
                                                    </button>
                                                </td>
                                            </tr>";
                                            
                                            // Modal pour modifier la ville
                                            echo "<div class='modal fade' id='editVilleModal{$row['id_ville']}' tabindex='-1' aria-labelledby='editVilleModalLabel{$row['id_ville']}' aria-hidden='true'>
                                                <div class='modal-dialog'>
                                                    <div class='modal-content'>
                                                        <div class='modal-header'>
                                                            <h5 class='modal-title' id='editVilleModalLabel{$row['id_ville']}'>Modifier Ville</h5>
                                                            <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
                                                        </div>
                                                        <form action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' method='POST'>
                                                            <div class='modal-body'>
                                                                <div class='mb-3'>
                                                                    <label for='edit_nom_ville{$row['id_ville']}' class='form-label'>Nom de la Ville</label>
                                                                    <input type='text' class='form-control' id='edit_nom_ville{$row['id_ville']}' name='edit_nom_ville' value='{$row['nom_ville']}' required>
                                                                    <input type='hidden' name='id_ville' value='{$row['id_ville']}'>
                                                                </div>
                                                            </div>
                                                            <div class='modal-footer'>
                                                                <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Annuler</button>
                                                                <button type='submit' class='btn btn-primary' name='edit_ville'>Sauvegarder</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>";
                                            
                                            // Modal pour supprimer la ville
                                            echo "<div class='modal fade' id='deleteVilleModal{$row['id_ville']}' tabindex='-1' aria-labelledby='deleteVilleModalLabel{$row['id_ville']}' aria-hidden='true'>
                                                <div class='modal-dialog'>
                                                    <div class='modal-content'>
                                                        <div class='modal-header'>
                                                            <h5 class='modal-title' id='deleteVilleModalLabel{$row['id_ville']}'>Confirmer la suppression</h5>
                                                            <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
                                                        </div>
                                                        <form action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' method='POST'>
                                                            <div class='modal-body'>
                                                                <p>Êtes-vous sûr de vouloir supprimer la ville <strong>{$row['nom_ville']}</strong> ?</p>
                                                                <p class='text-danger'><i class='fas fa-exclamation-triangle'></i> Cette action est irréversible!</p>
                                                                <input type='hidden' name='id_ville' value='{$row['id_ville']}'>
                                                            </div>
                                                            <div class='modal-footer'>
                                                                <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Annuler</button>
                                                                <button type='submit' class='btn btn-danger' name='delete_ville'>Supprimer</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='3' class='text-center'>Aucune ville trouvée</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Liste des Services -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">Liste des Services</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead>
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">Nom du Service</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Récupérer les services depuis la base de données
                                    $sql = "SELECT * FROM SERVICE ORDER BY nom_service";
                                    $result = $conn->query($sql);

                                    if ($result && $result->rowCount() > 0) {
                                        while ($row = $result->fetch()) {
                                            echo "<tr>
                                                <td>{$row['id_service']}</td>
                                                <td>{$row['nom_service']}</td>
                                                <td>
                                                    <button type='button' class='btn btn-edit btn-sm me-1' data-bs-toggle='modal' data-bs-target='#editServiceModal{$row['id_service']}'>
                                                        <i class='fas fa-edit'></i> Modifier
                                                    </button>
                                                    <button type='button' class='btn btn-danger btn-sm' data-bs-toggle='modal' data-bs-target='#deleteServiceModal{$row['id_service']}'>
                                                        <i class='fas fa-trash'></i> Supprimer
                                                    </button>
                                                </td>
                                            </tr>";
                                            
                                            // Modal pour modifier le service
                                            echo "<div class='modal fade' id='editServiceModal{$row['id_service']}' tabindex='-1' aria-labelledby='editServiceModalLabel{$row['id_service']}' aria-hidden='true'>
                                                <div class='modal-dialog'>
                                                    <div class='modal-content'>
                                                        <div class='modal-header'>
                                                            <h5 class='modal-title' id='editServiceModalLabel{$row['id_service']}'>Modifier Service</h5>
                                                            <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
                                                        </div>
                                                        <form action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' method='POST'>
                                                            <div class='modal-body'>
                                                                <div class='mb-3'>
                                                                    <label for='edit_nom_service{$row['id_service']}' class='form-label'>Nom du Service</label>
                                                                    <input type='text' class='form-control' id='edit_nom_service{$row['id_service']}' name='edit_nom_service' value='{$row['nom_service']}' required>
                                                                    <input type='hidden' name='id_service' value='{$row['id_service']}'>
                                                                </div>
                                                            </div>
                                                            <div class='modal-footer'>
                                                                <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Annuler</button>
                                                                <button type='submit' class='btn btn-primary' name='edit_service'>Sauvegarder</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>";
                                            
                                            // Modal pour supprimer le service
                                            echo "<div class='modal fade' id='deleteServiceModal{$row['id_service']}' tabindex='-1' aria-labelledby='deleteServiceModalLabel{$row['id_service']}' aria-hidden='true'>
                                                <div class='modal-dialog'>
                                                    <div class='modal-content'>
                                                        <div class='modal-header'>
                                                            <h5 class='modal-title' id='deleteServiceModalLabel{$row['id_service']}'>Confirmer la suppression</h5>
                                                            <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
                                                        </div>
                                                        <form action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' method='POST'>
                                                            <div class='modal-body'>
                                                                <p>Êtes-vous sûr de vouloir supprimer le service <strong>{$row['nom_service']}</strong> ?</p>
                                                                <p class='text-danger'><i class='fas fa-exclamation-triangle'></i> Cette action est irréversible!</p>
                                                                <input type='hidden' name='id_service' value='{$row['id_service']}'>
                                                            </div>
                                                            <div class='modal-footer'>
                                                                <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Annuler</button>
                                                                <button type='submit' class='btn btn-danger' name='delete_service'>Supprimer</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='3' class='text-center'>Aucun service trouvé</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
include('foot.php');
?>