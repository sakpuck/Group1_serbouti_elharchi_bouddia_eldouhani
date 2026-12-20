<?php
// infirmier/classes/Infirmier.php
// Classe POO Infirmier conforme au MCD MERISE (inclut specialite + FK_ID_Service)

class Infirmier
{
    private $id;
    private $nom;
    private $prenom;
    private $email;
    private $motDePasse;
    private $sexe;
    private $dateNaissance;
    private $adresse;
    private $dateEmbauche;
    private $service;
    private $specialite;
    private $fkIdService;
    private $statut;
    private $telephone;

    public static $statutsValides = ["NON ASSIGNE", "ASSIGNE"];
    public static $errorMsg = "";
    public static $successMsg = "";

    public function __construct(
        $nom = "",
        $prenom = "",
        $email = "",
        $motDePasse = "",
        $sexe = "F",
        $dateNaissance = null,
        $adresse = null,
        $dateEmbauche = null,
        $fkIdService = null,
        $service = "Médecine Interne",
        $specialite = null,
        $statut = "NON ASSIGNE",
        $telephone = ""
    ) {
        $this->setNom($nom);
        $this->setPrenom($prenom);
        $this->setEmail($email);
        $this->setMotDePasse($motDePasse);
        $this->setSexe($sexe);
        $this->setDateNaissance($dateNaissance);
        $this->setAdresse($adresse);
        $this->setDateEmbauche($dateEmbauche);
        $this->setFkIdService($fkIdService);
        $this->setService($service);
        $this->setSpecialite($specialite);
        $this->setStatut($statut);
        $this->setTelephone($telephone);
    }

    // --- GETTERS & SETTERS ---
    public function getId() { return $this->id; }
    public function setId($id) { $this->id = (int) $id; }

    public function getNom() { return $this->nom; }
    public function setNom($nom) { $this->nom = strtoupper(trim((string) $nom)); }

    public function getPrenom() { return $this->prenom; }
    public function setPrenom($prenom) { $this->prenom = trim((string) $prenom); }

    public function getEmail() { return $this->email; }
    public function setEmail($email) { $this->email = strtolower(trim((string) $email)); }

    public function getMotDePasse() { return $this->motDePasse; }
    public function setMotDePasse($mdp) { $this->motDePasse = $mdp; }

    public function getSexe() { return $this->sexe; }
    public function setSexe($sexe) { $this->sexe = ($sexe === "M") ? "M" : "F"; }

    public function getDateNaissance() { return $this->dateNaissance; }
    public function setDateNaissance($val) {
        $val = trim((string) $val);
        $this->dateNaissance = ($val !== "") ? $val : null;
    }

    public function getAdresse() { return $this->adresse; }
    public function setAdresse($val) {
        $val = trim((string) $val);
        $this->adresse = ($val !== "") ? $val : null;
    }

    public function getDateEmbauche() { return $this->dateEmbauche; }
    public function setDateEmbauche($val) {
        $val = trim((string) $val);
        $this->dateEmbauche = ($val !== "") ? $val : null;
    }

    public function getFkIdService() { return $this->fkIdService; }
    public function setFkIdService($id) {
        $this->fkIdService = !empty($id) ? (int) $id : null;
    }

    public function getService() { return $this->service; }
    public function setService($service) { $this->service = trim((string) $service); }

    public function getSpecialite() { return $this->specialite; }
    public function setSpecialite($val) {
        $val = trim((string) $val);
        $this->specialite = ($val !== "") ? $val : null;
    }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) {
        $this->statut = in_array($statut, self::$statutsValides, true) ? $statut : "NON ASSIGNE";
    }

    public function getTelephone() { return $this->telephone; }
    public function setTelephone($tel) {
        $tel = trim((string) $tel);
        $this->telephone = ($tel !== "") ? $tel : null;
    }

    // Charger la liste officielle des services depuis la table `service` (MCD)
    public static function getServices($conn)
    {
        $rows = [];
        $res = mysqli_query($conn, "SELECT ID_Service, Nom_Service, Description FROM service ORDER BY Nom_Service ASC");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    // Résoudre le nom du service depuis FK_ID_Service
    private function resoudreNomService($conn)
    {
        if ($this->fkIdService !== null) {
            $stmt = $conn->prepare("SELECT Nom_Service FROM service WHERE ID_Service = ?");
            $stmt->bind_param("i", $this->fkIdService);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = mysqli_fetch_assoc($res)) {
                $this->service = $row["Nom_Service"];
            }
            $stmt->close();
        }
    }

    public static function emailExiste($conn, $email, $excludeId = null)
    {
        $email = strtolower(trim($email));
        if ($excludeId !== null) {
            $stmt = $conn->prepare("SELECT ID_Infirmier FROM infirmier WHERE Email = ? AND ID_Infirmier != ?");
            $stmt->bind_param("si", $email, $excludeId);
        } else {
            $stmt = $conn->prepare("SELECT ID_Infirmier FROM infirmier WHERE Email = ?");
            $stmt->bind_param("s", $email);
        }
        $stmt->execute();
        $existe = mysqli_num_rows($stmt->get_result()) > 0;
        $stmt->close();
        return $existe;
    }

    public static function telephoneExiste($conn, $telephone, $excludeId = null)
    {
        if (empty($telephone)) return false;
        $telephone = trim($telephone);
        if ($excludeId !== null) {
            $stmt = $conn->prepare("SELECT ID_Infirmier FROM infirmier WHERE Telephone = ? AND ID_Infirmier != ?");
            $stmt->bind_param("si", $telephone, $excludeId);
        } else {
            $stmt = $conn->prepare("SELECT ID_Infirmier FROM infirmier WHERE Telephone = ?");
            $stmt->bind_param("s", $telephone);
        }
        $stmt->execute();
        $existe = mysqli_num_rows($stmt->get_result()) > 0;
        $stmt->close();
        return $existe;
    }

    // CREATE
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

        $this->resoudreNomService($conn);
        $mdpHash = password_hash($this->motDePasse, PASSWORD_DEFAULT);

        $sql = "INSERT INTO infirmier
                (Nom, Prenom, Email, Mot_De_Passe, Sexe, Date_Naissance, Adresse, Date_Embauche, Service, Specialite, FK_ID_Service, Statut, Telephone)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssssssssiss",
            $this->nom,
            $this->prenom,
            $this->email,
            $mdpHash,
            $this->sexe,
            $this->dateNaissance,
            $this->adresse,
            $this->dateEmbauche,
            $this->service,
            $this->specialite,
            $this->fkIdService,
            $this->statut,
            $this->telephone
        );

        if ($stmt->execute()) {
            $this->id = $conn->insert_id;
            self::$successMsg = "Compte infirmier créé avec succès ! Vous pouvez vous connecter.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Erreur lors de l'inscription : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }

    // LOGIN
    public static function connecter($conn, $email, $motDePasse)
    {
        self::$errorMsg = "";
        $email = strtolower(trim($email));

        $stmt = $conn->prepare("SELECT * FROM infirmier WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if (mysqli_num_rows($res) > 0) {
            $row = mysqli_fetch_assoc($res);
            $stmt->close();
            if (!empty($row["Mot_De_Passe"]) && password_verify($motDePasse, $row["Mot_De_Passe"])) {
                return $row;
            }
            $stU = $conn->prepare("SELECT Password_Hash, Statut FROM Utilisateur WHERE FK_ID_Infirmier = ? LIMIT 1");
            if ($stU) {
                $iid = (int)$row["ID_Infirmier"];
                $stU->bind_param("i", $iid);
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

    // READ
    public static function selectById($conn, $id)
    {
        $stmt = $conn->prepare(
            "SELECT i.*, s.Nom_Service
             FROM infirmier i
             LEFT JOIN service s ON i.FK_ID_Service = s.ID_Service
             WHERE i.ID_Infirmier = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = (mysqli_num_rows($res) > 0) ? mysqli_fetch_assoc($res) : null;
        $stmt->close();
        return $row;
    }

    // UPDATE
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

        $this->resoudreNomService($conn);

        $sql = "UPDATE infirmier
                SET Nom = ?, Prenom = ?, Email = ?, Sexe = ?, Date_Naissance = ?,
                    Adresse = ?, Date_Embauche = ?, Service = ?, Specialite = ?,
                    FK_ID_Service = ?, Statut = ?, Telephone = ?
                WHERE ID_Infirmier = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssissi",
            $this->nom,
            $this->prenom,
            $this->email,
            $this->sexe,
            $this->dateNaissance,
            $this->adresse,
            $this->dateEmbauche,
            $this->service,
            $this->specialite,
            $this->fkIdService,
            $this->statut,
            $this->telephone,
            $id
        );

        if ($stmt->execute()) {
            self::$successMsg = "Profil infirmier mis à jour avec succès.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Erreur lors de la mise à jour : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }

    // DELETE : Supprimer un compte infirmier
    public static function supprimer($conn, $id)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        $stmt = $conn->prepare("DELETE FROM infirmier WHERE ID_Infirmier = ?");
        $stmt->bind_param("i", $id);

        try {
            if ($stmt->execute()) {
                self::$successMsg = "Compte infirmier supprimé avec succès.";
                $stmt->close();
                return true;
            }
        } catch (mysqli_sql_exception $e) {
            // Géré proprement ci-dessous
        }

        self::$errorMsg = "Impossible de supprimer ce compte (des soins infirmiers y sont liés).";
        $stmt->close();
        return false;
    }
}
?>
