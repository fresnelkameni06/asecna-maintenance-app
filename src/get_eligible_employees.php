<?php
// Fichier: get_eligible_employees.php
require_once 'config/db_connect.php';

// Vérifier si les paramètres requis sont présents
if(!isset($_POST['formation_id']) || !isset($_POST['service_id'])) {
    echo json_encode(['error' => 'Paramètres manquants']);
    exit;
}

$formation_id = $_POST['formation_id'];
$service_id = $_POST['service_id'];
$date_actuelle = date('Y-m-d');

// Fonction pour calculer l'ancienneté
function calculerAnciennete($date_debut) {
    $date_debut = new DateTime($date_debut);
    $date_actuelle = new DateTime();
    $difference = $date_debut->diff($date_actuelle);
    
    $annees = $difference->y;
    $mois = $difference->m;
    
    return "$annees ans et $mois mois";
}

// Récupérer tous les employés du service correspondant à la formation
$stmt = $conn->prepare("
    SELECT 
        e.id_empl, 
        e.nom_empl, 
        e.prenom_empl, 
        e.grade, 
        e.nationalité, 
        e.genre_empl, 
        e.date_recrutement,
        v.nom_ville
    FROM 
        EMPLOYE e
    JOIN 
        VILLE v ON e.id_ville = v.id_ville
    WHERE 
        e.id_service = :service_id
");
$stmt->bindParam(':service_id', $service_id);
$stmt->execute();
$employes = $stmt->fetchAll();

$resultats = [];

foreach ($employes as $employe) {
    $id_empl = $employe['id_empl'];
    
    // Calculer l'ancienneté à l'entreprise
    $date_recrutement = new DateTime($employe['date_recrutement']);
    $date_actuelle = new DateTime();
    $difference_entreprise = $date_recrutement->diff($date_actuelle);
    $anciennete_entreprise = calculerAnciennete($employe['date_recrutement']);
    $annees_entreprise = $difference_entreprise->y;
    
    // Vérifier si l'employé a déjà suivi cette formation
    $stmt = $conn->prepare("
        SELECT 
            date_deroulement,
            statut
        FROM 
            LIGNE_FORMATION
        WHERE 
            id_empl = :id_empl 
            AND id_formation = :id_formation
        ORDER BY 
            date_deroulement DESC
        LIMIT 1
    ");
    $stmt->bindParam(':id_empl', $id_empl);
    $stmt->bindParam(':id_formation', $formation_id);
    $stmt->execute();
    $formation_suivie = $stmt->fetch();
    
    // CONDITION 1: Employé n'a jamais fait la formation et est à l'entreprise depuis plus d'1 an
    if (!$formation_suivie && $annees_entreprise >= 1) {
        $resultats[] = [
            'nom_complet' => $employe['nom_empl'] . ' ' . $employe['prenom_empl'],
            'grade' => $employe['grade'],
            'ville' => $employe['nom_ville'],
            'type_stage' => 'Qualification',
            'anciennete_formation' => '0',
            'anciennete_entreprise' => $anciennete_entreprise,
            'genre' => $employe['genre_empl'],
            'nationalite' => $employe['nationalité']
        ];
    } 
    // CONDITION 2: Employé a déjà fait la formation il y a plus d'1 an
    elseif ($formation_suivie) {
        $date_formation = new DateTime($formation_suivie['date_deroulement']);
        $difference_formation = $date_formation->diff($date_actuelle);
        $annees_formation = $difference_formation->y;
        
        if ($annees_formation >= 1) {
            $resultats[] = [
                'nom_complet' => $employe['nom_empl'] . ' ' . $employe['prenom_empl'],
                'grade' => $employe['grade'],
                'ville' => $employe['nom_ville'],
                'type_stage' => 'Recyclage',
                'anciennete_formation' => calculerAnciennete($formation_suivie['date_deroulement']),
                'anciennete_entreprise' => $anciennete_entreprise,
                'genre' => $employe['genre_empl'],
                'nationalite' => $employe['nationalité']
            ];
        }
    }
}

// Retourner les résultats au format JSON
echo json_encode($resultats);
?>