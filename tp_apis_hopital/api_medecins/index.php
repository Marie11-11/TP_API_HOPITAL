<?php
// api_medecins/index.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$dataFile = __DIR__ . "/medecins.json";
if (!file_exists($dataFile)) {
    $initial = [
        ["id"=>1,"nom"=>"Ahouandjinou","prenom"=>"Dr. Félix","specialite"=>"Cardiologie","disponible"=>true],
        ["id"=>2,"nom"=>"Tossou","prenom"=>"Dr. Rosine","specialite"=>"Pédiatrie","disponible"=>true],
        ["id"=>3,"nom"=>"Gnansounou","prenom"=>"Dr. Martial","specialite"=>"Neurologie","disponible"=>false],
    ];
    file_put_contents($dataFile, json_encode(["medecins"=>$initial,"next_id"=>4]));
}

function loadData($file) { return json_decode(file_get_contents($file), true); }
function saveData($file, $data) { file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT)); }

$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts  = explode('/', trim($uri, '/'));
$mIdx   = array_search('medecins', $parts);
$id     = ($mIdx !== false && isset($parts[$mIdx+1]) && is_numeric($parts[$mIdx+1])) ? (int)$parts[$mIdx+1] : null;

$db       = loadData($dataFile);
$medecins = $db['medecins'];

if ($id === null) {
    if ($method === 'GET') {
        $result = $medecins;
        // Filtrer par disponibilité
        if (isset($_GET['disponible'])) {
            $dispo = filter_var($_GET['disponible'], FILTER_VALIDATE_BOOLEAN);
            $result = array_values(array_filter($result, fn($m) => $m['disponible'] === $dispo));
        }
        // Filtrer par spécialité
        if (isset($_GET['specialite'])) {
            $spec = strtolower($_GET['specialite']);
            $result = array_values(array_filter($result, fn($m) => strtolower($m['specialite']) === $spec));
        }
        echo json_encode(["status"=>"success","data"=>$result,"total"=>count($result)]);
    }
    elseif ($method === 'POST') {
        $body = json_decode(file_get_contents("php://input"), true);
        if (!$body || empty($body['nom']) || empty($body['prenom']) || empty($body['specialite'])) {
            http_response_code(400);
            echo json_encode(["status"=>"error","message"=>"Champs requis : nom, prenom, specialite"]);
            exit;
        }
        $nouveau = [
            "id"        => $db['next_id'],
            "nom"       => $body['nom'],
            "prenom"    => $body['prenom'],
            "specialite"=> $body['specialite'],
            "disponible"=> isset($body['disponible']) ? (bool)$body['disponible'] : true,
        ];
        $db['medecins'][] = $nouveau;
        $db['next_id']++;
        saveData($dataFile, $db);
        http_response_code(201);
        echo json_encode(["status"=>"success","message"=>"Médecin créé","data"=>$nouveau]);
    }
} else {
    $index = null;
    foreach ($medecins as $i => $m) { if ($m['id'] === $id) { $index = $i; break; } }

    if ($index === null) {
        http_response_code(404);
        echo json_encode(["status"=>"error","message"=>"Médecin introuvable"]);
        exit;
    }

    if ($method === 'GET') {
        echo json_encode(["status"=>"success","data"=>$medecins[$index]]);
    }
    elseif ($method === 'PUT') {
        $body = json_decode(file_get_contents("php://input"), true);
        foreach (['nom','prenom','specialite'] as $key) {
            if (isset($body[$key])) $db['medecins'][$index][$key] = $body[$key];
        }
        if (isset($body['disponible'])) $db['medecins'][$index]['disponible'] = (bool)$body['disponible'];
        saveData($dataFile, $db);
        echo json_encode(["status"=>"success","message"=>"Médecin mis à jour","data"=>$db['medecins'][$index]]);
    }
    elseif ($method === 'DELETE') {
        array_splice($db['medecins'], $index, 1);
        saveData($dataFile, $db);
        echo json_encode(["status"=>"success","message"=>"Médecin $id supprimé"]);
    }
}
