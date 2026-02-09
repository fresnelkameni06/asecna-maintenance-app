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

// Fonction pour vérifier si un document expire dans moins d'un an
function expirationProche($dateExpiration) {
    $aujourdhui = new DateTime();
    $dateExp = new DateTime($dateExpiration);
    $difference = $aujourdhui->diff($dateExp);
    
    // Si la date est déjà passée
    if ($dateExp < $aujourdhui) {
        return 'expiré';
    }
    
    // Si la date est dans moins d'un an
    if ($difference->y < 1) {
        return 'bientôt';
    }
    
    return 'valide';
}

// Fonction pour formater une date
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}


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


// Récupérer les employés pour le sélecteur
$query = "SELECT id_empl, matricule, nom_empl, prenom_empl FROM EMPLOYE ORDER BY nom_empl, prenom_empl";
$stmt = $conn->prepare($query);
$stmt->execute();
$employes = $stmt->fetchAll();

// Compter le nombre total de documents et d'employés
$query = "SELECT COUNT(*) AS nb_documents FROM DOCUMENT";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbDocuments = $stmt->fetch()['nb_documents'];

$query = "SELECT COUNT(*) AS nb_employes FROM EMPLOYE";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbEmployes = $stmt->fetch()['nb_employes'];

// Compter les documents qui expirent bientôt
$query = "SELECT COUNT(*) AS nb_expirations FROM DOCUMENT 
          WHERE date_expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 YEAR)";
$stmt = $conn->prepare($query);
$stmt->execute();
$nbExpirations = $stmt->fetch()['nb_expirations'];

// Récupérer les documents récents
$query = "SELECT d.id_doc, d.nom_doc, d.date_expiration, e.nom_empl, e.prenom_empl 
          FROM DOCUMENT d 
          JOIN EMPLOYE e ON d.id_empl = e.id_empl 
          ORDER BY d.date_upload DESC LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->execute();
$documentsRecents = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Gestion des Documents - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
        /* Styles supplémentaires */
        /* Styles pour la cloche de notification */
        /* Styles pour les documents en alerte */
.document-status-expired {
    color: #f44336;
    font-weight: bold;
}

.document-status-expiring {
    color: #ff9800;
    font-weight: bold;
}

.document-status-valid {
    color: #4CAF50;
}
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
          <a href="gestion_documents.php" class="active">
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
            <a href="gestion_messages.php" >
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
                <span class="dashboard">Gestion documents</span>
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
            <!-- Dashboard -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <h2>Gestion des Documents</h2>
                </div>
            </div>

          

            <!-- Recherche d'employé par matricule -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">Recherche d'employé</div>
                        <div class="card-body">
                            <form id="select-employee-form">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group">
                                            <label for="matricule-input">Saisissez le matricule :</label>
                                            <input type="text" class="form-control" id="matricule-input" name="matricule" placeholder="Entrez le matricule">
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-group">
                                            <label for="employee-name-display">Nom de l'employé :</label>
                                            <input type="text" class="form-control" id="employee-name-display" readonly>
                                            <input type="hidden" id="employee-id-hidden" name="employee_id">
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulaire d'ajout de document (masqué par défaut) -->
            <div id="document-form-container" style="display: none;">
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">Ajouter un document</div>
                            <div class="card-body">
                                <form id="document-form" action="ajouter_document.php" method="post" enctype="multipart/form-data">
                                    <input type="hidden" id="form-employee-id" name="employee_id" value="">
                                    
                                    <div class="form-group mb-3">
                                        <label for="document-name">Nom du document :</label>
                                        <input type="text" class="form-control" id="document-name" name="document_name" required>
                                    </div>
                                    
                                    <div class="form-group mb-3">
                                        <label for="document-file">Fichier :</label>
                                        <input type="file" class="form-control" id="document-file" name="document_file" required>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label for="document-delivery-date">Date de délivrance :</label>
                                                <input type="date" class="form-control" id="document-delivery-date" name="delivery_date" max="<?= date('Y-m-d'); ?>" required>

                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label for="document-expiry-date">Date d'expiration :</label>
                                                <input type="date" class="form-control" id="document-expiry-date" name="expiry_date" min="<?= date('Y-m-d'); ?>"required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" id="submit-button" class="btn btn-primary">Enregistrer</button>

                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Liste des documents de l'employé (masquée par défaut) -->
            <div id="employee-documents-container" style="display: none;">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">Documents de l'employé</div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Nom</th>
                                                <th>Date de délivrance</th>
                                                <th>Date d'expiration</th>
                                                <th>État</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="employee-documents">
                                            <!-- Les documents seront chargés ici via AJAX -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Toast container -->
            <div class="toast-container"></div>
        </div>
    </div>
    </section>
    
    <!-- Modal de modification de document -->
    <div class="modal fade" id="editDocumentModal" tabindex="-1" aria-labelledby="editDocumentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editDocumentModalLabel">Modifier le document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="edit-document-form">
                        <input type="hidden" id="edit-document-id" name="document_id">
                        
                        <div class="form-group mb-3">
                            <label for="edit-document-name">Nom du document :</label>
                            <input type="text" class="form-control" id="edit-document-name" name="document_name" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="edit-document-delivery-date">Date de délivrance :</label>
                                    <input type="date" class="form-control" id="edit-document-delivery-date" name="delivery_date" max="<?= date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="edit-document-expiry-date">Date d'expiration :</label>
                                    <input type="date" class="form-control" id="edit-document-expiry-date" name="expiry_date" min="<?= date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="save-document-changes">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>
    
   <!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    $(document).ready(function() {
    // Basculer la sidebar
    $('.sidebarBtn').click(function() {
        $('.sidebar').toggleClass("active");
    });
    
    // Fonction pour afficher un toast
    function showToast(message, type = 'success') {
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
                    <button type="button" class="btn-close m-2" onclick="$(this).parent().fadeOut()"></button>
                </div>
            </div>
        `;
        
        const $toast = $(toast);
        toastContainer.append($toast);
        
        // Supprimer le toast après 5 secondes
        setTimeout(function() {
            $toast.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    // Système de notifications pour documents - MODIFIÉ
    function checkDocumentExpirations() {
        console.log("Vérification des expirations des documents...");
        
        // Vérifier si c'est la première visite de cette session
        const isFirstVisit = sessionStorage.getItem('firstVisitDone') !== 'true';
        
        // Si ce n'est pas la première visite, on ne vérifie pas tous les documents
        if (!isFirstVisit) {
            console.log("Ce n'est pas la première visite, pas de vérification complète des documents");
            return;
        }
        
        // Marquer la première visite comme terminée
        sessionStorage.setItem('firstVisitDone', 'true');
        
        // Effectuer la vérification complète uniquement à la première visite
        $.ajax({
            url: 'verifier_expiration_documents.php',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    console.log("Vérification des documents terminée:", response);
                    
                    // Si de nouvelles notifications ont été créées, rafraîchir le compteur
                    if (response.notifications_created > 0) {
                        // Mettre à jour le compteur de notifications
                        const currentCount = parseInt($('.notification-badge').text()) || 0;
                        const newCount = currentCount + response.notifications_created;
                        
                        // Mettre à jour l'affichage du badge
                        if (newCount > 0) {
                            if ($('.notification-badge').length === 0) {
                                $('#notification-container .notification-icon').after('<span class="notification-badge">' + newCount + '</span>');
                            } else {
                                $('.notification-badge').text(newCount);
                            }
                        }
                        
                        // Afficher un toast pour informer l'utilisateur
                        showToast('Des documents arrivent à expiration ou sont expirés. Des notifications ont été créées.', 'warning');
                    }
                } else {
                    console.error("Erreur lors de la vérification des documents:", response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error("Erreur AJAX lors de la vérification des documents:", error);
                console.log("Statut:", status);
                console.log("Réponse:", xhr.responseText);
            }
        });
    }
    
    // Fonction pour vérifier uniquement le document spécifique - NOUVELLE FONCTION
    function checkNewDocumentExpiration(documentId) {
        console.log("Vérification du document spécifique ID:", documentId);
        
        $.ajax({
            url: 'verifier_document_specifique.php',
            type: 'GET',
            data: { document_id: documentId },
            dataType: 'json',
            success: function(response) {
                if (response.success && response.notification_created) {
                    console.log("Notification créée pour le document:", documentId);
                    
                    // Mettre à jour le compteur de notifications
                    const currentCount = parseInt($('.notification-badge').text()) || 0;
                    const newCount = currentCount + 1;
                    
                    // Mettre à jour l'affichage du badge
                    if (newCount > 0) {
                        if ($('.notification-badge').length === 0) {
                            $('#notification-container .notification-icon').after('<span class="notification-badge">' + newCount + '</span>');
                        } else {
                            $('.notification-badge').text(newCount);
                        }
                    }
                    
                    // Afficher un toast pour informer l'utilisateur
                    showToast('Document proche d\'expiration : une notification a été créée', 'warning');
                }
            }
        });
    }
    
    
    // Vérifier les expirations seulement au chargement initial de la page
    checkDocumentExpirations();
    
    // Gestion des notifications et messages
    $('#notification-container .notification-icon').click(function(e) {
        e.stopPropagation();
        $('#notification-dropdown').toggleClass('show');
    });
    
    // Fermer le dropdown quand on clique ailleurs sur la page
    $(document).click(function(e) {
        if (!$(e.target).closest('#notification-container').length) {
            $('#notification-dropdown').removeClass('show');
        }
    });
    
    // Gestion des onglets de notification
    $('.notification-tab').click(function() {
        $('.notification-tab').removeClass('active');
        $(this).addClass('active');
        
        const tab = $(this).data('tab');
        $('.notification-content').removeClass('active');
        $('#' + tab + '-content').addClass('active');
    });
    
    // Marquer une notification comme lue au clic
    $(document).on('click', '.notification-item[data-type="notification"]', function() {
        const notificationId = $(this).data('id');
        const notificationItem = $(this);
        
        $.ajax({
            url: 'marquer_notification_lue.php',
            type: 'POST',
            data: { notification_id: notificationId },
            success: function(response) {
                try {
                    const result = typeof response === 'string' ? JSON.parse(response) : response;
                    
                    if (result.success) {
                        // Retirer la classe unread
                        notificationItem.removeClass('unread');
                        notificationItem.find('.fw-bold').removeClass('fw-bold');
                        
                        // Mettre à jour le compteur
                        const currentCount = parseInt($('.notification-tab[data-tab="notifications"] .notification-tab-badge').text());
                        if (currentCount > 1) {
                            $('.notification-tab[data-tab="notifications"] .notification-tab-badge').text(currentCount - 1);
                        } else {
                            $('.notification-tab[data-tab="notifications"] .notification-tab-badge').remove();
                        }
                        
                        // Mettre à jour le compteur global
                        const globalCount = parseInt($('.notification-badge').text());
                        if (globalCount > 1) {
                            $('.notification-badge').text(globalCount - 1);
                        } else {
                            $('.notification-badge').remove();
                        }
                    }
                } catch (e) {
                    console.error("Erreur lors du traitement de la réponse:", e);
                }
            }
        });
    });
    
    // Gestion de la recherche d'employé par matricule
    $('#matricule-input').on('input', function() {
        const matricule = $(this).val().trim();
        
        if (matricule.length > 0) {
            // Rechercher l'employé par matricule
            $.ajax({
                url: 'rechercher_employe_par_matricule.php',
                type: 'GET',
                data: { matricule: matricule },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.employe) {
                        // Afficher les informations de l'employé
                        $('#employee-name-display').val(response.employe.prenom_empl + ' ' + response.employe.nom_empl);
                        $('#employee-id-hidden').val(response.employe.id_empl);
                        
                        // Afficher le formulaire et le conteneur de documents
                        $('#document-form-container').show();
                        $('#employee-documents-container').show();
                        
                        // Mettre à jour l'ID de l'employé dans le formulaire
                        $('#form-employee-id').val(response.employe.id_empl);
                        
                        // Charger les documents de l'employé
                        loadEmployeeDocuments(response.employe.id_empl);
                    } else {
                        // Effacer les informations de l'employé
                        $('#employee-name-display').val('');
                        $('#employee-id-hidden').val('');
                        
                        // Masquer le formulaire et le conteneur de documents
                        $('#document-form-container').hide();
                        $('#employee-documents-container').hide();
                    }
                },
                error: function() {
                    // Effacer les informations de l'employé
                    $('#employee-name-display').val('');
                    $('#employee-id-hidden').val('');
                    
                    // Masquer le formulaire et le conteneur de documents
                    $('#document-form-container').hide();
                    $('#employee-documents-container').hide();
                    
                    // Afficher un message d'erreur
                    alert('Erreur lors de la recherche de l\'employé');
                }
            });
        } else {
            // Effacer les informations de l'employé
            $('#employee-name-display').val('');
            $('#employee-id-hidden').val('');
            
            // Masquer le formulaire et le conteneur de documents
            $('#document-form-container').hide();
            $('#employee-documents-container').hide();
        }
    });
    
    // Vérification du nom de document lors de la saisie (pour le formulaire d'ajout)
    $('#document-name').on('blur', function() {
        const documentName = $(this).val().trim();
        const employeeId = $('#form-employee-id').val();
        
        if (documentName && employeeId) {
            // Vérifier si le nom existe déjà
            $.ajax({
                url: 'verifier_nom_document.php',
                type: 'GET',
                data: { document_name: documentName, employee_id: employeeId },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.exists) {
                        alert('Un document avec ce nom existe déjà pour cet employé. Veuillez choisir un autre nom.');
                        $('#document-name').addClass('is-invalid').focus();
                    } else {
                        $('#document-name').removeClass('is-invalid');
                    }
                }
            });
        }
    });
    
    // Validation de la date d'expiration (pour le formulaire d'ajout)
    $('#document-expiry-date').on('change', function() {
        const deliveryDate = $('#document-delivery-date').val();
        const expiryDate = $(this).val();
        
        if (deliveryDate && expiryDate && expiryDate <= deliveryDate) {
            alert('La date d\'expiration doit être postérieure à la date de délivrance.');
            $(this).val('');
        }
    });
    
    // Validation de la date de délivrance (pour le formulaire d'ajout)
    $('#document-delivery-date').on('change', function() {
        const deliveryDate = $(this).val();
        const expiryDate = $('#document-expiry-date').val();
        
        const today = new Date().toISOString().split('T')[0];
        if (deliveryDate > today) {
            alert('La date de délivrance ne peut pas être dans le futur.');
            $(this).val(today);
        }
        
        if (expiryDate && deliveryDate && expiryDate <= deliveryDate) {
            alert('La date d\'expiration doit être postérieure à la date de délivrance.');
            $('#document-expiry-date').val('');
        }
    });
    
    // Soumission du formulaire d'ajout de document - MODIFIÉ
    $('#document-form').submit(function(e) {
        e.preventDefault();
        
        const documentName = $('#document-name').val().trim();
        const employeeId = $('#form-employee-id').val();
        const deliveryDate = $('#document-delivery-date').val();
        const expiryDate = $('#document-expiry-date').val();
        
        // Vérification des dates
        const today = new Date().toISOString().split('T')[0];
        if (deliveryDate > today) {
            alert('La date de délivrance ne peut pas être dans le futur.');
            return false;
        }
        
        if (expiryDate <= deliveryDate) {
            alert('La date d\'expiration doit être postérieure à la date de délivrance.');
            return false;
        }
        
        // Vérifier d'abord si le nom existe déjà
        $.ajax({
            url: 'verifier_nom_document.php',
            type: 'GET',
            data: { document_name: documentName, employee_id: employeeId },
            dataType: 'json',
            success: function(response) {
                if (response.success && response.exists) {
                    alert('Un document avec ce nom existe déjà pour cet employé. Veuillez choisir un autre nom.');
                    $('#document-name').addClass('is-invalid').focus();
                } else {
                    // Nom disponible, on peut continuer avec l'ajout
                    const form = $('#document-form')[0];
                    const formData = new FormData(form);
                    
                    // Désactiver le bouton pendant la soumission
                    const submitBtn = $('#submit-button');
                    submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enregistrement...');
                    
                    $.ajax({
                        url: 'ajouter_document.php',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            try {
                                console.log("Réponse du serveur:", response);
                                
                                // Essayer de parser la réponse comme JSON
                                let result;
                                if (typeof response === 'string') {
                                    result = JSON.parse(response);
                                } else {
                                    result = response;
                                }
                                
                                if (result.success) {
                                    // Afficher un message de succès
                                    alert('Document ajouté avec succès!');
                                    
                                    // Réinitialiser le formulaire
                                    form.reset();
                                    
                                    // Forcer le rechargement des données du tableau
                                    const employeeId = $('#form-employee-id').val();
                                    
                                    // Faire une nouvelle requête AJAX pour obtenir les données actualisées
                                    $.ajax({
                                        url: 'charger_documents_employe.php',
                                        type: 'GET',
                                        data: { 
                                            employee_id: employeeId,
                                            _: new Date().getTime() // Paramètre anti-cache
                                        },
                                        cache: false,
                                        success: function(tableData) {
                                            // Mettre à jour directement le contenu du tableau
                                            $('#employee-documents').html(tableData);
                                            
                                            // Ajouter une animation pour montrer le changement
                                            $('#employee-documents-container').css('background-color', '#ffffcc')
                                                .delay(300)
                                                .animate({backgroundColor: 'transparent'}, 1000);
                                            
                                            // Réattacher les gestionnaires d'événements aux boutons
                                            attachButtonHandlers();
                                            
                                            // Vérifier seulement le nouveau document pour notification d'expiration
                                            if (result.document_id) {
                                                checkNewDocumentExpiration(result.document_id);
                                            }
                                        }
                                    });
                                } else {
                                    alert(result.message || 'Erreur lors de l\'ajout du document');
                                }
                            } catch (e) {
                                console.error("Erreur:", e);
                                alert('Erreur lors du traitement de la réponse du serveur');
                            }
                            
                            // Réactiver le bouton
                            submitBtn.prop('disabled', false).text('Enregistrer');
                        },
                        error: function(xhr, status, error) {
                            console.error("Erreur AJAX:", error);
                            alert('Erreur lors de la communication avec le serveur');
                            
                            // Réactiver le bouton
                            submitBtn.prop('disabled', false).text('Enregistrer');
                        }
                    });
                }
            },
            error: function() {
                alert('Erreur lors de la vérification du nom du document');
            }
        });
    });
    
    // Fonction pour attacher les gestionnaires d'événements aux boutons
    function attachButtonHandlers() {
        // Gestionnaire pour le bouton de visualisation
        $('#employee-documents').on('click', '.btn-view', function() {
            const docId = $(this).data('id');
            window.open('visualiser_document.php?id=' + docId, '_blank');
        });
        
        // Gestionnaire pour le bouton de téléchargement
        $('#employee-documents').on('click', '.btn-download', function() {
            const docId = $(this).data('id');
            window.location.href = 'telecharger_document.php?id=' + docId;
        });
        
        // Gestionnaire pour le bouton de modification
        $('#employee-documents').on('click', '.btn-edit', function() {
            const docId = $(this).data('id');
            const docName = $(this).data('name');
            const deliveryDate = $(this).data('delivery');
            const expiryDate = $(this).data('expiry');
            
            // Remplir le modal avec les informations du document
            $('#edit-document-id').val(docId);
            $('#edit-document-name').val(docName);
            $('#edit-document-delivery-date').val(deliveryDate);
            $('#edit-document-expiry-date').val(expiryDate);
            
            // Réinitialiser les classes d'erreur
            $('#edit-document-name').removeClass('is-invalid');
            
            // Afficher le modal
            var editModal = new bootstrap.Modal(document.getElementById('editDocumentModal'));
            editModal.show();
        });
    }
    
    // Validation de la date d'expiration (pour le modal)
    $('#edit-document-expiry-date').on('change', function() {
        const deliveryDate = $('#edit-document-delivery-date').val();
        const expiryDate = $(this).val();
        
        if (deliveryDate && expiryDate && expiryDate <= deliveryDate) {
            alert('La date d\'expiration doit être postérieure à la date de délivrance.');
            $(this).val('');
        }
    });
    
    // Validation de la date de délivrance (pour le modal)
    $('#edit-document-delivery-date').on('change', function() {
        const deliveryDate = $(this).val();
        const expiryDate = $('#edit-document-expiry-date').val();
        
        const today = new Date().toISOString().split('T')[0];
        if (deliveryDate > today) {
            alert('La date de délivrance ne peut pas être dans le futur.');
            $(this).val(today);
        }
        
        if (expiryDate && deliveryDate && expiryDate <= deliveryDate) {
            alert('La date d\'expiration doit être postérieure à la date de délivrance.');
            $('#edit-document-expiry-date').val('');
        }
    });
    
    // Vérification du nom de document lors de la saisie (pour le modal)
    $('#edit-document-name').on('blur', function() {
        const documentName = $(this).val().trim();
        const employeeId = $('#form-employee-id').val();
        const documentId = $('#edit-document-id').val();
        
        if (documentName && employeeId && documentId) {
            // Vérifier si le nom existe déjà pour un autre document
            $.ajax({
                url: 'verifier_nom_document.php',
                type: 'GET',
                data: { 
                    document_name: documentName, 
                    employee_id: employeeId,
                    document_id: documentId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.exists) {
                        alert('Un document avec ce nom existe déjà pour cet employé. Veuillez choisir un autre nom.');
                        $('#edit-document-name').addClass('is-invalid').focus();
                    } else {
                        $('#edit-document-name').removeClass('is-invalid');
                    }
                }
            });
        }
    });
    
    // Fonction pour charger les documents d'un employé
    function loadEmployeeDocuments(employeeId) {
        $.ajax({
            url: 'charger_documents_employe.php',
            type: 'GET',
            data: { employee_id: employeeId },
            success: function(response) {
                $('#employee-documents').html(response);
                
                // Attacher les gestionnaires d'événements aux boutons
                attachButtonHandlers();
            },
            error: function() {
                $('#employee-documents').html('<tr><td colspan="5" class="text-center">Erreur lors du chargement des documents</td></tr>');
            }
        });
    }
    
    // Gestionnaire pour les boutons de suppression (il faut l'attacher au document car le contenu est dynamique)
    $(document).on('click', '.btn-delete', function() {
        const docId = $(this).data('id');
        const row = $(this).closest('tr');
        
        if (confirm('Êtes-vous sûr de vouloir supprimer ce document ?')) {
            // Ajouter un effet visuel pendant la suppression
            row.css('opacity', '0.5');
            $(this).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');
            
            $.ajax({
                url: 'supprimer_document.php',
                type: 'POST',
                data: { document_id: docId },
                success: function(response) {
                    try {
                        console.log("Réponse de suppression:", response);
                        
                        // Essayer de parser la réponse comme JSON
                        let result;
                        if (typeof response === 'string') {
                            result = JSON.parse(response);
                        } else {
                            result = response;
                        }
                        
                        if (result.success) {
                            // Animation de suppression et retrait de la ligne
                            row.fadeOut(400, function() {
                                $(this).remove();
                                // Vérifier si le tableau est vide
                                if ($('#employee-documents tr').length === 0) {
                                    $('#employee-documents').html('<tr><td colspan="5" class="text-center">Aucun document trouvé</td></tr>');
                                }
                            });
                            
                            // Afficher un message de succès
                            alert('Document supprimé avec succès');
                        } else {
                            // Réinitialiser l'apparence de la ligne
                            row.css('opacity', '1');
                            $(this).html('<i class="fas fa-trash-alt"></i>');
                            
                            alert(result.message || 'Erreur lors de la suppression du document');
                        }
                    } catch (e) {
                        console.error("Erreur de parsing JSON:", e, "Réponse:", response);
                        
                        // Même en cas d'erreur, essayer de recharger le tableau
                        // car la suppression a peut-être réussi malgré l'erreur de parsing
                        const employeeId = $('#form-employee-id').val();
                        
                        $.ajax({
                            url: 'charger_documents_employe.php',
                            type: 'GET',
                            data: { 
                                employee_id: employeeId,
                                _: new Date().getTime() // Paramètre anti-cache
                            },
                            cache: false,
                            success: function(tableData) {
                                $('#employee-documents').html(tableData);
                                
                                // Réattacher les gestionnaires d'événements
                                attachButtonHandlers();
                            }
                        });
                        
                        alert('Le document a peut-être été supprimé, mais il y a eu une erreur dans la réponse');
                    }
                },
                error: function(xhr, status, error) {
                    console.error("Erreur AJAX:", status, error);
                    console.log("Réponse d'erreur:", xhr.responseText);
                    
                    // Réinitialiser l'apparence de la ligne
                    row.css('opacity', '1');
                    $(this).html('<i class="fas fa-trash-alt"></i>');
                    
                    alert('Erreur lors de la communication avec le serveur');
                }
            });
        }
    });
    
    // Enregistrer les modifications d'un document - MODIFIÉ
    $('#save-document-changes').click(function() {
        // Récupérer les valeurs du formulaire
        const documentId = $('#edit-document-id').val();
        const documentName = $('#edit-document-name').val().trim();
        const deliveryDate = $('#edit-document-delivery-date').val();
        const expiryDate = $('#edit-document-expiry-date').val();
        const employeeId = $('#form-employee-id').val();
        
        // Validation des dates
        const today = new Date().toISOString().split('T')[0];
        
        if (deliveryDate > today) {
            alert('La date de délivrance ne peut pas être dans le futur.');
            return;
        }
        
        if (expiryDate <= deliveryDate) {
            alert('La date d\'expiration doit être postérieure à la date de délivrance.');
            return;
        }
        
        // Vérifier d'abord si le nom existe déjà pour un autre document
        $.ajax({
            url: 'verifier_nom_document.php',
            type: 'GET',
            data: { 
                document_name: documentName, 
                employee_id: employeeId,
                document_id: documentId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success && response.exists) {
                    alert('Un document avec ce nom existe déjà pour cet employé. Veuillez choisir un autre nom.');
                    $('#edit-document-name').addClass('is-invalid').focus();
                } else {
                    // Nom disponible, on peut continuer avec la modification
                    // Soumettre les modifications
                    const saveBtn = $('#save-document-changes');
                    saveBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enregistrement...');
                    
                    $.ajax({
                        url: 'modifier_document.php',
                        type: 'POST',
                        data: {
                            document_id: documentId,
                            document_name: documentName,
                            delivery_date: deliveryDate,
                            expiry_date: expiryDate
                        },
                        success: function(response) {
                            try {
                                // Essayer de parser la réponse comme JSON
                                let result;
                                if (typeof response === 'string') {
                                    result = JSON.parse(response);
                                } else {
                                    result = response;
                                }
                                
                                if (result.success) {
                                    // Fermer le modal
                                    bootstrap.Modal.getInstance(document.getElementById('editDocumentModal')).hide();
                                    
                                    // Afficher un message de succès
                                    alert('Document modifié avec succès!');
                                    
                                    // Recharger la liste des documents
                                    const employeeId = $('#form-employee-id').val();
                                    
                                    $.ajax({
                                        url: 'charger_documents_employe.php',
                                        type: 'GET',
                                        data: { 
                                            employee_id: employeeId,
                                            _: new Date().getTime() // Paramètre anti-cache
                                        },
                                        cache: false,
                                        success: function(tableData) {
                                            // Mettre à jour directement le contenu du tableau
                                            $('#employee-documents').html(tableData);
                                            
                                            // Ajouter une animation pour montrer le changement
                                            $('#employee-documents-container').css('background-color', '#e0ffe0')
                                                .delay(300)
                                                .animate({backgroundColor: 'transparent'}, 1000);
                                            
                                            // Réattacher les gestionnaires d'événements
                                            attachButtonHandlers();
                                            
                                            // Vérifier uniquement le document modifié
                                            checkNewDocumentExpiration(documentId);
                                        }
                                    });
                                } else {
                                    alert(result.message || 'Erreur lors de la modification du document');
                                }
                            } catch (e) {
                                console.error("Erreur:", e);
                                alert('Erreur lors du traitement de la réponse du serveur');
                            }
                            
                            // Réactiver le bouton
                            saveBtn.prop('disabled', false).text('Enregistrer');
                        },
                        error: function(xhr, status, error) {
                            console.error("Erreur AJAX:", error);
                            alert('Erreur lors de la communication avec le serveur');
                            
                            // Réactiver le bouton
                            saveBtn.prop('disabled', false).text('Enregistrer');
                        }
                    });
                }
            },
            error: function() {
                alert('Erreur lors de la vérification du nom du document');
            }
        });
    });
    
    // Filtre de recherche
    $('#searchInput').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        
        // Filtrer les lignes de la table des documents
        $('#employee-documents tr').each(function() {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(searchTerm) > -1);
        });
    });
});
</script>

</div>
</section>
<?php 
       include('foot.php');
    ?>