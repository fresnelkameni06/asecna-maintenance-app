<?php 
include('head.php');
?>

<div class="home-content">
<?php
// Connexion à la base de données
include('db_connection.php');
if (isset($_POST['service'])) {
    $id_service = $_POST['service'];
} else {
    die("Aucun service sélectionné.");
}

// Récupérer le nom du service
$query_service = "SELECT nom_service FROM service WHERE id_service = '$id_service'";
$result_service = mysqli_query($conn, $query_service);
$nom_service = mysqli_fetch_assoc($result_service)['nom_service'];

// Récupérer les formations existantes pour ce service
$query = "SELECT * FROM formation WHERE id_service = '$id_service'";         
$result = mysqli_query($conn, $query);
?>
   
    <?php
    
    //ajouter un employe
function addformation($nom_formation, $id_service) {
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Insérer les données de l'employé
    $sql = $conn->prepare("INSERT INTO formation (nom_formation, id_service) VALUES (:nom_formation, :id_service)");
    $sql->bindParam(':nom_formation', $nom_formation);
    $sql->bindParam(':id_service', $id_service);
    $sql->execute();
    if ($sql) {
      
        echo "<center><font color=blue size=5>Formation ajouté avec succès </font> ></center>";

    } else {
        
        echo "<font color=red size=4>Erreur lors de l'ajout de la formation.</font>";
    }
    
}

//controle si le matricule existe déjà
function controle_formation(){
    global $nom_formation;
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql="select*from formation where nom_formation=:mat";
    $sql=$conn->prepare($sql);
    $sql->bindvalue(':mat',$nom_formation);
    $sql->execute();
    $n=$sql->rowcount();
    $sql->closeCursor();//elle sert à libérer les ressources associées à une requete afin de permettre d'exécuter de nouvelles requétes.le role du curseur(ou pointeur ) sert à parcourrir les résultats d'une requete ligne par ligne , gérer les connexions simultanées .
    return $n;
} 


function supprimerEmployeParMatricule($matricule) {
    // Connexion à la base de données
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Préparer la requête de suppression
    $stmt = $conn->prepare("DELETE FROM EMPLOYE WHERE matricule = :matricule");
    $stmt->bindParam(':matricule', $matricule);

    // Exécuter la requête
    if ($stmt->execute()) {
        echo"<font color=blue size=4>Suppresion resussie!!! </font>";
    } else {
        
        echo"<font color=redsize=4>Erreur lors de la suppression!!! </font>";
    }
}
?>






<?php
  
  

  
  if (isset($_POST['nom_formation']) && isset($_POST['id_service'])) {
    $nom_formation = mysqli_real_escape_string($conn, $_POST['nom_formation']);
    $id_service = (int)$_POST['id_service'];
} 
  
  
  
  if(isset($_POST['action'])){
    if(controle_formation()==0){
    
     addformation($nom_formation,  $id_service);
    }else{
        echo"<center> <font size=5 color=red> votre matricule existe déjà.<BR> Modifiez-le!!! </font> </center>";
    }
   
  }

 
?>


<div class="container d-flex flex-column justify-content-center align-items-center vh-100">
    <div class="card shadow-lg p-4 border-0" style="max-width: 600px; width: 100%;">
        <div class="card-header text-center text-white" style="background-color: #2c3e50;">
            <h3 >Formations du service : <?php echo htmlspecialchars($nom_service); ?></h3>
        </div>
        <div class="card-body">
            <!-- Formulaire pour ajouter une formation -->
            <form id="formationForm">
                <div class="mb-3">
                    <label for="nom_formation" class="form-label fw-bold">Nom de la formation :</label>
                    <input type="text" name="nom_formation" id="nom_formation" class="form-control" required>
                    <input type="hidden" name="id_service" id="id_service" value="<?php echo $id_service; ?>">
                </div>
                <div class="text-center">
                    <button type="submit" name="action" class="btn text-white w-100" style="background-color: #8b5e3b;">Ajouter Formation</button>
                </div>
             </form>
        </div>
    </div>
</div>




<div class="container-fluid">
    <div class="d-flex justify-content-end mb-3">
        <button onclick="window.location.href='listeEmpl.php'" class="btn btn-lg" style="background-color: rgb(8, 100, 131); color: white;">
            + Liste Employé
        </button>
    </div>

   



    </div>
    </section>

    <?php 
       include('foot.php');
    ?>