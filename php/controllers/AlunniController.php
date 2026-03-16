<?php
// File: /php/src/Controllers/AlunniController.php
// SENZA NAMESPACE!

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AlunniController
{
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function index(Request $request, Response $response, $args)
    {
        $result = $this->conn->query("SELECT * FROM alunni ORDER BY cognome, nome");
        
        $alunni = [];
        while ($row = $result->fetch_assoc()) {
            $alunni[] = $row;
        }
        
        $response->getBody()->write(json_encode($alunni));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function show(Request $request, Response $response, $args)
    {
        $id = $args['id'];
        
        $stmt = $this->conn->prepare("SELECT * FROM alunni WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $response->getBody()->write(json_encode(['error' => 'Alunno non trovato']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
        
        $alunno = $result->fetch_assoc();
        $response->getBody()->write(json_encode($alunno));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function create(Request $request, Response $response, $args)
    {
        $data = $request->getParsedBody();
        
        if (empty($data['nome']) || empty($data['cognome'])) {
            $response->getBody()->write(json_encode(['error' => 'I campi nome e cognome sono obbligatori']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
        
        $stmt = $this->conn->prepare("INSERT INTO alunni (nome, cognome) VALUES (?, ?)");
        $stmt->bind_param("ss", $data['nome'], $data['cognome']);
        
        if ($stmt->execute()) {
            $id = $this->conn->insert_id;
            $result = $this->conn->query("SELECT * FROM alunni WHERE id = $id");
            $newAlunno = $result->fetch_assoc();
            
            $response->getBody()->write(json_encode($newAlunno));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        }
        
        $response->getBody()->write(json_encode(['error' => 'Errore durante la creazione']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    public function update(Request $request, Response $response, $args)
    {
        $id = $args['id'];
        $data = $request->getParsedBody();
        
        $check = $this->conn->query("SELECT id FROM alunni WHERE id = $id");
        if ($check->num_rows === 0) {
            $response->getBody()->write(json_encode(['error' => 'Alunno non trovato']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
        
        $updates = [];
        $params = [];
        $types = "";
        
        if (!empty($data['nome'])) {
            $updates[] = "nome = ?";
            $params[] = $data['nome'];
            $types .= "s";
        }
        if (!empty($data['cognome'])) {
            $updates[] = "cognome = ?";
            $params[] = $data['cognome'];
            $types .= "s";
        }
        
        if (empty($updates)) {
            $response->getBody()->write(json_encode(['error' => 'Nessun campo da aggiornare']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
        
        $params[] = $id;
        $types .= "i";
        
        $sql = "UPDATE alunni SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            $result = $this->conn->query("SELECT * FROM alunni WHERE id = $id");
            $updatedAlunno = $result->fetch_assoc();
            
            $response->getBody()->write(json_encode($updatedAlunno));
            return $response->withHeader('Content-Type', 'application/json');
        }
        
        $response->getBody()->write(json_encode(['error' => 'Errore durante l\'aggiornamento']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    public function destroy(Request $request, Response $response, $args)
    {
        $id = $args['id'];
        
        $check = $this->conn->query("SELECT id FROM alunni WHERE id = $id");
        if ($check->num_rows === 0) {
            $response->getBody()->write(json_encode(['error' => 'Alunno non trovato']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
        
        $stmt = $this->conn->prepare("DELETE FROM alunni WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            return $response->withStatus(204);
        }
        
        $response->getBody()->write(json_encode(['error' => 'Errore durante l\'eliminazione']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
}