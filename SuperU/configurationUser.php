<?php
// Assurez-vous que la session est démarrée
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Connexion à la base de données
$servername = "localhost";
$username = "root";
$dbPassword = "";
$dbname = "gestion_qualifs";

$message = "";
$messageType = "";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $dbPassword);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer les données de l'employé connecté
    $stmt = $conn->prepare("SELECT e.*, v.nom_ville, s.nom_service 
                          FROM EMPLOYE e 
                          LEFT JOIN VILLE v ON e.id_ville = v.id_ville 
                          LEFT JOIN SERVICE s ON e.id_service = s.id_service 
                          WHERE e.id_empl = :id_empl");
    $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
    $stmt->execute();
    $employe = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $message = "Erreur de connexion à la base de données: " . $e->getMessage();
    $messageType = "danger";
}

// Traitement du formulaire de mise à jour du mot de passe
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Vérifier si le bouton "update_profile" a été cliqué
    if (isset($_POST['update_profile'])) {
        try {
            // Vérifier si un nouveau mot de passe a été saisi
            $nouveau_password = trim($_POST['nouveau_password']);
            $confirm_password = trim($_POST['confirm_password']);
            
            // Si un nouveau mot de passe a été fourni
            if (!empty($nouveau_password)) {
                // Vérifier si les mots de passe correspondent
                if ($nouveau_password !== $confirm_password) {
                    throw new Exception("Les mots de passe ne correspondent pas.");
                }
                
                // Hacher le nouveau mot de passe
                $hashed_password = password_hash($nouveau_password, PASSWORD_BCRYPT);
                
                // Mise à jour du mot de passe
                $sql = "UPDATE EMPLOYE SET password = :password WHERE id_empl = :id_empl";
                $stmt = $conn->prepare($sql);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
                $stmt->execute();
                
                $message = "Votre mot de passe a été mis à jour avec succès!";
                $messageType = "success";
            } else {
                $message = "Aucune modification effectuée.";
                $messageType = "info";
            }
            
        } catch(Exception $e) {
            $message = "Erreur lors de la mise à jour du profil: " . $e->getMessage();
            $messageType = "danger";
        }
    }
    
    // Traitement du formulaire de téléchargement de photo
    if (isset($_FILES["profile_photo"]) && $_FILES["profile_photo"]["error"] != UPLOAD_ERR_NO_FILE) {
        $targetDir = "uploads/profile_photos/";
        
        // Créer le répertoire s'il n'existe pas
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        
        // Récupérer l'extension du fichier
        $imageFileType = strtolower(pathinfo($_FILES["profile_photo"]["name"], PATHINFO_EXTENSION));
        
        // Générer un nom unique pour éviter les conflits
        $fileName = "profile_" . $_SESSION['id_empl'] . "_" . time() . "." . $imageFileType;
        $targetFile = $targetDir . $fileName;
        
        // Vérifier si c'est une vraie image
        $check = getimagesize($_FILES["profile_photo"]["tmp_name"]);
        if($check === false) {
            $message = "Le fichier n'est pas une image valide.";
            $messageType = "danger";
        }
        // Vérifier la taille (limite à 5MB)
        elseif ($_FILES["profile_photo"]["size"] > 5000000) {
            $message = "Désolé, votre fichier est trop volumineux. Taille maximale: 5MB.";
            $messageType = "danger";
        }
        // Autoriser certains formats de fichiers
        elseif($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
            $message = "Désolé, seuls les fichiers JPG, JPEG, PNG et GIF sont autorisés.";
            $messageType = "danger";
        }
        // Si tout est OK, essayer de télécharger le fichier
        else {
            if (move_uploaded_file($_FILES["profile_photo"]["tmp_name"], $targetFile)) {
                try {
                    // Récupérer l'ancienne photo pour la supprimer si elle existe
                    $stmt = $conn->prepare("SELECT photo_profile FROM EMPLOYE WHERE id_empl = :id_empl");
                    $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
                    $stmt->execute();
                    $oldPhoto = $stmt->fetchColumn();
                    
                    // Mettre à jour la base de données avec le nouveau chemin
                    $stmt = $conn->prepare("UPDATE EMPLOYE SET photo_profile = :photo_profile WHERE id_empl = :id_empl");
                    $stmt->bindParam(':photo_profile', $targetFile);
                    $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
                    $stmt->execute();
                    
                    // Mettre à jour la session
                    $_SESSION['photo_profile'] = $targetFile;
                    
                    // Supprimer l'ancienne photo si elle existe et n'est pas l'image par défaut
                    if ($oldPhoto && file_exists($oldPhoto) && $oldPhoto != 'assets/img/default.jpg') {
                        unlink($oldPhoto);
                    }
                    
                    $message = "Votre photo de profil a été mise à jour avec succès!";
                    $messageType = "success";
                    
                    // Rafraîchir les données de l'employé
                    $stmt = $conn->prepare("SELECT e.*, v.nom_ville, s.nom_service 
                                          FROM EMPLOYE e 
                                          LEFT JOIN VILLE v ON e.id_ville = v.id_ville 
                                          LEFT JOIN SERVICE s ON e.id_service = s.id_service 
                                          WHERE e.id_empl = :id_empl");
                    $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
                    $stmt->execute();
                    $employe = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                } catch(PDOException $e) {
                    $message = "Erreur de base de données: " . $e->getMessage();
                    $messageType = "danger";
                }
            } else {
                $message = "Désolé, une erreur s'est produite lors du téléchargement de votre fichier.";
                $messageType = "danger";
            }
        }
    }
}

// Définir le chemin de la photo de profil (utiliser celle de la BD ou l'image par défaut)
$photoProfile = isset($employe['photo_profile']) && !empty($employe['photo_profile']) 
                ? $employe['photo_profile'] 
                : 'assets/img/default.jpg';

// Vérifier si le fichier existe
if (!file_exists($photoProfile)) {
    $photoProfile = 'assets/img/default.jpg';
}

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
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION WHERE est_lu = 0 AND id_empl = :id_empl";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $_SESSION['id_empl']);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Mon Profil</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
        .profile-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 20px;
            border: 3px solid #ddd;
        }
        .profile-form {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .profile-form h2 {
            margin-bottom: 20px;
            color: #333;
            text-align: center;
        }
        .alert {
            margin-bottom: 20px;
        }
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .form-section h3 {
            margin-bottom: 15px;
            color: #555;
            font-size: 1.2rem;
        }
        .btn-section {
            text-align: center;
            margin-top: 20px;
        }
        /* Styles supplémentaires */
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
        
        .readonly-field {
            background-color: #f8f9fa;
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
                <a href="user_dashboard.php" >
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
                <a href="user_notifications.php" >
                    <i class="bx bx-bell"></i>
                    <span class="links_name">Notifications</span>
                </a>
            </li>
            
            <li>
                <a href="configurationUser.php" class="active">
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
          <span class="dashboard">Mon profil</span>
        </div>
        <div class="search-box">
                <input type="text" id="messageSearch" placeholder="Rechercher dans les messages..." />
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
                                  WHERE n.id_empl = :id_empl
                                  ORDER BY n.est_lu ASC, n.date_creation DESC
                                  LIMIT 5";
                        $stmt = $conn->prepare($query);
                        $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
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
          <span class="admin_name"><?php echo htmlspecialchars($employe['nom_empl'] . ' ' . $employe['prenom_empl']); ?></span>
        </div>
      </nav>

      <div class="home-content">
        <div class="container mt-4">
            <?php if(!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>" role="alert">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-form">
                <h2>Mon profil</h2>
                
                <div class="text-center mb-4">
                    <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil" class="profile-preview" id="profile-preview">
                    
                    <form method="POST" enctype="multipart/form-data" class="mt-3">
                        <div class="mb-3">
                            <label for="profile_photo" class="form-label">Changer votre photo de profil</label>
                            <input type="file" class="form-control" id="profile_photo" name="profile_photo" accept="image/*" onchange="previewImage(this)">
                            <div class="form-text">Formats acceptés: JPG, JPEG, PNG, GIF. Taille maximale: 5MB.</div>
                        </div>
                        <button type="submit" name="update_photo" class="btn btn-primary">Mettre à jour la photo</button>
                    </form>
                </div>
                
                <form method="POST">
                    <div class="form-section">
                        <h3>Informations personnelles</h3>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="matricule" class="form-label">Matricule</label>
                                <input type="text" class="form-control readonly-field" id="matricule" value="<?php echo htmlspecialchars($employe['matricule']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="type_compte" class="form-label">Type de compte</label>
                                <input type="text" class="form-control readonly-field" id="type_compte" value="<?php echo htmlspecialchars($employe['type_compte']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nom" class="form-label">Nom</label>
                                <input type="text" class="form-control readonly-field" id="nom" value="<?php echo htmlspecialchars($employe['nom_empl']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="prenom" class="form-label">Prénom</label>
                                <input type="text" class="form-control readonly-field" id="prenom" value="<?php echo htmlspecialchars($employe['prenom_empl']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="genre" class="form-label">Genre</label>
                                <input type="text" class="form-control readonly-field" id="genre" value="<?php echo ($employe['genre_empl'] == 'M') ? 'Masculin' : 'Féminin'; ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nationalite" class="form-label">Nationalité</label>
                                <input type="text" class="form-control readonly-field" id="nationalite" value="<?php echo htmlspecialchars($employe['nationalité']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="date_naissance" class="form-label">Date de naissance</label>
                                <input type="text" class="form-control readonly-field" id="date_naissance" value="<?php echo formatDate($employe['date_naissance']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="date_recrutement" class="form-label">Date de recrutement</label>
                                <input type="text" class="form-control readonly-field" id="date_recrutement" value="<?php echo formatDate($employe['date_recrutement']); ?>" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Informations professionnelles</h3>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fonction" class="form-label">Fonction</label>
                                <input type="text" class="form-control readonly-field" id="fonction" value="<?php echo htmlspecialchars($employe['fonction_empl']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="grade" class="form-label">Grade</label>
                                <input type="text" class="form-control readonly-field" id="grade" value="<?php echo htmlspecialchars($employe['grade']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="ville" class="form-label">Ville</label>
                                <input type="text" class="form-control readonly-field" id="ville" value="<?php echo htmlspecialchars($employe['nom_ville']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="service" class="form-label">Service</label>
                                <input type="text" class="form-control readonly-field" id="service" value="<?php echo htmlspecialchars($employe['nom_service']); ?>" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Changer votre mot de passe</h3>
                        <div class="mb-3">
                            <label for="nouveau_password" class="form-label">Nouveau mot de passe</label>
                            <input type="password" class="form-control" id="nouveau_password" name="nouveau_password">
                            <div class="form-text">Laissez vide si vous ne souhaitez pas changer de mot de passe.</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                        </div>
                    </div>
                    
                    <div class="btn-section">
                        <button type="submit" name="update_profile" class="btn btn-success btn-lg">Mettre à jour le mot de passe</button>
                    </div>
                </form>
            </div>
        </div>
      </div>
    </section>

    <script>
        // Script pour prévisualiser l'image avant de l'envoyer
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    document.getElementById('profile-preview').src = e.target.result;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Script pour le toggle du sidebar
        let sidebar = document.querySelector(".sidebar");
        let sidebarBtn = document.querySelector(".sidebarBtn");
        sidebarBtn.onclick = function() {
            sidebar.classList.toggle("active");
            if(sidebar.classList.contains("active")) {
                sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
            } else {
                sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
            }
        }
        
        // Gérer le clic sur l'icône de notification
        $('.notification-icon').click(function() {
            $('#notification-dropdown').toggleClass('show');
        });
        
        // Fermer le dropdown de notifications au clic ailleurs
        $(document).click(function(e) {
            if (!$(e.target).closest('#notification-container').length) {
                $('#notification-dropdown').removeClass('show');
            }
        });
        
        // Notification item click
        $('.notification-item').click(function() {
            const notifId = $(this).data('id');
            // Marquer la notification comme lue
            $.ajax({
                url: 'marquer_notification_lue.php',
                type: 'POST',
                data: { notification_id: notifId },
                success: function(response) {
                    // Recharger la page avec l'ID de notification
                    window.location.href = 'voir_notification.php?notif=' + notifId;
                }
            });
        });
    </script>
</body>
</html>

<?php 
// Fermer la connexion à la fin du script
$conn = null; 
?>