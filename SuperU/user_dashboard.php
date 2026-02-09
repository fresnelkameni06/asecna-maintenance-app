<?php
// user_dashboard.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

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
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Tableau de bord - ASECNA</title>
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
    </style>
</head>
<body>
   <div class="sidebar">
        <div class="logo-details">
            <img src="asecna-logo.png" alt="Logo" class="sidebar-logo" />
        </div>
        <ul class="nav-links">
            <li>
                <a href="user_dashboard.php" class="active">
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
          <a href="suiviFormation.php">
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
                <a href="gestion_messages.php" >
                    <i class="bx bx-message"></i>
                    <span class="links_name">Messages</span>
                </a>
            </li>
            <li>
                <a href="user_notifications.php">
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
        <nav>
            <div class="sidebar-button">
                <i class="bx bx-menu sidebarBtn"></i>
                <span class="dashboard">Tableau de Bord</span>
            </div>
            <div class="search-box">
                <input type="text" id="messageSearch" placeholder="Rechercher dans les messages..." />
                <i class="bx bx-search" style="background:rgb(8, 100, 131);"></i>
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
                        $notifications = $stmt->fetchAll();
                        
                        if (count($notifications) > 0) {
                            foreach ($notifications as $notif) {
                                $unreadClass = $notif['est_lu'] ? '' : 'unread';
                                
                                if ($notif['type'] === 'notification') {
                                    $url = "user_notification_detail.php?id=" . $notif['id'];
                                    $icon = '<i class="fas fa-exclamation-triangle text-warning"></i>';
                                } else {
                                    $url = "user_messages.php"; // Rediriger directement vers la messagerie
                                    $icon = '<i class="fas fa-envelope primary-text"></i>';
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
            <!-- Contenu du tableau de bord utilisateur -->
            <div class="row">
                <div class="col-md-12 mb-4">
                    <h2>Bienvenue, <?php echo htmlspecialchars($_SESSION['prenom_empl']); ?></h2>
                    <p>Voici votre tableau de bord personnel.</p>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <h5 class="card-title">Mes documents</h5>
                            <div class="mt-3 mb-3">
                                <i class="fas fa-file-alt fa-3x text-primary"></i>
                            </div>
                            <?php
                            // Compter les documents de l'utilisateur
                            $query = "SELECT COUNT(*) AS nb_documents FROM DOCUMENT WHERE id_empl = :id_empl";
                            $stmt = $conn->prepare($query);
                            $stmt->bindParam(':id_empl', $userId);
                            $stmt->execute();
                            $result = $stmt->fetch();
                            $nbDocuments = $result['nb_documents'];
                            ?>
                            <h2 class="mb-0"><?php echo $nbDocuments; ?></h2>
                            <p class="text-muted">Documents enregistrés</p>
                            <a href="user_documents.php" class="btn btn-primary">Voir mes documents</a>
                        </div>
                    </div>
                </div>
                
                <!-- Dans user_dashboard.php, modifiez le code de la carte des notifications pour ajouter un lien direct -->
<div class="col-md-4 mb-4">
    <div class="card">
        <div class="card-body text-center">
            <h5 class="card-title">Mes notifications</h5>
            <div class="mt-3 mb-3">
                <i class="fas fa-bell fa-3x text-warning"></i>
            </div>
            <h2 class="mb-0"><?php echo $nbNotifications; ?></h2>
            <p class="text-muted">Notifications non lues</p>
            <a href="user_notifications.php" class="btn btn-warning text-white">Voir les notifications</a>
        </div>
    </div>
</div>
                
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <h5 class="card-title">Mes messages</h5>
                            <div class="mt-3 mb-3">
                                <i class="fas fa-envelope fa-3x text-success"></i>
                            </div>
                            <h2 class="mb-0"><?php echo $nbMessages; ?></h2>
                            <p class="text-muted">Messages non lus</p>
                            <a href="gestion_messages.php" class="btn btn-success">Voir les messages</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Documents qui expirent bientôt -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">Documents qui expirent bientôt</div>
                        <div class="card-body">
                            <?php
                            // Récupérer les documents qui expirent dans moins d'un an
                            $query = "SELECT * FROM DOCUMENT 
                                      WHERE id_empl = :id_empl 
                                      AND date_expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 YEAR)
                                      ORDER BY date_expiration";
                            $stmt = $conn->prepare($query);
                            $stmt->bindParam(':id_empl', $userId);
                            $stmt->execute();
                            $expiringDocs = $stmt->fetchAll();
                            
                            if (count($expiringDocs) > 0):
                            ?>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Document</th>
                                            <th>Date d'expiration</th>
                                            <th>Jours restants</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($expiringDocs as $doc): 
                                            $today = new DateTime();
                                            $expDate = new DateTime($doc['date_expiration']);
                                            $diff = $today->diff($expDate);
                                            $daysLeft = $diff->days;
                                            $bgClass = '';
                                            
                                            if ($expDate < $today) {
                                                $bgClass = 'table-danger';
                                                $daysLeft = 'Expiré';
                                            } elseif ($daysLeft <= 30) {
                                                $bgClass = 'table-danger';
                                            } elseif ($daysLeft <= 90) {
                                                $bgClass = 'table-warning';
                                            } elseif ($daysLeft <= 180) {
                                                $bgClass = 'table-info';
                                            }
                                        ?>
                                        <tr class="<?php echo $bgClass; ?>">
                                            <td><?php echo htmlspecialchars($doc['nom_doc']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($doc['date_expiration'])); ?></td>
                                            <td><?php echo is_numeric($daysLeft) ? $daysLeft . ' jours' : $daysLeft; ?></td>
                                            <td>
                                                <a href="user_view_document.php?id=<?php echo $doc['id_doc']; ?>" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i> Voir
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i> Aucun document n'expire prochainement.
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
                
                $('.document-item').each(function() {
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