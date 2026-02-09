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
                  



// Récupérer les données pour les filtres
$sql_villes = "SELECT id_ville, nom_ville FROM VILLE ORDER BY nom_ville";
$stmt_villes = $conn->prepare($sql_villes);
$stmt_villes->execute();
$result_villes = $stmt_villes->fetchAll(PDO::FETCH_ASSOC);

$sql_services = "SELECT id_service, nom_service FROM SERVICE ORDER BY nom_service";
$stmt_services = $conn->prepare($sql_services);
$stmt_services->execute();
$result_services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);

$sql_grades = "SELECT DISTINCT grade FROM EMPLOYE WHERE grade IS NOT NULL ORDER BY grade";
$stmt_grades = $conn->prepare($sql_grades);
$stmt_grades->execute();
$result_grades = $stmt_grades->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les fonctions distinctes
$sql_fonctions = "SELECT DISTINCT fonction_empl FROM EMPLOYE WHERE fonction_empl IS NOT NULL ORDER BY fonction_empl";
$stmt_fonctions = $conn->prepare($sql_fonctions);
$stmt_fonctions->execute();
$result_fonctions = $stmt_fonctions->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr" dir="ltr">
  <head>
    <meta charset="UTF-8" />
    <title>Liste des Employés</title>
    <link rel="stylesheet" href="style.css" />
    <!-- Boxicons CDN Link -->
    <link
      href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css"
      rel="stylesheet"
    />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
     <style>
        .photo_profile {
  display: flex;
  align-items: center;
  background: #F5F6FA;
  border: 2px solid #EFEEF1;
  border-radius: 6px;
  height: 50px;
  min-width: 90px;
  padding: 0 15px 0 2px;
  justify-content: center;
}
.photo_profile img {
  height: 40px;
  width: 40px;
  border-radius: 50%;  /* Rend l'image circulaire */
  object-fit: cover;   /* Assure que l'image remplit bien le cercle */
  margin-right: 10px;
  border: 2px solid #5D5CDE;  /* Ajoute une bordure colorée */
}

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
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.3s, transform 0.3s;
        }
        
        .custom-toast.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Styles pour la section de filtrage */
        .filter-section {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .filter-section h4 {
            color: rgb(8, 100, 131);
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        
        .filter-button {
            background-color: rgb(8, 100, 131);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.2s;
        }
        
        .filter-button:hover {
            background-color: rgb(6, 80, 105);
        }
        
        .reset-button {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            margin-right: 10px;
            transition: background-color 0.2s;
        }
        
        .reset-button:hover {
            background-color: #5a6268;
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
          <a href="employe.php" class="active">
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
          <span class="dashboard">Liste des Employés</span>
        </div>
        <div class="search-box">
          <input type="text" id="searchInput" onkeyup="filtrerTableau()" placeholder="Recherche..." />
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
          <!-- Image de profil circulaire -->
          <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil">
          <span class="admin_name"><?php echo htmlspecialchars($nomUtilisateur); ?></span>
          
        </div>

      </nav>

<div class="home-content">
<div class="container">
    <h3 class="text-center mb-4" style="color: rgb(8, 100, 131); font-size: 50px; font-weight: bold;">
        LISTE DES EMPLOYÉS
    </h3>

    <!-- Section de filtrage -->
    <div class="filter-section">
        <h4><i class="fas fa-filter me-2"></i>Filtres</h4>
        <form id="filterForm">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="filter_nom">Nom</label>
                    <input type="text" id="filter_nom" class="form-control" placeholder="Filtrer par nom...">
                </div>
                <div class="filter-group">
                    <label for="filter_prenom">Prénom</label>
                    <input type="text" id="filter_prenom" class="form-control" placeholder="Filtrer par prénom...">
                </div>
                <div class="filter-group">
                    <label for="filter_genre">Genre</label>
                    <select id="filter_genre" class="form-select">
                        <option value="">Tous</option>
                        <option value="M">Masculin</option>
                        <option value="F">Féminin</option>
                    </select>
                </div>
            </div>
            <div class="filter-row">
                <div class="filter-group">
                    <label for="filter_grade">Grade</label>
                    <select id="filter_grade" class="form-select">
                        <option value="">Tous les grades</option>
                        <?php foreach($result_grades as $grade): ?>
                            <option value="<?php echo $grade['grade']; ?>"><?php echo $grade['grade']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="filter_fonction">Fonction</label>
                    <select id="filter_fonction" class="form-select">
                        <option value="">Toutes les fonctions</option>
                        <?php foreach($result_fonctions as $fonction): ?>
                            <option value="<?php echo $fonction['fonction_empl']; ?>"><?php echo $fonction['fonction_empl']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="filter_ville">Ville</label>
                    <select id="filter_ville" class="form-select">
                        <option value="">Toutes les villes</option>
                        <?php foreach($result_villes as $ville): ?>
                            <option value="<?php echo $ville['nom_ville']; ?>"><?php echo $ville['nom_ville']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="filter_service">Service</label>
                    <select id="filter_service" class="form-select">
                        <option value="">Tous les services</option>
                        <?php foreach($result_services as $service): ?>
                            <option value="<?php echo $service['nom_service']; ?>"><?php echo $service['nom_service']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="text-end mt-3">
                <button type="button" id="resetFilters" class="reset-button">
                    <i class="fas fa-undo me-1"></i> Réinitialiser
                </button>
                <button type="button" id="applyFilters" class="filter-button">
                    <i class="fas fa-search me-1"></i> Appliquer les filtres
                </button>
            </div>
        </form>
    </div>

    <!-- Bouton "+ Nouvel Employé" bien à droite -->
    <div class="d-flex justify-content-end mb-3">
        <button onclick="window.location.href='newEmplye.php'" class="btn btn-lg" 
            style="background-color: rgb(8, 100, 131); color: white;">
            + Nouvel Employé
        </button>
    </div>

    <!-- Conteneur du tableau élargi -->
    <div class="table-responsive mx-auto" style="max-width: 100%;">
        <table id="dataTable" class="table table-striped table-bordered w-100 text-center">
            <thead style="background-color: rgb(8, 100, 131); color: white;">
                <tr>
                    <th>Id</th>
                    <th>Matricule</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Fonction</th>
                    <th>Nationalité</th>
                    <th>Genre</th>
                    <th>Date de Naissance</th>
                    <th>Date de Recrutement</th>
                    <th>Grade</th>
                    <th>Profile</th>
                    <th>Ville</th>
                    <th>Service</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Connexion à la base de données
                try {
                    // Récupérer les employés avec les noms des villes et services
                    $query = "SELECT e.*, v.nom_ville, s.nom_service 
                              FROM EMPLOYE e
                              LEFT JOIN VILLE v ON e.id_ville = v.id_ville
                              LEFT JOIN SERVICE s ON e.id_service = s.id_service
                              ORDER BY e.nom_empl";
                    $stmt = $conn->prepare($query);
                    $stmt->execute();
                    $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch(PDOException $e) {
                    echo "Erreur: " . $e->getMessage();
                }
                ?>

                <?php foreach ($employes as $employe): ?>
                    <tr>
                        <td><?= $employe['id_empl']; ?></td>
                        <td class="matricule"><?= htmlspecialchars($employe['matricule']); ?></td>
                        <td class="nom"><?= htmlspecialchars($employe['nom_empl']); ?></td>
                        <td class="prenom"><?= htmlspecialchars($employe['prenom_empl']); ?></td>
                        <td class="fonction"><?= htmlspecialchars($employe['fonction_empl']); ?></td>
                        <td class="nationalite"><?= htmlspecialchars($employe['nationalité']); ?></td>
                        <td class="genre"><?= htmlspecialchars($employe['genre_empl']); ?></td>
                        <td class="date_naissance"><?= htmlspecialchars($employe['date_naissance']); ?></td>
                        <td class="date_recrutement"><?= htmlspecialchars($employe['date_recrutement']); ?></td>
                        <td class="grade"><?= htmlspecialchars($employe['grade']); ?></td>
                        <td class="photo_profile">
                            <img src="<?= htmlspecialchars($employe['photo_profile']); ?>" 
                                 alt="Photo de profil" 
                                 onerror="this.src='assets/img/female_default.jpg'">
                            <span style="display: none;"><?= htmlspecialchars($employe['photo_profile']); ?></span>
                        </td>
                        <td class="ville"><?= htmlspecialchars($employe['nom_ville']); ?></td>
                        <td class="service"><?= htmlspecialchars($employe['nom_service']); ?></td>
                        <td class="actions">
                            <button class="btn btn-primary btn-sm btnEdit" data-bs-toggle="modal" data-bs-target="#editModal">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-danger btn-sm btnDelete" data-id="<?= $employe['id_empl']; ?>">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal de modification -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">Modifier Employé</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editForm">
                    <input type="hidden" id="edit_id" name="id_empl">
                    
                    <div class="mb-3">
                        <label for="edit_matricule" class="form-label">Matricule</label>
                        <input type="text" class="form-control" id="edit_matricule" name="matricule" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="edit_nom" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="edit_nom" name="nom_empl" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_prenom" class="form-label">Prénom</label>
                        <input type="text" class="form-control" id="edit_prenom" name="prenom_empl" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_fonction" class="form-label">Fonction</label>
                        <input type="text" class="form-control" id="edit_fonction" name="fonction_empl" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_nationalite" class="form-label">Nationalité</label>
                        <input type="text" class="form-control" id="edit_nationalite" name="nationalité" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_genre" class="form-label">Genre</label>
                        <select class="form-control" id="edit_genre" name="genre_empl">
                            <option value="M">Masculin</option>
                            <option value="F">Feminin</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit_date_naissance" class="form-label">Date de Naissance</label>
                        <input type="date" class="form-control" id="edit_date_naissance" name="date_naissance" max="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_date_recrutement" class="form-label">Date de Recrutement</label>
                        <input type="date" class="form-control" id="edit_date_recrutement" name="date_recrutement" max="<?= date('Y-m-d'); ?>"  required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_grade" class="form-label">Grade</label>
                        <input type="text" class="form-control" id="edit_grade" name="grade" required>
                    </div>
                    

                    <div class="mb-3">
                        <label for="edit_ville" class="form-label">Ville</label>
                        <select class="form-control" id="edit_ville" name="id_ville" required>
                            <!-- Les options des villes seront chargées via PHP -->
                            <?php
                            foreach ($result_villes as $ville) {
                                echo "<option value=\"{$ville['id_ville']}\">{$ville['nom_ville']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit_service" class="form-label">Service</label>
                        <select class="form-control" id="edit_service" name="id_service" required>
                            <!-- Les options des services seront chargées via PHP -->
                            <?php
                            foreach ($result_services as $service) {
                                echo "<option value=\"{$service['id_service']}\">{$service['nom_service']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Sauvegarder</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="deleteModalLabel">Confirmer la Suppression</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Voulez-vous vraiment supprimer cet employé ?</p>
        <input type="hidden" id="delete_id">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-danger" id="confirmDelete">Supprimer</button>
      </div>
    </div>
  </div>
</div>

<!-- JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
   document.addEventListener("DOMContentLoaded", function () {
    // Fonction pour appliquer les filtres
    function applyFilters() {
        const nom = document.getElementById("filter_nom").value.toUpperCase();
        const prenom = document.getElementById("filter_prenom").value.toUpperCase();
        const genre = document.getElementById("filter_genre").value.toUpperCase();
        const grade = document.getElementById("filter_grade").value.toUpperCase();
        const fonction = document.getElementById("filter_fonction").value.toUpperCase();
        const ville = document.getElementById("filter_ville").value.toUpperCase();
        const service = document.getElementById("filter_service").value.toUpperCase();
        
        const rows = document.querySelectorAll("#dataTable tbody tr");
        
        rows.forEach(row => {
            let displayRow = true;
            const nomCell = row.querySelector(".nom").textContent.toUpperCase();
            const prenomCell = row.querySelector(".prenom").textContent.toUpperCase();
            const genreCell = row.querySelector(".genre").textContent.toUpperCase();
            const gradeCell = row.querySelector(".grade").textContent.toUpperCase();
            const fonctionCell = row.querySelector(".fonction").textContent.toUpperCase();
            const villeCell = row.querySelector(".ville").textContent.toUpperCase();
            const serviceCell = row.querySelector(".service").textContent.toUpperCase();
            
            // Appliquer les filtres
            if (nom && !nomCell.includes(nom)) displayRow = false;
            if (prenom && !prenomCell.includes(prenom)) displayRow = false;
            if (genre && genreCell !== genre) displayRow = false;
            if (grade && gradeCell !== grade) displayRow = false;
            if (fonction && !fonctionCell.includes(fonction)) displayRow = false;
            if (ville && villeCell !== ville) displayRow = false;
            if (service && serviceCell !== service) displayRow = false;
            
            // Afficher ou masquer la ligne
            row.style.display = displayRow ? "" : "none";
        });
    }
    
    // Réinitialiser les filtres
    function resetFilters() {
        document.getElementById("filter_nom").value = "";
        document.getElementById("filter_prenom").value = "";
        document.getElementById("filter_genre").value = "";
        document.getElementById("filter_grade").value = "";
        document.getElementById("filter_fonction").value = "";
        document.getElementById("filter_ville").value = "";
        document.getElementById("filter_service").value = "";
        
        // Afficher toutes les lignes
        const rows = document.querySelectorAll("#dataTable tbody tr");
        rows.forEach(row => {
            row.style.display = "";
        });
    }
    
    // Événements pour les filtres
    document.getElementById("applyFilters").addEventListener("click", applyFilters);
    document.getElementById("resetFilters").addEventListener("click", resetFilters);
    
    // Événement pour la recherche globale
    document.getElementById("searchInput").addEventListener("keyup", function() {
        const searchTerm = this.value.toUpperCase();
        const rows = document.querySelectorAll("#dataTable tbody tr");
        
        rows.forEach(row => {
            const cells = row.getElementsByTagName("td");
            let found = false;
            
            for (let i = 0; i < cells.length; i++) {
                const cellText = cells[i].textContent.toUpperCase();
                if (cellText.indexOf(searchTerm) > -1) {
                    found = true;
                    break;
                }
            }
            
            row.style.display = found ? "" : "none";
        });
    });

    // Gestion du modal d'édition
    document.querySelectorAll(".btnEdit").forEach(button => {
        button.addEventListener("click", function () {
            let row = this.closest("tr");

            document.getElementById("edit_id").value = row.cells[0].innerText;
            document.getElementById("edit_matricule").value = row.querySelector(".matricule").innerText;
            document.getElementById("edit_nom").value = row.querySelector(".nom").innerText;
            document.getElementById("edit_prenom").value = row.querySelector(".prenom").innerText;
            document.getElementById("edit_fonction").value = row.querySelector(".fonction").innerText;
            document.getElementById("edit_nationalite").value = row.querySelector(".nationalite").innerText;
            document.getElementById("edit_genre").value = row.querySelector(".genre").innerText;
            document.getElementById("edit_date_naissance").value = row.querySelector(".date_naissance").innerText;
            document.getElementById("edit_date_recrutement").value = row.querySelector(".date_recrutement").innerText;
            document.getElementById("edit_grade").value = row.querySelector(".grade").innerText;

            // Trouver l'ID de la ville correspondant au nom affiché
            const villeNom = row.querySelector(".ville").innerText;
            const villeSelect = document.getElementById("edit_ville");
            for (let i = 0; i < villeSelect.options.length; i++) {
                if (villeSelect.options[i].text === villeNom) {
                    villeSelect.selectedIndex = i;
                    break;
                }
            }

            // Trouver l'ID du service correspondant au nom affiché
            const serviceNom = row.querySelector(".service").innerText;
            const serviceSelect = document.getElementById("edit_service");
            for (let i = 0; i < serviceSelect.options.length; i++) {
                if (serviceSelect.options[i].text === serviceNom) {
                    serviceSelect.selectedIndex = i;
                    break;
                }
            }
        });
    });

    // Soumission du formulaire d'édition
    document.getElementById("editForm").addEventListener("submit", function (e) {
        e.preventDefault(); // Empêche le rechargement de la page

        let formData = new FormData(this);

        fetch("updateEmpl.php", {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let rows = document.querySelectorAll("tbody tr");
                let row = null;

                rows.forEach(r => {
                    if (r.cells[0].innerText.trim() === formData.get("id_empl")) {
                        row = r;
                    }
                });

                if (row) {
                    row.querySelector(".nom").innerText = formData.get("nom_empl");
                    row.querySelector(".prenom").innerText = formData.get("prenom_empl");
                    row.querySelector(".fonction").innerText = formData.get("fonction_empl");
                    row.querySelector(".nationalite").innerText = formData.get("nationalité");
                    row.querySelector(".genre").innerText = formData.get("genre_empl");
                    row.querySelector(".date_naissance").innerText = formData.get("date_naissance");
                    row.querySelector(".date_recrutement").innerText = formData.get("date_recrutement");
                    row.querySelector(".grade").innerText = formData.get("grade");

                    // Mettre à jour le nom de la ville et du service
                    const villeSelect = document.getElementById("edit_ville");
                    const serviceSelect = document.getElementById("edit_service");
                    const villeOption = villeSelect.options[villeSelect.selectedIndex];
                    const serviceOption = serviceSelect.options[serviceSelect.selectedIndex];
                    
                    row.querySelector(".ville").innerText = villeOption.text;
                    row.querySelector(".service").innerText = serviceOption.text;
                }
                alert("Information mise à jour avec succès");
                // Fermer le modal
                const modal = bootstrap.Modal.getInstance(document.getElementById("editModal"));
                modal.hide();
            } else {
                alert("Erreur : " + data.message);
            }
        })
        .catch(error => console.error("Erreur AJAX :", error));
    });

    // Gestion de la suppression
    let deleteId = null;

    // Quand on clique sur le bouton supprimer
    document.querySelectorAll(".btnDelete").forEach(button => {
        button.addEventListener("click", function() {
            deleteId = this.dataset.id;
            document.getElementById("delete_id").value = deleteId;
            const modal = new bootstrap.Modal(document.getElementById("deleteModal"));
            modal.show();
        });
    });

    // Confirmation de suppression
    document.getElementById("confirmDelete").addEventListener("click", function() {
        if (!deleteId) return;

        fetch("deleteEmpl.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `id=${deleteId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === "success") {
                // Supprimer la ligne du tableau en temps réel
                document.querySelector(`button[data-id='${deleteId}']`).closest("tr").remove();
                alert("L'employé a été supprimé avec succès !");
                // Fermer le modal
                const modalElement = document.getElementById("deleteModal");
                const modalInstance = bootstrap.Modal.getInstance(modalElement);
                modalInstance.hide();
            } else {
                alert("Erreur lors de la suppression !");
            }
        })
        .catch(error => console.error("Erreur:", error));
    });

    
});
</script>
   
</div>
    </section>

    <?php 
       include('foot.php');
    ?>