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

// ID de l'utilisateur connecté
$id_utilisateur = $_SESSION['id_empl'];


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


// Récupérer tous les employés pour la recherche par matricule
$query = "SELECT id_empl, matricule, nom_empl, prenom_empl 
          FROM EMPLOYE 
          WHERE id_empl != :id_util
          ORDER BY nom_empl, prenom_empl";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_util', $id_utilisateur);
$stmt->execute();
$employes = $stmt->fetchAll();

// Récupérer les conversations récentes
// Une conversation = le message le plus récent avec chaque personne
$query = "SELECT 
            e.id_empl, 
            e.matricule, 
            e.nom_empl, 
            e.prenom_empl,
            m.id_message,
            m.contenu,
            m.date_envoi,
            m.est_lu,
            (m.id_empl_expediteur = :id_util) as is_sent_by_me,
            (SELECT COUNT(*) FROM MESSAGE 
             WHERE id_empl_destinataire = :id_util 
             AND id_empl_expediteur = e.id_empl 
             AND est_lu = 0) as unread_count
          FROM 
            EMPLOYE e
          JOIN 
            (SELECT 
               CASE 
                  WHEN id_empl_expediteur = :id_util THEN id_empl_destinataire
                  ELSE id_empl_expediteur
               END as other_user_id,
               MAX(id_message) as last_message_id
             FROM 
               MESSAGE 
             WHERE 
               id_empl_expediteur = :id_util OR id_empl_destinataire = :id_util
             GROUP BY 
               other_user_id) as last_msgs
          ON 
            e.id_empl = last_msgs.other_user_id
          JOIN 
            MESSAGE m ON m.id_message = last_msgs.last_message_id
          ORDER BY 
            m.date_envoi DESC";
            
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_util', $id_utilisateur);
$stmt->execute();
$conversations = $stmt->fetchAll();

// Récupérer la conversation avec un utilisateur spécifique si demandé
$selectedContact = null;
$conversationMessages = [];

if (isset($_GET['contact']) && !empty($_GET['contact'])) {
    $contactId = $_GET['contact'];
    
    // Récupérer les informations sur le contact
    $query = "SELECT id_empl, matricule, nom_empl, prenom_empl 
              FROM EMPLOYE 
              WHERE id_empl = :id_contact";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_contact', $contactId);
    $stmt->execute();
    $selectedContact = $stmt->fetch();
    
    if ($selectedContact) {
        // Récupérer tous les messages de la conversation
        $query = "SELECT 
                    m.*,
                    (m.id_empl_expediteur = :id_util) as is_sent_by_me
                  FROM 
                    MESSAGE m
                  WHERE 
                    (m.id_empl_expediteur = :id_util AND m.id_empl_destinataire = :id_contact)
                    OR
                    (m.id_empl_expediteur = :id_contact AND m.id_empl_destinataire = :id_util)
                  ORDER BY 
                    m.date_envoi ASC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_util', $id_utilisateur);
        $stmt->bindParam(':id_contact', $contactId);
        $stmt->execute();
        $conversationMessages = $stmt->fetchAll();
        
 // Marquer les messages non lus comme lus
$query = "UPDATE MESSAGE 
SET est_lu = 1 
WHERE id_empl_expediteur = :id_contact 
AND id_empl_destinataire = :id_util 
AND est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_contact', $contactId);
$stmt->bindParam(':id_util', $id_utilisateur);  // CORRECTION ICI
$stmt->execute();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Messages - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
        /* Styles pour la messagerie */
        .conversations-container {
            max-height: calc(100vh - 200px);
            overflow-y: auto;
        }
        
        .conversation-item {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: background-color 0.2s;
            display: flex;
            align-items: center;
        }
        
        .conversation-item:hover {
            background-color: #f0f0f0;
        }
        
        .conversation-item.active {
            background-color: rgba(8, 100, 131, 0.1);
            border-left: 4px solid var(--primary-color);
        }
        
        .conversation-item .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 12px;
            flex-shrink: 0;
        }
        
        .conversation-item .details {
            flex-grow: 1;
            min-width: 0;
        }
        
        .conversation-item .name {
            font-weight: bold;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .conversation-item .preview {
            font-size: 0.9rem;
            color: #666;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .conversation-item .time {
            font-size: 0.8rem;
            color: #888;
            white-space: nowrap;
            margin-left: 12px;
        }
        
        .conversation-item .unread-badge {
            background-color: #f44336;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 8px;
        }
        
        /* Styles pour le contenu des messages */
        .message-content {
            max-height: calc(100vh - 260px);
            overflow-y: auto;
            padding: 16px;
        }
        
        .message-bubble {
            padding: 10px 16px;
            border-radius: 18px;
            margin-bottom: 8px;
            max-width: 75%;
            position: relative;
            white-space: pre-wrap;
        }
        
        .message-sent {
            background-color: #dcf8c6;
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }
        
        .message-received {
            background-color: #f1f0f0;
            margin-right: auto;
            border-bottom-left-radius: 4px;
        }
        
        .message-time {
            font-size: 0.7rem;
            color: #888;
            text-align: right;
            margin-top: 4px;
        }
        
        .date-divider {
            text-align: center;
            margin: 16px 0;
            position: relative;
        }
        
        .date-divider::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background-color: #ddd;
            z-index: -1;
        }
        
        .date-divider span {
            background-color: white;
            padding: 0 12px;
            font-size: 0.8rem;
            color: #888;
        }
        
        .message-input-container {
            border-top: 1px solid #ddd;
            padding: 12px;
            background-color: white;
        }
        
        .search-container {
            position: relative;
            margin-bottom: 16px;
        }
        
        .search-container input {
            width: 100%;
            padding: 10px 16px;
            padding-left: 40px;
            border: 1px solid #ddd;
            border-radius: 24px;
            outline: none;
            transition: border-color 0.2s;
        }
        
        .search-container input:focus {
            border-color: var(--primary-color);
        }
        
        .search-container i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
        }
        
        .no-messages {
            text-align: center;
            padding: 40px 0;
            color: #888;
        }
        
        .no-messages i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 16px;
        }
        
        .message-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .contact-header {
            padding: 12px 16px;
            border-bottom: 1px solid #ddd;
            background-color: #f9f9f9;
        }
        
        .contact-info {
            display: flex;
            align-items: center;
        }
        
        .contact-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 12px;
        }
        
        .contact-name {
            font-weight: bold;
        }
        
        .contact-matricule {
            font-size: 0.8rem;
            color: #666;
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
            <span class="dashboard">Messagerie</span>
        </div>
        <div class="search-box">
            <input type="text" id="globalSearch" placeholder="Recherche globale..." />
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
        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header primary-bg text-white">
                            <h5 class="mb-0">Conversations</h5>
                        </div>
                        <div class="card-body p-0">
                            <!-- Recherche par matricule -->
                            <div class="p-3">
                                <div class="search-container">
                                    <input type="text" id="matricule-search" placeholder="Rechercher par matricule">
                                    <i class="fas fa-search"></i>
                                </div>
                                <div id="search-results" class="mb-3" style="display: none;"></div>
                            </div>
                            
                            <!-- Liste des conversations -->
                            <div class="conversations-container p-2">
                                <?php if (count($conversations) > 0): ?>
                                    <?php foreach ($conversations as $conversation): ?>
                                        <div class="conversation-item <?php echo isset($_GET['contact']) && $_GET['contact'] == $conversation['id_empl'] ? 'active' : ''; ?>" 
                                             data-id="<?php echo $conversation['id_empl']; ?>">
                                            <div class="avatar">
                                                <?php echo strtoupper(substr($conversation['prenom_empl'], 0, 1)); ?>
                                            </div>
                                            <div class="details">
                                                <div class="name">
                                                    <?php echo htmlspecialchars($conversation['prenom_empl'] . ' ' . $conversation['nom_empl']); ?>
                                                </div>
                                                <div class="preview">
                                                    <?php
                                                    if ($conversation['is_sent_by_me']) {
                                                        echo "Vous: ";
                                                    }
                                                    echo htmlspecialchars(substr($conversation['contenu'], 0, 50)) . (strlen($conversation['contenu']) > 50 ? '...' : '');
                                                    ?>
                                                </div>
                                            </div>
                                            <div class="message-meta">
                                                <div class="time">
                                                    <?php
                                                    $date = new DateTime($conversation['date_envoi']);
                                                    $now = new DateTime();
                                                    $diff = $date->diff($now);
                                                    
                                                    if ($diff->d == 0) {
                                                        echo $date->format('H:i');
                                                    } else if ($diff->d == 1) {
                                                        echo 'Hier';
                                                    } else {
                                                        echo $date->format('d/m/Y');
                                                    }
                                                    ?>
                                                </div>
                                                <?php if ($conversation['unread_count'] > 0): ?>
                                                <div class="unread-badge">
                                                    <?php echo $conversation['unread_count']; ?>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="p-3 text-center text-muted">
                                        Aucune conversation récente
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card">
                        <?php if ($selectedContact): ?>
                            <!-- En-tête du contact -->
                            <div class="contact-header">
                                <div class="contact-info">
                                    <div class="contact-avatar">
                                        <?php echo strtoupper(substr($selectedContact['prenom_empl'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="contact-name">
                                            <?php echo htmlspecialchars($selectedContact['prenom_empl'] . ' ' . $selectedContact['nom_empl']); ?>
                                        </div>
                                        <div class="contact-matricule">
                                            Matricule: <?php echo htmlspecialchars($selectedContact['matricule']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Contenu des messages -->
                            <div class="message-content" id="message-content">
                                <?php
                                if (count($conversationMessages) > 0) {
                                    $currentDate = null;
                                    foreach ($conversationMessages as $message) {
                                        $messageDate = date('Y-m-d', strtotime($message['date_envoi']));
                                        
                                        // Ajouter un séparateur de date si nécessaire
                                        if ($currentDate !== $messageDate) {
                                            $currentDate = $messageDate;
                                            
                                            // Formater la date
                                            $formattedDate = '';
                                            $today = date('Y-m-d');
                                            $yesterday = date('Y-m-d', strtotime('-1 day'));
                                            
                                            if ($messageDate === $today) {
                                                $formattedDate = "Aujourd'hui";
                                            } else if ($messageDate === $yesterday) {
                                                $formattedDate = "Hier";
                                            } else {
                                                $formattedDate = date('d/m/Y', strtotime($message['date_envoi']));
                                            }
                                            
                                            echo '<div class="date-divider"><span>' . $formattedDate . '</span></div>';
                                        }
                                        
                                        // Afficher le message
                                        $bubbleClass = $message['is_sent_by_me'] ? 'message-sent' : 'message-received';
                                        echo '<div class="message-bubble ' . $bubbleClass . '">';
                                        echo '<div class="message-text">' . nl2br(htmlspecialchars($message['contenu'])) . '</div>';
                                        echo '<div class="message-time">' . date('H:i', strtotime($message['date_envoi'])) . '</div>';
                                        echo '</div>';
                                    }
                                } else {
                                    echo '<div class="no-messages">';
                                    echo '<i class="far fa-comments"></i>';
                                    echo '<p>Aucun message dans cette conversation</p>';
                                    echo '<p>Commencez à discuter maintenant</p>';
                                    echo '</div>';
                                }
                                ?>
                            </div>
                            
                            <!-- Saisie de message -->
                            <div class="message-input-container">
                                <form id="message-form">
                                    <input type="hidden" name="recipient_id" value="<?php echo $selectedContact['id_empl']; ?>">
                                    <div class="input-group">
                                        <textarea class="form-control" name="message" rows="2" placeholder="Écrivez votre message..." required></textarea>
                                        <button class="btn primary-bg text-white" type="submit">
                                            <i class="fas fa-paper-plane"></i>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="card-body">
                                <div class="no-messages">
                                    <i class="far fa-comments"></i>
                                    <p>Sélectionnez une conversation ou recherchez un employé par matricule</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    $(document).ready(function() {
        // Toggle de la sidebar
        $('.sidebarBtn').click(function() {
            $('.sidebar').toggleClass("active");
            if($('.sidebar').hasClass("active")) {
                $('.sidebarBtn').removeClass("bx-menu").addClass("bx-menu-alt-right");
            } else {
                $('.sidebarBtn').removeClass("bx-menu-alt-right").addClass("bx-menu");
            }
        });
        
        // Scroll jusqu'au dernier message
        function scrollToBottom() {
            const messageContent = document.getElementById('message-content');
            if (messageContent) {
                messageContent.scrollTop = messageContent.scrollHeight;
            }
        }
        
        // Exécuter au chargement
        scrollToBottom();
        
        // Clic sur une conversation
        $('.conversation-item').click(function() {
            const contactId = $(this).data('id');
            window.location.href = 'gestion_messages.php?contact=' + contactId;
        });
        
       // Recherche par matricule ou nom
$('#matricule-search').keyup(function() {
    const searchTerm = $(this).val().trim();
    
    if (searchTerm.length >= 2) {
        // Rechercher parmi les employés
        $.ajax({
            url: 'search_employee_by_matricule_or_name.php',
            type: 'GET',
            data: { search_term: searchTerm },
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    
                    if (result.success && result.employees && result.employees.length > 0) {
                        // Construire la liste des résultats
                        let html = '';
                        
                        result.employees.forEach(function(employee) {
                            html += `
                                <div class="p-2 border rounded mb-2 employee-search-result" data-id="${employee.id_empl}">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0 me-2" style="width: 30px; height: 30px; background-color: rgb(8, 100, 131); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            ${employee.prenom_empl.charAt(0).toUpperCase()}
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="fw-bold">${employee.prenom_empl} ${employee.nom_empl}</div>
                                            <div class="small text-muted">Matricule: ${employee.matricule}</div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        
                        $('#search-results').html(html).show();
                    } else {
                        $('#search-results').html('<div class="alert alert-info">Aucun employé trouvé avec ce terme</div>').show();
                    }
                } catch (e) {
                    console.error('Erreur parsing JSON:', e);
                }
            },
            error: function() {
                $('#search-results').html('<div class="alert alert-danger">Erreur lors de la recherche</div>').show();
            }
        });
    } else if (searchTerm.length === 0) {
        $('#search-results').hide();
    }

            const matricule = $(this).val().trim();
            
            if (matricule.length >= 2) {
                // Rechercher parmi les employés
                $.ajax({
                    url: 'search_employee_by_matricule.php',
                    type: 'GET',
                    data: { matricule: matricule },
                    success: function(response) {
                        try {
                            const result = JSON.parse(response);
                            
                            if (result.success && result.employees && result.employees.length > 0) {
                                // Construire la liste des résultats
                                let html = '';
                                
                                result.employees.forEach(function(employee) {
                                    html += `
                                        <div class="p-2 border rounded mb-2 employee-search-result" data-id="${employee.id_empl}">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0 me-2" style="width: 30px; height: 30px; background-color: var(--primary-color); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                    ${employee.prenom_empl.charAt(0).toUpperCase()}
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="fw-bold">${employee.prenom_empl} ${employee.nom_empl}</div>
                                                    <div class="small text-muted">Matricule: ${employee.matricule}</div>
                                                </div>
                                            </div>
                                        </div>
                                    `;
                                });
                                
                                $('#search-results').html(html).show();
                            } else {
                                $('#search-results').html('<div class="alert alert-info">Aucun employé trouvé avec ce matricule</div>').show();
                            }
                        } catch (e) {
                            console.error('Erreur parsing JSON:', e);
                        }
                    },
                    error: function() {
                        $('#search-results').html('<div class="alert alert-danger">Erreur lors de la recherche</div>').show();
                    }
                });
            } else if (matricule.length === 0) {
                $('#search-results').hide();
            }
        });
        
        // Clic sur un résultat de recherche
        $(document).on('click', '.employee-search-result', function() {
            const contactId = $(this).data('id');
            window.location.href = 'gestion_messages.php?contact=' + contactId;
        });
        
        // Envoyer un message
        $('#message-form').submit(function(e) {
            e.preventDefault();
            
            const form = $(this);
            const recipientId = form.find('input[name="recipient_id"]').val();
            const message = form.find('textarea[name="message"]').val().trim();
            
            if (!message) {
                return;
            }
            
            // Désactiver le bouton d'envoi
            const submitBtn = form.find('button[type="submit"]');
            submitBtn.prop('disabled', true);
            
            // Envoyer le message via AJAX
            $.ajax({
                url: 'send_message.php',
                type: 'POST',
                data: {
                    recipient_id: recipientId,
                    message: message
                },
                success: function(response) {
                    try {
                        const result = JSON.parse(response);
                        
                        if (result.success) {
                            // Réinitialiser le formulaire
                            form.find('textarea[name="message"]').val('');
                            
                            // Recharger la page pour afficher le nouveau message
                            window.location.reload();
                        } else {
                            alert('Erreur lors de l\'envoi du message: ' + result.message);
                        }
                    } catch (e) {
                        console.error('Erreur parsing JSON:', e);
                        // Si la page a été rechargée, c'est probablement que ça a fonctionné
                        window.location.reload();
                    }
                },
                error: function() {
                    alert('Erreur lors de la communication avec le serveur');
                },
                complete: function() {
                    // Réactiver le bouton d'envoi
                    submitBtn.prop('disabled', false);
                }
            });
        });
        
        // Recherche globale
        $('#globalSearch').keyup(function() {
            const searchTerm = $(this).val().toLowerCase().trim();
            
            if (searchTerm.length >= 2) {
                // Rechercher dans les conversations
                $('.conversation-item').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(searchTerm) > -1);
                });
            } else {
                $('.conversation-item').show();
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