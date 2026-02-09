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

// Récupérer les employés pour le sélecteur de message
$query = "SELECT id_empl, matricule, nom_empl, prenom_empl FROM EMPLOYE ORDER BY nom_empl, prenom_empl";
$stmt = $conn->prepare($query);
$stmt->execute();
$employes = $stmt->fetchAll();

// Récupérer les messages envoyés par les utilisateurs à l'administrateur
$query = "SELECT m.*, 
          e_exp.prenom_empl as expediteur_prenom, e_exp.nom_empl as expediteur_nom,
          e_exp.type_compte as expediteur_type
          FROM MESSAGE m
          JOIN EMPLOYE e_exp ON m.id_empl_expediteur = e_exp.id_empl
          WHERE m.id_empl_destinataire = :admin_id 
          AND e_exp.type_compte <> 'Admin'
          ORDER BY m.est_lu ASC, m.date_envoi DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':admin_id', $_SESSION['id_empl']); // ID de l'administrateur connecté
$stmt->execute();
$messagesFromUsers = $stmt->fetchAll();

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

// Si une notification spécifique est demandée
$specificNotif = null;
$specificEmployee = null;
if (isset($_GET['notif']) && !empty($_GET['notif'])) {
    $notifId = $_GET['notif'];
    
    // Récupérer la notification spécifique
    $query = "SELECT n.*, e.id_empl, e.nom_empl, e.prenom_empl 
              FROM NOTIFICATION n
              LEFT JOIN EMPLOYE e ON n.id_empl = e.id_empl
              WHERE n.id_notif = :id_notif";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_notif', $notifId);
    $stmt->execute();
    $specificNotif = $stmt->fetch();
    
    if ($specificNotif) {
        $specificEmployee = [
            'id_empl' => $specificNotif['id_empl'],
            'nom_empl' => $specificNotif['nom_empl'],
            'prenom_empl' => $specificNotif['prenom_empl']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Stock de Notifications - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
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
          <a href="gestion_notifications.php" class="active">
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
                <span class="dashboard">Notifications</span>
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
            <div class="row mb-4">
                <div class="col-md-12">
                    <h2>Notifications</h2>
                </div>
            </div>
            
            <!-- Liste des notifications -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>Notifications</span>
                            <a href="marquer_notifications_lues.php" class="btn btn-outline-primary btn-sm">
                                Tout marquer comme lu
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (count($notifications) > 0): ?>
                                <?php foreach ($notifications as $notif): ?>
                                    <div class="card mb-3 <?php echo $notif['est_lu'] ? '' : 'border-primary'; ?>" data-id="<?php echo $notif['id_notif']; ?>">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h5 class="card-title mb-0 <?php echo $notif['est_lu'] ? '' : 'fw-bold'; ?>">
                                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                                    <?php echo $notif['type_notif'] === 'expiration' ? 'Expiration de document' : 'Notification'; ?>
                                                </h5>
                                                <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($notif['date_creation'])); ?></small>
                                            </div>
                                            <p class="card-text"><?php echo $notif['message']; ?></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <?php if ($notif['prenom_empl'] && $notif['nom_empl']): ?>
                                                        <span class="badge bg-info me-2"><?php echo $notif['prenom_empl'] . ' ' . $notif['nom_empl']; ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($notif['nom_doc']): ?>
                                                        <span class="badge bg-secondary"><?php echo $notif['nom_doc']; ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <?php if (!$notif['est_lu']): ?>
                                                        <button class="btn btn-sm btn-outline-primary mark-read-notif" data-id="<?php echo $notif['id_notif']; ?>">
                                                            Marquer comme lu
                                                        </button>
                                                    <?php endif; ?>
                                                    <a href="gestion_messages.php?contact=<?php echo $notif['id_empl']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-reply"></i> Répondre
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    Aucune notification disponible.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Liste des messages -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>Messages</span>
                            <a href="marquer_tous_messages_lus.php" id="mark-all-messages-read" class="btn btn-outline-primary btn-sm">
                                Tout marquer comme lu
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (count($messagesFromUsers) > 0): ?>
                                <?php foreach ($messagesFromUsers as $message): ?>
                                    <div class="card mb-3 <?php echo $message['est_lu'] ? '' : 'border-primary'; ?>" data-id="<?php echo $message['id_message']; ?>">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h5 class="card-title mb-0 <?php echo $message['est_lu'] ? '' : 'fw-bold'; ?>">
                                                    <i class="fas fa-envelope text-primary me-2"></i>
                                                    Message de <?php echo $message['expediteur_prenom'] . ' ' . $message['expediteur_nom']; ?>
                                                </h5>
                                                <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($message['date_envoi'])); ?></small>
                                            </div>
                                            <p class="card-text"><?php echo nl2br($message['contenu']); ?></p>
                                            <div class="d-flex justify-content-end align-items-center">
                                                <div>
                                                    <?php if (!$message['est_lu']): ?>
                                                        <button class="btn btn-sm btn-outline-primary mark-read-message me-2" data-id="<?php echo $message['id_message']; ?>">
                                                            Marquer comme lu
                                                        </button>
                                                    <?php endif; ?>
                                                    <a href="gestion_messages.php?contact=<?php echo $message['id_empl_expediteur']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-reply"></i> Répondre
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    Aucun message disponible.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
      
            <!-- Formulaire de message -->
            <div class="row mb-4" id="message-form-container" style="display: none;">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <span>Répondre au message</span>
                        </div>
                        <div class="card-body">
                            <form id="message-form" action="envoyer_message.php" method="POST">
                                <input type="hidden" id="notification-id" name="notification_id" value="">
                                
                                <div class="mb-3">
                                    <label for="message-employee" class="form-label">Destinataire</label>
                                    <select class="form-select" id="message-employee" name="employee_id" required>
                                        <option value="">Sélectionnez un destinataire</option>
                                        <?php foreach ($employes as $employe): ?>
                                            <option value="<?php echo $employe['id_empl']; ?>">
                                                <?php echo $employe['matricule'] . ' - ' . $employe['prenom_empl'] . ' ' . $employe['nom_empl']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="message-content" class="form-label">Message</label>
                                    <textarea class="form-control" id="message-content" name="message" rows="5" required></textarea>
                                </div>
                                
                                <div class="d-flex justify-content-between">
                                    <button type="button" class="btn btn-secondary" id="cancel-reply">Annuler</button>
                                    <button type="submit" class="btn btn-primary">Envoyer</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Container pour les toasts -->
    <div class="toast-container"></div>
    
    <!-- Scripts -->
    <script>
        $(document).ready(function() {
            // Basculer la sidebar
            $('.sidebarBtn').click(function() {
                $('.sidebar').toggleClass("active");
            });
            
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
            
            // Marquer une notification comme lue
            $('.mark-read-notif').click(function() {
                const notifId = $(this).data('id');
                $.ajax({
                    url: 'marquer_notification_lue.php',
                    type: 'POST',
                    data: { notification_id: notifId },
                    success: function(response) {
                        try {
                            const result = JSON.parse(response);
                            if (result.success) {
                                // Recharger la page
                                location.reload();
                            } else {
                                showToast(result.message || 'Erreur lors du marquage de la notification', 'error');
                            }
                        } catch (e) {
                            // Recharger la page de toute façon
                            location.reload();
                        }
                    },
                    error: function() {
                        showToast('Erreur lors de la communication avec le serveur', 'error');
                    }
                });
            });
            
            // Marquer un message comme lu
            $('.mark-read-message').click(function() {
                const messageId = $(this).data('id');
                $.ajax({
                    url: 'marquer_message_lu.php',
                    type: 'POST',
                    data: { message_id: messageId },
                    success: function(response) {
                        try {
                            const result = JSON.parse(response);
                            if (result.success) {
                                // Recharger la page
                                location.reload();
                            } else {
                                showToast(result.message || 'Erreur lors du marquage du message', 'error');
                            }
                        } catch (e) {
                            // Recharger la page de toute façon
                            location.reload();
                        }
                    },
                    error: function() {
                        showToast('Erreur lors de la communication avec le serveur', 'error');
                    }
                });
            });
            
            // Marquer tous les messages comme lus
            $('#mark-all-messages-read').click(function(e) {
                e.preventDefault();
                $.ajax({
                    url: 'marquer_tous_messages_lus.php',
                    type: 'POST',
                    success: function(response) {
                        try {
                            const result = JSON.parse(response);
                            if (result.success) {
                                // Recharger la page
                                location.reload();
                            } else {
                                showToast(result.message || 'Erreur lors du marquage des messages', 'error');
                            }
                        } catch (e) {
                            // Recharger la page de toute façon
                            location.reload();
                        }
                    },
                    error: function() {
                        showToast('Erreur lors de la communication avec le serveur', 'error');
                    }
                });
            });
            
            // Répondre à un utilisateur
            $('.reply-to-user').click(function() {
                const messageId = $(this).data('id');
                const emplId = $(this).data('empl');
                
                // Mettre à jour les valeurs du formulaire
                $('#notification-id').val(''); // Pas de notification associée
                $('#message-employee').val(emplId);
                
                // Afficher le formulaire
                $('#message-form-container').show();
                
                // Modifier le contenu par défaut du message
                $('#message-content').val("Bonjour,\n\nEn réponse à votre message.\n\nCordialement,\nL'équipe ASECNA");
                
                // Faire défiler jusqu'au formulaire
                $('html, body').animate({
                    scrollTop: $('#message-form-container').offset().top - 100
                }, 500);
            });
            
            // Annuler la réponse
            $('#cancel-reply').click(function() {
                $('#message-form')[0].reset();
                $('#message-form-container').hide();
            });
            
            // Soumission du formulaire de message
            $('#message-form').submit(function(e) {
                e.preventDefault();
                
                const form = $(this);
                const formData = form.serialize();
                const submitBtn = form.find('button[type="submit"]');
                const originalText = submitBtn.text();
                
                // Désactiver le bouton et afficher l'indicateur de chargement
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Envoi en cours...').prop('disabled', true);
                
                // Utilisez setTimeout pour garantir que le bouton est mis à jour visuellement
                setTimeout(function() {
                    $.ajax({
                        url: 'envoyer_message.php',
                        type: 'POST',
                        data: formData,
                        timeout: 10000, // Timeout après 10 secondes
                        complete: function() {
                            // Cette fonction s'exécute TOUJOURS, que la requête réussisse ou échoue
                            // Restaurer le bouton à son état d'origine
                            submitBtn.html(originalText).prop('disabled', false);
                        },
                        success: function(response) {
                            // Afficher un message de succès, réinitialiser et masquer le formulaire
                            showToast('Message envoyé avec succès', 'success');
                            form[0].reset();
                            $('#message-form-container').hide();
                        },
                        error: function(xhr, status, error) {
                            // Même en cas d'erreur, si le message est envoyé à la base de données
                            // mais que la réponse JSON n'est pas correcte, on considère que c'est un succès
                            if (status === 'parsererror') {
                                showToast('Message envoyé avec succès', 'success');
                                form[0].reset();
                                $('#message-form-container').hide();
                            } else {
                                showToast('Erreur lors de l\'envoi du message: ' + status, 'error');
                            }
                        }
                    });
                }, 100); // Un petit délai pour permettre à l'UI de se mettre à jour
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
            }
            
            // Filtre de recherche
            $('#searchInput').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                
                // Filtrer les notifications
                $('.card[data-id]').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(searchTerm) > -1);
                });
            });
        });
    </script>
    </section>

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
