<?php
require 'connexion.php'; // Assurez-vous d'inclure votre connexion à la base de données

$query = "SELECT id_formation, nom_formation FROM FORMATION";
$result = $conn->query($query);

$options = "<option value=''>Sélectionnez une formation</option>";
while ($row = $result->fetch_assoc()) {
    $options .= "<option value='" . $row['id_formation'] . "'>" . $row['nom_formation'] . "</option>";
}

echo $options;
?>
