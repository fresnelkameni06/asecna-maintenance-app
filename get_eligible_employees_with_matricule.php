<?php
// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si les paramètres nécessaires ont été fournis
if (!isset($_POST['formation_id']) || !isset($_POST['service_id'])) {
    echo json_encode(['error' => 'Paramètres manquants']);
    exit;
}

$formation_id = $_POST['formation_id'];
$service_id = $_POST['service_id'];

// Construction de la requête de base pour récupérer les employés éligibles
$query = "
    SELECT 
        e.id_empl, 
        e.matricule,
        e.nom_empl, 
        e.prenom_empl, 
        e.grade, 
        e.nationalité, 
        e.genre_empl, 
        e.date_recrutement,
        v.nom_ville,
        (SELECT MAX(lf.date_deroulement) 
         FROM LIGNE_FORMATION lf 
         WHERE lf.id_empl = e.id_empl AND lf.id_formation = :formation_id) AS date_derniere_formation
    FROM 
        EMPLOYE e
    JOIN 
        VILLE v ON e.id_ville = v.id_ville
    WHERE 
        e.id_service = :service_id
    ORDER BY 
        e.nom_empl, e.prenom_empl
";

try {
    // Préparer et exécuter la requête
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':formation_id', $formation_id);
    $stmt->bindParam(':service_id', $service_id);
    $stmt->execute();
    $employes = $stmt->fetchAll();
    
    // Préparer les données pour le tableau
    $eligibles = [];
    
    foreach ($employes as $employe) {
        $id_empl = $employe['id_empl'];
        
        // Calculer l'ancienneté à l'entreprise
        $date_recrutement = new DateTime($employe['date_recrutement']);
        $date_actuelle = new DateTime();
        $difference_entreprise = $date_recrutement->diff($date_actuelle);
        $anciennete_entreprise = $difference_entreprise->y . " ans et " . $difference_entreprise->m . " mois";
        $annees_entreprise = $difference_entreprise->y;
        
        // Déterminer le type de stage (qualification ou recyclage)
        $type_stage = '';
        $anciennete_formation = '0';
        
        if (is_null($employe['date_derniere_formation'])) {
            // Employé n'a jamais fait la formation
            if ($annees_entreprise >= 1) {
                $type_stage = 'Qualification';
                
                $eligibles[] = [
                    'id_empl' => $id_empl,
                    'matricule' => $employe['matricule'],
                    'nom_complet' => $employe['nom_empl'] . ' ' . $employe['prenom_empl'],
                    'grade' => $employe['grade'],
                    'ville' => $employe['nom_ville'],
                    'type_stage' => $type_stage,
                    'anciennete_formation' => $anciennete_formation,
                    'anciennete_entreprise' => $anciennete_entreprise,
                    'genre' => $employe['genre_empl'],
                    'nationalite' => $employe['nationalité']
                ];
            }
        } else {
            // Employé a déjà fait la formation
            $date_formation = new DateTime($employe['date_derniere_formation']);
            $difference_formation = $date_formation->diff($date_actuelle);
            $annees_formation = $difference_formation->y;
            
            if ($annees_formation >= 1) {
                $type_stage = 'Recyclage';
                $anciennete_formation = $difference_formation->y . " ans et " . $difference_formation->m . " mois";
                
                $eligibles[] = [
                    'id_empl' => $id_empl,
                    'matricule' => $employe['matricule'],
                    'nom_complet' => $employe['nom_empl'] . ' ' . $employe['prenom_empl'],
                    'grade' => $employe['grade'],
                    'ville' => $employe['nom_ville'],
                    'type_stage' => $type_stage,
                    'anciennete_formation' => $anciennete_formation,
                    'anciennete_entreprise' => $anciennete_entreprise,
                    'genre' => $employe['genre_empl'],
                    'nationalite' => $employe['nationalité']
                ];
            }
        }
    }
    
    echo json_encode($eligibles);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur de base de données: ' . $e->getMessage()]);
}
?>