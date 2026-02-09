<?php
// Assurez-vous que la session est démarrée
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Content-Type: application/json");
    echo json_encode(['error' => 'Utilisateur non connecté']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Paramètres de filtrage
$statut = isset($_POST['statut']) ? $_POST['statut'] : 'en cours';
$matricule = isset($_POST['matricule']) ? $_POST['matricule'] : '';
$ville = isset($_POST['ville']) ? $_POST['ville'] : '';
$service = isset($_POST['service']) ? $_POST['service'] : '';
$formation = isset($_POST['formation']) ? $_POST['formation'] : '';

try {
    // Construction de la requête SQL avec les filtres
    $query = "SELECT lf.id_empl, lf.id_formation, lf.date_debut, lf.date_deroulement, 
                lf.lieu, lf.numero_formation, lf.statut, 
                e.matricule, e.nom_empl, e.prenom_empl, e.grade, e.id_ville, e.id_service,
                f.nom_formation, 
                s.nom_service, 
                v.nom_ville
              FROM LIGNE_FORMATION lf
              JOIN EMPLOYE e ON lf.id_empl = e.id_empl
              JOIN FORMATION f ON lf.id_formation = f.id_formation
              JOIN SERVICE s ON e.id_service = s.id_service
              JOIN VILLE v ON e.id_ville = v.id_ville
              WHERE lf.statut = :statut";
    
    // Ajouter les conditions de filtrage
    if (!empty($matricule)) {
        $query .= " AND e.matricule LIKE :matricule";
    }
    
    if (!empty($ville)) {
        $query .= " AND e.id_ville = :ville";
    }
    
    if (!empty($service)) {
        $query .= " AND e.id_service = :service";
    }
    
    if (!empty($formation)) {
        $query .= " AND lf.id_formation = :formation";
    }
    
    $query .= " ORDER BY lf.date_deroulement DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':statut', $statut);
    
    if (!empty($matricule)) {
        $matriculeSearch = "%$matricule%";
        $stmt->bindParam(':matricule', $matriculeSearch);
    }
    
    if (!empty($ville)) {
        $stmt->bindParam(':ville', $ville);
    }
    
    if (!empty($service)) {
        $stmt->bindParam(':service', $service);
    }
    
    if (!empty($formation)) {
        $stmt->bindParam(':formation', $formation);
    }
    
    $stmt->execute();
    $formations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Retourner les résultats au format JSON pour DataTables
    header("Content-Type: application/json");
    echo json_encode(['data' => $formations]);
    
} catch (PDOException $e) {
    header("Content-Type: application/json");
    echo json_encode(['error' => 'Erreur: ' . $e->getMessage()]);
}
?>