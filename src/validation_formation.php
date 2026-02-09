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

// Vérifier si tous les paramètres nécessaires sont présents
if(empty($_GET['id_empl']) || empty($_GET['id_formation']) || empty($_GET['grade']) || 
   empty($_GET['id_ville']) || empty($_GET['nom_ville']) || 
   empty($_GET['id_service']) || empty($_GET['nom_service'])) {
    die("Paramètres manquants. Veuillez revenir à la page précédente.");
}

// Récupérer les paramètres
$employeeId = $_GET['id_empl'];
$formationId = $_GET['id_formation'];
$grade = $_GET['grade'];
$villeId = $_GET['id_ville'];
$villeName = $_GET['nom_ville'];
$serviceId = $_GET['id_service'];
$serviceName = $_GET['nom_service'];

// Récupérer les informations de l'employé
$query = "SELECT e.*, f.nom_formation, lf.date_debut, lf.date_deroulement, lf.lieu 
          FROM EMPLOYE e
          JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
          JOIN FORMATION f ON lf.id_formation = f.id_formation
          WHERE e.id_empl = :employee_id AND lf.id_formation = :formation_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':employee_id', $employeeId);
$stmt->bindParam(':formation_id', $formationId);
$stmt->execute();
$employee = $stmt->fetch();

// Traitement du formulaire de validation
$success = false;
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier si tous les champs nécessaires sont présents
    if (empty($_POST['numero_formation'])) {
        $errorMessage = "Le numéro de formation est obligatoire.";
    } else {
        $numeroFormation = $_POST['numero_formation'];
        $commentaire = isset($_POST['commentaire']) ? $_POST['commentaire'] : '';
        
        try {
            // Mettre à jour la formation
            $query = "UPDATE LIGNE_FORMATION 
                      SET statut = 'termine', 
                          numero_formation = :numero_formation, 
                          commentaire = :commentaire 
                      WHERE id_empl = :employee_id 
                      AND id_formation = :formation_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':numero_formation', $numeroFormation);
            $stmt->bindParam(':commentaire', $commentaire);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->bindParam(':formation_id', $formationId);
            $stmt->execute();
            
            // Créer une notification pour l'employé
            $message = "Votre formation \"" . $employee['nom_formation'] . "\" a été validée avec succès.";
            $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                      VALUES (:message, NOW(), 0, 'formation_validee', :employee_id)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':employee_id', $employeeId);
            $stmt->execute();
            
            $success = true;
        } catch (PDOException $e) {
            $errorMessage = "Erreur: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Validation de Formation - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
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
        
        /* Style pour les infos de l'employé */
        .employee-info {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        
        .employee-info h4 {
            color: var(--primary-color);
            margin-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
        }
        
        .info-item {
            margin-bottom: 15px;
        }
        
        .info-label {
            font-weight: 600;
            color: #495057;
        }
        
        .info-value {
            color: #212529;
        }
        
        /* Animation pour le succès */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
        
        /* Style pour le formulaire */
        .validation-form {
            background-color: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .validation-form h4 {
            color: var(--primary-color);
            margin-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(8, 100, 131, 0.25);
        }
        
        .success-message {
            background-color: #d1e7dd;
            color: #0f5132;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            opacity: 0;
            animation: fadeIn 0.5s ease forwards 0.3s;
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
          <a href="dashboard.php">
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
          <a href="maintenanciers_formations.php" class="active">
            <i class="fas fa-tools"></i>
            <span class="links_name">Maintenanciers</span>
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
            <span class="dashboard">Validation de Formation</span>
        </div>
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Recherche..." />
            <i class="bx bx-search" style="background:rgb(8, 100, 131);"></i>
        </div>
        
        <div class="notification position-relative" id="notification-container">
            <i class="bx bx-bell notification-icon"></i>
            <?php if ($nbNotifications > 0): ?>
            <span class="notification-badge"><?php echo $nbNotifications; ?></span>
            <?php endif; ?>
            <!-- Menu déroulant de notifications -->
            <div class="notification-dropdown" id="notification-dropdown">
                <div class="notification-header">
                    <span>Notifications</span>
                    <a href="marquer_notifications_lues.php">Tout marquer comme lu</a>
                </div>
                <div id="notification-list">
                    <?php
                    // Récupérer les notifications récentes non lues
                    $query = "SELECT n.id_notif, n.message, n.date_creation, n.est_lu, e.prenom_empl, e.nom_empl 
                              FROM NOTIFICATION n
                              JOIN EMPLOYE e ON n.id_empl = e.id_empl
                              WHERE n.id_empl = :user_id
                              ORDER BY n.est_lu ASC, n.date_creation DESC
                              LIMIT 5";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':user_id', $_SESSION['id_empl']);
                    $stmt->execute();
                    $notifications = $stmt->fetchAll();
                    
                    if (count($notifications) > 0) {
                        foreach ($notifications as $notif) {
                            $unreadClass = $notif['est_lu'] ? '' : 'unread';
                            echo '<div class="notification-item ' . $unreadClass . '" data-id="' . $notif['id_notif'] . '">';
                            echo '<div class="d-flex">';
                            echo '<div class="me-3">';
                            echo '<i class="fas fa-exclamation-triangle text-warning"></i>';
                            echo '</div>';
                            echo '<div>';
                            echo '<div class="' . ($notif['est_lu'] ? '' : 'fw-bold') . '">' . $notif['message'] . '</div>';
                            echo '<small class="text-muted">' . date('d/m/Y H:i', strtotime($notif['date_creation'])) . '</small>';
                            echo '</div>';
                            echo '</div>';
                            echo '</div>';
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
        <div class="container py-4">
            <!-- Fil d'Ariane -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="maintenanciers_formations.php">Maintenanciers</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Validation de formation</li>
                </ol>
            </nav>
            
            <?php if ($success): ?>
            <!-- Message de succès -->
            <div class="success-message mb-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle fa-2x me-3"></i>
                    <div>
                        <h5 class="mb-1">Formation validée avec succès!</h5>
                        <p class="mb-0">La formation a été marquée comme terminée et une notification a été envoyée à l'employé.</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($errorMessage)): ?>
            <!-- Message d'erreur -->
            <div class="alert alert-danger mb-4">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $errorMessage; ?>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-5">
                    <!-- Informations de l'employé -->
                    <div class="employee-info">
                        <h4><i class="fas fa-user-circle me-2"></i> Informations du maintenancier</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Matricule</div>
                                    <div class="info-value"><?php echo htmlspecialchars($employee['matricule']); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Nom complet</div>
                                    <div class="info-value"><?php echo htmlspecialchars($employee['prenom_empl'] . ' ' . $employee['nom_empl']); ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Grade</div>
                                    <div class="info-value"><?php echo htmlspecialchars($grade); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Ville</div>
                                    <div class="info-value"><?php echo htmlspecialchars($villeName); ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Service</div>
                                    <div class="info-value"><?php echo htmlspecialchars($serviceName); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Nationalité</div>
                                    <div class="info-value"><?php echo htmlspecialchars($employee['nationalité']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informations sur la formation -->
                    <div class="employee-info">
                        <h4><i class="fas fa-graduation-cap me-2"></i> Détails de la formation</h4>
                        <div class="info-item">
                            <div class="info-label">Nom de la formation</div>
                            <div class="info-value"><?php echo htmlspecialchars($employee['nom_formation']); ?></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Date de début</div>
                                    <div class="info-value"><?php echo date('d/m/Y', strtotime($employee['date_debut'])); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Date de fin</div>
                                    <div class="info-value"><?php echo date('d/m/Y', strtotime($employee['date_deroulement'])); ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Lieu</div>
                            <div class="info-value"><?php echo htmlspecialchars($employee['lieu']); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-7">
                    <?php if (!$success): ?>
                    <!-- Formulaire de validation -->
                    <div class="validation-form">
                        <h4><i class="fas fa-check-circle me-2"></i> Valider la formation</h4>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="numero_formation" class="form-label">Numéro de formation <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="numero_formation" name="numero_formation" placeholder="Entrez le numéro de la formation" required>
                                <div class="form-text">Ce numéro est obligatoire pour la validation.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="commentaire" class="form-label">Commentaire (optionnel)</label>
                                <textarea class="form-control" id="commentaire" name="commentaire" rows="3" placeholder="Ajoutez des commentaires concernant cette formation"></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-check-circle me-2"></i> Valider la formation
                                </button>
                                <a href="maintenanciers_formations.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i> Retour à la liste
                                </a>
                            </div>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="d-flex justify-content-center align-items-center h-100">
                        <div class="text-center">
                            <img src="assets/img/check.png" alt="Succès" class="img-fluid mb-3" style="max-width: 150px;">
                            <h4 class="primary-text">Formation validée avec succès!</h4>
                            <p class="text-muted mb-4">Le maintenancier a été notifié de la validation de sa formation.</p>
                            <div class="d-grid gap-2">
                                <a href="maintenanciers_formations.php" class="btn btn-primary">
                                    <i class="fas fa-list me-2"></i> Retour à la liste des formations
                                </a>
                                <a href="dashboard.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-home me-2"></i> Retour au tableau de bord
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
$(document).ready(function() {
    // Toggle de la sidebar
    $('.sidebarBtn').on('click', function() {
        $('.sidebar').toggleClass("active");
        if($('.sidebar').hasClass("active")) {
            $('.sidebarBtn').removeClass("bx-menu").addClass("bx-menu-alt-right");
        } else {
            $('.sidebarBtn').removeClass("bx-menu-alt-right").addClass("bx-menu");
        }
    });
    
    // Toggle des notifications
    $('.notification-icon').on('click', function(e) {
        $('#notification-dropdown').toggleClass('show');
        e.stopPropagation();
    });
    
    // Fermer les notifications si on clique ailleurs
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#notification-container').length) {
            $('#notification-dropdown').removeClass('show');
        }
    });
    
    <?php if ($success): ?>
    // Rediriger après 5 secondes en cas de succès
    setTimeout(function() {
        window.location.href = 'maintenanciers_formations.php';
    }, 5000);
    <?php endif; ?>
});
</script>

</body>
</html>