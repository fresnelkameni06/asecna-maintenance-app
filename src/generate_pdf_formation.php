<?php
// Vérifier si l'ID de formation est fourni
if (!isset($_GET['formation']) || empty($_GET['formation'])) {
    die("Erreur: ID de formation non spécifié.");
}

// Paramètres de connexion à la base de données
$host = "localhost"; // À modifier selon votre configuration
$dbname = "gestion_qualifs";
$username = "root"; // À modifier selon votre configuration
$password = ""; // À modifier selon votre configuration

try {
    // Connexion à la base de données avec PDO
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    // Configuration pour que PDO lance des exceptions en cas d'erreur
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Configuration pour récupérer les résultats sous forme de tableaux associatifs
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion à la base de données: " . $e->getMessage());
}

// Récupérer les paramètres de filtrage
$formationId = intval($_GET['formation']);
$filtre_ville = isset($_GET['ville']) ? $_GET['ville'] : '';
$filtre_grade = isset($_GET['grade']) ? $_GET['grade'] : '';
$filtre_genre = isset($_GET['genre']) ? $_GET['genre'] : '';

// Récupérer les informations de la formation
$sqlFormation = "SELECT f.id_formation, f.nom_formation, f.id_service, s.nom_service 
                 FROM FORMATION f 
                 JOIN SERVICE s ON f.id_service = s.id_service 
                 WHERE f.id_formation = :formationId";
$stmtFormation = $conn->prepare($sqlFormation);
$stmtFormation->bindParam(':formationId', $formationId, PDO::PARAM_INT);
$stmtFormation->execute();
$formationInfo = $stmtFormation->fetch();

if (!$formationInfo) {
    die("Erreur: Formation non trouvée.");
}

// Fonction pour récupérer les employés éligibles à une formation
function getEligibleEmployees($conn, $formationId) {
    try {
        // Récupérer l'ID du service associé à la formation
        $sqlService = "SELECT id_service FROM FORMATION WHERE id_formation = :formationId";
        $stmtService = $conn->prepare($sqlService);
        $stmtService->bindParam(':formationId', $formationId, PDO::PARAM_INT);
        $stmtService->execute();
        $serviceResult = $stmtService->fetch();
        
        if (!$serviceResult) {
            return [];
        }
        
        $serviceId = $serviceResult['id_service'];
        $currentYear = date('Y');
        $currentDate = date('Y-m-d');
        
        // Requête pour trouver les employés éligibles
        $sql = "SELECT e.id_empl, e.nom_empl, e.prenom_empl, e.genre_empl, e.nationalité, 
                       e.date_naissance, e.date_recrutement, e.grade, v.nom_ville
                FROM EMPLOYE e
                JOIN VILLE v ON e.id_ville = v.id_ville
                WHERE 
                (
                    -- Critère 1: Employés avec 3+ ans d'ancienneté, qui n'ont pas fait la formation et dans le bon service
                    e.id_service = :serviceId 
                    AND DATEDIFF(:currentDate, e.date_recrutement) >= 1095 -- 3 ans en jours
                    AND e.id_empl NOT IN (
                        SELECT id_empl FROM LIGNE_FORMATION WHERE id_formation = :formationId
                    )
                )
                OR
                (
                    -- Critère 2: Employés ayant fait la formation il y a plus de 10 ans et avec plus de 3 ans avant retraite
                    e.id_empl IN (
                        SELECT id_empl FROM LIGNE_FORMATION 
                        WHERE id_formation = :formationId 
                        AND YEAR(:currentDate) - YEAR(date_deroulement) > 10
                    )
                    AND (YEAR(DATE_ADD(e.date_naissance, INTERVAL 65 YEAR)) - YEAR(:currentDate)) > 3
                )
                ORDER BY e.nom_empl, e.prenom_empl";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':serviceId', $serviceId, PDO::PARAM_INT);
        $stmt->bindParam(':formationId', $formationId, PDO::PARAM_INT);
        $stmt->bindParam(':currentDate', $currentDate);
        $stmt->execute();
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        // En cas d'erreur, on peut logger l'erreur pour debugger
        error_log("Erreur SQL: " . $e->getMessage());
        return [];
    }
}

// Récupérer tous les employés éligibles
$eligibleEmployees = getEligibleEmployees($conn, $formationId);

// Filtrer les employés selon les critères
$filteredEmployees = array_filter($eligibleEmployees, function($emp) use ($filtre_ville, $filtre_grade, $filtre_genre) {
    return (empty($filtre_ville) || $emp['nom_ville'] == $filtre_ville) && 
           (empty($filtre_grade) || stripos($emp['grade'], $filtre_grade) !== false) && 
           (empty($filtre_genre) || $emp['genre_empl'] == $filtre_genre);
});

// Convertir le résultat filtré en tableau indexé (pour FPDF)
$filteredEmployees = array_values($filteredEmployees);

// Inclure la bibliothèque FPDF
require('fpdf.php');

// Classe personnalisée étendant FPDF
class PDF extends FPDF {
    protected $formation;
    protected $service;
    
    function __construct($formation, $service) {
        parent::__construct();
        $this->formation = $formation;
        $this->service = $service;
    }
    
    // En-tête de page
    function Header() {
         // Logo (en haut à gauche)
         if (file_exists('asecna-logo.png')) {
            $this->Image('asecna-logo.png', 10, 6, 30);
        }
        // Titre
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, 'LISTE DES EMPLOYES ELIGIBLES A LA FORMATION', 0, 1, 'C');
        
        // Sous-titre avec le nom de la formation
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, utf8_decode($this->formation) . ' - Service: ' . utf8_decode($this->service), 0, 1, 'C');
        
        // Date d'édition
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 6, utf8_decode('Édité le ' . date('d/m/Y à H:i')), 0, 1, 'R');
        
        // Saut de ligne
        $this->Ln(5);
    }
    
    // Pied de page
    function Footer() {
        // Positionnement à 1,5 cm du bas
        $this->SetY(-15);
        
        // Police Arial italique 8
        $this->SetFont('Arial', 'I', 8);
        
        // Numéro de page
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');
    }
}

// Création du PDF
$pdf = new PDF($formationInfo['nom_formation'], $formationInfo['nom_service']);
$pdf->AliasNbPages(); // Pour {nb} dans le pied de page
$pdf->AddPage('L'); // Format paysage
$pdf->SetFont('Arial', '', 10);

// En-têtes du tableau
$pdf->SetDrawColor(0);
$pdf->SetFillColor(240, 240, 240);
$pdf->SetFont('Arial', 'B', 10);

// En-têtes
$header = array('Nom', 'Prénom', 'Ville', 'Grade', 'Genre', 'Nationalité');
$w = array(45, 45, 30, 25, 15, 30);

for($i = 0; $i < count($header); $i++) {
    $pdf->Cell($w[$i], 7, utf8_decode($header[$i]), 1, 0, 'C', true);
}
$pdf->Ln();

// Données du tableau
$pdf->SetFont('Arial', '', 10);
$fill = false;

foreach($filteredEmployees as $row) {
    $pdf->Cell($w[0], 6, utf8_decode($row['nom_empl']), 1, 0, 'L', $fill);
    $pdf->Cell($w[1], 6, utf8_decode($row['prenom_empl']), 1, 0, 'L', $fill);
    $pdf->Cell($w[2], 6, utf8_decode($row['nom_ville']), 1, 0, 'L', $fill);
    $pdf->Cell($w[3], 6, utf8_decode($row['grade']), 1, 0, 'L', $fill);
    $pdf->Cell($w[4], 6, utf8_decode($row['genre_empl']), 1, 0, 'C', $fill);
    $pdf->Cell($w[5], 6, utf8_decode($row['nationalité']), 1, 0, 'L', $fill);
    $pdf->Ln();
    $fill = !$fill;
}

// Statistiques et filtres côte à côte
$pdf->Ln(15);
$pdf->SetFont('Arial', 'B', 10);

// Statistiques
$pdf->Cell(70, 7, 'Statistiques:', 0, 0);

// Filtres appliqués
if (!empty($filtre_ville) || !empty($filtre_grade) || !empty($filtre_genre)) {
    $pdf->Cell(0, 7, 'Filtres appliqués:', 0, 1);
    
    // Nombre total d'employés
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(70, 6, utf8_decode('Nombre total d\'employés: ' . count($filteredEmployees)), 0, 0);
    
    // Détails des filtres
    $pdf->SetFont('Arial', '', 10);
    $filterText = '';
    
    if (!empty($filtre_ville)) {
        $filterText .= 'Ville: ' . utf8_decode($filtre_ville) . ' | ';
    }
    
    if (!empty($filtre_grade)) {
        $filterText .= 'Grade: ' . utf8_decode($filtre_grade) . ' | ';
    }
    
    if (!empty($filtre_genre)) {
        $genreText = $filtre_genre === 'M' ? 'Masculin' : 'Féminin';
        $filterText .= 'Genre: ' . $genreText . ' | ';
    }
    
    // Enlever le dernier " | "
    $filterText = rtrim($filterText, ' | ');
    
    $pdf->Cell(0, 6, utf8_decode($filterText), 0, 1);
} else {
    $pdf->Ln();
    // Nombre total d'employés sans filtres
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(70, 6, utf8_decode('Nombre total d\'employés: ' . count($filteredEmployees)), 0, 1);
}

// Répartition par genre
$genderCount = array_count_values(array_column($filteredEmployees, 'genre_empl'));
if (!empty($genderCount)) {
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(70, 6, utf8_decode('Répartition par genre:'), 0, 1);
    
    foreach ($genderCount as $genre => $count) {
        $genreLabel = $genre === 'M' ? 'Masculin' : ($genre === 'F' ? 'Féminin' : $genre);
        $percentage = round(($count / count($filteredEmployees)) * 100, 1);
        $pdf->Cell(70, 6, utf8_decode('- ' . $genreLabel . ': ' . $count . ' (' . $percentage . '%)'), 0, 1);
    }
}

// Répartition par grade
$gradeCount = array_count_values(array_column($filteredEmployees, 'grade'));
if (!empty($gradeCount)) {
    $pdf->Cell(70, 6, utf8_decode('Répartition par grade:'), 0, 1);
    
    foreach ($gradeCount as $grade => $count) {
        $percentage = round(($count / count($filteredEmployees)) * 100, 1);
        $pdf->Cell(70, 6, utf8_decode('- ' . $grade . ': ' . $count . ' (' . $percentage . '%)'), 0, 1);
    }
}

// Critères d'éligibilité
$pdf->Ln(10);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 7, utf8_decode('Critères d\'éligibilité:'), 0, 1);
$pdf->SetFont('Arial', '', 9);
$pdf->MultiCell(0, 5, utf8_decode("1) Employés avec 3+ ans d'ancienneté n'ayant jamais fait la formation et appartenant au service concerné.\n2) Employés ayant fait la formation il y a plus de 10 ans et ayant plus de 3 ans avant la retraite."), 0, 'L');

// Nom du fichier de sortie
$formation_name = preg_replace('/[^a-zA-Z0-9]/', '_', $formationInfo['nom_formation']);
$filename = 'Eligibilite_Formation_' . $formation_name . '_' . date('Y-m-d') . '.pdf';

// Sortie du PDF directement dans le navigateur
$pdf->Output('I', $filename);