<?php
// Démarrer la mise en tampon de sortie
ob_start();

// Activer le rapport d'erreurs mais ne pas les afficher
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Require FPDF library
require('fpdf.php');

// Connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si l'ID de la formation est fourni
if (!isset($_GET['formation_id']) || empty($_GET['formation_id'])) {
    die("Veuillez spécifier une formation");
}

$formation_id = $_GET['formation_id'];

// Récupérer les informations de la formation
$stmt = $conn->prepare("
    SELECT f.nom_formation, s.nom_service, s.id_service 
    FROM FORMATION f 
    JOIN SERVICE s ON f.id_service = s.id_service 
    WHERE f.id_formation = :formation_id
");
$stmt->bindParam(':formation_id', $formation_id);
$stmt->execute();
$formation = $stmt->fetch();

if (!$formation) {
    die("Formation non trouvée");
}

$service_id = $formation['id_service'];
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

// Construction de la requête de base pour récupérer les employés éligibles
$query = "
    SELECT 
        e.id_empl, 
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
";

// Ajout des filtres pour la requête SQL
$params = [
    ':formation_id' => $formation_id,
    ':service_id' => $service_id
];

// Appliquer les filtres si fournis
if (isset($_GET['ville']) && !empty($_GET['ville'])) {
    $query .= " AND v.nom_ville = :ville";
    $params[':ville'] = $_GET['ville'];
}

if (isset($_GET['grade']) && !empty($_GET['grade'])) {
    $query .= " AND e.grade LIKE :grade";
    $params[':grade'] = '%' . $_GET['grade'] . '%';
}

if (isset($_GET['genre']) && !empty($_GET['genre'])) {
    $query .= " AND e.genre_empl = :genre";
    $params[':genre'] = $_GET['genre'];
}

$query .= " ORDER BY e.nom_empl, e.prenom_empl";

// Stocker le filtre de type de stage pour l'utiliser plus tard
$type_stage_filter = isset($_GET['type_stage']) && !empty($_GET['type_stage']) ? $_GET['type_stage'] : '';

// Préparer et exécuter la requête
$stmt = $conn->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$employes = $stmt->fetchAll();

// Préparer les données pour le PDF
$eligibles = [];

foreach ($employes as $employe) {
    $id_empl = $employe['id_empl'];
    
    // Calculer l'ancienneté à l'entreprise
    $date_recrutement = new DateTime($employe['date_recrutement']);
    $date_actuelle = new DateTime();
    $difference_entreprise = $date_recrutement->diff($date_actuelle);
    $anciennete_entreprise = calculerAnciennete($employe['date_recrutement']);
    $annees_entreprise = $difference_entreprise->y;
    
    // Déterminer le type de stage (qualification ou recyclage)
    $type_stage = '';
    $anciennete_formation = '0';
    
    if (is_null($employe['date_derniere_formation'])) {
        // Employé n'a jamais fait la formation
        if ($annees_entreprise >= 1) {
            $type_stage = 'Qualification';
            
            // Vérifier le filtre de type de stage avant d'ajouter l'employé
            if (empty($type_stage_filter) || $type_stage === $type_stage_filter) {
                $eligibles[] = [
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
    } else {
        // Employé a déjà fait la formation
        $date_formation = new DateTime($employe['date_derniere_formation']);
        $difference_formation = $date_formation->diff($date_actuelle);
        $annees_formation = $difference_formation->y;
        
        if ($annees_formation >= 1) {
            $type_stage = 'Recyclage';
            $anciennete_formation = calculerAnciennete($employe['date_derniere_formation']);
            
            // Vérifier le filtre de type de stage avant d'ajouter l'employé
            if (empty($type_stage_filter) || $type_stage === $type_stage_filter) {
                $eligibles[] = [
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
}

// Extension FPDF pour ajouter en-tête et pied de page
class PDF extends FPDF
{
    // En-tête de page
    function Header()
    {
        global $formation;
        
        // Logo
        $this->Image('asecna-logo.png', 10, 3, 30);
        
        // Police Arial gras 15
        $this->SetFont('Arial', 'B', 15);
        
        // Couleur du titre
        $this->SetTextColor(8, 100, 131);
        
        // Titre
        $this->Cell(0, 10, mb_convert_encoding('Employés éligibles pour un stage de formation', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        
        // Sous-titre avec nom de la formation
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, mb_convert_encoding('Formation: ' . $formation['nom_formation'] . ' - Service: ' . $formation['nom_service'], 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        
        // Police normale pour la date
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        
        // Date d'impression
        $this->Cell(0, 6, 'Date: ' . date('d/m/Y'), 0, 1, 'R');
        
        // Saut de ligne
        $this->Ln(5);
    }
    
    // Pied de page
    function Footer()
    {
        // Positionnement à 1,5 cm du bas
        $this->SetY(-15);
        
        // Police Arial italique 8
        $this->SetFont('Arial', 'I', 8);
        
        // Numéro de page
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

// Création du PDF
$pdf = new PDF('L', 'mm', 'A4'); // Paysage (L)
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);

// Légende pour les types de formation
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 8, mb_convert_encoding('Types de stage:', 'ISO-8859-1', 'UTF-8'), 0, 1);

// Qualification
$pdf->SetFillColor(254, 202, 202); // Rouge clair
$pdf->Cell(40, 6, mb_convert_encoding('Qualification', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell(90, 6, mb_convert_encoding('Employés n\'ayant jamais fait la formation (ancienneté > 1 an)', 'ISO-8859-1', 'UTF-8'), 0, 1);

// Recyclage
$pdf->SetFillColor(187, 247, 208); // Vert clair
$pdf->Cell(40, 6, mb_convert_encoding('Recyclage', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell(90, 6, mb_convert_encoding('Employés ayant fait la formation il y a plus d\'un an', 'ISO-8859-1', 'UTF-8'), 0, 1);

$pdf->Ln(5);

// En-têtes du tableau
$pdf->SetFillColor(8, 100, 131);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 10);

// Définir la largeur des colonnes
$colWidths = [50, 25, 25, 35, 35, 35, 20, 30];

$pdf->Cell($colWidths[0], 10, mb_convert_encoding('Nom & Prénom', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[1], 10, mb_convert_encoding('Grade', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[2], 10, mb_convert_encoding('Ville', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[3], 10, mb_convert_encoding('Type Stage', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[4], 10, mb_convert_encoding('Ancienneté Formation', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[5], 10, mb_convert_encoding('Ancienneté Entreprise', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[6], 10, mb_convert_encoding('Genre', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[7], 10, mb_convert_encoding('Nationalité', 'ISO-8859-1', 'UTF-8'), 1, 1, 'C', true);

// Corps du tableau
$pdf->SetFont('Arial', '', 9);
$rowCount = 0;
$fillRow = false;

if (count($eligibles) > 0) {
    foreach ($eligibles as $employe) {
        $pdf->SetFillColor(245, 245, 245); // Gris clair pour les lignes alternées
        $pdf->SetTextColor(0, 0, 0);
        
        // Colorier le type de stage
        if ($employe['type_stage'] === 'Qualification') {
            $typeColor = [254, 202, 202]; // Rouge clair pour qualification
        } else {
            $typeColor = [187, 247, 208]; // Vert clair pour recyclage
        }
        
        $genre = ($employe['genre'] === 'M') ? 'Masculin' : 'Féminin';
        
        $pdf->Cell($colWidths[0], 8, mb_convert_encoding($employe['nom_complet'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fillRow);
        $pdf->Cell($colWidths[1], 8, mb_convert_encoding($employe['grade'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fillRow);
        $pdf->Cell($colWidths[2], 8, mb_convert_encoding($employe['ville'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fillRow);
        
        // Sauvegarder les couleurs de fond et de texte actuelles
        $currentFillColor = $fillRow ? [245, 245, 245] : [255, 255, 255];
        $currentTextColor = [0, 0, 0];
        
        // Appliquer la couleur pour le type de stage
        $pdf->SetFillColor($typeColor[0], $typeColor[1], $typeColor[2]);
        $pdf->Cell($colWidths[3], 8, mb_convert_encoding($employe['type_stage'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
        
        // Restaurer les couleurs d'origine
        $pdf->SetFillColor($currentFillColor[0], $currentFillColor[1], $currentFillColor[2]);
        $pdf->SetTextColor($currentTextColor[0], $currentTextColor[1], $currentTextColor[2]);
        
        $pdf->Cell($colWidths[4], 8, mb_convert_encoding($employe['anciennete_formation'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', $fillRow);
        $pdf->Cell($colWidths[5], 8, mb_convert_encoding($employe['anciennete_entreprise'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', $fillRow);
        $pdf->Cell($colWidths[6], 8, mb_convert_encoding($genre, 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', $fillRow);
        $pdf->Cell($colWidths[7], 8, mb_convert_encoding($employe['nationalite'], 'ISO-8859-1', 'UTF-8'), 1, 1, 'L', $fillRow);
        
        $rowCount++;
        $fillRow = !$fillRow; // Alterner les couleurs de fond
    }
} else {
    $pdf->Cell(array_sum($colWidths), 10, mb_convert_encoding('Aucun employé éligible trouvé', 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');
}

// Ajouter le nombre total d'employés
$pdf->Ln(10);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 8, mb_convert_encoding("Nombre d'employés éligibles: $rowCount", 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');

// Calculer le pourcentage d'employés éligibles
$totalQuery = "SELECT COUNT(*) as total FROM EMPLOYE WHERE id_service = :service_id";
$stmt = $conn->prepare($totalQuery);
$stmt->bindParam(':service_id', $service_id);
$stmt->execute();
$totalRow = $stmt->fetch();
$totalEmployees = $totalRow['total'];

$percentage = ($totalEmployees > 0) ? round(($rowCount / $totalEmployees) * 100, 2) : 0;

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 8, mb_convert_encoding("Pourcentage par rapport à l'effectif du service: $percentage%", 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');

// Nettoyer tout ce qui pourrait être dans le buffer
ob_end_clean();

// Vérifier si on doit sauvegarder le fichier ou l'afficher directement
$saveToFile = false;

if ($saveToFile) {
    // Définir le chemin d'enregistrement
    $directory = "rapports";  // Chemin où enregistrer les PDF
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true); // Créer le dossier s'il n'existe pas
    }
    $filename = $directory . "/formation_" . $formation_id . "_" . date('Y-m-d') . ".pdf";
    
    // Enregistrer le fichier sur le disque
    $pdf->Output('F', $filename);
    
    // Vérifier si le fichier a bien été enregistré
    if (file_exists($filename)) {
        // Ouvrir le fichier dans le navigateur
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($filename) . '"');
        readfile($filename);
    } else {
        echo "Erreur : Impossible d'enregistrer le fichier PDF.";
    }
} else {
    // Afficher directement dans le navigateur
    $pdf->Output('I', 'formation_' . $formation_id . '_' . date('Y-m-d') . '.pdf');
}

exit;
?>