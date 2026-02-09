<?php

function getDatabaseConnection() {

// Remplacez les valeurs ci-dessous par vos informations de connexion

$host = 'localhost';

$dbname = 'gestion_qualifs';

$username = 'root';

$password = '';

try {

$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);

// Configurer PDO pour qu'il lance des exceptions en cas d'erreur

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

return $pdo;

} catch (PDOException $e) {

// Gérer les erreurs de connexion

echo "Erreur de connexion à la base de données : " . $e->getMessage();

exit;

}

}

function getEmployeeDetails($id_empl) {

// Établir la connexion à la base de données

$pdo = getDatabaseConnection();

// Requête SQL pour récupérer les informations de l'employé, de sa ville, de son service et de ses formations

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

// Préparer la requête

$stmt = $pdo->prepare($sql);

// Lier le paramètre

$stmt->bindParam(':id_empl', $id_empl, PDO::PARAM_INT);

// Exécuter la requête

$stmt->execute();

// Récupérer les résultats

$employeeDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fermer la connexion

$pdo = null;

return $employeeDetails;

}

?>

<!DOCTYPE html>

<html lang="fr">

<head>

<meta charset="UTF-8">

<title>Gestion des Formations</title>

<link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.css" rel="stylesheet">
<style  type="text/css" >
    .cote-à-cote{
        display: flex; justify-content: space-between;
    }
    .page{
        width: 210mm;
        min-height: 297mm;
        padding: 20mm;
        margin: 10mm auto;
        border: 1px #d3d3d3 solid;
        
        border-radius: 5px;
        background: white;
        box-shadow: 0 0 5px rgba(0,0,0,0.1);

    }
    h2{
        text-align: center;
        text-decoration:underline;
        color: #333;
        margin-top: 60px;
        padding-bottom: 40px;
    }
    .subpage{
        padding:1cm;
        border:5px red solid;
        height: 257mm;
        outline:2cm #ffeaea solid;
    }
    @media print{
        .hidden-print,
        .hidden-print{
            display:none !important;
        }

    }
    @page {
        size:A4;
        margin:0;
    }
    @media print{
        html,
        body{
            width: 210mm;
            margin: 297mm;
            font-size: 12pt;
            color: #000;
            background: #fff;

        }
        .hidden-print,
        .hidden-print{
            display:none !important;
        }
        .page{
            margin:0;
            border:initial;
            border-radius: initial;
            width: initial;
            min-height:initial;
            box-shadow: initial;
            background: initial;
            page-break-after: always;

        }

    }
    .libelle{
        font-family: serial;
        font-weight: bold;
        font-size: 20px;
        text-decoration: underline;
        width: 150px;
    }
    .ans_libelle{
        font-family: serial;
        font-size: 18px;
        flex-grow: 1;
        width: 150px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 70px;
    }
    th, td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }
    th {
        background-color: #f2f2f2;
        color: #333;
    }
    tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    tr:hover {
        background-color: #f1f1f1;
    }

</style>
</head>

<body>
<button style="position:relative;left:45%" onclick="window.open('generer_pdf.php?id_empl=<?= htmlspecialchars($_GET['id_empl'] ?? 0) ?>','_blank')">
    Imprimer 
</button>

 
<?php
// Vérifier si l'identifiant de l'employé est présent dans l'URL
if (!empty($_GET['id_empl'])) {
    $id_empl = intval($_GET['id_empl']); // Assurez-vous que l'identifiant est un entier
    $details = getEmployeeDetails($id_empl);
    // Vérifier si des informations ont été trouvées pour cet employé
if (!empty($details)) { 
    // Afficher les informations de l'employé ?>
    <div class='page'>
    <div class='cote-à-cote'>
    <img src='asecna-logo.png'>

    <div>

 <?php   echo "<p style='font-size:serial; font-weight:bold;font-size:25px'>Maintenancier N° # " . htmlspecialchars($details[0]['id_empl']) . "</p>";
    // Vous pouvez ajouter d'autres informations ici ?>
    </div>

    </div>

    <h2 >FICHE DE SUIVI DES FORMATIONS CONTINUES</h2>

    <div class='cote-à-cote'>
     <p class='libelle'>Nom et Prenom: </p>
     <?php  echo "<p class='ans_libelle'> " . htmlspecialchars($details[0]['nom_empl']) . "  " . htmlspecialchars($details[0]['prenom_empl']). "</p>";?>
    </div>

    <div class='cote-à-cote' >
    <p class='libelle'>Matricule: </p>
    <?php  echo "<p class='ans_libelle'>" . htmlspecialchars($details[0]['matricule']) . "</p>";?>
    </div>

    <div class='cote-à-cote' >
    <p class='libelle'>Fonction: </p>
    <?php echo "<p class='ans_libelle'>" . htmlspecialchars($details[0]['grade']) . " - " . htmlspecialchars($details[0]['nom_service']) ." - ". htmlspecialchars($details[0]['nom_ville']) .  "</p>";?>
    </div>

    <?php 
        // Afficher la liste des formations
        echo "<table>";
        echo "<tr>
                <th>N°</th>
                <th>INTITULE  FORMATION</th>
                <th>NUMERO  FORMATION</th>
                <th>DATE DE DEROULEMENT</th>
                <th>LIEU</th>
              </tr>";
        foreach ($details as $index => $formation) {
            echo "<tr>";
            echo "<td>" . ($index + 1) . "</td>";
            echo "<td>" . htmlspecialchars($formation['nom_formation']) . "</td>";
            echo "<td>" . htmlspecialchars($formation['numero_formation']) . "</td>";
            echo "<td>" . htmlspecialchars($formation['date_deroulement']) . "</td>";
            echo "<td>" . htmlspecialchars($formation['lieu']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";

        echo "</div>";
    } else {
        echo "<p>Aucune information trouvée pour cet employé.</p>";
    }
} else {
    echo "<p>Identifiant de l'employé non spécifié.</p>";
}
?>
</body>


</html>