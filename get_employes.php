<?php
require 'connexion.php'; // Assurez-vous d'inclure votre connexion à la base de données

$query = "SELECT id_empl, nom_empl, prenom_empl FROM EMPLOYE";
$result = $conn->query($query);

$options = "<option value=''>Sélectionnez un employé</option>";
while ($row = $result->fetch_assoc()) {
    $options .= "<option value='" . $row['id_empl'] . "'>" . $row['nom_empl'] . " " . $row['prenom_empl'] . "</option>";
}

echo $options;
?>
