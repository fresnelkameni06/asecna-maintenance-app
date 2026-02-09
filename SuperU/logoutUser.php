<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté en tant qu'utilisateur normal
if(isset($_SESSION['type_compte']) && $_SESSION['type_compte'] == "SuperU") {
    // Détruire toutes les variables de session
    $_SESSION = array();

    // Si vous voulez détruire complètement la session, effacez également
    // le cookie de session.
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Détruire la session
    session_destroy();

    // Message de succès (optionnel)
    session_start(); // Redémarrer la session pour pouvoir stocker le message
    $_SESSION['message'] = "Vous avez été déconnecté avec succès.";
    
    // Rediriger vers la page de connexion
    header("Location: page_connexion.php");
    exit();
} else {
    // Si ce n'est pas un utilisateur "User" qui tente de se déconnecter
    // Redirection vers une page d'erreur ou la page d'accueil
    header("Location: page_connexion.php?error=unauthorized");
    exit();
}
?>
