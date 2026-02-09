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
                  

// Fonction pour formater une date
function formatDate($date) {
    if (!$date) return 'N/A';
    return date('d/m/Y', strtotime($date));
}

// Récupérer la liste des employés avec le nombre de documents et de formations
$query = "SELECT 
            e.id_empl, 
            e.matricule, 
            e.nom_empl, 
            e.prenom_empl, 
            e.fonction_empl,
            e.date_recrutement,
            e.date_naissance,
            e.grade,
            e.nationalité,
            e.genre_empl,
            e.photo_profile,
            v.nom_ville,
            s.nom_service,
            COUNT(DISTINCT d.id_doc) AS documents_count,
            COUNT(DISTINCT lf.id_formation) AS formations_count
          FROM 
            EMPLOYE e
          LEFT JOIN 
            DOCUMENT d ON e.id_empl = d.id_empl
          LEFT JOIN
            LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
          LEFT JOIN
            VILLE v ON e.id_ville = v.id_ville
          LEFT JOIN
            SERVICE s ON e.id_service = s.id_service
          GROUP BY 
            e.id_empl
          ORDER BY 
            e.nom_empl, e.prenom_empl";

$stmt = $conn->prepare($query);
$stmt->execute();
$employes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Gestion des Employés - ASECNA</title>
    <link rel="stylesheet" href="style.css" />       
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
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
        
        .employee-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            height: 100%;
            max-width: 300px;
            margin: 0 auto;
        }
        
        .employee-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .employee-info {
            padding: 15px;
        }
        
        .employee-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgb(8, 100, 131);
        }
        
        .employee-initials {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background-color: rgb(8, 100, 131);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            border: 2px solid rgb(8, 100, 131);
        }
        
        .name-function {
            margin-left: 10px;
        }
        
        .detail-item {
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .employee-badge {
            display: inline-block;
            padding: 0.25em 0.6em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
            background-color: rgb(8, 100, 131);
            color: white;
        }
        
        .modal-header {
            background-color: rgb(8, 100, 131);
            color: white;
        }
        
        .bg-primary-custom {
            background-color: rgb(8, 100, 131) !important;
            color: white !important;
        }
        
        .text-primary-custom {
            color: rgb(8, 100, 131) !important;
        }
        
        .btn-primary-custom {
            background-color: rgb(8, 100, 131);
            color: white;
        }
        
        .btn-primary-custom:hover {
            background-color: rgb(6, 80, 105);
            color: white;
        }
        
        .section-title {
            color: rgb(8, 100, 131);
            border-bottom: 2px solid rgb(8, 100, 131);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        /* Pour le mode sombre */
        @media (prefers-color-scheme: dark) {
            .employee-card {
                background-color: #2d3748;
                border-color: #4a5568;
            }
            
            .employee-info {
                color: #e2e8f0;
            }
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
        </li >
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
          <a href="villeETservice1.php" >
            <i class="bx bxs-map"></i>
            <span class="links_name">Villes et unités</span>
          </a>
        </li>
        <li>
          <a href="accountUser.php" class="active">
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
                <span class="dashboard">Utilisateur</span>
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
                <!-- En-tête de la section -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <h2 class="section-title">Gestion des Employés</h2>
                    </div>
                </div>

                <!-- Grille des employés avec plus d'espace entre les cartes -->
                <div class="row g-4" id="employeeContainer">
                    <?php foreach($employes as $employe): ?>
                        <div class="col-md-6 col-lg-4 col-xl-3 employee-item">
                            <div class="employee-card">
                                <div class="employee-info">
                                    <div class="d-flex">
                                        <?php if(!empty($employe['photo_profile']) && file_exists($employe['photo_profile'])): ?>
                                            <img src="<?php echo htmlspecialchars($employe['photo_profile']); ?>" alt="Photo de <?php echo htmlspecialchars($employe['prenom_empl']); ?>" class="employee-avatar">
                                        <?php else: ?>
                                            <div class="employee-initials">
                                                <?php echo substr($employe['prenom_empl'], 0, 1) . substr($employe['nom_empl'], 0, 1); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="name-function">
                                            <h5 class="mb-1"><?php echo htmlspecialchars($employe['prenom_empl'] . ' ' . $employe['nom_empl']); ?></h5>
                                            <p class="text-primary-custom mb-0"><?php echo htmlspecialchars($employe['fonction_empl']); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <div class="detail-item">
                                            <span class="fw-bold me-2">Matricule :</span>
                                            <?php echo htmlspecialchars($employe['matricule']); ?>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <span class="fw-bold me-2">Date de recrutement :</span>
                                            <?php echo formatDate($employe['date_recrutement']); ?>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between mt-3">
                                            <div>
                                                <span class="employee-badge">
                                                    <i class="fas fa-file me-1"></i> <?php echo $employe['documents_count']; ?>
                                                </span>
                                            </div>
                                            <div>
                                                <span class="employee-badge">
                                                    <i class="fas fa-graduation-cap me-1"></i> <?php echo $employe['formations_count']; ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-3 text-center">
                                            <button class="btn btn-primary-custom btn-sm w-100" onclick="viewEmployeeDetails(<?php echo $employe['id_empl']; ?>)">
                                                <i class="fas fa-eye me-2"></i>Voir en détail
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if(count($employes) === 0): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-users text-muted" style="font-size: 48px;"></i>
                            <p class="mt-3 text-muted">Aucun employé trouvé</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal pour les détails d'un employé -->
    <div class="modal fade" id="employeeDetailsModal" tabindex="-1" aria-labelledby="employeeDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="employeeDetailsModalLabel">Détails de l'employé</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="employeeDetailsContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Chargement...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Basculer la sidebar
            $('.sidebarBtn').click(function() {
                $('.sidebar').toggleClass("active");
            });
            
            
            
            // Recherche d'employés
            $('#searchInput').on('input', function() {
                var searchTerm = $(this).val().toLowerCase();
                
                $('.employee-item').each(function() {
                    var employeeName = $(this).find('h5').text().toLowerCase();
                    var employeeFunction = $(this).find('.text-primary-custom').text().toLowerCase();
                    var employeeMatricule = $(this).find('.detail-item:eq(0)').text().toLowerCase();
                    
                    if (employeeName.includes(searchTerm) || 
                        employeeFunction.includes(searchTerm) || 
                        employeeMatricule.includes(searchTerm)) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
                
                // Afficher un message si aucun résultat
                if ($('.employee-item:visible').length === 0) {
                    if ($('#noResultsMessage').length === 0) {
                        $('#employeeContainer').append('<div id="noResultsMessage" class="col-12 text-center py-5"><i class="fas fa-search text-muted" style="font-size: 48px;"></i><p class="mt-3 text-muted">Aucun résultat trouvé pour "' + searchTerm + '"</p></div>');
                    }
                } else {
                    $('#noResultsMessage').remove();
                }
            });
            
           
        });
        
        // Fonction pour afficher les détails d'un employé
        function viewEmployeeDetails(employeeId) {
            var detailsModal = new bootstrap.Modal(document.getElementById('employeeDetailsModal'));
            detailsModal.show();
            
            // Charger les détails de l'employé via AJAX
            $.ajax({
                url: 'get_employee_details.php', // Vous devrez créer ce fichier
                type: 'GET',
                data: { id: employeeId },
                success: function(response) {
                    $('#employeeDetailsContent').html(response);
                },
                error: function() {
                    $('#employeeDetailsContent').html(`
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            Erreur lors du chargement des détails de l'employé.
                        </div>
                    `);
                }
            });
        }
    </script>
    <?php include('foot.php'); ?>
</body>
</html>