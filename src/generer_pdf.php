<?php

error_reporting(E_ALL);

ini_set('display_errors', 1); // Désactiver l'affichage des erreurs

require_once('fpdf.php');

function getDatabaseConnection() {

$host = 'localhost';

$dbname = 'gestion_qualifs';

$username = 'root';

$password = '';

try {

$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

return $pdo;

} catch (PDOException $e) {

echo "Erreur de connexion à la base de données : " . $e->getMessage();

exit;

}

}

function getEmployeeDetails($id_empl) {

$pdo = getDatabaseConnection();

$sql = "SELECT

e.id_empl,

e.matricule,

e.nom_empl,

e.prenom_empl,

e.grade,

v.nom_ville,

s.nom_service,

f.nom_formation,

l.lieu,

l.date_deroulement,

l.numero_formation,

l.statut

FROM

employe e

LEFT JOIN

ville v ON e.id_ville = v.id_ville

LEFT JOIN

service s ON e.id_service = s.id_service

LEFT JOIN

LIGNE_FORMATION l ON e.id_empl = l.id_empl

LEFT JOIN

formation f ON l.id_formation = f.id_formation

WHERE

e.id_empl = :id_empl";

$stmt = $pdo->prepare($sql);

$stmt->bindParam(':id_empl', $id_empl, PDO::PARAM_INT);

$stmt->execute();


return $stmt->fetchAll(PDO::FETCH_ASSOC);

}

class PDF extends FPDF {

function Header() {

// Logo

$this->Image('asecna-logo.png', 10, 6, 30);

$this->SetFont('helvetica', 'B', 12);

$this->Cell(0, 10, mb_convert_encoding('Maintenancier N° # ', 'ISO-8859-1', 'UTF-8') . htmlspecialchars($_GET['id_empl']), 0, 1, 'R'); // Aligner à droite

$this->Ln(25); // Espacement augmenté

$this->SetFont('helvetica', 'B', 15);


$this->Cell(0, 10, 'FICHE DE SUIVI DES FORMATIONS CONTINUES', 0, 1, 'C'); // Centrer le titre

$this->Ln(0); // Espacement supplémentaire

}

function Footer() {

$this->SetY(-15);

$this->SetFont('Arial', 'I', 10);

$this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');

}

}

if (!empty($_GET['id_empl'])) {

$id_empl = intval($_GET['id_empl']);

$details = getEmployeeDetails($id_empl);

if (!empty($details)) {

$pdf = new PDF();

$pdf->AddPage();

$pdf->SetFont('helvetica', '', 12);

// Informations de l'employé

$emp = $details[0];

$pdf->SetFont('helvetica', 'B', 12);

$pdf->Ln(10); // Espacement

$pdf->SetFont('helvetica', 'B', 12); // Mettre la police en gras pour l'étiquette
$pdf->Cell(50, 10, 'Nom et Prenom: ', 0, 0); // Affiche l'étiquette avec une largeur fixe
$pdf->SetFont('helvetica', '', 12); // Changer la police à normale pour la valeur
$pdf->Cell(0, 10, mb_convert_encoding(htmlspecialchars($emp['nom_empl'] . ' ' . $emp['prenom_empl']), 'ISO-8859-1', 'UTF-8'), 0, 1); // Affiche la valeur

$pdf->SetFont('helvetica', 'B', 12); // Réinitialise la police en gras pour l'étiquette suivante
$pdf->Cell(50, 10, 'Matricule: ', 0, 0); // Affiche l'étiquette avec une largeur fixe
$pdf->SetFont('helvetica', '', 12); // Changer la police à normale pour la valeur
$pdf->Cell(0, 10, mb_convert_encoding(htmlspecialchars($emp['matricule']), 'ISO-8859-1', 'UTF-8'), 0, 1); // Affiche la valeur

$pdf->SetFont('helvetica', 'B', 12); // Réinitialise la police en gras pour l'étiquette suivante
$pdf->Cell(50, 10, 'Fonction: ', 0, 0); // Affiche l'étiquette avec une largeur fixe
$pdf->SetFont('helvetica', '', 12); // Changer la police à normale pour la valeur
$pdf->Cell(0, 10, mb_convert_encoding(htmlspecialchars($emp['grade'] . ' - ' . $emp['nom_service'] . ' - ' . $emp['nom_ville']), 'ISO-8859-1', 'UTF-8'), 0, 1); // Affiche la valeur

$pdf->Ln(10);

// Table des formations

$pdf->SetFont('helvetica', 'B', 12);

$pdf->Cell(10, 10, mb_convert_encoding('N°', 'ISO-8859-1', 'UTF-8')
, 1);

$pdf->Cell(100, 10, 'INTITULE FORMATION', 1); // Augmenter la largeur de cette cellule

$pdf->Cell(30, 10, 'NUMERO', 1); // Diminuer la largeur de cette cellule

$pdf->Cell(30, 10, 'DATE', 1); // Diminuer la largeur de cette cellule

$pdf->Cell(20, 10, 'LIEU', 1); // Diminuer la largeur de cette cellule

$pdf->Ln();
$pdf->SetFont('helvetica', '', 12);

foreach ($details as $index => $formation) {

$pdf->Cell(10, 10, $index + 1, 1);

$pdf->Cell(100, 10, mb_convert_encoding(htmlspecialchars($formation['nom_formation']), 'ISO-8859-1', 'UTF-8'), 1);

$pdf->Cell(30, 10, mb_convert_encoding(htmlspecialchars($formation['numero_formation']), 'ISO-8859-1', 'UTF-8'), 1);

$pdf->Cell(30, 10, mb_convert_encoding(htmlspecialchars($formation['date_deroulement']), 'ISO-8859-1', 'UTF-8'), 1);

$pdf->Cell(20, 10, mb_convert_encoding(htmlspecialchars($formation['lieu']), 'ISO-8859-1', 'UTF-8'), 1);

$pdf->Ln();

}

// Génération du PDF

$pdf->Output('I', 'Fiche_Employe_' . $id_empl . '.pdf');

} else {

die("Aucune information trouvée pour cet employé.");

}

} else {

die("Identifiant de l'employé non spécifié.");

}

?>