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

// Vérifier si les paramètres nécessaires sont fournis
if (!isset($_GET['formation_id']) || empty($_GET['formation_id']) || 
    !isset($_GET['employee_ids']) || empty($_GET['employee_ids'])) {
    die("Paramètres incorrects");
}

$formation_id = $_GET['formation_id'];
$employee_ids = explode(',', $_GET['employee_ids']);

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

// Récupérer les employés sélectionnés
$placeholders = implode(',', array_fill(0, count($employee_ids), '?'));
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
         WHERE lf.id_empl = e.id_empl AND lf.id_formation = ?) AS date_derniere_formation
    FROM 
        EMPLOYE e
    JOIN 
        VILLE v ON e.id_ville = v.id_ville
    WHERE 
        e.id_empl IN ($placeholders)
    ORDER BY 
        e.nom_empl, e.prenom_empl
";

$stmt = $conn->prepare($query);
$params = array_merge([$formation_id], $employee_ids);
$stmt->execute($params);
$employes = $stmt->fetchAll();

// Préparer les données pour le PDF
$selectedEmployees = [];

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
        }
    } else {
        // Employé a déjà fait la formation
        $date_formation = new DateTime($employe['date_derniere_formation']);
        $difference_formation = $date_formation->diff($date_actuelle);
        $annees_formation = $difference_formation->y;
        
        if ($annees_formation >= 1) {
            $type_stage = 'Recyclage';
            $anciennete_formation = $difference_formation->y . " ans et " . $difference_formation->m . " mois";
        }
    }
    
    $selectedEmployees[] = [
        'matricule' => $employe['matricule'],
        'nom_complet' => $employe['nom_empl'] . ' ' . $employe['prenom_empl'],
        'grade' => $employe['grade'],
        'ville' => $employe['nom_ville'],
        'type_stage' => $type_stage,
        'anciennete_formation' => $anciennete_formation,
        'anciennete_entreprise' => $anciennete_entreprise,
        'genre' => $employe['genre_empl'] === 'M' ? 'Masculin' : 'Féminin',
        'nationalite' => $employe['nationalité']
    ];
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
        $this->Cell(0, 10, mb_convert_encoding('Employés sélectionnés pour le stage de formation', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        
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
$colWidths = [25, 50, 25, 25, 35, 35, 35, 15, 25];

$pdf->Cell($colWidths[0], 10, mb_convert_encoding('Matricule', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[1], 10, mb_convert_encoding('Nom & Prénom', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[2], 10, mb_convert_encoding('Grade', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[3], 10, mb_convert_encoding('Ville', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[4], 10, mb_convert_encoding('Type Stage', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[5], 10, mb_convert_encoding('Ancienneté Formation', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[6], 10, mb_convert_encoding('Ancienneté Entreprise', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[7], 10, mb_convert_encoding('Genre', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($colWidths[8], 10, mb_convert_encoding('Nationalité', 'ISO-8859-1', 'UTF-8'), 1, 1, 'C', true);

// Corps du tableau
$pdf->SetFont('Arial', '', 9);
$fillRow = false;

if (count($selectedEmployees) > 0) {
    foreach ($selectedEmployees as $employe) {
        $pdf->SetFillColor(245, 245, 245); // Gris clair pour les lignes alternées
        $pdf->SetTextColor(0, 0, 0);
        
        // Colorier le type de stage
        if ($employe['type_stage'] === 'Qualification') {
            $typeColor = [254, 202, 202]; // Rouge clair pour qualification
        } else {
            $typeColor = [187, 247, 208]; // Vert clair pour recyclage
        }
        
        $pdf->Cell($colWidths[0], 8, mb_convert_encoding($employe['matricule'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fillRow);
        $pdf->Cell($colWidths[1], 8, mb_convert_encoding($employe['nom_complet'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fillRow);
        $pdf->Cell($colWidths[2], 8, mb_convert_encoding($employe['grade'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fillRow);
        $pdf->Cell($colWidths[3], 8, mb_convert_encoding($employe['ville'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fillRow);
        
        // Sauvegarder les couleurs de fond et de texte actuelles
        $currentFillColor = $fillRow ? [245, 245, 245] : [255, 255, 255];
        $currentTextColor = [0, 0, 0];
        
        // Appliquer la couleur pour le type de stage
        $pdf->SetFillColor($typeColor[0], $typeColor[1], $typeColor[2]);
        $pdf->Cell($colWidths[4], 8, mb_convert_encoding($employe['type_stage'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
        
        // Restaurer les couleurs d'origine
        $pdf->SetFillColor($currentFillColor[0], $currentFillColor[1], $currentFillColor[2]);
        $pdf->SetTextColor($currentTextColor[0], $currentTextColor[1], $currentTextColor[2]);
        
        $pdf->Cell($colWidths[5], 8, mb_convert_encoding($employe['anciennete_formation'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', $fillRow);
        $pdf->Cell($colWidths[6], 8, mb_convert_encoding($employe['anciennete_entreprise'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', $fillRow);
        $pdf->Cell($colWidths[7], 8, mb_convert_encoding($employe['genre'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', $fillRow);
        $pdf->Cell($colWidths[8], 8, mb_convert_encoding($employe['nationalite'], 'ISO-8859-1', 'UTF-8'), 1, 1, 'L', $fillRow);
        
        $fillRow = !$fillRow; // Alterner les couleurs de fond
    }
} else {
    $pdf->Cell(array_sum($colWidths), 10, mb_convert_encoding('Aucun employé sélectionné', 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');
}

// Ajouter des informations additionnelles
$pdf->Ln(10);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 8, mb_convert_encoding("Nombre d'employés sélectionnés: " . count($selectedEmployees), 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 8, mb_convert_encoding("Généré le: " . date("d/m/Y H:i"), 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');

// Nettoyer tout ce qui pourrait être dans le buffer
ob_end_clean();

// Générer le nom du fichier
$datetime = date('Y-m-d_H-i-s');
$filename = "employes_selectionnes_" . $formation_id . "_" . $datetime . ".pdf";

// Sortie du PDF
$pdf->Output($filename, 'I'); // 'I' pour afficher dans le navigateur
exit;
?>