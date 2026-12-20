<?php
// infirmier/classes/Soin.php
// Classe POO Soin — Gère les soins infirmiers réalisés sur les hospitalisations (CRUD complet)

class Soin
{
    private $idSoin;
    private $dateSoin;
    private $typeSoin;
    private $description;
    private $fkIdHospitalisation;
    private $fkIdInfirmier;

    public static $errorMsg = "";
    public static $successMsg = "";

    public function __construct(
        $typeSoin = "",
        $description = "",
        $fkIdHospitalisation = 0,
        $fkIdInfirmier = 0,
        $dateSoin = null
    ) {
        $this->setTypeSoin($typeSoin);
        $this->setDescription($description);
        $this->setFkIdHospitalisation($fkIdHospitalisation);
        $this->setFkIdInfirmier($fkIdInfirmier);
        $this->setDateSoin($dateSoin);
    }

    // --- GETTERS & SETTERS ---
    public function getIdSoin() { return $this->idSoin; }
    public function getTypeSoin() { return $this->typeSoin; }
    public function setTypeSoin($val) { $this->typeSoin = trim((string) $val); }

    public function getDescription() { return $this->description; }
    public function setDescription($val) { $this->description = trim((string) $val); }

    public function getFkIdHospitalisation() { return $this->fkIdHospitalisation; }
    public function setFkIdHospitalisation($id) { $this->fkIdHospitalisation = (int) $id; }

    public function getFkIdInfirmier() { return $this->fkIdInfirmier; }
    public function setFkIdInfirmier($id) { $this->fkIdInfirmier = (int) $id; }

    public function getDateSoin() { return $this->dateSoin; }
    public function setDateSoin($val) {
        $val = trim((string) $val);
        $this->dateSoin = ($val !== "") ? date("Y-m-d H:i:s", strtotime(str_replace("T", " ", $val))) : date("Y-m-d H:i:s");
    }

    // CREATE : Enregistrer un nouveau soin et passer l'infirmier en statut 'ASSIGNE'
    public function creer($conn)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        if (strlen($this->typeSoin) < 2 || strlen($this->description) < 3 || $this->fkIdHospitalisation <= 0) {
            self::$errorMsg = "Veuillez remplir l'hospitalisation, le type de soin et la description.";
            return false;
        }

        $sql = "INSERT INTO soin (Date_Soin, Type_Soin, Description, FK_ID_Hospitalisation, FK_ID_Infirmier)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssii",
            $this->dateSoin,
            $this->typeSoin,
            $this->description,
            $this->fkIdHospitalisation,
            $this->fkIdInfirmier
        );

        if ($stmt->execute()) {
            $this->idSoin = $conn->insert_id;
            $stmt->close();

            // Mettre automatiquement l'infirmier au statut ASSIGNE
            $up = $conn->prepare("UPDATE infirmier SET Statut = 'ASSIGNE' WHERE ID_Infirmier = ?");
            $up->bind_param("i", $this->fkIdInfirmier);
            $up->execute();
            $up->close();

            self::$successMsg = "Soin infirmier enregistré avec succès.";
            return true;
        } else {
            self::$errorMsg = "Erreur lors de l'enregistrement du soin : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }

    // READ : Récupérer tous les soins d'un infirmier (avec infos patient & chambre)
    public static function getByInfirmier($conn, $infirmierId)
    {
        $sql = "SELECT s.ID_Soin, s.Date_Soin, s.Type_Soin, s.Description, s.FK_ID_Hospitalisation,
                       h.Numero_Chambre, h.Statut AS Statut_Hosp,
                       p.ID_Patient, p.Nom AS PatNom, p.Prenom AS PatPrenom
                FROM soin s
                JOIN hospitalisation h ON s.FK_ID_Hospitalisation = h.ID_Hospitalisation
                JOIN patient p ON h.FK_ID_Patient = p.ID_Patient
                WHERE s.FK_ID_Infirmier = ?
                ORDER BY s.Date_Soin DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $infirmierId);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    // UPDATE : Modifier un soin de l'infirmier connecté
    public function modifier($conn, $idSoin)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        if (strlen($this->typeSoin) < 2 || strlen($this->description) < 3) {
            self::$errorMsg = "Le type de soin et la description sont obligatoires.";
            return false;
        }

        $sql = "UPDATE soin
                SET Date_Soin = ?, Type_Soin = ?, Description = ?, FK_ID_Hospitalisation = ?
                WHERE ID_Soin = ? AND FK_ID_Infirmier = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssiii",
            $this->dateSoin,
            $this->typeSoin,
            $this->description,
            $this->fkIdHospitalisation,
            $idSoin,
            $this->fkIdInfirmier
        );

        if ($stmt->execute()) {
            self::$successMsg = "Soin mis à jour avec succès.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Erreur lors de la mise à jour : " . $stmt->error;
            $stmt->close();
            return false;
        }
    }

    // DELETE : Supprimer un soin de l'infirmier connecté
    public static function supprimer($conn, $idSoin, $infirmierId)
    {
        self::$errorMsg = "";
        self::$successMsg = "";

        $stmt = $conn->prepare("DELETE FROM soin WHERE ID_Soin = ? AND FK_ID_Infirmier = ?");
        $stmt->bind_param("ii", $idSoin, $infirmierId);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            self::$successMsg = "Soin supprimé avec succès.";
            $stmt->close();
            return true;
        } else {
            self::$errorMsg = "Impossible de supprimer ce soin.";
            $stmt->close();
            return false;
        }
    }
}
?>
