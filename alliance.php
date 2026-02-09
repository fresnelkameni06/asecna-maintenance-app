<?php 
include('head.php');
?>

<div class="home-content">
   
    <?php
    
    //ajouter un employe
function addEmployee($matricule, $nom, $prenom, $fonction, $nationalite, $genre, $date_naissance, $date_recrutement, $id_ville, $id_service, $grade, $photo_profile) {
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
     
    // Vérifier si le matricule existe déjà
   /* $stmt = $conn->prepare("SELECT COUNT(*) FROM EMPLOYE WHERE matricule = :matricule");
    $stmt->bindParam(':matricule', $matricule);
    $stmt->execute();
    if ($stmt->fetchColumn() > 0) {
        echo "Le matricule existe déjà.";
    }*/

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
  
  // Gérer la photo de profil par défaut sélectionnée
  if(isset($_POST['default_profile'])){
    $photo_profile = $_POST['default_profile'];
  }
  
  if(isset($_POST['action'])){
    if(controle_matricule()==0){
     addEmployee($matricule_empl, $nom_empl, $prenom_empl, $fonction_empl, $nationalite_empl, $genre_empl, $date_naissance_empl, $date_recrutement_empl, $id_ville_empl, $id_service_empl, $grade_empl, $photo_profile);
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
                <h2 class="text-center mb-4" style="color: rgb(8, 100, 131); font-weight: bold;">CREATION D'UN EMPLOYE</h2>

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
                            <label for="date_naissance" class="form-label">Date de Naissance</label>
                            <input type="date" class="form-control" id="date_naissance" name="date_naissance" required>
                        </div>
                        <div class="mb-3">
                            <label for="date_recrutement" class="form-label">Date de Recrutement</label>
                            <input type="date" class="form-control" id="date_recrutement" name="date_recrutement" required>
                        </div>
                        <div class="mb-3">
                            <label for="grade" class="form-label">Grade</label>
                            <input type="text" class="form-control" id="grade" name="grade" required>
                        </div>
                        
                        <!-- Sélection de photo de profil par défaut -->
                        <div class="mb-3">
                            <label class="form-label">Photo de profil par défaut</label>
                            
                            <div class="row mb-3">
                                <div class="col-12 mb-2">
                                    <p>Sélectionnez une photo de profil par défaut pour l'employé</p>
                                </div>
                                
                                <div class="col-4 mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="default_profile" id="profile1" value="assets/img/profiles/male_default.jpg" checked>
                                        <label class="form-check-label" for="profile1">
                                            <img src="assets/img/profiles/male_default.jpg" class="img-thumbnail" style="width: 80px; height: 80px; object-fit: cover;">
                                            <span class="d-block mt-1">Homme</span>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="col-4 mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="default_profile" id="profile2" value="assets/img/profiles/female_default.jpg">
                                        <label class="form-check-label" for="profile2">
                                            <img src="assets/img/profiles/female_default.jpg" class="img-thumbnail" style="width: 80px; height: 80px; object-fit: cover;">
                                            <span class="d-block mt-1">Femme</span>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="col-4 mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="default_profile" id="profile3" value="assets/img/profiles/neutral_default.jpg">
                                        <label class="form-check-label" for="profile3">
                                            <img src="assets/img/profiles/neutral_default.jpg" class="img-thumbnail" style="width: 80px; height: 80px; object-fit: cover;">
                                            <span class="d-block mt-1">Neutre</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i> Les employés pourront modifier leur photo de profil lorsqu'ils se connecteront à leur compte.
                            </div>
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

</div>
</section>

<?php 
   include('foot.php');
?>










<?php
/**
 * Fichier: profile_utils.php
 * Description: Fonctions utilitaires pour la gestion des photos de profil
 */

/**
 * Renvoie l'URL de la photo de profil en fonction de la valeur stockée en base de données
 * @param string $photoValue La valeur stockée dans le champ photo_profile
 * @return string L'URL de la photo de profil à afficher
 */
function getProfilePhotoUrl($photoValue) {
    // Si la valeur est null ou vide
    if (empty($photoValue)) {
        return 'assets/img/default.jpg';
    }
    
    // Si c'est une des valeurs par défaut
    if ($photoValue == 'default_male') {
        return 'assets/img/default_male.jpg';
    } else if ($photoValue == 'default_female') {
        return 'assets/img/default_female.jpg';
    }
    
    // Sinon, c'est probablement déjà un chemin personnalisé
    return $photoValue;
}

/**
 * Affiche une photo de profil avec gestion des erreurs et style par défaut
 * @param string $photoValue La valeur stockée dans le champ photo_profile
 * @param string $altText Texte alternatif pour l'image
 * @param string $cssClass Classes CSS supplémentaires à ajouter
 * @param int $size Taille de l'image en pixels
 */
function displayProfilePhoto($photoValue, $altText = "Photo de profil", $cssClass = "", $size = 40) {
    $photoUrl = getProfilePhotoUrl($photoValue);
    $style = "width: {$size}px; height: {$size}px; object-fit: cover; border-radius: 50%;";
    
    // Ajouter une gestion d'erreur sur le chargement de l'image
    echo '<img src="' . htmlspecialchars($photoUrl) . '" 
              alt="' . htmlspecialchars($altText) . '" 
              class="profile-photo ' . htmlspecialchars($cssClass) . '" 
              style="' . $style . '"
              onerror="this.src=\'assets/img/default.jpg\';">';
}

/**
 * Traite le téléchargement d'une nouvelle photo de profil
 * @param int $userId ID de l'utilisateur
 * @param array $fileData Données du fichier téléchargé ($_FILES['nom_du_champ'])
 * @return array Statut de l'opération et message
 */
function processProfilePhotoUpload($userId, $fileData) {
    $result = [
        'success' => false,
        'message' => '',
        'photo_path' => ''
    ];
    
    // Vérifier si un fichier a été téléchargé
    if (!isset($fileData) || $fileData['error'] == UPLOAD_ERR_NO_FILE) {
        $result['message'] = "Aucun fichier n'a été téléchargé.";
        return $result;
    }
    
    // Définir le répertoire de destination
    $targetDir = "uploads/profile_photos/";
    
    // Créer le répertoire s'il n'existe pas
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    // Vérifier si c'est une vraie image
    $check = getimagesize($fileData["tmp_name"]);
    if ($check === false) {
        $result['message'] = "Le fichier n'est pas une image valide.";
        return $result;
    }
    
    // Récupérer l'extension du fichier
    $imageFileType = strtolower(pathinfo($fileData["name"], PATHINFO_EXTENSION));
    
    // Vérifier la taille (limite à 5MB)
    if ($fileData["size"] > 5000000) {
        $result['message'] = "Désolé, votre fichier est trop volumineux. Taille maximale: 5MB.";
        return $result;
    }
    
    // Autoriser certains formats de fichiers
    if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
        $result['message'] = "Désolé, seuls les fichiers JPG, JPEG, PNG et GIF sont autorisés.";
        return $result;
    }
    
    // Générer un nom unique pour éviter les conflits
    $fileName = "profile_" . $userId . "_" . time() . "." . $imageFileType;
    $targetFile = $targetDir . $fileName;
    
    // Tenter de télécharger le fichier
    if (move_uploaded_file($fileData["tmp_name"], $targetFile)) {
        $result['success'] = true;
        $result['message'] = "Votre photo de profil a été téléchargée avec succès.";
        $result['photo_path'] = $targetFile;
    } else {
        $result['message'] = "Désolé, une erreur s'est produite lors du téléchargement de votre fichier.";
    }
    
    return $result;
}

/**
 * Met à jour la photo de profil dans la base de données
 * @param int $userId ID de l'utilisateur
 * @param string $photoPath Chemin de la nouvelle photo
 * @return bool Succès ou échec de la mise à jour
 */
function updateProfilePhotoInDB($userId, $photoPath) {
    try {
        $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Récupérer l'ancienne photo pour la supprimer si elle existe
        $stmt = $conn->prepare("SELECT photo_profile FROM EMPLOYE WHERE id_empl = :id_empl");
        $stmt->bindParam(':id_empl', $userId);
        $stmt->execute();
        $oldPhoto = $stmt->fetchColumn();
        
        // Mettre à jour la base de données avec le nouveau chemin
        $stmt = $conn->prepare("UPDATE EMPLOYE SET photo_profile = :photo_profile WHERE id_empl = :id_empl");
        $stmt->bindParam(':photo_profile', $photoPath);
        $stmt->bindParam(':id_empl', $userId);
        $stmt->execute();
        
        // Supprimer l'ancienne photo si elle existe et n'est pas une photo par défaut
        if ($oldPhoto && !in_array($oldPhoto, ['default_male', 'default_female']) && file_exists($oldPhoto)) {
            unlink($oldPhoto);
        }
        
        return true;
    } catch(PDOException $e) {
        error_log("Erreur de base de données: " . $e->getMessage());
        return false;
    }
}

/**
 * Exemple d'utilisation dans un formulaire utilisateur pour modifier sa photo de profil
 */
function exampleUserProfilePhotoForm() {
    // Ceci est juste un exemple, à adapter à votre code existant
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["user_photo"])) {
        $userId = $_SESSION['id_empl']; // Supposons que l'ID est stocké en session
        
        $uploadResult = processProfilePhotoUpload($userId, $_FILES["user_photo"]);
        
        if ($uploadResult['success']) {
            if (updateProfilePhotoInDB($userId, $uploadResult['photo_path'])) {
                // Mettre à jour la session
                $_SESSION['photo_profile'] = $uploadResult['photo_path'];
                $successMessage = $uploadResult['message'];
            } else {
                $errorMessage = "Erreur lors de la mise à jour de la base de données.";
            }
        } else {
            $errorMessage = $uploadResult['message'];
        }
    }
    
    // Formulaire HTML (à intégrer dans votre page)
    ?>
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="user_photo" class="form-label">Changer votre photo de profil</label>
            <input type="file" class="form-control" id="user_photo" name="user_photo" accept="image/*">
            <div class="form-text">Formats acceptés: JPG, JPEG, PNG, GIF. Taille maximale: 5MB.</div>
        </div>
        <button type="submit" class="btn btn-primary">Mettre à jour</button>
    </form>
    <?php
}

/**
 * Exemple de code pour l'affichage des photos de profil dans la liste des employés
 */
function exampleDisplayEmployeePhotoInList($employee) {
    ?>
    <div class="d-flex align-items-center">
        <?php displayProfilePhoto($employee['photo_profile'], $employee['nom_empl'] . ' ' . $employee['prenom_empl'], 'me-3', 50); ?>
        <div>
            <h5 class="mb-0"><?php echo htmlspecialchars($employee['nom_empl'] . ' ' . $employee['prenom_empl']); ?></h5>
            <small class="text-muted"><?php echo htmlspecialchars($employee['fonction_empl']); ?></small>
        </div>
    </div>
    <?php
}

/**
 * Exemple de code pour la page de liste des employés
 */
function exampleEmployeeListPage() {
    // Connexion à la BD et récupération des employés
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $conn->query("SELECT * FROM EMPLOYE ORDER BY nom_empl, prenom_empl");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Affichage de la liste
    ?>
    <div class="container mt-4">
        <h2 class="mb-4">Liste des Employés</h2>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($employees as $employee): ?>
                <div class="col">
                    <div class="card h-100">
                        <div class="card-body">
                            <?php exampleDisplayEmployeePhotoInList($employee); ?>
                            <hr>
                            <p class="card-text">
                                <strong>Matricule:</strong> <?php echo htmlspecialchars($employee['matricule']); ?><br>
                                <strong>Fonction:</strong> <?php echo htmlspecialchars($employee['fonction_empl']); ?><br>
                                <strong>Genre:</strong> <?php echo ($employee['genre_empl'] == 'M') ? 'Masculin' : 'Féminin'; ?><br>
                                <strong>Date de recrutement:</strong> <?php echo htmlspecialchars($employee['date_recrutement']); ?>
                            </p>
                        </div>
                        <div class="card-footer">
                            <a href="details_employe.php?id=<?php echo $employee['id_empl']; ?>" class="btn btn-primary btn-sm">Détails</a>
                            <a href="edit_employe.php?id=<?php echo $employee['id_empl']; ?>" class="btn btn-warning btn-sm">Modifier</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}
?>




<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Documents Employés</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#5D5CDE',
                        primaryDark: '#4A49B8',
                        bgLight: '#FFFFFF',
                        bgDark: '#181818',
                        textLight: '#333333',
                        textDark: '#E5E5E5',
                    }
                }
            }
        }
    </script>
    <style>
        .badge-notification {
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 10px;
        }
        
        .fade-in {
            animation: fadeIn 0.5s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .slide-in {
            animation: slideIn 0.3s;
        }

        @keyframes slideIn {
            from { transform: translateX(-20px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            animation: slideUp 0.3s, fadeOut 0.5s 2.5s forwards;
        }

        @keyframes slideUp {
            from { transform: translateY(100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; visibility: hidden; }
        }

        [data-view]:not(.active-view) {
            display: none;
        }
    </style>
</head>
<body class="h-screen flex flex-col bg-bgLight text-textLight dark:bg-bgDark dark:text-textDark">
    <div class="flex flex-col h-screen">
        <!-- Navbar -->
        <header class="bg-white dark:bg-gray-800 shadow px-4 py-2 flex justify-between items-center">
            <div class="flex items-center">
                <button id="sidebar-toggle" class="mr-2 md:hidden text-gray-600 dark:text-gray-300">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="text-xl font-bold text-primary dark:text-primary">GestionDoc</h1>
            </div>
            <div class="flex items-center space-x-4">
                <div class="relative">
                    <button id="notification-btn" class="text-gray-600 dark:text-gray-300 hover:text-primary dark:hover:text-primary">
                        <i class="fas fa-bell text-xl"></i>
                        <span id="notification-count" class="badge-notification bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center hidden">0</span>
                    </button>
                </div>
                <button id="theme-toggle" class="text-gray-600 dark:text-gray-300 hover:text-primary dark:hover:text-primary">
                    <i class="fas fa-moon dark:hidden"></i>
                    <i class="fas fa-sun hidden dark:block"></i>
                </button>
                <div class="relative">
                    <button id="user-menu" class="flex items-center">
                        <div class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center">
                            <span>A</span>
                        </div>
                    </button>
                </div>
            </div>
        </header>

        <div class="flex flex-1 overflow-hidden">
            <!-- Sidebar -->
            <aside id="sidebar" class="w-64 bg-white dark:bg-gray-800 shadow-lg transform -translate-x-full md:translate-x-0 transition-transform duration-300 absolute md:relative z-10 h-full">
                <nav class="p-4 space-y-2">
                    <button data-target="tableau-bord" class="sidebar-link w-full flex items-center p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 text-left">
                        <i class="fas fa-tachometer-alt w-5 mr-2"></i>
                        <span>Tableau de bord</span>
                    </button>
                    <button data-target="employes" class="sidebar-link w-full flex items-center p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 text-left">
                        <i class="fas fa-users w-5 mr-2"></i>
                        <span>Employés</span>
                    </button>
                    <button data-target="documents" class="sidebar-link w-full flex items-center p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 text-left active bg-gray-100 dark:bg-gray-700">
                        <i class="fas fa-file-alt w-5 mr-2"></i>
                        <span>Documents</span>
                    </button>
                    <button data-target="notifications" class="sidebar-link w-full flex items-center p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 text-left">
                        <i class="fas fa-archive w-5 mr-2"></i>
                        <span>Stock de notifications</span>
                    </button>
                </nav>
            </aside>

            <!-- Contenu Principal -->
            <main class="flex-1 overflow-auto p-4 bg-gray-50 dark:bg-gray-900">
                <!-- Vue Tableau de Bord -->
                <div data-view="tableau-bord" class="space-y-4 active-view">
                    <h2 class="text-2xl font-bold mb-4">Tableau de bord</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-white dark:bg-gray-800 p-4 rounded shadow">
                            <h3 class="font-semibold text-lg mb-2">Documents</h3>
                            <p class="text-3xl font-bold text-primary" id="count-documents">0</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">documents enregistrés</p>
                        </div>
                        <div class="bg-white dark:bg-gray-800 p-4 rounded shadow">
                            <h3 class="font-semibold text-lg mb-2">Employés</h3>
                            <p class="text-3xl font-bold text-primary" id="count-employes">0</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">employés actifs</p>
                        </div>
                        <div class="bg-white dark:bg-gray-800 p-4 rounded shadow">
                            <h3 class="font-semibold text-lg mb-2">Expirations</h3>
                            <p class="text-3xl font-bold text-red-500" id="count-expiration">0</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">documents bientôt expirés</p>
                        </div>
                    </div>
                    
                    <div class="mt-8">
                        <h3 class="text-xl font-semibold mb-3">Documents récents</h3>
                        <div class="bg-white dark:bg-gray-800 rounded shadow overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Document</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Employé</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Date d'expiration</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Statut</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700" id="recent-documents">
                                    <tr>
                                        <td colspan="4" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">Aucun document récent</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Vue Employés -->
                <div data-view="employes" class="space-y-4">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-2xl font-bold">Gestion des employés</h2>
                        <button id="add-employee-btn" class="bg-primary hover:bg-primaryDark text-white px-4 py-2 rounded flex items-center">
                            <i class="fas fa-plus mr-2"></i> Ajouter
                        </button>
                    </div>
                    
                    <div class="mb-4 flex">
                        <div class="relative flex-grow">
                            <input type="text" id="search-employee" class="w-full pl-10 pr-4 py-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white text-base" placeholder="Rechercher un employé...">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="employees-container">
                        <!-- Les employés seront ajoutés ici dynamiquement -->
                        <div class="p-4 text-center text-gray-500 dark:text-gray-400">
                            Aucun employé trouvé. Ajoutez des employés pour commencer.
                        </div>
                    </div>
                </div>

                <!-- Vue Documents -->
                <div data-view="documents" class="space-y-4">
                    <h2 class="text-2xl font-bold mb-6">Gestion des documents</h2>
                    
                    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow-md">
                        <h3 class="text-lg font-semibold mb-4">Sélectionnez un employé</h3>
                        
                        <div class="mb-6">
                            <label class="block text-gray-700 dark:text-gray-300 mb-2" for="employee-select">
                                Employé
                            </label>
                            <select id="employee-select" class="w-full p-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white text-base">
                                <option value="">Sélectionnez un employé</option>
                                <!-- Les options seront ajoutées dynamiquement -->
                            </select>
                        </div>
                        
                        <div id="document-form-container" class="hidden">
                            <h3 class="text-lg font-semibold mb-4">Ajouter un document</h3>
                            
                            <form id="document-form" class="space-y-4">
                                <div>
                                    <label class="block text-gray-700 dark:text-gray-300 mb-2" for="document-name">
                                        Nom du document
                                    </label>
                                    <input type="text" id="document-name" class="w-full p-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white text-base" placeholder="Ex: Diplôme, Certificat, etc." required>
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 dark:text-gray-300 mb-2" for="document-file">
                                        Fichier
                                    </label>
                                    <input type="file" id="document-file" class="w-full p-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white text-base" required>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-gray-700 dark:text-gray-300 mb-2" for="document-delivery-date">
                                            Date de délivrance
                                        </label>
                                        <input type="date" id="document-delivery-date" class="w-full p-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white text-base" required>
                                    </div>
                                    <div>
                                        <label class="block text-gray-700 dark:text-gray-300 mb-2" for="document-expiry-date">
                                            Date d'expiration
                                        </label>
                                        <input type="date" id="document-expiry-date" class="w-full p-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white text-base" required>
                                    </div>
                                </div>
                                
                                <button type="submit" class="bg-primary hover:bg-primaryDark text-white px-4 py-2 rounded w-full">
                                    Enregistrer le document
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div id="employee-documents" class="mt-8 hidden">
                        <h3 class="text-xl font-semibold mb-4">Documents de l'employé</h3>
                        <div class="bg-white dark:bg-gray-800 rounded shadow overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Document</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Date de délivrance</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Date d'expiration</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Statut</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700" id="employee-documents-list">
                                    <!-- Les documents seront ajoutés ici dynamiquement -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Vue Notifications -->
                <div data-view="notifications" class="space-y-4">
                    <h2 class="text-2xl font-bold mb-4">Stock de notifications</h2>
                    
                    <div class="bg-white dark:bg-gray-800 rounded shadow overflow-hidden">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                            <h3 class="text-lg font-semibold">Notifications</h3>
                            <button id="mark-all-read" class="text-primary hover:text-primaryDark">
                                Marquer tout comme lu
                            </button>
                        </div>
                        
                        <div id="notifications-list" class="divide-y divide-gray-200 dark:divide-gray-700">
                            <!-- Les notifications seront ajoutées ici dynamiquement -->
                            <div class="p-4 text-center text-gray-500 dark:text-gray-400">
                                Aucune notification disponible.
                            </div>
                        </div>
                    </div>
                    
                    <div id="notification-detail" class="mt-8 hidden">
                        <h3 class="text-xl font-semibold mb-4">Envoi de message</h3>
                        <div class="bg-white dark:bg-gray-800 p-6 rounded shadow">
                            <form id="message-form" class="space-y-4">
                                <div>
                                    <label class="block text-gray-700 dark:text-gray-300 mb-2" for="message-employee">
                                        Employé destinataire
                                    </label>
                                    <select id="message-employee" class="w-full p-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white text-base" required>
                                        <!-- Les employés seront ajoutés ici dynamiquement -->
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-gray-700 dark:text-gray-300 mb-2" for="message-content">
                                        Message
                                    </label>
                                    <textarea id="message-content" rows="4" class="w-full p-2 border rounded dark:bg-gray-700 dark:border-gray-600 dark:text-white text-base" placeholder="Saisissez votre message ici..." required></textarea>
                                </div>
                                
                                <button type="submit" class="bg-primary hover:bg-primaryDark text-white px-4 py-2 rounded">
                                    Envoyer le message
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Toast de notification -->
    <div id="toast" class="hidden toast bg-green-500 text-white p-4 rounded shadow-lg max-w-md">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <span id="toast-message">Opération réussie!</span>
        </div>
    </div>

    <script>
        // Gestion du mode sombre
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        }
        
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', event => {
            if (event.matches) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        });

        // Données de démonstration
        const employes = [
            { id: 1, matricule: "EMP001", nom: "Dupont", prenom: "Jean", fonction: "Développeur", nationalite: "Française", genre: "Homme", dateNaissance: "1985-05-15", dateRecrutement: "2020-03-10", typeCompte: "Employé", grade: "Senior", photoProfile: null },
            { id: 2, matricule: "EMP002", nom: "Martin", prenom: "Sophie", fonction: "Designer", nationalite: "Française", genre: "Femme", dateNaissance: "1990-09-22", dateRecrutement: "2021-06-15", typeCompte: "Employé", grade: "Junior", photoProfile: null },
            { id: 3, matricule: "EMP003", nom: "Leblanc", prenom: "Pierre", fonction: "Chef de projet", nationalite: "Belge", genre: "Homme", dateNaissance: "1982-11-30", dateRecrutement: "2019-01-05", typeCompte: "Manager", grade: "Senior", photoProfile: null }
        ];

        const documents = [
            { id: 1, nom: "Diplôme d'ingénieur", chemin: "diplome_ingenieur.pdf", dateDelivrance: "2015-06-30", dateExpiration: "2025-06-30", dateUpload: "2021-02-15", idEmploye: 1 },
            { id: 2, nom: "Permis de conduire", chemin: "permis_conduire.pdf", dateDelivrance: "2018-04-12", dateExpiration: "2023-12-12", dateUpload: "2021-03-20", idEmploye: 1 },
            { id: 3, nom: "Certificat de design", chemin: "certificat_design.pdf", dateDelivrance: "2019-05-20", dateExpiration: "2024-05-20", dateUpload: "2021-06-18", idEmploye: 2 }
        ];

        const notifications = [
            { id: 1, message: "Le permis de conduire de Jean Dupont expire dans moins d'un an (12/12/2023).", dateCreation: "2022-12-12", estLu: false, typeNotif: "expiration", idDoc: 2, idEmploye: 1 },
            { id: 2, message: "Le certificat de design de Sophie Martin expire dans moins d'un an (20/05/2024).", dateCreation: "2023-05-20", estLu: false, typeNotif: "expiration", idDoc: 3, idEmploye: 2 }
        ];

        const messages = [];

        // Fonctions utilitaires
        function formatDate(dateStr) {
            if (!dateStr) return '';
            const date = new Date(dateStr);
            return date.toLocaleDateString('fr-FR');
        }

        function calculerValidite(dateExpiration) {
            const today = new Date();
            const expDate = new Date(dateExpiration);
            const diffTime = expDate - today;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            if (diffDays < 0) {
                return { status: 'expiré', class: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300' };
            } else if (diffDays <= 365) {
                return { status: 'expire bientôt', class: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300' };
            } else {
                return { status: 'valide', class: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' };
            }
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toast-message');
            
            toast.className = 'toast';
            if (type === 'success') {
                toast.classList.add('bg-green-500');
            } else if (type === 'error') {
                toast.classList.add('bg-red-500');
            } else if (type === 'warning') {
                toast.classList.add('bg-yellow-500');
            }
            
            toastMessage.textContent = message;
            toast.classList.remove('hidden');
            
            // Masquer le toast après 3 secondes
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }

        // Navigation
        document.addEventListener('DOMContentLoaded', function() {
            // Initialiser la navigation
            const sidebarLinks = document.querySelectorAll('.sidebar-link');
            const views = document.querySelectorAll('[data-view]');
            
            sidebarLinks.forEach(link => {
                link.addEventListener('click', function() {
                    const target = this.getAttribute('data-target');
                    
                    // Désactiver tous les liens et vues
                    sidebarLinks.forEach(l => {
                        l.classList.remove('active', 'bg-gray-100', 'dark:bg-gray-700');
                    });
                    views.forEach(v => {
                        v.classList.remove('active-view');
                    });
                    
                    // Activer le lien et la vue cible
                    this.classList.add('active', 'bg-gray-100', 'dark:bg-gray-700');
                    document.querySelector(`[data-view="${target}"]`).classList.add('active-view');
                    
                    // Fermer le sidebar sur mobile après la sélection
                    if (window.innerWidth < 768) {
                        document.getElementById('sidebar').classList.add('-translate-x-full');
                    }
                });
            });
            
            // Basculer le sidebar sur mobile
            document.getElementById('sidebar-toggle').addEventListener('click', function() {
                const sidebar = document.getElementById('sidebar');
                sidebar.classList.toggle('-translate-x-full');
            });
            
            // Basculer le thème clair/sombre
            document.getElementById('theme-toggle').addEventListener('click', function() {
                document.documentElement.classList.toggle('dark');
            });
            
            // Notifications
            document.getElementById('notification-btn').addEventListener('click', function() {
                // Activer la vue des notifications
                sidebarLinks.forEach(l => {
                    l.classList.remove('active', 'bg-gray-100', 'dark:bg-gray-700');
                    if (l.getAttribute('data-target') === 'notifications') {
                        l.classList.add('active', 'bg-gray-100', 'dark:bg-gray-700');
                    }
                });
                
                views.forEach(v => {
                    v.classList.remove('active-view');
                });
                document.querySelector('[data-view="notifications"]').classList.add('active-view');
            });

            // Initialiser l'application
            initApp();
        });

        function initApp() {
            // Initialiser le tableau de bord
            updateDashboard();
            
            // Initialiser la liste des employés
            populateEmployeesList();
            
            // Initialiser la sélection d'employé dans la vue documents
            initDocumentView();
            
            // Initialiser les notifications
            updateNotifications();
            
            // Gestionnaire pour le formulaire d'ajout de document
            document.getElementById('document-form').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const employeId = parseInt(document.getElementById('employee-select').value);
                const nomDoc = document.getElementById('document-name').value;
                const dateDelivrance = document.getElementById('document-delivery-date').value;
                const dateExpiration = document.getElementById('document-expiry-date').value;
                
                // Vérifier si la date d'expiration est antérieure à aujourd'hui
                const today = new Date();
                const expDate = new Date(dateExpiration);
                if (expDate < today) {
                    showToast("La date d'expiration ne peut pas être dans le passé.", 'error');
                    return;
                }
                
                // Créer un nouveau document
                const newDocument = {
                    id: documents.length + 1,
                    nom: nomDoc,
                    chemin: "document_" + (documents.length + 1) + ".pdf",
                    dateDelivrance: dateDelivrance,
                    dateExpiration: dateExpiration,
                    dateUpload: new Date().toISOString().split('T')[0],
                    idEmploye: employeId
                };
                
                // Ajouter le document à la liste
                documents.push(newDocument);
                
                // Vérifier si le document expire dans moins d'un an
                const diffTime = expDate - today;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                if (diffDays <= 365) {
                    // Créer une notification pour l'expiration
                    const employe = employes.find(e => e.id === employeId);
                    const notification = {
                        id: notifications.length + 1,
                        message: `Le document "${nomDoc}" de ${employe.prenom} ${employe.nom} expire dans moins d'un an (${formatDate(dateExpiration)}).`,
                        dateCreation: new Date().toISOString().split('T')[0],
                        estLu: false,
                        typeNotif: "expiration",
                        idDoc: newDocument.id,
                        idEmploye: employeId
                    };
                    
                    notifications.push(notification);
                    updateNotifications();
                }
                
                // Mettre à jour l'affichage
                updateDocumentsList(employeId);
                updateDashboard();
                
                // Réinitialiser le formulaire
                document.getElementById('document-form').reset();
                
                // Afficher un message de succès
                showToast("Document ajouté avec succès!");
            });
            
            // Gestionnaire pour le formulaire de message
            document.getElementById('message-form').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const destinataireId = parseInt(document.getElementById('message-employee').value);
                const contenu = document.getElementById('message-content').value;
                
                // Créer un nouveau message
                const newMessage = {
                    id: messages.length + 1,
                    contenu: contenu,
                    dateEnvoi: new Date().toISOString().split('T')[0],
                    idEmployeExpediteur: 1, // Utilisateur actuel (admin)
                    idEmployeDestinataire: destinataireId,
                    estLu: false
                };
                
                // Ajouter le message à la liste
                messages.push(newMessage);
                
                // Réinitialiser le formulaire
                document.getElementById('message-form').reset();
                
                // Masquer le formulaire
                document.getElementById('notification-detail').classList.add('hidden');
                
                // Afficher un message de succès
                showToast("Message envoyé avec succès!");
            });
            
            // Marquer toutes les notifications comme lues
            document.getElementById('mark-all-read').addEventListener('click', function() {
                notifications.forEach(notif => {
                    notif.estLu = true;
                });
                
                updateNotifications();
                showToast("Toutes les notifications ont été marquées comme lues");
            });
        }

        function updateDashboard() {
            // Mettre à jour les compteurs
            document.getElementById('count-documents').textContent = documents.length;
            document.getElementById('count-employes').textContent = employes.length;
            
            // Calculer le nombre de documents qui expirent bientôt
            const today = new Date();
            const expirationCount = documents.filter(doc => {
                const expDate = new Date(doc.dateExpiration);
                const diffTime = expDate - today;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                return diffDays > 0 && diffDays <= 365;
            }).length;
            
            document.getElementById('count-expiration').textContent = expirationCount;
            
            // Mettre à jour la liste des documents récents
            const recentDocsList = document.getElementById('recent-documents');
            recentDocsList.innerHTML = '';
            
            if (documents.length === 0) {
                recentDocsList.innerHTML = `
                    <tr>
                        <td colspan="4" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">Aucun document récent</td>
                    </tr>
                `;
                return;
            }
            
            // Trier les documents par date d'upload (les plus récents d'abord)
            const sortedDocs = [...documents].sort((a, b) => {
                return new Date(b.dateUpload) - new Date(a.dateUpload);
            }).slice(0, 5); // Prendre les 5 plus récents
            
            sortedDocs.forEach(doc => {
                const employe = employes.find(e => e.id === doc.idEmploye);
                const validite = calculerValidite(doc.dateExpiration);
                
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <i class="fas fa-file-pdf text-red-500 mr-2"></i>
                            <span>${doc.nom}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        ${employe ? `${employe.prenom} ${employe.nom}` : 'Inconnu'}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        ${formatDate(doc.dateExpiration)}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs rounded-full ${validite.class}">
                            ${validite.status}
                        </span>
                    </td>
                `;
                
                recentDocsList.appendChild(row);
            });
        }

        function populateEmployeesList() {
            const container = document.getElementById('employees-container');
            container.innerHTML = '';
            
            if (employes.length === 0) {
                container.innerHTML = `
                    <div class="p-4 text-center text-gray-500 dark:text-gray-400">
                        Aucun employé trouvé. Ajoutez des employés pour commencer.
                    </div>
                `;
                return;
            }
            
            employes.forEach(employe => {
                const card = document.createElement('div');
                card.className = 'bg-white dark:bg-gray-800 rounded-lg shadow p-4 flex flex-col';
                
                // Calculer le nombre de documents pour cet employé
                const employeeDocs = documents.filter(d => d.idEmploye === employe.id).length;
                
                card.innerHTML = `
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 rounded-full bg-primary text-white flex items-center justify-center mr-3">
                            <span class="text-lg font-semibold">${employe.prenom.charAt(0)}${employe.nom.charAt(0)}</span>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold">${employe.prenom} ${employe.nom}</h3>
                            <p class="text-gray-500 dark:text-gray-400">${employe.fonction}</p>
                        </div>
                    </div>
                    <div class="mt-2 space-y-1">
                        <p><span class="text-gray-500 dark:text-gray-400 font-medium">Matricule:</span> ${employe.matricule}</p>
                        <p><span class="text-gray-500 dark:text-gray-400 font-medium">Date de recrutement:</span> ${formatDate(employe.dateRecrutement)}</p>
                        <p><span class="text-gray-500 dark:text-gray-400 font-medium">Documents:</span> ${employeeDocs}</p>
                    </div>
                    <div class="mt-4 flex justify-end space-x-2">
                        <button class="px-3 py-1 text-sm bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300 rounded hover:bg-blue-200 dark:hover:bg-blue-800 view-docs" data-id="${employe.id}">
                            <i class="fas fa-file-alt mr-1"></i> Voir documents
                        </button>
                    </div>
                `;
                
                container.appendChild(card);
            });
            
            // Ajouter des gestionnaires d'événements pour les boutons "Voir documents"
            document.querySelectorAll('.view-docs').forEach(btn => {
                btn.addEventListener('click', function() {
                    const employeId = parseInt(this.getAttribute('data-id'));
                    
                    // Changer la vue vers "documents"
                    document.querySelectorAll('.sidebar-link').forEach(l => {
                        l.classList.remove('active', 'bg-gray-100', 'dark:bg-gray-700');
                        if (l.getAttribute('data-target') === 'documents') {
                            l.classList.add('active', 'bg-gray-100', 'dark:bg-gray-700');
                        }
                    });
                    
                    document.querySelectorAll('[data-view]').forEach(v => {
                        v.classList.remove('active-view');
                    });
                    document.querySelector('[data-view="documents"]').classList.add('active-view');
                    
                    // Sélectionner l'employé dans le select
                    document.getElementById('employee-select').value = employeId;
                    
                    // Déclencher l'événement change pour afficher les documents
                    const event = new Event('change');
                    document.getElementById('employee-select').dispatchEvent(event);
                });
            });
            
            // Configurer la recherche
            document.getElementById('search-employee').addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                
                document.querySelectorAll('#employees-container > div').forEach(card => {
                    if (card.textContent.toLowerCase().includes(searchTerm)) {
                        card.classList.remove('hidden');
                    } else {
                        card.classList.add('hidden');
                    }
                });
            });
        }

        function initDocumentView() {
            const selectEmploye = document.getElementById('employee-select');
            
            // Remplir la liste des employés
            selectEmploye.innerHTML = '<option value="">Sélectionnez un employé</option>';
            
            employes.forEach(employe => {
                const option = document.createElement('option');
                option.value = employe.id;
                option.textContent = `${employe.prenom} ${employe.nom} (${employe.matricule})`;
                selectEmploye.appendChild(option);
            });
            
            // Gestionnaire d'événement pour la sélection d'un employé
            selectEmploye.addEventListener('change', function() {
                const employeId = parseInt(this.value);
                if (employeId) {
                    document.getElementById('document-form-container').classList.remove('hidden');
                    document.getElementById('employee-documents').classList.remove('hidden');
                    
                    updateDocumentsList(employeId);
                } else {
                    document.getElementById('document-form-container').classList.add('hidden');
                    document.getElementById('employee-documents').classList.add('hidden');
                }
            });
        }

        function updateDocumentsList(employeId) {
            const documentsList = document.getElementById('employee-documents-list');
            documentsList.innerHTML = '';
            
            const employeeDocs = documents.filter(d => d.idEmploye === employeId);
            
            if (employeeDocs.length === 0) {
                documentsList.innerHTML = `
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">Aucun document trouvé pour cet employé</td>
                    </tr>
                `;
                return;
            }
            
            employeeDocs.forEach(doc => {
                const validite = calculerValidite(doc.dateExpiration);
                
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <i class="fas fa-file-pdf text-red-500 mr-2"></i>
                            <span>${doc.nom}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        ${formatDate(doc.dateDelivrance)}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        ${formatDate(doc.dateExpiration)}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs rounded-full ${validite.class}">
                            ${validite.status}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <button class="text-primary hover:text-primaryDark mr-3 view-document" data-id="${doc.id}">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="text-red-600 hover:text-red-800 delete-document" data-id="${doc.id}">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </td>
                `;
                
                documentsList.appendChild(row);
            });
            
            // Ajouter des gestionnaires d'événements pour les boutons
            document.querySelectorAll('.view-document').forEach(btn => {
                btn.addEventListener('click', function() {
                    const docId = parseInt(this.getAttribute('data-id'));
                    const doc = documents.find(d => d.id === docId);
                    
                    // Simuler l'affichage du document (dans un cas réel, cela ouvrirait le document)
                    alert(`Affichage du document: ${doc.nom}`);
                });
            });
            
            document.querySelectorAll('.delete-document').forEach(btn => {
                btn.addEventListener('click', function() {
                    const docId = parseInt(this.getAttribute('data-id'));
                    const docIndex = documents.findIndex(d => d.id === docId);
                    
                    if (docIndex !== -1) {
                        // Supprimer le document
                        documents.splice(docIndex, 1);
                        
                        // Supprimer les notifications associées
                        const notifIndex = notifications.findIndex(n => n.idDoc === docId);
                        if (notifIndex !== -1) {
                            notifications.splice(notifIndex, 1);
                            updateNotifications();
                        }
                        
                        // Mettre à jour l'affichage
                        updateDocumentsList(parseInt(document.getElementById('employee-select').value));
                        updateDashboard();
                        
                        showToast("Document supprimé avec succès");
                    }
                });
            });
        }

        function updateNotifications() {
            const notifCount = notifications.filter(n => !n.estLu).length;
            const badgeElement = document.getElementById('notification-count');
            
            if (notifCount > 0) {
                badgeElement.textContent = notifCount;
                badgeElement.classList.remove('hidden');
            } else {
                badgeElement.classList.add('hidden');
            }
            
            // Mettre à jour la liste des notifications
            const notifList = document.getElementById('notifications-list');
            notifList.innerHTML = '';
            
            if (notifications.length === 0) {
                notifList.innerHTML = `
                    <div class="p-4 text-center text-gray-500 dark:text-gray-400">
                        Aucune notification disponible.
                    </div>
                `;
                return;
            }
            
            // Trier les notifications par date de création (les plus récentes d'abord) et par statut de lecture
            const sortedNotifs = [...notifications].sort((a, b) => {
                if (a.estLu !== b.estLu) return a.estLu ? 1 : -1;
                return new Date(b.dateCreation) - new Date(a.dateCreation);
            });
            
            sortedNotifs.forEach(notif => {
                const notifItem = document.createElement('div');
                notifItem.className = `p-4 hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer ${notif.estLu ? '' : 'bg-blue-50 dark:bg-blue-900'}`;
                
                const employe = employes.find(e => e.id === notif.idEmploye);
                
                notifItem.innerHTML = `
                    <div class="flex items-start">
                        <div class="h-8 w-8 rounded-full bg-${notif.estLu ? 'gray' : 'primary'}-100 flex items-center justify-center mr-3">
                            <i class="fas fa-bell text-${notif.estLu ? 'gray' : 'primary'}-500"></i>
                        </div>
                        <div class="flex-grow">
                            <p class="${notif.estLu ? 'text-gray-600 dark:text-gray-400' : 'font-semibold text-gray-800 dark:text-white'}">${notif.message}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                ${formatDate(notif.dateCreation)}
                                ${employe ? `- ${employe.prenom} ${employe.nom}` : ''}
                            </p>
                        </div>
                        ${notif.estLu ? '' : `
                            <button class="ml-2 text-primary hover:text-primaryDark mark-read" data-id="${notif.id}">
                                <i class="fas fa-check"></i>
                            </button>
                        `}
                    </div>
                `;
                
                notifList.appendChild(notifItem);
                
                // Ouvrir le formulaire de message au clic sur la notification
                notifItem.addEventListener('click', function(e) {
                    // Ne pas réagir si on a cliqué sur le bouton de marquage comme lu
                    if (e.target.closest('.mark-read')) return;
                    
                    // Ouvrir le formulaire de message
                    document.getElementById('notification-detail').classList.remove('hidden');
                    
                    // Mettre à jour le select des employés
                    const selectMessageEmploye = document.getElementById('message-employee');
                    selectMessageEmploye.innerHTML = '';
                    
                    employes.forEach(employe => {
                        const option = document.createElement('option');
                        option.value = employe.id;
                        option.textContent = `${employe.prenom} ${employe.nom} (${employe.matricule})`;
                        
                        // Sélectionner l'employé concerné par la notification
                        if (employe.id === notif.idEmploye) {
                            option.selected = true;
                        }
                        
                        selectMessageEmploye.appendChild(option);
                    });
                    
                    // Préremplir un message si c'est une notification d'expiration
                    if (notif.typeNotif === 'expiration') {
                        const doc = documents.find(d => d.id === notif.idDoc);
                        if (doc) {
                            document.getElementById('message-content').value = 
                                `Bonjour,\n\nNous vous informons que votre document "${doc.nom}" expire le ${formatDate(doc.dateExpiration)}.\n\nVeuillez procéder à son renouvellement dans les meilleurs délais.\n\nCordialement,\nLe service des ressources humaines`;
                        }
                    }
                    
                    // Marquer la notification comme lue si ce n'est pas déjà fait
                    if (!notif.estLu) {
                        notif.estLu = true;
                        updateNotifications();
                    }
                });
            });
            
            // Ajouter des gestionnaires d'événements pour les boutons "Marquer comme lu"
            document.querySelectorAll('.mark-read').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation(); // Empêcher le déclenchement du clic sur le parent
                    
                    const notifId = parseInt(this.getAttribute('data-id'));
                    const notif = notifications.find(n => n.id === notifId);
                    
                    if (notif) {
                        notif.estLu = true;
                        updateNotifications();
                    }
                });
            });
            
            // Mettre à jour le tableau de bord
            updateDashboard();
        }
    </script>
</body>
</html>