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

// Trouver l'administrateur du système
$query = "SELECT id_empl, matricule, nom_empl, prenom_empl, photo_profile 
          FROM EMPLOYE 
          WHERE type_compte = 'Admin' OR id_empl = 1 
          ORDER BY type_compte DESC, id_empl ASC
          LIMIT 1"; // Prendre le premier admin trouvé
$stmt = $conn->prepare($query);
$stmt->execute();
$admin = $stmt->fetch();

// Si aucun admin n'est trouvé, définir un admin par défaut (id=1)
if (!$admin) {
    $admin = [
        'id_empl' => 1,
        'matricule' => 'ADM001',
        'nom_empl' => 'Administrateur',
        'prenom_empl' => 'Système',
        'photo_profile' => 'assets/img/default.jpg'
    ];
}

$adminId = $admin['id_empl'];

// Récupérer les conversations (juste avec l'admin)
$query = "SELECT 
            m.id_message,
            m.contenu,
            m.date_envoi,
            m.est_lu,
            (m.id_empl_expediteur = :id_util) as is_sent_by_me,
            (SELECT COUNT(*) FROM MESSAGE 
             WHERE id_empl_destinataire = :id_util 
             AND id_empl_expediteur = :admin_id 
             AND est_lu = 0) as unread_count
          FROM MESSAGE m
          WHERE (m.id_empl_expediteur = :id_util AND m.id_empl_destinataire = :admin_id)
             OR (m.id_empl_expediteur = :admin_id AND m.id_empl_destinataire = :id_util)
          ORDER BY m.date_envoi DESC
          LIMIT 1"; // Prendre seulement le dernier message
            
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_util', $userId);
$stmt->bindParam(':admin_id', $adminId);
$stmt->execute();
$lastMessage = $stmt->fetch();

// Récupérer tous les messages de la conversation avec l'admin si nécessaire
$conversationMessages = [];
if ($lastMessage) {
    // Récupérer tous les messages de la conversation
    $query = "SELECT 
                m.*,
                (m.id_empl_expediteur = :id_util) as is_sent_by_me
              FROM 
                MESSAGE m
              WHERE 
                (m.id_empl_expediteur = :id_util AND m.id_empl_destinataire = :admin_id)
                OR
                (m.id_empl_expediteur = :admin_id AND m.id_empl_destinataire = :id_util)
              ORDER BY 
                m.date_envoi ASC";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_util', $userId);
    $stmt->bindParam(':admin_id', $adminId);
    $stmt->execute();
    $conversationMessages = $stmt->fetchAll();
    
    // Marquer les messages non lus comme lus
    $query = "UPDATE MESSAGE 
              SET est_lu = 1 
              WHERE id_empl_expediteur = :admin_id 
              AND id_empl_destinataire = :id_util 
              AND est_lu = 0";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':admin_id', $adminId);
    $stmt->bindParam(':id_util', $userId);
    $stmt->execute();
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
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Messages - ASECNA</title>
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
        
        /* Styles pour la notification */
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
            background-color: rgba(8, 100, 131, 0.1);
            margin-left: auto;
            border-bottom-right-radius: 4px;
            color: var(--primary-color);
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
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: rgb(7, 85, 110);
            border-color: rgb(7, 85, 110);
        }
        
        .nav-link.active {
            background-color: var(--primary-color) !important;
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
          <a href="stageForm.php">
            <i class="fas fa-certificate"></i>
            <span class="links_name">Stage</span>
          </a>
        </li>
            <li>
                <a href="gestion_messages.php" class="active">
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
        <nav>
            <div class="sidebar-button">
                <i class="bx bx-menu sidebarBtn"></i>
                <span class="dashboard">Messagerie</span>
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
            <div class="container-fluid py-4">
                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header primary-bg text-white">
                                <h5 class="mb-0">Contact Administration</h5>
                            </div>
                            <div class="card-body p-0">
                                <!-- Liste des conversations (juste l'admin) -->
                                <div class="conversations-container p-2">
                                    <div class="conversation-item active">
                                        <div class="avatar">
                                            <?php echo strtoupper(substr($admin['prenom_empl'], 0, 1)); ?>
                                        </div>
                                        <div class="details">
                                            <div class="name">
                                                <?php echo htmlspecialchars($admin['prenom_empl'] . ' ' . $admin['nom_empl']); ?>
                                            </div>
                                            <div class="preview">
                                                <?php 
                                                if ($lastMessage) {
                                                    if ($lastMessage['is_sent_by_me']) {
                                                        echo "Vous: ";
                                                    }
                                                    echo htmlspecialchars(substr($lastMessage['contenu'], 0, 50)) . 
                                                        (strlen($lastMessage['contenu']) > 50 ? '...' : '');
                                                } else {
                                                    echo "Aucun message. Démarrer une conversation...";
                                                }
                                                ?>
                                            </div>
                                        </div>
                                        <div class="message-meta">
                                            <?php if ($lastMessage): ?>
                                            <div class="time">
                                                <?php
                                                $date = new DateTime($lastMessage['date_envoi']);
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
                                            <?php if ($lastMessage['unread_count'] > 0): ?>
                                            <div class="unread-badge">
                                                <?php echo $lastMessage['unread_count']; ?>
                                            </div>
                                            <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <div class="card">
                            <!-- En-tête du contact -->
                            <div class="contact-header">
                                <div class="contact-info">
                                    <div class="contact-avatar">
                                        <?php echo strtoupper(substr($admin['prenom_empl'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="contact-name">
                                            <?php echo htmlspecialchars($admin['prenom_empl'] . ' ' . $admin['nom_empl']); ?>
                                        </div>
                                        <div class="contact-matricule">
                                            Matricule: <?php echo htmlspecialchars($admin['matricule']); ?>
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
                                    echo '<p>Commencez à discuter maintenant avec l\'administration</p>';
                                    echo '</div>';
                                }
                                ?>
                            </div>
                            
                            <!-- Saisie de message -->
                            <div class="message-input-container">
                                <form id="message-form">
                                    <input type="hidden" name="recipient_id" value="<?php echo $admin['id_empl']; ?>">
                                    <div class="input-group">
                                        <textarea class="form-control" name="message" rows="2" placeholder="Écrivez votre message..." required></textarea>
                                        <button class="btn primary-bg text-white" type="submit">
                                            <i class="fas fa-paper-plane"></i>
                                        </button>
                                    </div>
                                </form>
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
            // Toggle de la sidebar
            $('.sidebarBtn').click(function() {
                $('.sidebar').toggleClass("active");
                if($('.sidebar').hasClass("active")) {
                    $('.sidebarBtn').removeClass("bx-menu").addClass("bx-menu-alt-right");
                } else {
                    $('.sidebarBtn').removeClass("bx-menu-alt-right").addClass("bx-menu");
                }
            });
            
            // Toggle des notifications
            $('#notification-container').click(function(e) {
                $('#notification-dropdown').toggleClass('show');
                e.stopPropagation();
            });
            
            // Fermer les notifications si on clique ailleurs
            $(document).click(function(e) {
                if (!$(e.target).closest('#notification-container').length) {
                    $('#notification-dropdown').removeClass('show');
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
                    error: function(xhr, status, error) {
    console.error("Statut de l'erreur:", status);
    console.error("Message d'erreur:", error);
    console.error("Réponse du serveur:", xhr.responseText);
    
    alert('Erreur lors de la communication avec le serveur.\nConsultez la console pour plus de détails.');
},
                    complete: function() {
                        // Réactiver le bouton d'envoi
                        submitBtn.prop('disabled', false);
                    }
                });
            });
            
            // Recherche dans les messages
            $('#messageSearch').keyup(function() {
                const searchTerm = $(this).val().toLowerCase().trim();
                
                if (searchTerm.length > 0) {
                    $('.message-bubble').each(function() {
                        const text = $(this).text().toLowerCase();
                        $(this).toggle(text.indexOf(searchTerm) > -1);
                    });
                    
                    // Remettre les séparateurs de date visibles si au moins un message est visible
                    $('.date-divider').each(function() {
                        const nextMessages = $(this).nextUntil('.date-divider', '.message-bubble:visible');
                        $(this).toggle(nextMessages.length > 0);
                    });
                } else {
                    // Afficher tous les messages
                    $('.message-bubble, .date-divider').show();
                }
            });
        });
    </script>
</body>
</html>