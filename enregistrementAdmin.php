<?php
// Connexion à la base de données
$host = "localhost";
$dbname = "gestion_qualifs";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Vérifier si la colonne photo_profile existe déjà dans la table EMPLOYE
    $checkColumn = $pdo->query("SHOW COLUMNS FROM EMPLOYE LIKE 'photo_profile'");
    if ($checkColumn->rowCount() == 0) {
        // La colonne n'existe pas, on l'ajoute
        $pdo->exec("ALTER TABLE EMPLOYE ADD COLUMN photo_profile VARCHAR(255) DEFAULT 'assets/img/default.jpg'");
        echo "Colonne photo_profile ajoutée à la table EMPLOYE.<br>";
    }

    // Vérifier si un administrateur existe déjà
    $checkAdmin = $pdo->query("SELECT COUNT(*) FROM EMPLOYE WHERE type_compte = 'Admin'")->fetchColumn();

    if ($checkAdmin == 0) { // S'il n'y a pas encore d'admin, on l'insère

        $matricule = "135109";
        $password="123456";
        $nom_empl="EKOLLO";
        $prenom_empl="Bernard";
        $fonction_empl="ing EI";
        $nationalite="Camerounais";
        $genre_empl="M";
        $date_naissance="1975-07-02";
        $date_recrutement="1999-10-18";
        $id_ville="14";
        $id_service="5";
        $grade="Cadre";
        $photo_profile = "assets/img/default.jpg"; // Chemin de la photo par défaut
         
        // Hachage du mot de passe
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // Requête d'insertion avec photo_profile
        $sql = "INSERT INTO EMPLOYE (matricule, password, nom_empl, prenom_empl, fonction_empl, nationalité, genre_empl, 
                date_naissance, date_recrutement, id_ville, id_service, type_compte, grade, photo_profile) 
                VALUES (:matricule, :password, :nom, :prenom, :fonction, :nationalite, :genre, :date_naissance,
                :date_recrutement, :id_ville, :id_service, 'Admin', :grade, :photo_profile)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':matricule' => $matricule,
            ':password' => $hashedPassword,
            ':nom' => $nom_empl,
            ':prenom' => $prenom_empl,
            ':fonction' => $fonction_empl,
            ':nationalite' => $nationalite,
            ':genre' => $genre_empl,
            ':date_naissance' => $date_naissance,
            ':date_recrutement' => $date_recrutement,
            ':id_ville' => $id_ville,
            ':id_service' => $id_service,
            ':grade' => $grade,
            ':photo_profile' => $photo_profile
        ]);

        echo "Administrateur enregistré avec succès.";
        
        // Créer le dossier pour stocker les images si nécessaire
        if (!is_dir('assets/img')) {
            mkdir('assets/img', 0777, true);
            echo "<br>Dossier assets/img créé.";
        }
        
        // Notifier à l'utilisateur de créer une image par défaut
        echo "<br><strong>Important :</strong> Veuillez placer une image nommée 'default.jpg dans le dossier 'assets/img/'";
        
    } else {
        echo "Un administrateur existe déjà dans la base de données.";
    }
} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>