<?php
require('fpdf.php');

// Vérifier si les données du tableau ont été envoyées
if (!isset($_POST['tableData']) || !isset($_POST['title'])) {
    die("Aucune donnée à exporter en PDF.");
}

// Récupérer les données
$tableData = json_decode($_POST['tableData'], true);
$title = $_POST['title'];
$filters = isset($_POST['filters']) ? $_POST['filters'] : "";
$count = isset($_POST['count']) ? $_POST['count'] : count($tableData) - 1;

// Configuration de base du document
class PDF extends FPDF
{
    // En-tête
    function Header()
    {
        global $title;
        
        // Logo (en haut à gauche)
        if (file_exists('asecna-logo.png')) {
            $this->Image('asecna-logo.png', 10, 10, 30);
        }
        
        // Décaler le titre pour ne pas chevaucher le logo
        $this->SetY(35); // Commencer le titre plus bas que le logo
        
        // Police Arial gras 15
        $this->SetFont('Arial', 'B', 15);
        
        // Titre - centré et en majuscules
        $this->Cell(0, 10, mb_convert_encoding($title, 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        
        // Date d'impression
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 10, mb_convert_encoding('Généré le ' . date('d/m/Y H:i'), 'ISO-8859-1', 'UTF-8'), 0, 1, 'R');
        
        // Saut de ligne supplémentaire avant le tableau
        $this->Ln(5);
    }

    // Pied de page
    function Footer()
    {
        global $filters;
        
        // Positionnement à 2,5 cm du bas pour laisser de la place aux filtres
        $this->SetY(-25);
        
        // Afficher les filtres utilisés si disponibles
        if (!empty($filters)) {
            $this->SetFont('Arial', 'I', 8);
            $this->Cell(0, 5, mb_convert_encoding('Filtres: ' . $filters, 'ISO-8859-1', 'UTF-8'), 0, 1, 'L');
        }
        
        // Positionnement standard pour le numéro de page
        $this->SetY(-15);
        // Police Arial italique 8
        $this->SetFont('Arial', 'I', 8);
        // Numéro de page
        $this->Cell(0, 10, mb_convert_encoding('Page ' . $this->PageNo() . '/{nb}', 'ISO-8859-1', 'UTF-8'), 0, 0, 'C');
    }
}

// Créer un nouveau document PDF
$pdf = new PDF('L'); // L pour paysage (Landscape)
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);

// Largeurs de colonnes adaptées aux données - total devrait être d'environ 270 pour le mode paysage
$columnWidths = [40, 20, 30, 30, 40, 30, 30, 30];
$totalWidth = array_sum($columnWidths);

// En-têtes de colonne
$pdf->SetFillColor(230, 230, 230); // Gris clair
$pdf->SetFont('Arial', 'B', 10);

// Ne pas inclure la dernière colonne (Action) dans les en-têtes
$headers = $tableData[0];
array_pop($headers); // Supprimer la dernière colonne (Action)

foreach ($headers as $index => $header) {
    if (isset($columnWidths[$index])) {
        $pdf->Cell($columnWidths[$index], 10, mb_convert_encoding($header, 'ISO-8859-1', 'UTF-8'), 1, 0, 'C', true);
    }
}
$pdf->Ln();

// Données du tableau
$pdf->SetFont('Arial', '', 9);
$pdf->SetFillColor(248, 248, 248); // Gris très clair

// Ignorer l'en-tête (ligne 0) et traiter uniquement les données
for ($i = 1; $i < count($tableData); $i++) {
    $row = $tableData[$i];
    $fill = $i % 2 == 0; // Alterner les couleurs de fond
    
    foreach ($row as $index => $cell) {
        if (isset($columnWidths[$index])) {
            // Pour les cellules vides ou "Aucune formation"
            if ($cell === "" || $cell === "Aucune formation" || $cell === "Non défini") {
                $pdf->SetTextColor(150, 150, 150); // Gris pour les valeurs vides/spéciales
                $pdf->Cell($columnWidths[$index], 8, mb_convert_encoding($cell, 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fill);
                $pdf->SetTextColor(0, 0, 0); // Remettre la couleur normale
            } else {
                $pdf->Cell($columnWidths[$index], 8, mb_convert_encoding($cell, 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fill);
            }
        }
    }
    $pdf->Ln();
}

// Ajouter un résumé en bas du document
$pdf->SetFont('Arial', 'B', 10);
$pdf->Ln(10);
$pdf->Cell(0, 10, mb_convert_encoding('Nombre total d\'enregistrements: ' . $count, 'ISO-8859-1', 'UTF-8'), 0, 1);

// Envoyer le PDF au navigateur
$pdf->Output('Suivi_Formations_' . date('Ymd') . '.pdf', 'I');
?>