<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Vérifier si les données nécessaires sont envoyées
if (!isset($_POST['formation_id']) || !isset($_POST['employee_ids']) || 
    !isset($_POST['date_debut']) || !isset($_POST['date_deroulement']) || 
    !isset($_POST['lieu_formation'])) {
    
    echo json_encode([
        'success' => false,
        'message' => 'Données manquantes.'
    ]);
    exit();
}

// Récupérer les données POST
$formation_id = $_POST['formation_id'];
$employee_ids = $_POST['employee_ids'];
$date_debut = $_POST['date_debut'];
$date_deroulement = $_POST['date_deroulement'];
$lieu_formation = $_POST['lieu_formation'];
$message = isset($_POST['message']) ? $_POST['message'] : '';
// Dans le fichier send_formation_notifications.php
// Après avoir récupéré les paramètres de la requête

$date_debut_formation = $_POST['date_debut_formation'];
$date_actuelle = date('Y-m-d');

// Déterminer le statut initial en fonction de la date de début
if (strtotime($date_debut_formation) > strtotime($date_actuelle)) {
    $statut_initial = 'Planifiée'; // Date de début dans le futur -> Planifiée
} else {
    $statut_initial = 'en cours'; // Date de début aujourd'hui ou dans le passé -> en cours
}

// Puis, lors de l'insertion dans la table LIGNE_FORMATION
$query = "INSERT INTO LIGNE_FORMATION (id_empl, id_formation, date_debut, date_deroulement, lieu, statut) 
          VALUES (:id_empl, :id_formation, :date_debut, :date_fin, :lieu, :statut)";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $employee_id);
$stmt->bindParam(':id_formation', $formation_id);
$stmt->bindParam(':date_debut', $date_debut_formation);
$stmt->bindParam(':date_fin', $date_fin_formation);
$stmt->bindParam(':lieu', $lieu_formation);
$stmt->bindParam(':statut', $statut_initial);
$stmt->execute();

// Valider que employee_ids est un tableau
if (!is_array($employee_ids)) {
    $employee_ids = [$employee_ids];
}

// Connexion à la base de données
require_once 'config/db_connect.php';

try {
    // Débuter une transaction
    $conn->beginTransaction();
    
    // Récupérer les détails de la formation
    $query = "SELECT nom_formation FROM FORMATION WHERE id_formation = :id_formation";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_formation', $formation_id);
    $stmt->execute();
    $formation = $stmt->fetch();
    
    if (!$formation) {
        throw new Exception("Formation introuvable.");
    }
    
    $nom_formation = $formation['nom_formation'];
    $count = 0;
    $id_expediteur = $_SESSION['id_empl'];
    $date_creation = date('Y-m-d H:i:s');
    
    // Créer une entrée dans LIGNE_FORMATION pour chaque employé et envoyer une notification
    foreach ($employee_ids as $id_empl) {
        // Vérifier si cet employé a déjà une entrée pour cette formation
        $query = "SELECT COUNT(*) as count FROM LIGNE_FORMATION 
                  WHERE id_empl = :id_empl AND id_formation = :id_formation";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_empl', $id_empl);
        $stmt->bindParam(':id_formation', $formation_id);
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            // Mettre à jour l'entrée existante
            $query = "UPDATE LIGNE_FORMATION 
                      SET date_debut = :date_debut, date_deroulement = :date_deroulement, 
                          lieu = :lieu, statut = 'en cours' 
                      WHERE id_empl = :id_empl AND id_formation = :id_formation";
        } 
        // Créer une notification pour cet employé
        $notification_message = "Vous êtes inscrit(e) à la formation \"$nom_formation\" qui aura lieu du " . 
                                date('d/m/Y', strtotime($date_debut)) . " au " . 
                                date('d/m/Y', strtotime($date_deroulement)) . " à $lieu_formation.";
        
        if (!empty($message)) {
            $notification_message .= " Message: $message";
        }
        
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                  VALUES (:message, :date_creation, 0, 'formation', :id_empl)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $notification_message);
        $stmt->bindParam(':date_creation', $date_creation);
        $stmt->bindParam(':id_empl', $id_empl);
        $stmt->execute();
        
        $count++;
    }
    
    // Valider la transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'count' => $count,
        'message' => "Notifications envoyées avec succès à $count employés."
    ]);
    
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $conn->rollBack();
    
    echo json_encode([
        'success' => false,
        'message' => "Erreur: " . $e->getMessage()
    ]);
}
?>