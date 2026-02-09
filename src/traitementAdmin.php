<?php
// Démarrer la session
session_start();

// Vérifier si le formulaire a été soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupérer et nettoyer les données du formulaire
    $matricule = htmlspecialchars(trim($_POST["matricule"]));
    $password = trim($_POST["password"]);
    
    // Vérifier que les champs ne sont pas vides
    if (empty($matricule) || empty($password)) {
        $_SESSION['error'] = "Tous les champs sont obligatoires!";
        header("Location: page_connexion.php"); // Rediriger vers la page de connexion
        exit();
    }
    $_SESSION['just_logged_in'] = true;
    // Après la validation des identifiants et avant la redirection
unset($_SESSION['last_formation_check']); // Réinitialiser pour forcer les notifications lors de la prochaine page
    // Connexion à la base de données
    // Remplacez ces valeurs par vos informations de connexion réelles
    $servername = "localhost";
    $username = "root";
    $dbPassword = "";
    $dbname = "gestion_qualifs";
    
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $dbPassword);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Préparer et exécuter la requête pour rechercher l'employé
        $stmt = $conn->prepare("SELECT * FROM EMPLOYE WHERE matricule = :matricule");
        $stmt->bindParam(':matricule', $matricule);
        $stmt->execute();
        
        // Vérifier si l'employé existe
        if ($stmt->rowCount() > 0) {
            $employe = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Vérifier si le mot de passe est correct
            if (password_verify($password, $employe['password'])) {
                // Stocker les données de l'employé dans la session
                $_SESSION['id_empl'] = $employe['id_empl'];
                $_SESSION['matricule'] = $employe['matricule'];
                $_SESSION['nom_empl'] = $employe['nom_empl'];
                $_SESSION['prenom_empl'] = $employe['prenom_empl'];
                $_SESSION['type_compte'] = $employe['type_compte'];
                // Ajouter dans votre script traitementAdmin.php, à l'endroit où vous stockez les données de session
                $_SESSION['photo_profile'] = $employe['photo_profile'];
                // Rediriger selon le type de compte
                if ($employe['type_compte'] == "Admin") {
                    header("Location: dashboard.php");
                } else if($employe['type_compte'] == "User") {
                    // Pour les utilisateurs normaux
                    header("Location: user/user_dashboard.php");
                }
                else{
                     // Pour le superUtilisateur
                     header("Location: SuperU/user_dashboard.php");
                }
                exit();
            } else {
                $_SESSION['error'] = "Mot de passe incorrect!";
                header("Location: page_connexion.php");
                exit();
            }
        } else {
            $_SESSION['error'] = "Matricule non trouvé!";
            header("Location: page_connexion.php");
            exit();
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Erreur de connexion: " . $e->getMessage();
        header("Location: page_connexion.php");
        exit();
    }
    
    // Fermer la connexion
    $conn = null;
} else {
    // Si quelqu'un accède directement à ce fichier sans soumettre le formulaire
    $_SESSION['error'] = "Accès non autorisé!";
    header("Location: page_connexion.php");
    exit();
}
?>