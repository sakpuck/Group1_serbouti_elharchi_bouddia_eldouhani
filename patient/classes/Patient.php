<?php
// classes/Patient.php
// Classe Patient — POO avec encapsulation (private + getters/setters + static)
// Conforme aux Chapitres 4 (MySQLi) et 5 (POO) du cours PHP

class Patient
{
    // Attributs privés (Encapsulation - Chapitre 5)
    private $id;
    private $nom;
    private $prenom;
    private $email;
    private $motDePasse;
    private $sexe;
    private $adresse;
    private $dateNaissance;
    private $telephone;
    private $typeAssurance;
    private $numeroAssurance;
    private $typeTravail;

    // Attributs statiques pour partager les messages d'erreur / succès (Chapitre 5)
    public static $errorMsg = "";
    public static $successMsg = "";

    // Constructeur
    public function __construct(
        $nom = "",
        $prenom = "",
        $email = "",
        $motDePasse = "",
        $sexe = "M",
        $adresse = "",
        $dateNaissance = "",
        $telephone = "",
        $typeAssurance = null,
        $numeroAssurance = null,
        $typeTravail = null
    ) {
        $this->setNom($nom);
        $this->setPrenom($prenom);
        $this->setEmail($email);
        $this->setMotDePasse($motDePasse);
        $this->setSexe($sexe);
        $this->setAdresse($adresse);
        $this->setDateNaissance($dateNaissance);
        $this->setTelephone($telephone);
        $this->setTypeAssurance($typeAssurance);
        $this->setNumeroAssurance($numeroAssurance);
        $this->setTypeTravail($typeTravail);
    }

    // --- GETTERS & SETTERS (Accesseurs et Mutateurs) ---
    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getNom() { return $this->nom; }
    public function setNom($nom) { $this->nom = trim($nom); }

    public function getPrenom() { return $this->prenom; }
    public function setPrenom($prenom) { $this->prenom = trim($prenom); }

    public function getEmail() { return $this->email; }
    public function setEmail($email) { $this->email = strtolower(trim($email)); }

    public function getMotDePasse() { return $this->motDePasse; }
    public function setMotDePasse($mdp) { $this->motDePasse = $mdp; }

    public function getSexe() { return $this->sexe; }
    public function setSexe($sexe) { $this->sexe = ($sexe === "F") ? "F" : "M"; }

    public function getAdresse() { return $this->adresse; }
    public function setAdresse($adresse) { $this->adresse = trim($adresse); }

    public function getDateNaissance() { return $this->dateNaissance; }
    public function setDateNaissance($dateNaissance) { $this->dateNaissance = $dateNaissance; }

    public function getTelephone() { return $this->telephone; }
    public function setTelephone($telephone) { $this->telephone = trim($telephone); }

    public function getTypeAssurance() { return $this->typeAssurance; }
    public function setTypeAssurance($val) {
        // Convertir chaîne vide en null pour respecter le CHECK SQL
        $this->typeAssurance = !empty($val) ? $val : null;
    }

    public function getNumeroAssurance() { return $this->numeroAssurance; }
    public function setNumeroAssurance($val) {
        $val = trim((string) $val);
        $this->numeroAssurance = ($val !== "") ? $val : null;
    }

    public function getTypeTravail() { return $this->typeTravail; }
    public function setTypeTravail($val) {
        $this->typeTravail = !empty($val) ? $val : null;
    }

    // --- METHODES CRUD & AUTHENTIFICATION (MySQLi + requêtes préparées) ---

    // Vérifier si un email existe déjà
    public static function emailExiste($conn, $email, $excludeId = null)
    {
        $email = strtolower(trim($email));
        if ($excludeId !== null) {
            $stmt = $conn->prepare("SELECT ID_Patient FROM patient WHERE Email = ? AND ID_Patient != ?");
            $stmt->bind_param("si", $email, $excludeId);
        } else {
            $stmt = $conn->prepare("SELECT ID_Patient FROM patient WHERE Email = ?");
            $stmt->bind_param("s", $email);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $existe = mysqli_num_rows($result) > 0;
        $stmt->close();
        return $existe;
    }

    // Vérifier si un téléphone existe déjà (Telephone est UNIQUE en SQL)
    public static function telephoneExiste($conn, $telephone, $excludeId = null)
    {
        $telephone = trim($telephone);
        if ($excludeId !== null) {
            $stmt = $conn->prepare("SELECT ID_Patient FROM patient WHERE Telephone = ? AND ID_Patient != ?");
            $stmt->bind_param("si", $telephone, $excludeId);
        } else {
            $stmt = $conn->prepare("SELECT ID_Patient FROM patient WHERE Telephone = ?");
            $stmt->bind_param("s", $telephone);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $existe = mysqli_num_rows($result) > 0;
        $stmt->close();
        return $existe;
    }

    // CREATE : Inscrire le patient courant en base de données
    public function inscrire($conn)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        if (self::emailExiste($conn, $this->email)) {
            self::$errorMsg = "Cette adresse email est déjà utilisée.";
            return false;
        }

        if (self::telephoneExiste($conn, $this->telephone)) {
            self::$errorMsg = "Ce numéro de téléphone est déjà enregistré.";
            return false;
        }

        // Hachage sécurisé du mot de passe (Chapitre 4)
        $mdpHash = password_hash($this->motDePasse, PASSWORD_DEFAULT);

        $sql = "INSERT INTO patient
                (Nom, Prenom, Email, Mot_De_Passe, Sexe, Adresse, Date_Naissance, Telephone, Type_Assurance, Numero_Assurance, Type_Travail)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssss",
            $this->nom,
            $this->prenom,
            $this->email,
            $mdpHash,
            $this->sexe,
            $this->adresse,
            $this->dateNaissance,
            $this->telephone,
            $this->typeAssurance,
            $this->numeroAssurance,
            $this->typeTravail
        );

        if ($stmt->execute()) {
            $this->id = $conn->insert_id;
            self::$successMsg = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Erreur lors de l'inscription : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }

    // LOGIN : Vérifier email et mot de passe avec password_verify (Chapitre 4)
    public static function connecter($conn, $email, $motDePasse)
    {
        self::$errorMsg = "";
        $email = strtolower(trim($email));

        $stmt = $conn->prepare(
            "SELECT *, TIMESTAMPDIFF(YEAR, Date_Naissance, CURDATE()) AS Age
             FROM patient
             WHERE Email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $stmt->close();

            if (!empty($row["Mot_De_Passe"]) && password_verify($motDePasse, $row["Mot_De_Passe"])) {
                return $row;
            }
            // Fallback sur le compte Utilisateur lié (créé via KARDIà)
            $stU = $conn->prepare("SELECT Password_Hash, Statut FROM Utilisateur WHERE FK_ID_Patient = ? LIMIT 1");
            if ($stU) {
                $pid = (int)$row["ID_Patient"];
                $stU->bind_param("i", $pid);
                $stU->execute();
                $uRow = mysqli_fetch_assoc($stU->get_result());
                $stU->close();
                if ($uRow && $uRow["Statut"] === "ACTIF" && password_verify($motDePasse, $uRow["Password_Hash"])) {
                    return $row;
                }
            }
        } else {
            $stmt->close();
        }

        self::$errorMsg = "Email ou mot de passe incorrect.";
        return false;
    }

    // READ : Récupérer un patient par son ID
    public static function selectById($conn, $id)
    {
        $stmt = $conn->prepare(
            "SELECT *, TIMESTAMPDIFF(YEAR, Date_Naissance, CURDATE()) AS Age
             FROM patient
             WHERE ID_Patient = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = (mysqli_num_rows($result) > 0) ? mysqli_fetch_assoc($result) : null;
        $stmt->close();
        return $row;
    }

    // UPDATE : Modifier les infos du patient
    public function modifier($conn, $id)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        if (self::emailExiste($conn, $this->email, $id)) {
            self::$errorMsg = "Cette adresse email est déjà utilisée par un autre compte.";
            return false;
        }

        if (self::telephoneExiste($conn, $this->telephone, $id)) {
            self::$errorMsg = "Ce numéro de téléphone est déjà utilisé par un autre compte.";
            return false;
        }

        $sql = "UPDATE patient
                SET Nom = ?, Prenom = ?, Email = ?, Sexe = ?, Adresse = ?,
                    Date_Naissance = ?, Telephone = ?, Type_Assurance = ?,
                    Numero_Assurance = ?, Type_Travail = ?
                WHERE ID_Patient = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssssssssi",
            $this->nom,
            $this->prenom,
            $this->email,
            $this->sexe,
            $this->adresse,
            $this->dateNaissance,
            $this->telephone,
            $this->typeAssurance,
            $this->numeroAssurance,
            $this->typeTravail,
            $id
        );

        if ($stmt->execute()) {
            self::$successMsg = "Profil mis à jour avec succès.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Erreur lors de la mise à jour : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }

    // DELETE : Supprimer un patient
    public static function supprimer($conn, $id)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        $stmt = $conn->prepare("DELETE FROM patient WHERE ID_Patient = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            self::$successMsg = "Compte supprimé avec succès.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Impossible de supprimer ce compte (des rendez-vous ou factures y sont liés).";
            $stmt->close();
            return false;
        }
    }
}
?>
