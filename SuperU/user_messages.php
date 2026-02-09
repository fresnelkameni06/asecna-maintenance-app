<?php
// user_messages.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$userId = $_SESSION['id_empl'];

// Récupérer les messages reçus par l'utilisateur
// MODIFICATION: Suppression du filtre qui excluait les messages des admins
$query = "SELECT m.*, 
    e.prenom_empl as expediteur_prenom, e.nom_empl as expediteur_nom,
    e.photo_profile as expediteur_photo,
    e.type_compte as expediteur_type
    FROM MESSAGE m 
    JOIN EMPLOYE e ON m.id_empl_expediteur = e.id_empl
    WHERE m.id_empl_destinataire = :id_empl
    ORDER BY m.date_envoi DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$receivedMessages = $stmt->fetchAll();

// Récupérer les messages envoyés par l'utilisateur
$query = "SELECT m.*, 
          e.prenom_empl as destinataire_prenom, e.nom_empl as destinataire_nom,
          e.photo_profile as destinataire_photo
          FROM MESSAGE m 
          JOIN EMPLOYE e ON m.id_empl_destinataire = e.id_empl
          WHERE m.id_empl_expediteur = :id_empl
          ORDER BY m.date_envoi DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$sentMessages = $stmt->fetchAll();

// Définir le chemin de la photo de profil
$photoProfile = isset($_SESSION['photo_profile']) && !empty($_SESSION['photo_profile']) 
                ? $_SESSION['photo_profile'] 
                : 'assets/img/default.jpg';

// Vérifier si le fichier existe
if (!file_exists($photoProfile)) {
    $photoProfile = 'assets/img/default.jpg';
}

// Récupérer le nom complet de l'utilisateur
$nomUtilisateur = isset($_SESSION['prenom_empl']) && isset($_SESSION['nom_empl']) 
                  ? $_SESSION['prenom_empl'] . ' ' . $_SESSION['nom_empl']
                  : 'Utilisateur';

// Compter le nombre de notifications non lues (comme dans user_dashboard.php)
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION 
          WHERE id_empl = :id_empl AND est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];

// Compter les messages non lus
$query = "SELECT COUNT(*) AS nb_messages FROM MESSAGE 
          WHERE id_empl_destinataire = :id_empl AND est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$result = $stmt->fetch();
$nbMessages = $result['nb_messages'];

// Nombre total de notifications
$totalNotifications = $nbNotifications + $nbMessages;
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Mes Messages - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
        /* Styles similaires aux autres pages */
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
        .message-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background-color 0.2s;
        }
        
        .message-item:hover {
            background-color: #f8f9fa;
        }
        
        .message-item.unread {
            background-color: #e6f7ff;
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }
        
        .message-sender {
            font-weight: bold;
        }
        
        .message-date {
            font-size: 12px;
            color: #777;
        }
        
        .message-preview {
            color: #555;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .nav-pills .nav-link.active {
            background-color: #0a2558;
        }
    </style>
   
</head>
<body>
    <!-- Sidebar (similaire aux autres pages) -->
    <div class="sidebar">
        <div class="logo-details">
            <img src="asecna-logo.png" alt="Logo" class="sidebar-logo" />
        </div>
        <ul class="nav-links">
            <li>
                <a href="user_dashboard.php">
                    <i class="bx bx-grid-alt"></i>
                    <span class="links_name">Tableau de bord</span>
                </a>
            </li>
            <li>
                <a href="user_documents.php">
                    <i class="bx bx-file"></i>
                    <span class="links_name">Mes documents</span>
                </a>
            </li>
            <li>
                <a href="user_messages.php" class="active">
                    <i class="bx bx-message"></i>
                    <span class="links_name">Messages</span>
                </a>
            </li>
            <li>
                <a href="user_notifications.php" class="active">
                    <i class="bx bx-bell"></i>
                    <span class="links_name">Notifications</span>
                </a>
            </li>
            <li>
                <a href="user_profile.php">
                    <i class="bx bx-user"></i>
                    <span class="links_name">Mon profil</span>
                </a>
            </li>
            <li class="log_out">
                <a href="logoutUser.php">
                    <i class="bx bx-log-out"></i>
                    <span class="links_name">Déconnexion</span>
                </a>
            </li>
        </ul>
    </div>

    <section class="home-section">
        <!-- Navbar (similaire aux autres pages) -->
        <nav>
            <div class="sidebar-button">
                <i class="bx bx-menu sidebarBtn"></i>
                <span class="dashboard">Mes Messages</span>
            </div>
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Recherche..." />
                <i class="bx bx-search"></i>
            </div>
            
            <div class="notification position-relative" id="notification-container">
                <i class="bx bx-bell notification-icon"></i>
                <?php if ($totalNotifications > 0): ?>
                <span class="notification-badge"><?php echo $totalNotifications; ?></span>
                <?php endif; ?>
                <!-- Menu déroulant de notifications (similaire aux autres pages) -->
                <div class="notification-dropdown" id="notification-dropdown">
                <div class="notification-header">
                        <span>Notifications</span>
                        <a href="user_mark_all_read.php">Tout marquer comme lu</a>
                    </div>
                    <div id="notification-list">
                        <?php
                        // Récupérer les notifications et messages récents
                        $query = "
                            (SELECT 'notification' as type, n.id_notif as id, n.message, n.date_creation as date, n.est_lu 
                             FROM NOTIFICATION n 
                             WHERE n.id_empl = :id_empl)
                            UNION
                            (SELECT 'message' as type, m.id_message as id, 
                             CONCAT('Message de ', e.prenom_empl, ' ', e.nom_empl) as message, 
                             m.date_envoi as date, m.est_lu
                             FROM MESSAGE m 
                             JOIN EMPLOYE e ON m.id_empl_expediteur = e.id_empl
                             WHERE m.id_empl_destinataire = :id_empl)
                            ORDER BY est_lu ASC, date DESC
                            LIMIT 10";
                        
                        $stmt = $conn->prepare($query);
                        $stmt->bindParam(':id_empl', $userId);
                        $stmt->execute();
                        $notifications = $stmt->fetchAll();
                        
                        if (count($notifications) > 0) {
                            foreach ($notifications as $notif) {
                                $unreadClass = $notif['est_lu'] ? '' : 'unread';
                                $url = $notif['type'] === 'notification' 
                                     ? "user_notification_detail.php?id=" . $notif['id'] 
                                     : "user_message_detail.php?id=" . $notif['id'];
                                
                                echo '<a href="'.$url.'" class="text-decoration-none">';
                                echo '<div class="notification-item ' . $unreadClass . '">';
                                echo '<div class="d-flex">';
                                echo '<div class="me-3">';
                                
                                if ($notif['type'] === 'notification') {
                                    echo '<i class="fas fa-exclamation-triangle text-warning"></i>';
                                } else {
                                    echo '<i class="fas fa-envelope text-primary"></i>';
                                }
                                
                                echo '</div>';
                                echo '<div>';
                                echo '<div class="' . ($notif['est_lu'] ? '' : 'fw-bold') . '">' . $notif['message'] . '</div>';
                                echo '<small class="text-muted">' . date('d/m/Y H:i', strtotime($notif['date'])) . '</small>';
                                echo '</div>';
                                echo '</div>';
                                echo '</div>';
                                echo '</a>';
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
        <div class="content-section p-4">
            <div class="row">
                <div class="col-md-12 mb-4">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Mes Messages</h5>
                        </div>
                        <div class="card-body">
                            <!-- Onglets Messages reçus / Messages envoyés -->
                            <ul class="nav nav-pills mb-3" id="messages-tab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="received-tab" data-bs-toggle="pill" data-bs-target="#received" type="button" role="tab" aria-controls="received" aria-selected="true">
                                        <i class="fas fa-inbox me-2"></i> Messages reçus <?php if($nbMessages > 0): ?><span class="badge bg-danger ms-1"><?php echo $nbMessages; ?></span><?php endif; ?>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="sent-tab" data-bs-toggle="pill" data-bs-target="#sent" type="button" role="tab" aria-controls="sent" aria-selected="false">
                                        <i class="fas fa-paper-plane me-2"></i> Messages envoyés
                                    </button>
                                </li>
                            </ul>
                            
                            <div class="tab-content" id="messages-tabContent">
                                <!-- Messages reçus -->
                                <div class="tab-pane fade show active" id="received" role="tabpanel" aria-labelledby="received-tab">
                                    <?php if(count($receivedMessages) > 0): ?>
                                        <div class="list-group">
                                            <?php foreach($receivedMessages as $message): 
                                                $expediteurPhoto = $message['expediteur_photo'] && file_exists($message['expediteur_photo']) 
                                                                ? $message['expediteur_photo'] 
                                                                : 'assets/img/default.jpg';
                                                $unreadClass = $message['est_lu'] ? '' : 'unread';
                                                
                                                // Vérifier si le message est lié à une notification
                                                preg_match('/\[En réponse à la notification #(\d+)\]/', $message['contenu'], $matches);
                                                $notificationId = isset($matches[1]) ? $matches[1] : null;
                                                
                                                $detailUrl = $notificationId 
                                                            ? "user_notification_detail.php?id=" . $notificationId 
                                                            : "user_message_detail.php?id=" . $message['id_message'];
                                            ?>
                                            <a href="<?php echo $detailUrl; ?>" class="list-group-item list-group-item-action <?php echo $unreadClass; ?>">
                                                <div class="d-flex w-100 justify-content-between align-items-center">
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($expediteurPhoto); ?>" class="rounded-circle me-2" width="40" height="40" alt="Photo">
                                                        <div>
                                                            <h6 class="mb-0"><?php echo htmlspecialchars($message['expediteur_prenom'] . ' ' . $message['expediteur_nom']); ?></h6>
                                                            <p class="mb-0 text-muted small"><?php echo date('d/m/Y H:i', strtotime($message['date_envoi'])); ?></p>
                                                        </div>
                                                    </div>
                                                    <?php if(!$message['est_lu']): ?>
                                                    <span class="badge bg-primary rounded-pill">Nouveau</span>
                                                    <?php endif; ?>
                                                </div>
                                                <p class="mb-1 mt-2 message-preview"><?php echo htmlspecialchars(mb_substr($message['contenu'], 0, 100) . (mb_strlen($message['contenu']) > 100 ? '...' : '')); ?></p>
                                            </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i> Vous n'avez aucun message reçu.
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Messages envoyés -->
                                <div class="tab-pane fade" id="sent" role="tabpanel" aria-labelledby="sent-tab">
                                    <?php if(count($sentMessages) > 0): ?>
                                        <div class="list-group">
                                            <?php foreach($sentMessages as $message): 
                                                $destinatairePhoto = $message['destinataire_photo'] && file_exists($message['destinataire_photo']) 
                                                                  ? $message['destinataire_photo'] 
                                                                  : 'assets/img/default.jpg';
                                                
                                                // Vérifier si le message est lié à une notification
                                                preg_match('/\[En réponse à la notification #(\d+)\]/', $message['contenu'], $matches);
                                                $notificationId = isset($matches[1]) ? $matches[1] : null;
                                                
                                                $detailUrl = $notificationId 
                                                          ? "user_notification_detail.php?id=" . $notificationId 
                                                          : "user_message_detail.php?id=" . $message['id_message'];
                                            ?>
                                            <a href="<?php echo $detailUrl; ?>" class="list-group-item list-group-item-action">
                                                <div class="d-flex w-100 justify-content-between align-items-center">
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($destinatairePhoto); ?>" class="rounded-circle me-2" width="40" height="40" alt="Photo">
                                                        <div>
                                                            <h6 class="mb-0">À: <?php echo htmlspecialchars($message['destinataire_prenom'] . ' ' . $message['destinataire_nom']); ?></h6>
                                                            <p class="mb-0 text-muted small"><?php echo date('d/m/Y H:i', strtotime($message['date_envoi'])); ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <p class="mb-1 mt-2 message-preview"><?php echo htmlspecialchars(mb_substr($message['contenu'], 0, 100) . (mb_strlen($message['contenu']) > 100 ? '...' : '')); ?></p>
                                            </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i> Vous n'avez aucun message envoyé.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Basculer la sidebar
            $('.sidebarBtn').click(function() {
                $('.sidebar').toggleClass("active");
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
            
            // Filtre de recherche
            $('#searchInput').on('input', function() {
                const searchText = $(this).val().toLowerCase();
                
                $('.list-group-item').each(function() {
                    const itemText = $(this).text().toLowerCase();
                    $(this).toggle(itemText.includes(searchText));
                });
            });
        });
    </script>
   </div>
    </section>

<?php
 include('footU.php');
?>