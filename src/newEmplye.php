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
          <a href="dashboard.php">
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
                <span class="dashboard">Ajouter Employé</span>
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
   
    <?php
    
    //ajouter un employe
function addEmployee($matricule, $nom, $prenom, $fonction, $nationalite, $genre, $date_naissance, $date_recrutement, $id_ville, $id_service, $grade, $photo_profile) {
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Générer un mot de passe temporaire et le hacher
    $tempPassword = generateRandomPassword();
    $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);

    // Insérer les données de l'employé
    $sql = $conn->prepare("INSERT INTO EMPLOYE (matricule, password, nom_empl, prenom_empl, fonction_empl, nationalité, genre_empl, type_compte, date_naissance, date_recrutement, id_ville, id_service, grade, photo_profile) VALUES (:matricule, :password, :nom, :prenom, :fonction, :nationalite, :genre, 'User', :date_naissance, :date_recrutement, :id_ville, :id_service, :grade, :photo_profile)");
    $sql->bindParam(':matricule', $matricule);
    $sql->bindParam(':password', $hashedPassword);
    $sql->bindParam(':nom', $nom);
    $sql->bindParam(':prenom', $prenom);
    $sql->bindParam(':fonction', $fonction);
    $sql->bindParam(':nationalite', $nationalite);
    $sql->bindParam(':genre', $genre);
    $sql->bindParam(':date_naissance', $date_naissance);
    $sql->bindParam(':date_recrutement', $date_recrutement);
    $sql->bindParam(':id_ville', $id_ville);
    $sql->bindParam(':id_service', $id_service);
    $sql->bindParam(':grade', $grade);
    $sql->bindParam(':photo_profile', $photo_profile);

    $sql->execute();
    if ($sql) {
        // Envoyer le mot de passe temporaire à l'employé (par email, par exemple)
        // sendPasswordByEmail($email, $tempPassword);
        echo "<center><font color=blue size=5>Employé ajouté avec succès. Le mot de passe temporaire est : $tempPassword</font></center>";
    } else {
        echo "<font color=red size=4>Erreur lors de l'ajout de l'employé.</font>";
    }
}

// generer un mot de passe 
function generateRandomPassword($length = 8) {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length);
}

// Fonction pour vérifier et traiter l'image de profil
function processProfileImage($file) {
    // Définir les types de fichiers autorisés
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    // Taille maximale (2MB)
    $max_size = 2 * 1024 * 1024;
    
    $error = null;
    $photo_path = null;
    
    // Vérifier si un fichier a été téléchargé
    if($file['name'] != "" && $file['size'] > 0) {
        // Vérifier le type de fichier
        if(!in_array($file['type'], $allowed_types)) {
            $error = "Type de fichier non autorisé. Veuillez télécharger une image (JPEG, PNG ou GIF).";
        }
        // Vérifier la taille du fichier
        elseif($file['size'] > $max_size) {
            $error = "La taille de l'image ne doit pas dépasser 2MB.";
        }
        // Vérifier s'il y a eu une erreur lors du téléchargement
        elseif($file['error'] !== UPLOAD_ERR_OK) {
            $error = "Erreur lors du téléchargement de l'image. Code: " . $file['error'];
        } 
        else {
            // Générer un nom unique pour l'image
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_name = uniqid('profile_') . '.' . $extension;
            
            // Chemin de destination
            $target_dir = "assets/img/";
            $target_path = $target_dir . $new_name;
            
            // Créer le répertoire si nécessaire
            if(!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            
            // Déplacer le fichier téléchargé vers le dossier de destination
            if(move_uploaded_file($file['tmp_name'], $target_path)) {
                $photo_path = $target_path;
            } else {
                $error = "Échec du déplacement du fichier téléchargé.";
            }
        }
    }
    
    return [
        'error' => $error,
        'photo_path' => $photo_path
    ];
}

//controle si le matricule existe déjà
function controle_matricule(){
    global $matricule_empl;
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql="select*from EMPLOYE where matricule=:mat";
    $sql=$conn->prepare($sql);
    $sql->bindvalue(':mat',$matricule_empl);
    $sql->execute();
    $n=$sql->rowcount();
    $sql->closeCursor();
    return $n;
}
?>

<?php
  $matricule_empl="";
  $nom_empl="";
  $password="";
  $prenom_empl="";
  $fonction_empl="";
  $nationalite_empl="";
  $type_compte="";
  $genre_empl="";
  $date_naissance_empl="";
  $date_recrutement_empl="";
  $id_ville_empl="";
  $id_service_empl="";
  $grade_empl="";
  $photo_profile="";
  $upload_error = "";

  
  if(isset($_POST['matricule'])){
    $matricule_empl=$_POST['matricule'];
  }
  if(isset($_POST['nom_empl'])){
    $nom_empl=$_POST['nom_empl'];
  }
  if(isset($_POST['date_naissance'])){
    $date_naissance_empl=$_POST['date_naissance'];
  }
  if(isset($_POST['date_recrutement'])){
    $date_recrutement_empl=$_POST['date_recrutement'];
  }
  if(isset($_POST['fonction_empl'])){
    $fonction_empl=$_POST['fonction_empl'];
  }
  if(isset($_POST['genre_empl'])){
    $genre_empl=$_POST['genre_empl'];
  }
  if(isset($_POST['prenom_empl'])){
    $prenom_empl=$_POST['prenom_empl'];
  }
  if(isset($_POST['nationalité'])){
    $nationalite_empl=$_POST['nationalité'];
  }
  if(isset($_POST['id_ville'])){
    $id_ville_empl=$_POST['id_ville'];
  }
  if(isset($_POST['id_service'])){
    $id_service_empl=$_POST['id_service'];
  }
  if(isset($_POST['grade'])){
    $grade_empl=$_POST['grade'];
  }
  
  if(isset($_POST['action'])){
    if(controle_matricule()==0){
      // Traiter l'image téléchargée si elle existe
      $result = processProfileImage($_FILES['photo_profile']);
      
      if($result['error']) {
        $upload_error = $result['error'];
        echo "<center><font size=5 color=red>$upload_error</font></center>";
      } else {
        // Utiliser l'image téléchargée ou une image par défaut selon le genre
        if($result['photo_path']) {
          $photo_profile = $result['photo_path'];
        } else {
          $photo_profile = ($genre_empl == "M") ? "assets/img/profile_male.jpg" : "assets/img/profile_female.jpg";
        }
        
        addEmployee($matricule_empl, $nom_empl, $prenom_empl, $fonction_empl, $nationalite_empl, $genre_empl, $date_naissance_empl, $date_recrutement_empl, $id_ville_empl, $id_service_empl, $grade_empl, $photo_profile);
      }
    } else {
        echo"<center><font size=5 color=red>Votre matricule existe déjà.<BR> Modifiez-le!!!</font></center>";
    }
  }
?>

<div class="container-fluid">
    <div class="d-flex justify-content-end mb-3">
        <button onclick="window.location.href='listeEmpl.php'" class="btn btn-lg" style="background-color: rgb(8, 100, 131); color: white;">
            + Liste Employé
        </button>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="overview-box p-4 shadow-lg rounded-3 bg-light">
                <h2 class="text-center mb-4" style="color: rgb(8, 100, 131); font-weight: bold;">AJOUT D'UN EMPLOYE</h2>

                <div class="form-container">
                    <form method="POST" id="ajoutEmployeForm" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="matricule" class="form-label">Matricule</label>
                            <input type="text" class="form-control" id="matricule" name="matricule" required>
                        </div>
                        <div class="mb-3">
                            <label for="nom_empl" class="form-label">Nom</label>
                            <input type="text" class="form-control" id="nom_empl" name="nom_empl" required>
                        </div>
                        <div class="mb-3">
                            <label for="prenom_empl" class="form-label">Prénom</label>
                            <input type="text" class="form-control" id="prenom_empl" name="prenom_empl" required>
                        </div>
                        <div class="mb-3">
                            <label for="fonction_empl" class="form-label">Fonction</label>
                            <input type="text" class="form-control" id="fonction_empl" name="fonction_empl" required>
                        </div>
                        <div class="mb-3">
                            <label for="nationalité" class="form-label">Nationalité</label>
                            <input type="text" class="form-control" id="nationalité" name="nationalité" required>
                        </div>
                        <div class="mb-3">
                            <label for="genre_empl" class="form-label">Genre</label>
                            <select class="form-select" id="genre_empl" name="genre_empl" required>
                                <option value="M">Masculin</option>
                                <option value="F">Féminin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="photo_profile" class="form-label">Photo de profil</label>
                            <input type="file" class="form-control" id="photo_profile" name="photo_profile" accept="image/jpeg, image/png, image/gif">
                            <div class="form-text mt-2">
                                <i class="fas fa-info-circle"></i> Formats acceptés: JPEG, PNG, GIF. Taille max: 2MB. 
                                Si aucune photo n'est fournie, une image par défaut sera attribuée selon le genre.
                            </div>
                            <div id="image-preview" class="mt-2 d-none">
                                <p>Aperçu:</p>
                                <img id="preview-img" src="#" alt="Aperçu" style="max-width: 150px; max-height: 150px;" class="border rounded">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="date_naissance" class="form-label">Date de Naissance</label>
                            <input type="date" class="form-control" id="date_naissance" name="date_naissance" max="<?= date('Y-m-d', strtotime('-14 years')); ?>" required>
                            <div id="date_naissance_feedback" class="text-danger mt-1"></div>
                        </div>
                        <div class="mb-3">
                            <label for="date_recrutement" class="form-label">Date de Recrutement</label>
                            <input type="date" class="form-control" id="date_recrutement" name="date_recrutement" max="<?= date('Y-m-d'); ?>" required>
                            <div id="date_recrutement_feedback" class="text-danger mt-1"></div>
                        </div>
                        <div class="mb-3">
                            <label for="grade" class="form-label">Grade</label>
                            <input type="text" class="form-control" id="grade" name="grade" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="id_ville" class="form-label">Ville</label>
                            <select class="form-select" id="id_ville" name="id_ville" required>
                                <option value="">Sélectionnez une ville</option>
                                <?php
                                $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
                                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                                $stmt_villes = $conn->query("SELECT id_ville, nom_ville FROM VILLE");
                                $villes = $stmt_villes->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($villes as $ville): ?>
                                    <option value="<?php echo htmlspecialchars($ville['id_ville']); ?>">
                                        <?php echo htmlspecialchars($ville['nom_ville']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="id_service" class="form-label">Service</label>
                            <select class="form-select" id="id_service" name="id_service" required>
                                <option value="">Sélectionnez un service</option>
                                <?php
                                $stmt_services = $conn->query("SELECT id_service, nom_service FROM SERVICE");
                                $services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($services as $service): ?>
                                    <option value="<?php echo htmlspecialchars($service['id_service']); ?>">
                                        <?php echo htmlspecialchars($service['nom_service']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-primary" name="action" value="ajouter">Ajouter</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Script pour prévisualiser l'image avant l'envoi du formulaire
document.getElementById('photo_profile').addEventListener('change', function(e) {
    const previewContainer = document.getElementById('image-preview');
    const previewImg = document.getElementById('preview-img');
    const file = this.files[0];
    
    if (file) {
        // Vérifier le type et la taille
        const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
        const maxSize = 2 * 1024 * 1024; // 2MB
        
        if (!validTypes.includes(file.type)) {
            alert('Type de fichier non autorisé. Veuillez télécharger une image (JPEG, PNG ou GIF).');
            this.value = '';
            previewContainer.classList.add('d-none');
            return;
        }
        
        if (file.size > maxSize) {
            alert('La taille de l\'image ne doit pas dépasser 2MB.');
            this.value = '';
            previewContainer.classList.add('d-none');
            return;
        }
        
        // Afficher l'aperçu
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            previewContainer.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    } else {
        previewContainer.classList.add('d-none');
    }
});

// Validation des dates
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('ajoutEmployeForm');
    const naissanceInput = document.getElementById('date_naissance');
    const recrutementInput = document.getElementById('date_recrutement');
    const naissanceFeedback = document.getElementById('date_naissance_feedback');
    const recrutementFeedback = document.getElementById('date_recrutement_feedback');
    
    // Fonction de validation des dates
    function validateDates() {
        naissanceFeedback.textContent = '';
        recrutementFeedback.textContent = '';
        let isValid = true;
        
        if (naissanceInput.value && recrutementInput.value) {
            const dateNaissance = new Date(naissanceInput.value);
            const dateRecrutement = new Date(recrutementInput.value);
            
            // Vérifier si la date de naissance est avant la date de recrutement
            if (dateNaissance >= dateRecrutement) {
                recrutementFeedback.textContent = 'La date de recrutement doit être postérieure à la date de naissance';
                isValid = false;
            }
        }
        
        return isValid;
    }
    
    // Vérifier à chaque changement
    naissanceInput.addEventListener('change', validateDates);
    recrutementInput.addEventListener('change', validateDates);
    
    // Vérifier avant soumission
    form.addEventListener('submit', function(e) {
        if (!validateDates()) {
            e.preventDefault();
        }
    });
});
</script>

</div>
</section>

<?php 
   include('foot.php');
?>