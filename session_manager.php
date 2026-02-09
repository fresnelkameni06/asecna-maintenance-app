<?php
// Fichier: session_manager.php

// Fonction pour vérifier si l'utilisateur vient de se connecter
function isNewLogin() {
    // Si la variable de session 'last_formation_check' n'existe pas, c'est une nouvelle connexion
    if (!isset($_SESSION['last_formation_check'])) {
        // Marquer le timestamp actuel
        $_SESSION['last_formation_check'] = time();
        return true;
    }
    
    // Si plus de 2 heures (7200 secondes) se sont écoulées, considérer comme nouvelle connexion
    $timeElapsed = time() - $_SESSION['last_formation_check'];
    if ($timeElapsed > 7200) {
        // Mettre à jour le timestamp
        $_SESSION['last_formation_check'] = time();
        return true;
    }
    
    return false;
}
?>