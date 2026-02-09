














<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Employés</title>
    <!-- Lien vers le fichier CSS de Bootstrap -->
    <link rel="stylesheet" href="newEmplye.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
     <!-- Inclusion de Bootstrap CSS -->
   <!--<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"> -->
  
  <!-- Inclusion de Popper.js et Bootstrap JS -->
   <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script> 
   <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <?php
    
    //ajouter un employe
function addEmployee($matricule, $nom, $prenom, $fonction, $nationalite, $genre, $date_naissance, $date_recrutement, $id_ville, $id_service,$grade) {
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
     $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
     
    // Vérifier si le matricule existe déjà
   /* $stmt = $conn->prepare("SELECT COUNT(*) FROM EMPLOYE WHERE matricule = :matricule");
    $stmt->bindParam(':matricule', $matricule);
    $stmt->execute();
    if ($stmt->fetchColumn() > 0) {
        echo "Le matricule existe déjà.";
    }*/

    // Générer un mot de passe temporaire et le hacher
    $tempPassword = generateRandomPassword();
    $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);


    // Insérer les données de l'employé
    $sql = $conn->prepare("INSERT INTO EMPLOYE (matricule, password, nom_empl, prenom_empl, fonction_empl, nationalité, genre_empl, type_compte, date_naissance, date_recrutement, id_ville, id_service,grade) VALUES (:matricule, :password, :nom, :prenom, :fonction, :nationalite, :genre,'User', :date_naissance, :date_recrutement, :id_ville, :id_service,:grade)");
    $sql->bindParam(':matricule', $matricule);
    $sql->bindParam(':password', $hashedPassword);
    $sql->bindParam(':nom', $nom);
    $sql->bindParam(':prenom', $prenom);
    $sql->bindParam(':fonction', $fonction);
    $sql->bindParam(':nationalite', $nationalite);
    $sql->bindParam(':genre', $genre);
    $sql->bindParam(':date_naissance', $date_naissance);
    $sql->bindParam(':date_recrutement', $date_recrutement);
    $sql->bindParam(':id_ville', $id_ville);
    $sql->bindParam(':id_service', $id_service);
    $sql->bindParam(':grade', $grade);

    $sql->execute();
    if ($sql) {
        // Envoyer le mot de passe temporaire à l'employé (par email, par exemple)
        // sendPasswordByEmail($email, $tempPassword);
        echo "<font color=blue size=4>Employé ajouté avec succès. Le mot de passe temporaire est : " .  $tempPassword." </font> ";
    } else {
        
        echo "<font color=red size=4>Erreur lors de l'ajout de l'employé.</font>";
    }
    
}
// generer un mot de passe 
function generateRandomPassword($length = 8) {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length);
}
//controle si le matricule existe déjà
function controle_matricule(){
    global $matricule_empl;
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql="select*from EMPLOYE where matricule=:mat";
    $sql=$conn->prepare($sql);
    $sql->bindvalue(':mat',$matricule_empl);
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



</head>
<body>


<?php
  $matricule_empl="";
  $nom_empl="";
  $password="";
  $prenom_empl="";
  $fonction_empl="";
  $nationalite_empl="";
  $type_compte="";
  $genre_empl="";
  $date_naissance_empl="";
  $date_recrutement_empl="";
  $id_ville_empl="";
  $id_service_empl="";
  $grade_empl="";

  
  if(isset($_POST['matricule'])){
    $matricule_empl=$_POST['matricule'];
  }
  if(isset($_POST['nom_empl'])){
    $nom_empl=$_POST['nom_empl'];
  }
  /*if(isset($_POST['password'])){
    $password=$_POST['password'];
  }
  if(isset($_POST['type_compte'])){
    $type_compte=$_POST['type_compte'];
  }*/
  if(isset($_POST['date_naissance'])){
    $date_naissance_empl=$_POST['date_naissance'];
  }
  if(isset($_POST['date_recrutement'])){
    $date_recrutement_empl=$_POST['date_recrutement'];
  }
  if(isset($_POST['fonction_empl'])){
    $fonction_empl=$_POST['fonction_empl'];
  }
  if(isset($_POST['genre_empl'])){
    $genre_empl=$_POST['genre_empl'];
  }
  if(isset($_POST['prenom_empl'])){
    $prenom_empl=$_POST['prenom_empl'];
  }
  if(isset($_POST['nationalité'])){
    $nationalite_empl=$_POST['nationalité'];
  }
  if(isset($_POST['id_ville'])){
    $id_ville_empl=$_POST['id_ville'];
  }
  if(isset($_POST['id_service'])){
    $id_service_empl=$_POST['id_service'];
  }
  if(isset($_POST['grade'])){
    $grade_empl=$_POST['grade'];
  }
  if(isset($_POST['action'])){
    if(controle_matricule()==0){
    
     addEmployee($matricule_empl, $nom_empl, $prenom_empl,$fonction_empl, $nationalite_empl,$genre_empl, $date_naissance_empl, $date_recrutement_empl, $id_ville_empl, $id_service_empl,$grade_empl);
    }else{
        echo"<center> <font size=5 color=red> votre matricule existe deja.<BR> Modifiez-le!!! </font> </center>";
    }
   
  }

 /* if(isset($_POST['supprimer'])){
    supprimerEmployeParMatricule($matricule_empl);
  }*/

?>





<div class="overview-box">
    <h2 class="text-center">Gestion des Employés</h2>
    <div class="form-container">
        <form  method="POST" id="ajoutEmployeForm">
            <div class="form-group">
                <label for="matricule">Matricule</label>
                <input type="text" class="form-control" id="matricule" name="matricule" required>
            </div>
            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" class="form-control" id="nom" name="nom_empl" required>
            </div>
            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" class="form-control" id="prenom" name="prenom_empl" required>
            </div>
            <div class="form-group">
                <label for="fonction">Fonction</label>
                <input type="text" class="form-control" id="fonction" name="fonction_empl" required>
            </div>
            <div class="form-group">
                <label for="nationalite">Nationalité</label>
                <input type="text" class="form-control" id="nationalite" name="nationalité" required>
            </div>
            <div class="form-group">
                <label for="genre">Genre</label>
                <select class="form-control" id="genre" name="genre_empl" required>
                    <option value="M">Masculin</option>
                    <option value="F">Féminin</option>
                </select>
            </div>
            <div class="form-group">
                <label for="date_naissance">Date de Naissance</label>
                <input type="date" class="form-control" id="date_naissance" name="date_naissance" required>
            </div>
            <div class="form-group">
                <label for="date_recrutement">Date de Recrutement</label>
                <input type="date" class="form-control" id="date_recrutement" name="date_recrutement" required>
            </div>
            <div class="form-group">
                <label for="grade">Grade</label>
                <input type="text" class="form-control" id="grade" name="grade" required>
            </div>
            <div class="form-group">
                <label for="id_ville">Ville</label>
                <select class="form-control" id="id_ville" name="id_ville" required>
                    <option value="">Sélectionnez une ville</option>
                    <?php
                    // Connexion à la base de données
                    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
                    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    // Récupérer les villes
                    $stmt_villes = $conn->query("SELECT id_ville, nom_ville FROM VILLE");
                    $villes = $stmt_villes->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($villes as $ville): ?>
                        <option value="<?php echo htmlspecialchars($ville['id_ville']); ?>">
                            <?php echo htmlspecialchars($ville['nom_ville']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="id_service">Service</label>
                <select class="form-control" id="id_service" name="id_service" required>
                    <option value="">Sélectionnez un service</option>
                    <?php
                    // Récupérer les services
                    $stmt_services = $conn->query("SELECT id_service, nom_service FROM SERVICE");
                    $services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($services as $service): ?>
                        <option value="<?php echo htmlspecialchars($service['id_service']); ?>">
                            <?php echo htmlspecialchars($service['nom_service']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-block" name="action" value="ajouter">Ajouter</button>
        </form>
    </div>
</div>

<div class="col-md-8">
    <div class="overview-box">
        <h3 class="text-center">Liste des Employés</h3>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Matricule</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Fonction</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Connexion à la base de données
                $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                // Récupérer les employés
                $stmt = $conn->query("SELECT * FROM EMPLOYE");
                $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php foreach ($employes as $employe): ?>
                    <tr data-id="<?= $employe['matricule'] ?>">
                        <td class="matricule"><?= htmlspecialchars($employe['matricule']); ?></td>
                        <td class="nom"><?= htmlspecialchars($employe['nom_empl']); ?></td>
                        <td class="prenom"><?= htmlspecialchars($employe['prenom_empl']); ?></td>
                        <td class="fonction"><?= htmlspecialchars($employe['fonction_empl']); ?></td>
                        <td class="actions">
                            <button class="action-btn edit btnEdit"><i class="fas fa-edit"></i></button>
                            <button class="action-btn delete btnDelete"><i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal pour la modification -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="editForm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Modifier l'employé</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="editMatricule" name="matricule">

                    <div class="form-group">
                        <label for="editNom">Nom</label>
                        <input type="text" class="form-control" id="editNom" name="nom" required>
                    </div>

                    <div class="form-group">
                        <label for="editPrenom">Prénom</label>
                        <input type="text" class="form-control" id="editPrenom" name="prenom" required>
                    </div>

                    <div class="form-group">
                        <label for="editFonction">Fonction</label>
                        <input type="text" class="form-control" id="editFonction" name="fonction" required>
                    </div>

                    <div class="form-group">
                        <label for="editNationalite">Nationalité</label>
                        <input type="text" class="form-control" id="editNationalite" name="nationalite" required>
                    </div>

                    <div class="form-group">
                        <label for="editGenre">Genre</label>
                        <select class="form-control" id="editGenre" name="genre" required>
                            <option value="M">Masculin</option>
                            <option value="F">Feminin</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="editDateNaissance">Date de naissance</label>
                        <input type="date" class="form-control" id="editDateNaissance" name="date_naissance" required>
                    </div>

                    <div class="form-group">
                        <label for="editDateRecrutement">Date de recrutement</label>
                        <input type="date" class="form-control" id="editDateRecrutement" name="date_recrutement" required>
                    </div>

                    <!-- Sélection de la Ville -->
                    <div class="form-group">
                        <label for="editVille">Ville</label>
                        <select class="form-control" id="editVille" name="ville" required>
                            <!-- Options dynamiques chargées via AJAX -->
                        </select>
                    </div>

                    <!-- Sélection du Service -->
                    <div class="form-group">
                        <label for="editService">Service</label>
                        <select class="form-control" id="editService" name="service" required>
                            <!-- Options dynamiques chargées via AJAX -->
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="editGrade">Grade</label>
                        <input type="text" class="form-control" id="editGrade" name="grade" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>


    <!-- Lien vers le fichier JavaScript de Bootstrap -->
    <script >
        $(document).ready(function() {
    $("#ajoutEmployeForm").submit(function(event) {
        event.preventDefault(); // Empêcher le rechargement de la page

        // Récupération des valeurs du formulaire
        let matricule = $("#matricule").val();
        let nom = $("#nom").val();
        let prenom = $("#prenom").val();
        let fonction = $("#fonction").val();
        let nationalite = $("#nationalite").val();
        let genre = $("#genre").val();
        let dateNaissance = $("#date_naissance").val();
        let dateRecrutement = $("#date_recrutement").val();
        let grade = $("#grade").val();
        let ville = $("#id_ville").val();
        let service = $("#id_service").val();

        // Envoi des données en AJAX
        $.ajax({
            url: "ajouterEmplye.php",
            type: "POST",
            data: { 
                matricule: matricule,
                nom: nom,
                prenom: prenom,
                fonction: fonction,
                nationalite: nationalite,
                genre: genre,
                date_naissance: dateNaissance,
                date_recrutement: dateRecrutement,
                grade:grade,
                id_ville: ville,
                id_service: service
            },
            dataType: "json",
            success: function(response) {
                if (response.success) {
                    // Ajout de la nouvelle ligne au tableau
                    let newRow = `<tr data-id="${response.data.matricule}">
                        <td class="matricule">${response.data.matricule}</td>
                        <td class="nom">${response.data.nom}</td>
                        <td class="prenom">${response.data.prenom}</td>
                        <td class="fonction">${response.data.fonction}</td>
                        <td class="actions">
                            <button class="action-btn edit btnEdit"><i class="fas fa-edit"></i></button>
                            <button class="action-btn delete btnDelete"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>`;
                    $("#dataTable tbody").append(newRow);

                    // Réinitialisation du formulaire après ajout
                    $("#ajoutEmployeForm")[0].reset();
                } else {
                    alert("Erreur lors de l'ajout de l'employé !");
                }
            },
            error: function() {
                alert("Problème avec la requête AJAX !");
            }
        });
    });
});
    

$(document).ready(function(){
    var deleteId; // Stocker l'ID à supprimer

    // Charger les villes et services dynamiquement
    function chargerVillesServices(selectedVille, selectedService) {
        $.getJSON("villeEmpl.php", function(data) {
            var options = "";
            data.forEach(function(ville) {
                var selected = (ville.id_ville == selectedVille) ? "selected" : "";
                options += `<option value="${ville.id_ville}" ${selected}>${ville.nom_ville}</option>`;
            });
            $("#editVille").html(options);
        });

        $.getJSON("serviceEmpl.php", function(data) {
            var options = "";
            data.forEach(function(service) {
                var selected = (service.id_service == selectedService) ? "selected" : "";
                options += `<option value="${service.id_service}" ${selected}>${service.nom_service}</option>`;
            });
            $("#editService").html(options);
        });
    }

    // Ouvrir le modal de modification avec les valeurs
    $(".btnEdit").on("click", function(){
        var row = $(this).closest("tr");
        var matricule = row.find("matricule").text();
        var nom = row.find(".nom").text();
        var prenom = row.find(".prenom").text();
        var fonction = row.find(".fonction").text();
        var nationalite = row.find(".nationalite").text();
        var genre = row.find(".genre").text();
        var date_naissance = row.find(".date_naissance").text();
        var date_recrutement = row.find(".date_recrutement").text();
        var ville_id = row.find(".ville").data("id"); // ID stocké en data-id
        var service_id = row.find(".service").data("id"); // ID stocké en data-id
        var grade = row.find(".grade").text();

        // Remplir les champs
        $("#editMatricule").val(matricule);
        $("#editNom").val(nom);
        $("#editPrenom").val(prenom);
        $("#editFonction").val(fonction);
        $("#editNationalite").val(nationalite);
        $("#editGenre").val(genre);
        $("#editDateNaissance").val(date_naissance);
        $("#editDateRecrutement").val(date_recrutement);
        $("#editGrade").val(grade);

        // Charger les villes et services avec la sélection active
        chargerVillesServices(ville_id, service_id);

        // Ouvrir le modal
        $("#editModal").modal("show");
    });

    // Soumission du formulaire de modification
    $("#editForm").on("submit", function(e){
        e.preventDefault();
        var formData = $(this).serialize();
        $.ajax({
            url: "updateEmpl.php",
            method: "POST",
            data: formData,
            dataType: "json",
            success: function(response){
                if(response.success){
                    location.reload(); // Rafraîchir la page après modification
                } else {
                    alert("Erreur lors de la mise à jour");
                }
            },
            error: function(){
                alert("Erreur AJAX lors de la mise à jour");
            }
        });
    });

    // Ouvrir le modal de suppression
    $(".btnDelete").on("click", function(){
        var row = $(this).closest("tr");
        deleteId = row.data("id");
        $("#deleteModal").modal("show");
    });

    // Confirmation de suppression
    $("#confirmDelete").on("click", function(){
        $.ajax({
            url: "deleteEmpl.php",
            method: "POST",
            data: { matricule: deleteId },
            dataType: "json",
            success: function(response){
                if(response.success){
                    $('tr[data-id="'+deleteId+'"]').remove();
                    $("#deleteModal").modal("hide");
                } else {
                    alert("Erreur lors de la suppression");
                }
            },
            error: function(){
                alert("Erreur AJAX lors de la suppression");
            }
        });
    });
});


    </script>
</body>
</html>