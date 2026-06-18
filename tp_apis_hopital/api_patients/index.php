<?php
// api_patients/index.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// ── Base de données fichier JSON ──────────────────────
$dataFile = __DIR__ . "/patients.json";
if (!file_exists($dataFile)) {
    $initial = [
        ["id"=>1,"nom"=>"Kolade","prenom"=>"Afi","age"=>34,"groupe_sanguin"=>"A+","telephone"=>"0197654321"],
        ["id"=>2,"nom"=>"Dossou","prenom"=>"Barnabé","age"=>52,"groupe_sanguin"=>"O-","telephone"=>"0162345678"],
        ["id"=>3,"nom"=>"Agossou","prenom"=>"Clarisse","age"=>27,"groupe_sanguin"=>"B+","telephone"=>"0178901234"],
    ];
    file_put_contents($dataFile, json_encode(["patients"=>$initial,"next_id"=>4]));
}

function loadData($file) { return json_decode(file_get_contents($file), true); }
function saveData($file, $data) { file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT)); }

$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts  = explode('/', trim($uri, '/'));
// Chercher l'index de "patients" dans l'URL
$pIdx   = array_search('patients', $parts);
$id     = ($pIdx !== false && isset($parts[$pIdx+1]) && is_numeric($parts[$pIdx+1])) ? (int)$parts[$pIdx+1] : null;

$db = loadData($dataFile);
$patients = $db['patients'];

// ── Routage ───────────────────────────────────────────
if ($id === null) {
    // GET /patients
    if ($method === 'GET') {
        echo json_encode(["status"=>"success","data"=>$patients,"total"=>count($patients)]);
    }
    // POST /patients
    elseif ($method === 'POST') {
        $body = json_decode(file_get_contents("php://input"), true);
        if (!$body || empty($body['nom']) || empty($body['prenom']) || empty($body['age'])) {
            http_response_code(400);
            echo json_encode(["status"=>"error","message"=>"Champs requis : nom, prenom, age"]);
            exit;
        }
        $nouveau = [
            "id"            => $db['next_id'],
            "nom"           => $body['nom'],
            "prenom"        => $body['prenom'],
            "age"           => (int)$body['age'],
            "groupe_sanguin"=> $body['groupe_sanguin'] ?? "Inconnu",
            "telephone"     => $body['telephone'] ?? "",
        ];
        $db['patients'][] = $nouveau;
        $db['next_id']++;
        saveData($dataFile, $db);
        http_response_code(201);
        echo json_encode(["status"=>"success","message"=>"Patient créé","data"=>$nouveau]);
    }

} else {
    // Trouver le patient
    $index = null;
    foreach ($patients as $i => $p) { if ($p['id'] === $id) { $index = $i; break; } }

    if ($index === null) {
        http_response_code(404);
        echo json_encode(["status"=>"error","message"=>"Patient introuvable"]);
        exit;
    }

    // GET /patients/:id
    if ($method === 'GET') {
        echo json_encode(["status"=>"success","data"=>$patients[$index]]);
    }
    // PUT /patients/:id
    elseif ($method === 'PUT') {
        $body = json_decode(file_get_contents("php://input"), true);
        foreach (['nom','prenom','age','groupe_sanguin','telephone'] as $key) {
            if (isset($body[$key])) $db['patients'][$index][$key] = $body[$key];
        }
        saveData($dataFile, $db);
        echo json_encode(["status"=>"success","message"=>"Patient mis à jour","data"=>$db['patients'][$index]]);
    }
    // DELETE /patients/:id
    elseif ($method === 'DELETE') {
        array_splice($db['patients'], $index, 1);
        saveData($dataFile, $db);
        echo json_encode(["status"=>"success","message"=>"Patient $id supprimé"]);
    }
}
