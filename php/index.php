<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/vendor/autoload.php';

// --- Configurazione del Database con MySQLi ---
$host = 'lamp-slim-react-master-my_mariadb-1';      // Nome del servizio MySQL in docker-compose
$user = 'root';
$password = 'ciccio';   // Prova anche password vuota '' se non funziona
$dbname = 'scuola';

// Creo la connessione MySQLi
$conn = new mysqli($host, $user, $password, $dbname);

// Controllo se la connessione è andata a buon fine
if ($conn->connect_error) {
    die("Errore di connessione al database: " . $conn->connect_error);
}

// Imposta il charset a UTF-8
$conn->set_charset("utf8");

// --- Creazione dell'App Slim ---
$app = AppFactory::create();

// Middleware per gestire input JSON
$app->addBodyParsingMiddleware();

// Middleware per CORS
$app->add(function ($request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
});

// Gestione richieste OPTIONS
$app->options('/{routes:.+}', function ($request, $response, $args) {
    return $response;
});

// --- ROTTE API con MySQLi ---

// GET /alunni - Elenca tutti gli alunni
$app->get('/alunni', function (Request $request, Response $response, $args) use ($conn) {
    $result = $conn->query("SELECT * FROM alunni ORDER BY cognome, nome");
    
    $alunni = [];
    while ($row = $result->fetch_assoc()) {
        $alunni[] = $row;
    }
    
    $response->getBody()->write(json_encode($alunni));
    return $response->withHeader('Content-Type', 'application/json');
});

// GET /alunni/{id} - Mostra un singolo alunno
$app->get('/alunni/{id}', function (Request $request, Response $response, $args) use ($conn) {
    $id = $args['id'];
    
    // Usando prepared statement per sicurezza (SQL injection)
    $stmt = $conn->prepare("SELECT * FROM alunni WHERE id = ?");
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
});

// POST /alunni - Crea un nuovo alunno
$app->post('/alunni', function (Request $request, Response $response, $args) use ($conn) {
    $data = $request->getParsedBody();
    
    // Validazione
    if (empty($data['nome']) || empty($data['cognome'])) {
        $response->getBody()->write(json_encode(['error' => 'I campi nome e cognome sono obbligatori']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    
    // Prepared statement per inserimento
    $stmt = $conn->prepare("INSERT INTO alunni (nome, cognome) VALUES (?, ?)");
    $stmt->bind_param("ss", $data['nome'], $data['cognome']);
    
    if ($stmt->execute()) {
        $id = $conn->insert_id;
        
        // Recupera il record appena inserito
        $result = $conn->query("SELECT * FROM alunni WHERE id = $id");
        $newAlunno = $result->fetch_assoc();
        
        $response->getBody()->write(json_encode($newAlunno));
        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    } else {
        $response->getBody()->write(json_encode(['error' => 'Errore durante la creazione']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
});

// PUT /alunni/{id} - Aggiorna un alunno
$app->put('/alunni/{id}', function (Request $request, Response $response, $args) use ($conn) {
    $id = $args['id'];
    $data = $request->getParsedBody();
    
    // Verifica se l'alunno esiste
    $check = $conn->query("SELECT id FROM alunni WHERE id = $id");
    if ($check->num_rows === 0) {
        $response->getBody()->write(json_encode(['error' => 'Alunno non trovato']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    
    // Costruisci la query dinamicamente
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
    
    // Aggiungi l'ID alla fine dei parametri
    $params[] = $id;
    $types .= "i";
    
    // Prepara ed esegui
    $sql = "UPDATE alunni SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        // Recupera il record aggiornato
        $result = $conn->query("SELECT * FROM alunni WHERE id = $id");
        $updatedAlunno = $result->fetch_assoc();
        
        $response->getBody()->write(json_encode($updatedAlunno));
        return $response->withHeader('Content-Type', 'application/json');
    } else {
        $response->getBody()->write(json_encode(['error' => 'Errore durante l\'aggiornamento']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
});

// DELETE /alunni/{id} - Elimina un alunno
$app->delete('/alunni/{id}', function (Request $request, Response $response, $args) use ($conn) {
    $id = $args['id'];
    
    // Verifica esistenza
    $check = $conn->query("SELECT id FROM alunni WHERE id = $id");
    if ($check->num_rows === 0) {
        $response->getBody()->write(json_encode(['error' => 'Alunno non trovato']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    
    // Elimina
    $stmt = $conn->prepare("DELETE FROM alunni WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        return $response->withStatus(204);
    } else {
        $response->getBody()->write(json_encode(['error' => 'Errore durante l\'eliminazione']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
});

$app->run();

// Alla fine, chiudi la connessione (opzionale, PHP lo fa automaticamente)
$conn->close();
?>