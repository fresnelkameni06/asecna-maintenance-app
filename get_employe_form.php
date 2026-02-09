<?php
require 'connexion.php';

$query = "
    SELECT E.nom_empl, E.prenom_empl, F.nom_formation, L.lieu, L.date_deroulement, L.numero_formation, L.statut 
    FROM LIGNE_FORMATION L
    JOIN EMPLOYE E ON L.id_empl = E.id_empl
    JOIN FORMATION F ON L.id_formation = F.id_formation
    ORDER BY L.date_deroulement DESC
";

$result = $conn->query($query);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
?>
