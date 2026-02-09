<?php
// user_contact_admin.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$userId = $_SESSION['id_empl'];
$notificationId = isset($_GET['notif']) ? $_GET['notif'] : null;

// Si une notification est spécifiée, récupérer ses détails
$notification = null;
if ($notificationId) {
    $query = "SELECT n.*, d.nom_doc, d.date_expiration 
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
        $notificationId = null;
    }
}

// Récupérer les administrateurs
$query = "SELECT id_empl, matricule, nom_empl, prenom_empl 
          FROM EMPLOYE WHERE type_compte = 'Admin' OR id_empl = 1";
$stmt = $conn->prepare($query);
$stmt->execute();
$admins = $stmt->fetchAll();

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

// Compter le nombre de notifications
include_once 'get_notification_count.php';
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Contacter l'administrateur - ASECNA</title>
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
        :root {
    --primary-color: rgb(8, 100, 131);
}

.btn-primary, .bg-primary {
    background-color: var(--primary-color) !important;
    border-color: var(--primary-color) !important;
}

.text-primary {
    color: var(--primary-color) !important;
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
                <a href="user_messages.php" class="active">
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
        <!-- Navbar -->
        <nav>
            <div class="sidebar-button">
                <i class="bx bx-menu sidebarBtn"></i>
                <span class="dashboard">Admin contact</span>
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
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Envoyer un message à l'administrateur</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($notification): ?>
                            <div class="alert alert-info mb-4">
                                <h5 class="alert-heading">En référence à la notification:</h5>
                                <p><?php echo $notification['message']; ?></p>
                                <?php if ($notification['nom_doc']): ?>
                                <p class="mb-0"><strong>Document concerné:</strong> <?php echo htmlspecialchars($notification['nom_doc']); ?></p>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            
                            <form id="contact-form" action="user_send_admin_message.php" method="post">
                                <?php if ($notificationId): ?>
                                <input type="hidden" name="notification_id" value="<?php echo $notificationId; ?>">
                                <?php endif; ?>
                                
                                <div class="form-group mb-3">
                                    <label for="admin-select">Destinataire:</label>
                                    <select class="form-control" id="admin-select" name="admin_id" required>
                                        <option value="">-- Choisir un administrateur --</option>
                                        <?php foreach ($admins as $admin): ?>
                                        <option value="<?php echo $admin['id_empl']; ?>">
                                            <?php echo htmlspecialchars($admin['prenom_empl'] . ' ' . $admin['nom_empl'] . ' (' . $admin['matricule'] . ')'); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label for="message-subject">Sujet:</label>
                                    <input type="text" class="form-control" id="message-subject" name="message_subject" value="<?php echo $notification ? 'RE: ' . substr($notification['message'], 0, 50) . '...' : ''; ?>" required>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label for="message-content">Message:</label>
                                    <textarea class="form-control" id="message-content" name="message_content" rows="6" required><?php 
                                    if ($notification) {
                                        echo "\n\n\n";
                                        echo "------------------------------------------------------------\n";
                                        echo "Message original:\n";
                                        echo $notification['message'];
                                        if ($notification['nom_doc']) {
                                            echo "\nDocument concerné: " . $notification['nom_doc'];
                                            echo "\nDate d'expiration: " . date('d/m/Y', strtotime($notification['date_expiration']));
                                        }
                                    }
                                    ?></textarea>
                                </div>
                                
                                <div class="form-group mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-2"></i> Envoyer le message
                                    </button>
                                    <a href="<?php echo $notificationId ? 'user_notification_detail.php?id=' . $notificationId : 'user_messages.php'; ?>" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i> Retour
                                    </a>
                                </div>
                            </form>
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
            
            // Soumission du formulaire
            $('#contact-form').submit(function(e) {
                e.preventDefault();
                
                const form = $(this);
                const formData = form.serialize();
                
                $.ajax({
                    url: form.attr('action'),
                    type: form.attr('method'),
                    data: formData,
                    success: function(response) {
                        try {
                            const result = JSON.parse(response);
                            
                            if (result.success) {
                                alert('Message envoyé avec succès!');
                                window.location.href = 'user_messages.php';
                            } else {
                                alert(result.message || 'Erreur lors de l\'envoi du message');
                            }
                        } catch (e) {
                            alert('Erreur lors du traitement de la réponse');
                        }
                    },
                    error: function() {
                        alert('Erreur lors de l\'envoi du formulaire');
                    }
                });
            });
        });
    </script>
</div>
    </section>

<?php
 include('footU.php');
?>