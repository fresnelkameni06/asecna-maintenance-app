<?php
// Assurez-vous que la session est démarrée
session_start();

// Vérifier si l'utilisateur est connecté et est administrateur
if(!isset($_SESSION['id_empl']) || $_SESSION['type_compte'] != "Admin") {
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
    
    // Récupérer les données de l'employé (admin) connecté
    $stmt = $conn->prepare("SELECT e.*, v.nom_ville, s.nom_service 
                          FROM EMPLOYE e 
                          LEFT JOIN VILLE v ON e.id_ville = v.id_ville 
                          LEFT JOIN SERVICE s ON e.id_service = s.id_service 
                          WHERE e.id_empl = :id_empl");
    $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
    $stmt->execute();
    $employe = $stmt->fetch(PDO::FETCH_ASSOC); // Correction: fetch() au lieu de fetchAll()
    
    // Récupérer la liste des villes et services pour les listes déroulantes
    $villes = $conn->query("SELECT * FROM VILLE ORDER BY nom_ville")->fetchAll(PDO::FETCH_ASSOC);
    $services = $conn->query("SELECT * FROM SERVICE ORDER BY nom_service")->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $message = "Erreur de connexion à la base de données: " . $e->getMessage();
    $messageType = "danger";
}

// Traitement du formulaire de mise à jour du profil
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Vérifier si le bouton "update_profile" a été cliqué
    if (isset($_POST['update_profile'])) {
        try {
            // Récupérer et nettoyer les données du formulaire
            $nom = htmlspecialchars(trim($_POST['nom']));
            $prenom = htmlspecialchars(trim($_POST['prenom']));
            $fonction = htmlspecialchars(trim($_POST['fonction']));
            $nationalite = htmlspecialchars(trim($_POST['nationalite']));
            $genre = htmlspecialchars(trim($_POST['genre']));
            $date_naissance = $_POST['date_naissance'];
            $date_recrutement = $_POST['date_recrutement'];
            $grade = htmlspecialchars(trim($_POST['grade']));
            $id_ville = $_POST['id_ville'];
            $id_service = $_POST['id_service'];
            
            // Vérifier si un nouveau mot de passe a été saisi
            $nouveau_password = trim($_POST['nouveau_password']);
            $confirm_password = trim($_POST['confirm_password']);
            
            // Préparer la requête SQL de base (sans changement de mot de passe)
            $sql = "UPDATE EMPLOYE SET 
                    nom_empl = :nom, 
                    prenom_empl = :prenom, 
                    fonction_empl = :fonction, 
                    nationalité = :nationalite, 
                    genre_empl = :genre, 
                    date_naissance = :date_naissance, 
                    date_recrutement = :date_recrutement, 
                    grade = :grade, 
                    id_ville = :id_ville, 
                    id_service = :id_service";
            
            $params = [
                ':nom' => $nom,
                ':prenom' => $prenom,
                ':fonction' => $fonction,
                ':nationalite' => $nationalite,
                ':genre' => $genre,
                ':date_naissance' => $date_naissance,
                ':date_recrutement' => $date_recrutement,
                ':grade' => $grade,
                ':id_ville' => $id_ville,
                ':id_service' => $id_service
            ];
            
            // Si un nouveau mot de passe a été fourni
            if (!empty($nouveau_password)) {
                // Vérifier si les mots de passe correspondent
                if ($nouveau_password !== $confirm_password) {
                    throw new Exception("Les mots de passe ne correspondent pas.");
                }
                
                // Hacher le nouveau mot de passe
                $hashed_password = password_hash($nouveau_password, PASSWORD_BCRYPT);
                
                // Ajouter le changement de mot de passe à la requête
                $sql .= ", password = :password";
                $params[':password'] = $hashed_password;
            }
            
            // Compléter la clause WHERE
            $sql .= " WHERE id_empl = :id_empl";
            $params[':id_empl'] = $_SESSION['id_empl'];
            
            // Préparer et exécuter la requête
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            
            // Mettre à jour les données de session
            $_SESSION['nom_empl'] = $nom;
            $_SESSION['prenom_empl'] = $prenom;
            
            // Rafraîchir les données de l'employé
            $stmt = $conn->prepare("SELECT e.*, v.nom_ville, s.nom_service 
                                  FROM EMPLOYE e 
                                  LEFT JOIN VILLE v ON e.id_ville = v.id_ville 
                                  LEFT JOIN SERVICE s ON e.id_service = s.id_service 
                                  WHERE e.id_empl = :id_empl");
            $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
            $stmt->execute();
            $employe = $stmt->fetch(PDO::FETCH_ASSOC); // Correction: fetch() au lieu de fetchAll()
            
            $message = "Votre profil a été mis à jour avec succès!";
            $messageType = "success";
            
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
                    $employe = $stmt->fetch(PDO::FETCH_ASSOC); // Correction: fetch() au lieu de fetchAll()
                    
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

// Récupérer les messages récents (AJOUT IMPORTANT - cette partie manquait dans votre code original)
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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Configuration - Profil Administrateur</title>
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
          <a href="configurationAdmin.php" class="active">
          <i class='bx bx-cog'></i>
            <span class="links_name">Configuration</span>
          </a>
        </li>
        <li class="log_out">
          <a href="logoutAdmin.php" >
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
          <span class="dashboard">Configuration</span>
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
                <h2>Configuration du profil</h2>
                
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
                                <input type="text" class="form-control" id="matricule" value="<?php echo htmlspecialchars($employe['matricule']); ?>" readonly>
                                <div class="form-text">Le matricule ne peut pas être modifié.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="type_compte" class="form-label">Type de compte</label>
                                <input type="text" class="form-control" id="type_compte" value="<?php echo htmlspecialchars($employe['type_compte']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nom" class="form-label">Nom</label>
                                <input type="text" class="form-control" id="nom" name="nom" value="<?php echo htmlspecialchars($employe['nom_empl']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="prenom" class="form-label">Prénom</label>
                                <input type="text" class="form-control" id="prenom" name="prenom" value="<?php echo htmlspecialchars($employe['prenom_empl']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="genre" class="form-label">Genre</label>
                                <select class="form-select" id="genre" name="genre" required>
                                    <option value="M" <?php echo ($employe['genre_empl'] == 'M') ? 'selected' : ''; ?>>Masculin</option>
                                    <option value="F" <?php echo ($employe['genre_empl'] == 'F') ? 'selected' : ''; ?>>Féminin</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nationalite" class="form-label">Nationalité</label>
                                <input type="text" class="form-control" id="nationalite" name="nationalite" value="<?php echo htmlspecialchars($employe['nationalité']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="date_naissance" class="form-label">Date de naissance</label>
                                <input type="date" class="form-control" id="date_naissance" name="date_naissance" value="<?php echo htmlspecialchars($employe['date_naissance']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="date_recrutement" class="form-label">Date de recrutement</label>
                                <input type="date" class="form-control" id="date_recrutement" name="date_recrutement" value="<?php echo htmlspecialchars($employe['date_recrutement']); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Informations professionnelles</h3>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fonction" class="form-label">Fonction</label>
                                <input type="text" class="form-control" id="fonction" name="fonction" value="<?php echo htmlspecialchars($employe['fonction_empl']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="grade" class="form-label">Grade</label>
                                <input type="text" class="form-control" id="grade" name="grade" value="<?php echo htmlspecialchars($employe['grade']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="id_ville" class="form-label">Ville</label>
                                <select class="form-select" id="id_ville" name="id_ville" required>
                                    <?php foreach ($villes as $ville): ?>
                                        <option value="<?php echo $ville['id_ville']; ?>" <?php echo ($employe['id_ville'] == $ville['id_ville']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($ville['nom_ville']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="id_service" class="form-label">Service</label>
                                <select class="form-select" id="id_service" name="id_service" required>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?php echo $service['id_service']; ?>" <?php echo ($employe['id_service'] == $service['id_service']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($service['nom_service']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Sécurité</h3>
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
                        <button type="submit" name="update_profile" class="btn btn-success btn-lg">Enregistrer les modifications</button>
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

        // Gestion des notifications
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle du menu déroulant des notifications
            document.getElementById('notification-container').addEventListener('click', function(e) {
                document.getElementById('notification-dropdown').classList.toggle('show');
                e.stopPropagation();
            });

            // Gestion des clics en dehors du menu pour fermer
            document.addEventListener('click', function(e) {
                if (!document.getElementById('notification-dropdown').contains(e.target) && 
                    !document.getElementById('notification-container').contains(e.target)) {
                    document.getElementById('notification-dropdown').classList.remove('show');
                }
            });

            // Gestion des onglets de notification
            document.querySelectorAll('.notification-tab').forEach(function(tab) {
                tab.addEventListener('click', function() {
                    // Retirer la classe active de tous les onglets et contenus
                    document.querySelectorAll('.notification-tab').forEach(function(t) {
                        t.classList.remove('active');
                    });
                    document.querySelectorAll('.notification-content').forEach(function(c) {
                        c.classList.remove('active');
                    });
                    
                    // Ajouter la classe active à l'onglet cliqué et son contenu
                    this.classList.add('active');
                    document.getElementById(this.dataset.tab + '-content').classList.add('active');
                });
            });
        });
    </script>
</body>
</html>

<?php 
// Maintenant, nous pouvons fermer la connexion à la fin du script
$conn = null; 
?>