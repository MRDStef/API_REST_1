<?php
// File: /php/src/Controllers/CertificazioniController.php
// SENZA NAMESPACE!

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CertificazioniController
{
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    private function alunnoEsiste($idA)
    {
        $stmt = $this->conn->prepare("SELECT id FROM alunni WHERE id = ?");
        $stmt->bind_param("i", $idA);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    public function index(Request $request, Response $response, $args)
    {
        $idA = $args['idA'];
        
        if (!$this->alunnoEsiste($idA)) {
            $response->getBody()->write(json_encode(['error' => 'Alunno non trovato']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
        
        $stmt = $this->conn->prepare("SELECT * FROM certificazioni WHERE alunno_id = ?");
        $stmt->bind_param("i", $idA);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $certificazioni = [];
        while ($row = $result->fetch_assoc()) {
            $certificazioni[] = $row;
        }
        
        $response->getBody()->write(json_encode($certificazioni));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function show(Request $request, Response $response, $args)
    {
        $idA = $args['idA'];
        $idC = $args['idC'];
        
        $stmt = $this->conn->prepare("SELECT * FROM certificazioni WHERE alunno_id = ? AND id = ?");
        $stmt->bind_param("ii", $idA, $idC);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $response->getBody()->write(json_encode(['error' => 'Certificazione non trovata']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
        
        $certificazione = $result->fetch_assoc();
        $response->getBody()->write(json_encode($certificazione));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function create(Request $request, Response $response, $args)
    {
        $idA = $args['idA'];
        $data = $request->getParsedBody();
        
        if (!$this->alunnoEsiste($idA)) {
            $response->getBody()->write(json_encode(['error' => 'Alunno non trovato']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
        
        // ADATTA I CAMPI ALLA TUA TABELLA certificazioni
        if (empty($data['titolo'])) {
            $response->getBody()->write(json_encode(['error' => 'Il campo titolo è obbligatorio']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
        
        $stmt = $this->conn->prepare("INSERT INTO certificazioni (alunno_id, titolo, votazione, ente) VALUES (?, ?, ?, ?)");
        $ente = $data['ente'] ?? null;
        $stmt->bind_param("isis", $alunno_id, $titolo, $votazione, $ente);
        
        if ($stmt->execute()) {
            $idC = $this->conn->insert_id;
            $result = $this->conn->query("SELECT * FROM certificazioni WHERE id = $idC");
            $nuovaCert = $result->fetch_assoc();
            
            $response->getBody()->write(json_encode($nuovaCert));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        }
        
        $response->getBody()->write(json_encode(['error' => 'Errore durante la creazione']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    public function update(Request $request, Response $response, $args)
    {
        $idA = $args['idA'];
        $idC = $args['idC'];
        $data = $request->getParsedBody();
        
        $updates = [];
        $params = [];
        $types = "";
        
        if (!empty($data['titolo'])) {
            $updates[] = "titolo = ?";
            $params[] = $data['titolo'];
            $types .= "s";
        }
        if (!empty($data['data_ottenimento'])) {
            $updates[] = "data_ottenimento = ?";
            $params[] = $data['data_ottenimento'];
            $types .= "s";
        }
        if (isset($data['ente'])) {
            $updates[] = "ente = ?";
            $params[] = $data['ente'];
            $types .= "s";
        }
        
        if (empty($updates)) {
            $response->getBody()->write(json_encode(['error' => 'Nessun campo da aggiornare']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
        
        $params[] = $idC;
        $params[] = $idA;
        $types .= "ii";
        
        $sql = "UPDATE certificazioni SET " . implode(", ", $updates) . " WHERE id = ? AND alunno_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $result = $this->conn->query("SELECT * FROM certificazioni WHERE id = $idC");
            $certAggiornata = $result->fetch_assoc();
            
            $response->getBody()->write(json_encode($certAggiornata));
            return $response->withHeader('Content-Type', 'application/json');
        }
        
        $response->getBody()->write(json_encode(['error' => 'Certificazione non trovata o nessuna modifica']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }

    public function destroy(Request $request, Response $response, $args)
    {
        $idA = $args['idA'];
        $idC = $args['idC'];
        
        $stmt = $this->conn->prepare("DELETE FROM certificazioni WHERE id = ? AND alunno_id = ?");
        $stmt->bind_param("ii", $idC, $idA);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            return $response->withStatus(204);
        }
        
        $response->getBody()->write(json_encode(['error' => 'Certificazione non trovata']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
}