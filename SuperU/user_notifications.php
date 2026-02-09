<?php
// user_notifications.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$userId = $_SESSION['id_empl'];

// Récupérer toutes les notifications de l'utilisateur
$query = "SELECT n.*, d.nom_doc, d.date_expiration 
          FROM NOTIFICATION n
          LEFT JOIN DOCUMENT d ON n.id_doc = d.id_doc
          WHERE n.id_empl = :id_empl
          ORDER BY n.est_lu ASC, n.date_creation DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$notifications = $stmt->fetchAll();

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
    <title>Mes Notifications - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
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
          <a href="suiviFormation.php" >
            <i class='bx bx-line-chart'></i>
            <span class="links_name">Suivi Formation</span>
          </a>
        </li>
        <li>
          <a href="stageForm.php" >
            <i class="fas fa-certificate"></i>
            <span class="links_name">Stage</span>
          </a>
        </li>
            <li>
                <a href="gestion_messages.php">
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
                <a href="configurationUser.php">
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
        <!-- Navbar -->
        <nav>
            <div class="sidebar-button">
                <i class="bx bx-menu sidebarBtn"></i>
                <span class="dashboard">Mes Notifications</span>
            </div>
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Recherche..." />
                <i class="bx bx-search" style="background:rgb(8, 100, 131);"></i>></i>
            </div>
            
            <div class="notification position-relative" id="notification-container">
                <i class="bx bx-bell notification-icon"></i>
                <?php if ($totalNotifications > 0): ?>
                <span class="notification-badge"><?php echo $totalNotifications; ?></span>
                <?php endif; ?>
                <!-- Menu déroulant de notifications -->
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
                    <div class="d-flex justify-content-between align-items-center">
                        <h2>Mes Notifications</h2>
                        
                        <?php if (count($notifications) > 0 && $nbNotifications > 0): ?>
                        <a href="user_mark_all_read.php" class="btn btn-outline-primary">
                            <i class="fas fa-check-double me-2"></i> Tout marquer comme lu
                        </a>
                        <?php endif; ?>
                    </div>
                    <p>Consultez toutes vos notifications concernant vos documents.</p>
                </div>
            </div>
            
            <!-- Filtres -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <select class="form-select" id="filter-status">
                                        <option value="all">Toutes les notifications</option>
                                        <option value="unread">Non lues</option>
                                        <option value="read">Lues</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="filter-search" placeholder="Rechercher dans les notifications...">
                                        <button class="btn btn-outline-secondary" type="button">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Liste des notifications -->
            <div class="row">
                <div class="col-md-12">
                    <?php if (count($notifications) > 0): ?>
                        <?php foreach ($notifications as $notif): 
                            $unreadClass = $notif['est_lu'] ? '' : 'unread';
                            $today = new DateTime();
                            $creationDate = new DateTime($notif['date_creation']);
                            $interval = $today->diff($creationDate);
                            
                            $timeAgo = '';
                            if ($interval->d === 0) {
                                if ($interval->h === 0) {
                                    $timeAgo = 'Il y a ' . $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
                                } else {
                                    $timeAgo = 'Il y a ' . $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
                                }
                            } elseif ($interval->d === 1) {
                                $timeAgo = 'Hier';
                            } else {
                                $timeAgo = 'Il y a ' . $interval->d . ' jours';
                            }
                        ?>
                        <div class="card mb-3 notification-card <?php echo $unreadClass; ?>" data-read="<?php echo $notif['est_lu'] ? 'read' : 'unread'; ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3">
                                            <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                                        </div>
                                        <div>
                                            <h5 class="card-title <?php echo $notif['est_lu'] ? '' : 'fw-bold'; ?>">
                                                <?php echo $notif['type_notif'] === 'expiration' ? 'Expiration de document' : 'Notification'; ?>
                                            </h5>
                                            <p class="card-text"><?php echo $notif['message']; ?></p>
                                            
                                            <?php if($notif['nom_doc'] && $notif['date_expiration']): ?>
                                            <div class="mt-2">
                                                <span class="badge bg-secondary me-2"><?php echo htmlspecialchars($notif['nom_doc']); ?></span>
                                                <span class="badge bg-danger">Expire le <?php echo date('d/m/Y', strtotime($notif['date_expiration'])); ?></span>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <small class="text-muted"><?php echo $timeAgo; ?></small>
                                        </div>
                                    </div>
                                    <div>
                                        <a href="user_notification_detail.php?id=<?php echo $notif['id_notif']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> Voir
                                        </a>
                                        <?php if (!$notif['est_lu']): ?>
                                        <button class="btn btn-sm btn-outline-primary mark-as-read-btn" data-id="<?php echo $notif['id_notif']; ?>">
                                            <i class="fas fa-check"></i> Marquer comme lu
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> Vous n'avez aucune notification.
                        </div>
                    <?php endif; ?>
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
            
            // Marquer comme lu
            $('.mark-as-read-btn').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const notifId = $(this).data('id');
                
                $.ajax({
                    url: 'mark_notification_read.php',
                    type: 'POST',
                    data: { notification_id: notifId },
                    success: function(response) {
                        // Recharger la page
                        location.reload();
                    }
                });
            });
            
            // Filtres
            $('#filter-status').change(function() {
                const status = $(this).val();
                
                if (status === 'all') {
                    $('.notification-card').show();
                } else {
                    $('.notification-card').hide();
                    $('.notification-card[data-read="' + status + '"]').show();
                }
            });
            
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