<?php
// Démarrer la mise en tampon de sortie
ob_start();

// Activer le rapport d'erreurs mais ne pas les afficher
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Require FPDF library
require('fpdf.php');

// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "gestion_qualifs");
if ($conn->connect_error) {
    die("Échec de connexion: " . $conn->connect_error);
}

// Requête pour récupérer les employés éligibles (ton code existant ici...)
// Construction de la requête de base
$query = "SELECT e.id_empl, e.nom_empl, e.prenom_empl, e.date_recrutement, e.grade, 
                 e.nationalité, e.genre_empl, e.date_naissance,
                 v.nom_ville, s.nom_service, f.nom_formation, lf.date_deroulement
          FROM employe e
          JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
          JOIN formation f ON lf.id_formation = f.id_formation
          JOIN ville v ON e.id_ville = v.id_ville
          JOIN service s ON e.id_service = s.id_service
          WHERE DATEDIFF(CURRENT_DATE, lf.date_deroulement) > 365  -- Au moins 1 an depuis la formation
                AND (YEAR(CURRENT_DATE) - YEAR(e.date_naissance)) < 57"; 

// Appliquer les filtres si fournis
$whereConditions = [];
$params = [];
$types = "";

if (isset($_GET['formation']) && !empty($_GET['formation'])) {
    $whereConditions[] = "f.id_formation = ?";
    $params[] = $_GET['formation'];
    $types .= "i";
}

if (isset($_GET['ville']) && !empty($_GET['ville'])) {
    $whereConditions[] = "v.id_ville = ?";
    $params[] = $_GET['ville'];
    $types .= "i";
}

if (isset($_GET['service']) && !empty($_GET['service'])) {
    $whereConditions[] = "s.id_service = ?";
    $params[] = $_GET['service'];
    $types .= "i";
}

if (isset($_GET['grade']) && !empty($_GET['grade'])) {
    $whereConditions[] = "e.grade = ?";
    $params[] = $_GET['grade'];
    $types .= "s";
}

if (isset($_GET['sexe']) && !empty($_GET['sexe'])) {
    $whereConditions[] = "e.genre_empl = ?";
    $params[] = $_GET['sexe'];
    $types .= "s";
}

// Ajouter les conditions WHERE si nécessaire
if (!empty($whereConditions)) {
    $query .= " AND " . implode(" AND ", $whereConditions);
}

$query .= " ORDER BY e.nom_empl, e.prenom_empl";

// Récupérer les noms des filtres pour le titre du PDF
$filterNames = [];

if (isset($_GET['formation']) && !empty($_GET['formation'])) {
    $stmt = $conn->prepare("SELECT nom_formation FROM formation WHERE id_formation = ?");
    $stmt->bind_param("i", $_GET['formation']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $filterNames[] = "Formation: " . $row['nom_formation'];
    }
}

if (isset($_GET['ville']) && !empty($_GET['ville'])) {
    $stmt = $conn->prepare("SELECT nom_ville FROM ville WHERE id_ville = ?");
    $stmt->bind_param("i", $_GET['ville']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $filterNames[] = "Ville: " . $row['nom_ville'];
    }
}

if (isset($_GET['service']) && !empty($_GET['service'])) {
    $stmt = $conn->prepare("SELECT nom_service FROM service WHERE id_service = ?");
    $stmt->bind_param("i", $_GET['service']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $filterNames[] = "Service: " . $row['nom_service'];
    }
}

if (isset($_GET['grade']) && !empty($_GET['grade'])) {
    $filterNames[] = "Grade: " . $_GET['grade'];
}

if (isset($_GET['sexe']) && !empty($_GET['sexe'])) {
    $sexeText = ($_GET['sexe'] == 'M') ? 'Masculin' : 'Féminin';
    $filterNames[] = "Sexe: " . $sexeText;
}

// Préparer et exécuter la requête
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Extension FPDF pour ajouter en-tête et pied de page
class PDF extends FPDF
{
    // En-tête de page
    function Header()
    {
        // Logo
         $this->Image('asecna-logo.png', 10, 3, 30);
        
        // Police Arial gras 15
        $this->SetFont('Arial', 'B', 15);
        
        // Couleur du titre
        $this->SetTextColor(8, 100, 131);
        
        // Titre
        $this->Cell(0, 10,mb_convert_encoding(htmlspecialchars('Employés soumis à un stage de recyclage'), 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        
        // Police normale pour la date
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        
        // Date d'impression
        $this->Cell(0, 10, 'Date: ' . date('d/m/Y'), 0, 1, 'R');
        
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

// Génération du contenu du PDF (ton code existant ici...)
// Données pour les cellules
$cellWidth = [60, 40, 30, 25, 30, 20, 20, 40]; // Largeur de chaque colonne

// En-têtes du tableau
$pdf->SetFillColor(8, 100, 131);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 10);

$pdf->Cell($cellWidth[0], 10,mb_convert_encoding(htmlspecialchars(string: 'Nom et Prénom'), 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($cellWidth[1], 10, mb_convert_encoding(htmlspecialchars(string: 'Formation'), 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($cellWidth[2], 10, mb_convert_encoding(htmlspecialchars(string: 'Date de recrutement'), 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($cellWidth[3], 10, mb_convert_encoding(htmlspecialchars(string: 'Ville'), 'ISO-8859-1', 'UTF-8'),1, 0, 'C', true);
$pdf->Cell($cellWidth[4], 10, mb_convert_encoding(htmlspecialchars(string: 'Service'), 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($cellWidth[5], 10, mb_convert_encoding(htmlspecialchars(string: 'Grade'), 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($cellWidth[6], 10, mb_convert_encoding(htmlspecialchars(string: 'Sexe'), 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
$pdf->Cell($cellWidth[7], 10, mb_convert_encoding(htmlspecialchars(string: 'Nationalité'), 'ISO-8859-1', 'UTF-8'), 1, 1, 'C', true);

// Corps du tableau
$pdf->SetFillColor(245, 245, 245);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 9);

$rowCount = 0;
$fillRow = false;

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $dateRecrutement = new DateTime($row['date_recrutement']);
        $formattedDateRecrutement = $dateRecrutement->format('d/m/Y');
        $sexe = ($row['genre_empl'] == 'M') ? mb_convert_encoding(htmlspecialchars(string:'Masculin'  ), 'ISO-8859-1', 'UTF-8')
        : mb_convert_encoding(htmlspecialchars(string: 'Féminin' ), 'ISO-8859-1', 'UTF-8')
        ;

        $nomPrenom = mb_convert_encoding(htmlspecialchars(string: $row['nom_empl'] . ' ' . $row['prenom_empl']), 'ISO-8859-1', 'UTF-8');
        $formation = mb_convert_encoding(htmlspecialchars(string: $row['nom_formation']), 'ISO-8859-1', 'UTF-8')        ;
        $ville =mb_convert_encoding(htmlspecialchars(string: $row['nom_ville']), 'ISO-8859-1', 'UTF-8')        ;
        $service =mb_convert_encoding(htmlspecialchars(string: $row['nom_service']), 'ISO-8859-1', 'UTF-8');
        $grade =  mb_convert_encoding(htmlspecialchars(string: $row['grade']), 'ISO-8859-1', 'UTF-8');
        $nationalite =mb_convert_encoding(htmlspecialchars(string: $row['nationalité']), 'ISO-8859-1', 'UTF-8')        ;
        
        $pdf->Cell($cellWidth[0], 8, $nomPrenom, 1, 0, 'L', $fillRow);
        $pdf->Cell($cellWidth[1], 8, $formation, 1, 0, 'L', $fillRow);
        $pdf->Cell($cellWidth[2], 8, $formattedDateRecrutement, 1, 0, 'C', $fillRow);
        $pdf->Cell($cellWidth[3], 8, $ville, 1, 0, 'L', $fillRow);
        $pdf->Cell($cellWidth[4], 8, $service, 1, 0, 'L', $fillRow);
        $pdf->Cell($cellWidth[5], 8, $grade, 1, 0, 'C', $fillRow);
        $pdf->Cell($cellWidth[6], 8, $sexe, 1, 0, 'C', $fillRow);
        $pdf->Cell($cellWidth[7], 8, $nationalite, 1, 1, 'L', $fillRow);
        
        $rowCount++;
        $fillRow = !$fillRow; // Alterner les couleurs de fond
    }
} else {
    $pdf->Cell(array_sum($cellWidth), 10, mb_convert_encoding(htmlspecialchars(string: 'Aucun employé éligible trouvé'), 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');
}

// Ajouter le nombre total d'employés
$pdf->Ln(10);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 8, mb_convert_encoding(htmlspecialchars(string: "Nombre d employés éligibles: $rowCount"), 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');

// Calculer le pourcentage d'employés en stage de recyclage
$totalQuery = "SELECT COUNT(*) as total FROM employe";
$totalResult = $conn->query($totalQuery);
$totalRow = $totalResult->fetch_assoc();
$totalEmployees = $totalRow['total'];

$percentage = ($totalEmployees > 0) ? round(($rowCount / $totalEmployees) * 100, 2) : 0;

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 8,mb_convert_encoding(htmlspecialchars(string: "Pourcentage par rapport à l effectif total: $percentage%"), 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');


// Fermer la connexion à la base de données
$conn->close();

// Nettoyer tout ce qui pourrait être dans le buffer
ob_end_clean();

// Définir le chemin d'enregistrement
$directory = "D:/rapports";  // Chemin où enregistrer les PDF
if (!is_dir($directory)) {
    mkdir($directory, 0777, true); // Créer le dossier s'il n'existe pas
}
$filename = $directory . "/rapport_employes_" . date('Y-m-d') . ".pdf";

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

exit;
?>