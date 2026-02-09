<?php
// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si l'ID de l'employé est fourni
if (!isset($_GET['employee_id']) || empty($_GET['employee_id'])) {
    echo '<tr><td colspan="5" class="text-center">ID de l\'employé non fourni</td></tr>';
    exit();
}

$employeeId = $_GET['employee_id'];

// Récupérer les documents de l'employé
$query = "SELECT * FROM DOCUMENT WHERE id_empl = :id_empl ORDER BY date_upload DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $employeeId);
$stmt->execute();
$documents = $stmt->fetchAll();

if (count($documents) > 0) {
    foreach ($documents as $doc) {
        $etat = '';
        $etatClass = '';
        
        // Déterminer l'état du document
        $aujourd_hui = new DateTime();
        $date_expiration = new DateTime($doc['date_expiration']);
        
        if ($date_expiration < $aujourd_hui) {
            $etat = 'Expiré';
            $etatClass = 'document-status-expired';
        } else {
            $difference = $aujourd_hui->diff($date_expiration);
            if ($difference->y < 1) {
                $etat = 'Expire bientôt';
                $etatClass = 'document-status-expiring';
            } else {
                $etat = 'Valide';
                $etatClass = 'document-status-valid';
            }
        }
        
        // Format des dates pour l'affichage et pour les attributs data-*
        $deliveryDateDisplay = date('d/m/Y', strtotime($doc['date_delivrance']));
        $expiryDateDisplay = date('d/m/Y', strtotime($doc['date_expiration']));
        $deliveryDateAttr = date('Y-m-d', strtotime($doc['date_delivrance']));
        $expiryDateAttr = date('Y-m-d', strtotime($doc['date_expiration']));
        
        echo '<tr>';
        echo '<td>' . htmlspecialchars($doc['nom_doc']) . '</td>';
        echo '<td>' . $deliveryDateDisplay . '</td>';
        echo '<td>' . $expiryDateDisplay . '</td>';
        echo '<td><span class="' . $etatClass . '">' . $etat . '</span></td>';
        echo '<td class="text-center">';
        
        // Bouton pour visualiser
        echo '<button type="button" class="btn btn-sm btn-info me-1 btn-view" data-id="' . $doc['id_doc'] . '">';
        echo '<i class="fas fa-eye"></i>';
        echo '</button>';
        
        // Bouton pour télécharger
        echo '<button type="button" class="btn btn-sm btn-primary me-1 btn-download" data-id="' . $doc['id_doc'] . '">';
        echo '<i class="fas fa-download"></i>';
        echo '</button>';
        
        // Bouton pour modifier (remplace le bouton d'impression)
        echo '<button type="button" class="btn btn-sm btn-warning me-1 btn-edit" ';
        echo 'data-id="' . $doc['id_doc'] . '" ';
        echo 'data-name="' . htmlspecialchars($doc['nom_doc']) . '" ';
        echo 'data-delivery="' . $deliveryDateAttr . '" ';
        echo 'data-expiry="' . $expiryDateAttr . '">';
        echo '<i class="fas fa-edit"></i>';
        echo '</button>';
        
        // Bouton pour supprimer
        echo '<button type="button" class="btn btn-sm btn-danger btn-delete" data-id="' . $doc['id_doc'] . '">';
        echo '<i class="fas fa-trash-alt"></i>';
        echo '</button>';
        
        echo '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr><td colspan="5" class="text-center">Aucun document trouvé pour cet employé</td></tr>';
}
?>