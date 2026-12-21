<?php
class Database
{
    protected $conn;

    public function __construct()
    {
        require __DIR__ . '/../config.php';

        try {
            $this->conn = new mysqli(
                $config["host"], $config["username"],
                $config["password"], $config["db_name"]
            );
        } catch (mysqli_sql_exception $e) {
            // PHP 8.1+ melempar exception sendiri; detailnya hanya masuk log
            error_log($e->getMessage());
            throw new RuntimeException("Koneksi database gagal.");
        }

        if ($this->conn->connect_error) {
            error_log($this->conn->connect_error);
            throw new RuntimeException("Koneksi database gagal.");
        }
        $this->conn->set_charset("utf8mb4");
    }

    public function query($sql)
    {
        return $this->conn->query($sql);
    }

    public function getAllUsers()
    {
        $result = $this->conn->query("SELECT id, nama, email FROM users ORDER BY id");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function insertUser($nama, $email)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO users (nama, email) VALUES (?, ?)"
        );
        $stmt->bind_param("ss", $nama, $email);
        return $stmt->execute();
    }

    public function deleteUser($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    private $skema = [
        'data_barang' => [
            'pk'    => 'id_barang',
            'kolom' => ['kategori', 'nama', 'gambar', 'harga_beli', 'harga_jual', 'stok'],
        ],
    ];

    private function skemaTabel($tabel)
    {
        if (!isset($this->skema[$tabel])) {
            throw new InvalidArgumentException("Tabel tidak diizinkan.");
        }
        return $this->skema[$tabel];
    }

    private function cekKolom($tabel, array $data)
    {
        $skema = $this->skemaTabel($tabel);
        foreach (array_keys($data) as $kolom) {
            if (!in_array($kolom, $skema['kolom'], true)) {
                throw new InvalidArgumentException("Kolom tidak diizinkan.");
            }
        }
    }

    private function jenisParam(array $nilai)
    {
        $jenis = '';
        foreach ($nilai as $n) {
            $jenis .= is_int($n) ? 'i' : 's';
        }
        return $jenis;
    }

    public function get($tabel)
    {
        $skema = $this->skemaTabel($tabel);
        $result = $this->conn->query("SELECT * FROM `$tabel` ORDER BY `{$skema['pk']}`");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find($tabel, $id)
    {
        $skema = $this->skemaTabel($tabel);
        $stmt = $this->conn->prepare("SELECT * FROM `$tabel` WHERE `{$skema['pk']}` = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    public function insert($tabel, array $data)
    {
        $this->cekKolom($tabel, $data);
        $kolom = '`' . implode('`, `', array_keys($data)) . '`';
        $tanda = implode(', ', array_fill(0, count($data), '?'));
        $nilai = array_values($data);

        $stmt = $this->conn->prepare("INSERT INTO `$tabel` ($kolom) VALUES ($tanda)");
        $stmt->bind_param($this->jenisParam($nilai), ...$nilai);
        return $stmt->execute();
    }

    public function update($tabel, $id, array $data)
    {
        $skema = $this->skemaTabel($tabel);
        $this->cekKolom($tabel, $data);

        $set = [];
        foreach (array_keys($data) as $k) {
            $set[] = "`$k` = ?";
        }
        $nilai = array_values($data);
        $nilai[] = (int)$id;

        $stmt = $this->conn->prepare(
            "UPDATE `$tabel` SET " . implode(', ', $set) . " WHERE `{$skema['pk']}` = ?"
        );
        $stmt->bind_param($this->jenisParam($nilai), ...$nilai);
        return $stmt->execute();
    }

    public function delete($tabel, $id)
    {
        $skema = $this->skemaTabel($tabel);
        $stmt = $this->conn->prepare("DELETE FROM `$tabel` WHERE `{$skema['pk']}` = ?");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

        public function findUserByEmail($email)
    {
        $stmt = $this->conn->prepare(
            "SELECT id, nama, email, password_hash, role
             FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc() ?: null;
    }

    public function registerUser($nama, $email, $passwordHash)
    {
        $role = "user";
        $stmt = $this->conn->prepare(
            "INSERT INTO users (nama, email, password_hash, role)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("ssss", $nama, $email, $passwordHash, $role);
        return $stmt->execute();
    }

    public function getUsersWithRole()
    {
        $result = $this->conn->query("SELECT id, nama, email, role FROM users ORDER BY id");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

        public function getAllArticles()
    {
        $result = $this->conn->query("SELECT id, judul, isi FROM artikel ORDER BY id DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function insertArticle($judul, $isi)
    {
        $stmt = $this->conn->prepare("INSERT INTO artikel (judul, isi) VALUES (?, ?)");
        $stmt->bind_param("ss", $judul, $isi);
        if ($stmt->execute()) {
            return $stmt->insert_id;
        }
        return false;
    }
    public function countArticles($like)
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS total FROM artikel WHERE judul LIKE ?");
        $stmt->bind_param("s", $like);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int) $row['total'];
    }
    public function searchArticles($like, $perPage, $offset)
    {
        $stmt = $this->conn->prepare(
            "SELECT id, judul, isi FROM artikel
             WHERE judul LIKE ?
             ORDER BY id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bind_param("sii", $like, $perPage, $offset);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $items;
    }
    public function close()
    {
        $this->conn->close();
    }
}
?>