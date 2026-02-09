<?php
// Connexion à la base de données
require_once 'config/db_connect.php';

// DÉFINIR LES INFORMATIONS DE L'EMPLOYÉ ICI
$matricule = "135110";          // Matricule unique
$nom_empl = "Alliance";           // Nom
$prenom_empl = "CHEUWEBE";          // Prénom
$fonction_empl = "Ingénieur";   // Fonction
$nationalite = "Caerounais";   // Nationalité
$genre_empl = "M";              // Genre (M/F)
$date_naissance = "1972-08-06"; // Date de naissance (YYYY-MM-DD)
$date_recrutement = "200406-01"; // Date de recrutement (YYYY-MM-DD)
$grade = "Cadre";                  // Grade
$id_ville = 14;                  // ID de la ville dans votre base de données
$id_service = 14;                // ID du service dans votre base de données

// Déterminer la photo de profil par défaut selon le genre
$photo_profile = ($genre_empl == "M") ? "assets/img/profile_male.jpg" : "assets/img/profile_female.jpg";

// Fonction pour vérifier si le matricule existe déjà
function controle_matricule($conn, $matricule) {
    $sql = "SELECT * FROM EMPLOYE WHERE matricule = :mat";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':mat', $matricule);
    $stmt->execute();
    return $stmt->rowCount();
}

// Fonction pour générer un mot de passe aléatoire
function generateRandomPassword($length = 8) {
    return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length);
}

// Vérifier si le matricule existe déjà
if (controle_matricule($conn, $matricule) > 0) {
    echo "Erreur : Le matricule $matricule existe déjà dans la base de données.\n";
} else {
    // Générer un mot de passe temporaire et le hacher
    $tempPassword = generateRandomPassword();
    $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);
    
    try {
        // Insérer l'employé dans la base de données
        $sql = "INSERT INTO EMPLOYE (matricule, password, nom_empl, prenom_empl, fonction_empl, nationalité, 
                                    genre_empl, date_naissance, date_recrutement, type_compte, id_ville, 
                                    id_service, grade, photo_profile) 
                VALUES (:matricule, :password, :nom, :prenom, :fonction, :nationalite, :genre, 
                        :date_naissance, :date_recrutement, 'Admin', :id_ville, :id_service, :grade, :photo_profile)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':matricule', $matricule);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':nom', $nom_empl);
        $stmt->bindParam(':prenom', $prenom_empl);
        $stmt->bindParam(':fonction', $fonction_empl);
        $stmt->bindParam(':nationalite', $nationalite);
        $stmt->bindParam(':genre', $genre_empl);
        $stmt->bindParam(':date_naissance', $date_naissance);
        $stmt->bindParam(':date_recrutement', $date_recrutement);
        $stmt->bindParam(':id_ville', $id_ville);
        $stmt->bindParam(':id_service', $id_service);
        $stmt->bindParam(':grade', $grade);
        $stmt->bindParam(':photo_profile', $photo_profile);
        
        $stmt->execute();
        
        $newEmployeeId = $conn->lastInsertId();
        
        echo "Employé ajouté avec succès!\n";
        echo "ID: $newEmployeeId\n";
        echo "Matricule: $matricule\n";
        echo "Nom: $nom_empl\n";
        echo "Prénom: $prenom_empl\n";
        echo "Mot de passe temporaire: $tempPassword\n";
        
    } catch(PDOException $e) {
        echo "Erreur lors de l'ajout de l'employé: " . $e->getMessage() . "\n";
    }
}

// Fermer la connexion
$conn = null;
?>