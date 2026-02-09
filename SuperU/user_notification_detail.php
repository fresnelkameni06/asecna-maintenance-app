<?php
// user_notification_detail.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Vérifier si l'ID de la notification est fourni
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: user_notifications.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$userId = $_SESSION['id_empl'];
$notificationId = $_GET['id'];

// Récupérer les détails de la notification
$query = "SELECT n.*, d.nom_doc, d.id_doc, d.date_expiration 
          FROM NOTIFICATION n
          LEFT JOIN DOCUMENT d ON n.id_doc = d.id_doc
          WHERE n.id_notif = :id_notif AND n.id_empl = :id_empl";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_notif', $notificationId);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$notification = $stmt->fetch();

// Si la notification n'existe pas ou n'appartient pas à cet utilisateur
if(!$notification) {
    header("Location: user_notifications.php");
    exit();
}

// Marquer la notification comme lue
if(!$notification['est_lu']) {
    $query = "UPDATE NOTIFICATION SET est_lu = 1 WHERE id_notif = :id_notif";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_notif', $notificationId);
    $stmt->execute();
    $notification['est_lu'] = 1;
}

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



// Compter le nombre de notifications non lues
$userId = $_SESSION['id_empl'];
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
// Compter le nombre de notifications
include_once 'get_notification_count.php';
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Détail de la notification - ASECNA</title>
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
        
        .notification-card {
            transition: transform 0.2s;
            cursor: pointer;
        }
        
        .notification-card:hover {
            transform: translateY(-3px);
        }
        
        .notification-card.unread {
            border-left: 4px solid #0a2558;          
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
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
                <a href="user_messages.php">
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
                <a href="logout.php">
                    <i class="bx bx-log-out"></i>
                    <span class="links_name">Déconnexion</span>
                </a>
            </li>
        </ul>
    </div>

    <section class="home-section">
        <!-- Navbar -->
        <nav>
            <div class="sidebar-button">
                <i class="bx bx-menu sidebarBtn"></i>
                <span class="dashboard">Détail de la notification</span>
            </div>
            <div class="search-box">
                <input type="text" placeholder="Recherche..." />
                <i class="bx bx-search"></i>
            </div>
            
            <div class="notification position-relative" id="notification-container">
                <i class="bx bx-bell notification-icon"></i>
                <?php if ($totalNotifications > 0): ?>
                <span class="notification-badge"><?php echo $totalNotifications; ?></span>
                <?php endif; ?>
                <!-- Menu déroulant de notifications -->
                <div class="notification-dropdown" id="notification-dropdown">
                    <!-- Contenu du dropdown -->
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
                        $recentNotifications = $stmt->fetchAll();
                        
                        if (count($recentNotifications) > 0) {
                            foreach ($recentNotifications as $notif) {
                                $unreadClass = $notif['est_lu'] ? '' : 'unread';
                                
                                if ($notif['type'] === 'notification') {
                                    $url = "user_notification_detail.php?id=" . $notif['id'];
                                    $icon = '<i class="fas fa-exclamation-triangle text-warning"></i>';
                                } else {
                                    $url = "user_message_detail.php?id=" . $notif['id'];
                                    $icon = '<i class="fas fa-envelope text-primary"></i>';
                                }
                                
                                echo '<a href="'.$url.'" class="text-decoration-none">';
                                echo '<div class="notification-item ' . $unreadClass . '">';
                                echo '<div class="d-flex">';
                                echo '<div class="me-3">'.$icon.'</div>';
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
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo $notification['type_notif'] === 'expiration' ? 'Notification d\'expiration de document' : 'Notification'; ?>
                            </h5>
                            <small><?php echo date('d/m/Y H:i', strtotime($notification['date_creation'])); ?></small>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-warning mb-4">
                                <h5 class="alert-heading">Message:</h5>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($notification['message'])); ?></p>
                            </div>
                            
                            <?php if($notification['id_doc'] && $notification['nom_doc'] && $notification['date_expiration']): ?>
                            <div class="card mb-4 border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0">Document concerné</h5>
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($notification['nom_doc']); ?></h5>
                                    <p class="card-text"><strong>Date d'expiration:</strong> <?php echo date('d/m/Y', strtotime($notification['date_expiration'])); ?></p>
                                    
                                    <?php 
                                    $today = new DateTime();
                                    $expDate = new DateTime($notification['date_expiration']);
                                    $diff = $today->diff($expDate);
                                    
                                    if($expDate < $today): ?>
                                    <div class="alert alert-danger">
                                        <i class="fas fa-exclamation-circle me-2"></i> <strong>Ce document est expiré</strong> depuis <?php echo $diff->days; ?> jours.
                                    </div>
                                    <?php elseif($diff->y === 0 && $diff->m <= 12): ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i> <strong>Ce document expire bientôt:</strong> dans 
                                        <?php 
                                        if ($diff->m > 0) echo $diff->m . ' mois et ';
                                        echo $diff->d . ' jours';
                                        ?>.
                                    </div>
                                    <?php else: ?>
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle me-2"></i> <strong>Ce document est valide</strong> pour encore 
                                        <?php 
                                        echo $diff->y . ' an' . ($diff->y > 1 ? 's' : '') . ', ';
                                        echo $diff->m . ' mois et ';
                                        echo $diff->d . ' jours';
                                        ?>.
                                    </div>
                                    <?php endif; ?>
                                    
                                    <a href="user_view_document.php?id=<?php echo $notification['id_doc']; ?>" class="btn btn-primary mt-2">
                                        <i class="fas fa-eye me-2"></i> Voir le document
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <div class="d-flex justify-content-between">
                                        <a href="user_notifications.php" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-2"></i> Retour aux notifications
                                        </a>
                                        
                                        <a href="user_contact_admin.php?notif=<?php echo $notification['id_notif']; ?>" class="btn btn-primary">
                                            <i class="fas fa-envelope me-2"></i> Contacter l'administrateur
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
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
            //filtre recherhce
            $('#filter-search').on('input', function() {
                const searchText = $(this).val().toLowerCase();
                
                $('.notification-card').each(function() {
                    const text = $(this).text().toLowerCase();
                    $(this).toggle(text.includes(searchText));
                });
            });
        });
    </script>
 </div>
    </section>

<?php
 include('footU.php');
?>