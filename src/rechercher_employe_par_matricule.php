<?php
// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si le matricule est fourni
if (isset($_GET['matricule']) && !empty($_GET['matricule'])) {
    $matricule = $_GET['matricule'];
    
    // Préparer la requête pour rechercher l'employé par matricule
    $query = "SELECT id_empl, matricule, nom_empl, prenom_empl FROM EMPLOYE WHERE matricule LIKE :matricule";
    $stmt = $conn->prepare($query);
    $stmt->execute([':matricule' => '%' . $matricule . '%']);
    
    // Récupérer le résultat
    $employe = $stmt->fetch();
    
    // Vérifier si un employé a été trouvé
    if ($employe) {
        // Retourner les informations de l'employé au format JSON
        echo json_encode([
            'success' => true,
            'employe' => $employe
        ]);
    } else {
        // Aucun employé trouvé
        echo json_encode([
            'success' => false,
            'message' => 'Aucun employé trouvé avec ce matricule'
        ]);
    }
} else {
    // Matricule non fourni
    echo json_encode([
        'success' => false,
        'message' => 'Veuillez fournir un matricule'
    ]);
}
?>