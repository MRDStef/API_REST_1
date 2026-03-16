<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/vendor/autoload.php';

// INCLUSIONE MANUALE DEI CONTROLLER - QUESTA È LA CHIAVE!
require __DIR__ . '/controllers/AlunniController.php';
require __DIR__ . '/controllers/CertificazioniController.php';

// Configurazione database
$host = 'my_mariadb';
$user = 'root';
$password = 'ciccio';  // Prova vuota
$dbname = 'scuola';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Errore di connessione: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// Creazione app Slim
$app = AppFactory::create();

// Middleware
$app->addBodyParsingMiddleware();
$app->add(function ($request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
});

// Gestione OPTIONS generica
$app->options('/{routes:.+}', function ($request, $response, $args) {
    return $response;
});

// Istanza dei controller - SENZA NAMESPACE!
$alunniController = new AlunniController($conn);
$certificazioniController = new CertificazioniController($conn);

// ========== ROTTE PER ALUNNI ==========
$app->get('/alunni', [$alunniController, 'index']);
$app->get('/alunni/{id}', [$alunniController, 'show']);
$app->post('/alunni', [$alunniController, 'create']);
$app->put('/alunni/{id}', [$alunniController, 'update']);
$app->delete('/alunni/{id}', [$alunniController, 'destroy']);

// ========== ROTTE PER CERTIFICAZIONI ==========
$app->get('/alunni/{idA}/certificazioni', [$certificazioniController, 'index']);
$app->get('/alunni/{idA}/certificazioni/{idC}', [$certificazioniController, 'show']);
$app->post('/alunni/{idA}/certificazioni', [$certificazioniController, 'create']);
$app->put('/alunni/{idA}/certificazioni/{idC}', [$certificazioniController, 'update']);
$app->delete('/alunni/{idA}/certificazioni/{idC}', [$certificazioniController, 'destroy']);

$app->run();
$conn->close();