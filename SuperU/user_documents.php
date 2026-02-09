<?php
// user_documents.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$userId = $_SESSION['id_empl'];

// Récupérer les documents de l'utilisateur
$query = "SELECT * FROM DOCUMENT WHERE id_empl = :id_empl ORDER BY date_upload DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$documents = $stmt->fetchAll();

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
    <title>Mes Documents - ASECNA</title>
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
        
        .document-card {
            transition: transform 0.2s;
        }
        
        .document-card:hover {
            transform: translateY(-5px);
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
                <a href="user_dashboard.php" >
                    <i class="bx bx-grid-alt"></i>
                    <span class="links_name">Tableau de bord</span>
                </a>
            </li>
            <li>
                <a href="user_documents.php" class="active">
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
                <span class="dashboard">Mes docucments</span>
            </div>
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Rechercher dans les messages..." />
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
            <div class="row mb-4">
                <div class="col-md-12">
                    <h2>Mes Documents</h2>
                    <p>Consultez tous vos documents enregistrés.</p>
                </div>
            </div>
            
            <!-- Filtres -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <select class="form-select" id="filter-status">
                                        <option value="all">Tous les statuts</option>
                                        <option value="valid">Valides</option>
                                        <option value="expiring">Expirant bientôt</option>
                                        <option value="expired">Expirés</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="input-group">
                                        <span class="input-group-text">Du</span>
                                        <input type="date" class="form-control" id="filter-date-from">
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="input-group">
                                        <span class="input-group-text">Au</span>
                                        <input type="date" class="form-control" id="filter-date-to">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Liste des documents -->
            <div class="row" id="documents-container">
                <?php if (count($documents) > 0): ?>
                    <?php foreach ($documents as $doc): 
                        // Déterminer le statut du document
                        $today = new DateTime();
                        $expDate = new DateTime($doc['date_expiration']);
                        $oneYearLater = (new DateTime())->modify('+1 year');
                        
                        $status = '';
                        $statusClass = '';
                        $statusIcon = '';
                        
                        if ($expDate < $today) {
                            $status = 'expired';
                            $statusText = 'Expiré';
                            $statusClass = 'danger';
                            $statusIcon = 'exclamation-circle';
                        } elseif ($expDate <= $oneYearLater) {
                            $status = 'expiring';
                            $statusText = 'Expire bientôt';
                            $statusClass = 'warning';
                            $statusIcon = 'exclamation-triangle';
                        } else {
                            $status = 'valid';
                            $statusText = 'Valide';
                            $statusClass = 'success';
                            $statusIcon = 'check-circle';
                        }
                        
                        // Déterminer le type de fichier
                        $extension = pathinfo($doc['chemin'], PATHINFO_EXTENSION);
                        $fileIcon = 'file-alt';
                        
                        if (in_array($extension, ['pdf'])) {
                            $fileIcon = 'file-pdf';
                        } elseif (in_array($extension, ['doc', 'docx'])) {
                            $fileIcon = 'file-word';
                        } elseif (in_array($extension, ['xls', 'xlsx'])) {
                            $fileIcon = 'file-excel';
                        } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                            $fileIcon = 'file-image';
                        }
                    ?>
                    <div class="col-md-4 mb-4 document-item" data-status="<?php echo $status; ?>" data-date="<?php echo $doc['date_expiration']; ?>">
                        <div class="card document-card h-100">
                            <div class="card-header bg-<?php echo $statusClass; ?> bg-opacity-25 d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 text-<?php echo $statusClass; ?>">
                                    <i class="fas fa-<?php echo $statusIcon; ?> me-2"></i>
                                    <?php echo $statusText; ?>
                                </h5>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <div class="text-center mb-3">
                                    <i class="fas fa-<?php echo $fileIcon; ?> fa-4x text-primary"></i>
                                </div>
                                <h5 class="card-title"><?php echo htmlspecialchars($doc['nom_doc']); ?></h5>
                                <div class="mt-2 mb-3">
                                    <p class="mb-1"><strong>Date de délivrance:</strong> <?php echo date('d/m/Y', strtotime($doc['date_delivrance'])); ?></p>
                                    <p><strong>Date d'expiration:</strong> <?php echo date('d/m/Y', strtotime($doc['date_expiration'])); ?></p>
                                </div>
                                <div class="mt-auto">
                                    <a href="user_view_document.php?id=<?php echo $doc['id_doc']; ?>" class="btn btn-primary w-100">
                                        <i class="fas fa-eye me-2"></i> Consulter
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> Vous n'avez aucun document enregistré.
                        </div>
                    </div>
                <?php endif; ?>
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
            
            // Filtre par statut
            $('#filter-status').on('change', function() {
                const status = $(this).val();
                
                if (status === 'all') {
                    $('.document-item').show();
                } else {
                    $('.document-item').hide();
                    $(`.document-item[data-status="${status}"]`).show();
                }
            });
            
            // Filtre par date
            function filterByDate() {
                const fromDate = $('#filter-date-from').val();
                const toDate = $('#filter-date-to').val();
                
                $('.document-item').each(function() {
                    const itemDate = $(this).data('date');
                    
                    let show = true;
                    
                    if (fromDate && itemDate < fromDate) {
                        show = false;
                    }
                    
                    if (toDate && itemDate > toDate) {
                        show = false;
                    }
                    
                    $(this).toggle(show);
                });
            }
            
            $('#filter-date-from, #filter-date-to').on('change', filterByDate);
        });
    </script>
</div>
    </section>

<?php
 include('footU.php');
?>