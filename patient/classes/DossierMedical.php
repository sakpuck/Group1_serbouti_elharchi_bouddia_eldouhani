<?php
// classes/DossierMedical.php
// 2e classe POO du projet : DossierMedical (Encapsulation + static + CRUD MySQLi)
// Correspond exactement à la table `dossier_medical` de la base `hopital`

class DossierMedical
{
    // Attributs privés (Encapsulation - Chapitre 5)
    private $idDossier;
    private $antecedents;
    private $traitement;
    private $allergies;
    private $groupeSanguin;
    private $fkIdPatient;

    // Groupes sanguins autorisés par la contrainte CHECK SQL
    public static $groupesValides = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];

    // Messages partagés en static (Chapitre 5)
    public static $errorMsg = "";
    public static $successMsg = "";

    // Constructeur
    public function __construct(
        $antecedents = "AUCUN ANTECEDENT",
        $traitement = "AUCUN TRAITEMENT",
        $allergies = "AUCUNE ALLERGIE",
        $groupeSanguin = "O+",
        $fkIdPatient = 0
    ) {
        $this->setAntecedents($antecedents);
        $this->setTraitement($traitement);
        $this->setAllergies($allergies);
        $this->setGroupeSanguin($groupeSanguin);
        $this->setFkIdPatient($fkIdPatient);
    }

    // --- GETTERS & SETTERS ---
    public function getIdDossier() { return $this->idDossier; }
    public function setIdDossier($id) { $this->idDossier = (int) $id; }

    public function getAntecedents() { return $this->antecedents; }
    public function setAntecedents($val) {
        $val = trim((string) $val);
        $this->antecedents = ($val !== "") ? $val : "AUCUN ANTECEDENT";
    }

    public function getTraitement() { return $this->traitement; }
    public function setTraitement($val) {
        $val = trim((string) $val);
        $this->traitement = ($val !== "") ? $val : "AUCUN TRAITEMENT";
    }

    public function getAllergies() { return $this->allergies; }
    public function setAllergies($val) {
        $val = trim((string) $val);
        $this->allergies = ($val !== "") ? $val : "AUCUNE ALLERGIE";
    }

    public function getGroupeSanguin() { return $this->groupeSanguin; }
    public function setGroupeSanguin($val) {
        $val = strtoupper(trim((string) $val));
        $this->groupeSanguin = in_array($val, self::$groupesValides, true) ? $val : "";
    }

    public function getFkIdPatient() { return $this->fkIdPatient; }
    public function setFkIdPatient($id) { $this->fkIdPatient = (int) $id; }

    // --- METHODES CRUD (MySQLi + requêtes préparées) ---

    // READ : Récupérer le dossier médical d'un patient (relation 1,1)
    public static function getByPatientId($conn, $patientId)
    {
        $stmt = $conn->prepare("SELECT * FROM dossier_medical WHERE FK_ID_Patient = ?");
        $stmt->bind_param("i", $patientId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = (mysqli_num_rows($result) > 0) ? mysqli_fetch_assoc($result) : null;
        $stmt->close();
        return $row;
    }

    // CREATE : Créer le dossier médical du patient
    public function creer($conn)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        if (!in_array($this->groupeSanguin, self::$groupesValides, true)) {
            self::$errorMsg = "Veuillez choisir un groupe sanguin valide (A+, A-, B+, B-, AB+, AB-, O+, O-).";
            return false;
        }

        // Vérifier que le patient n'a pas déjà un dossier (FK_ID_Patient est UNIQUE)
        if (self::getByPatientId($conn, $this->fkIdPatient) !== null) {
            self::$errorMsg = "Vous possédez déjà un dossier médical. Vous pouvez le modifier.";
            return false;
        }

        $sql = "INSERT INTO dossier_medical (Antecedents, Traitement, Allergies, Groupe_Sanguin, FK_ID_Patient)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssi",
            $this->antecedents,
            $this->traitement,
            $this->allergies,
            $this->groupeSanguin,
            $this->fkIdPatient
        );

        if ($stmt->execute()) {
            $this->idDossier = $conn->insert_id;
            self::$successMsg = "Dossier médical créé avec succès.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Erreur lors de la création du dossier : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }

    // UPDATE : Mettre à jour le dossier médical du patient connecté
    public function modifier($conn, $idDossier)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        if (!in_array($this->groupeSanguin, self::$groupesValides, true)) {
            self::$errorMsg = "Veuillez choisir un groupe sanguin valide.";
            return false;
        }

        $sql = "UPDATE dossier_medical
                SET Antecedents = ?, Traitement = ?, Allergies = ?, Groupe_Sanguin = ?
                WHERE ID_Dossier = ? AND FK_ID_Patient = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssii",
            $this->antecedents,
            $this->traitement,
            $this->allergies,
            $this->groupeSanguin,
            $idDossier,
            $this->fkIdPatient
        );

        if ($stmt->execute()) {
            self::$successMsg = "Dossier médical mis à jour avec succès.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Erreur lors de la mise à jour : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }

    // DELETE : Supprimer le dossier médical du patient connecté
    public static function supprimer($conn, $idDossier, $patientId)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        $stmt = $conn->prepare("DELETE FROM dossier_medical WHERE ID_Dossier = ? AND FK_ID_Patient = ?");
        $stmt->bind_param("ii", $idDossier, $patientId);

        if ($stmt->execute()) {
            self::$successMsg = "Dossier médical supprimé avec succès.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Erreur lors de la suppression du dossier : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }
}
?>
