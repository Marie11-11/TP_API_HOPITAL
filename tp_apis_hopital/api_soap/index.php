<?php
// api_soap/index.php
ini_set('soap.wsdl_cache_enabled', 0);
ini_set('soap.wsdl_cache_ttl', 0); // Désactive le cache WSDL pour appliquer les changements immédiatement

$dataFile = __DIR__ . "/consultations.json";
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode(["consultations" => [], "next_id" => 1]));
}

// URLs des APIs REST
define('API_PATIENTS', 'http://localhost/tp_apis_hopital/api_patients');
define('API_MEDECINS', 'http://localhost/tp_apis_hopital/api_medecins');

// ─── Fonctions Utilitaires ───────────────────────────
function loadData($file) { 
    if (!file_exists($file)) return ["consultations" => [], "next_id" => 1];
    return json_decode(file_get_contents($file), true) ?? ["consultations" => [], "next_id" => 1]; 
}

function saveData($file, $data) { 
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); 
}

function httpGet($url) {
    $ctx = stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true]]);
    $response = @file_get_contents($url, false, $ctx);
    if ($response === false) return null;
    return json_decode($response, true);
}

// ─── Fonctions SOAP (Enveloppées dans un tableau "return" pour le WSDL) ───

function creer_consultation($params) {
    global $dataFile;
    $p = (array)$params;

    $patient_id = isset($p['patient_id']) ? (int)$p['patient_id'] : 0;
    $medecin_id = isset($p['medecin_id']) ? (int)$p['medecin_id'] : 0;
    $motif      = isset($p['motif']) ? trim($p['motif']) : '';
    $date       = isset($p['date']) ? trim($p['date']) : '';

    if ($patient_id <= 0 || $medecin_id <= 0 || empty($motif) || empty($date)) {
        return ["return" => json_encode(["status" => "error", "message" => "Tous les champs sont requis."])];
    }

    // 1. Vérifier le patient via l'API REST
    $rp = httpGet(API_PATIENTS . "/patients/" . $patient_id);
    if (!$rp || !isset($rp['status']) || $rp['status'] !== 'success' || empty($rp['data'])) {
        return ["return" => json_encode(["status" => "error", "message" => "Patient ID $patient_id introuvable dans l'API Patients"])];
    }
    $patient = $rp['data'];

    // 2. Vérifier le médecin via l'API REST
    $rm = httpGet(API_MEDECINS . "/medecins/" . $medecin_id);
    if (!$rm || !isset($rm['status']) || $rm['status'] !== 'success' || empty($rm['data'])) {
        return ["return" => json_encode(["status" => "error", "message" => "Médecin ID $medecin_id introuvable dans l'API Médecins"])];
    }
    $medecin = $rm['data'];

    if (!isset($medecin['disponible']) || !$medecin['disponible']) {
        return ["return" => json_encode(["status" => "error", "message" => "Le médecin sélectionné n'est pas disponible."])];
    }

    // 3. Créer la consultation
    $db = loadData($dataFile);
    $consult = [
        "id"          => $db['next_id'],
        "patient_id"  => $patient_id,
        "medecin_id"  => $medecin_id,
        "patient_nom" => ($patient['prenom'] ?? '') . " " . ($patient['nom'] ?? ''),
        "medecin_nom" => ($medecin['prenom'] ?? '') . " " . ($medecin['nom'] ?? ''),
        "motif"       => $motif,
        "date"        => $date,
        "statut"      => "planifiée",
    ];
    
    $db['consultations'][] = $consult;
    $db['next_id']++;
    saveData($dataFile, $db);

    return ["return" => json_encode(["status" => "success", "consultation" => $consult], JSON_UNESCAPED_UNICODE)];
}

function lister_consultations() {
    global $dataFile;
    $db = loadData($dataFile);
    return ["return" => json_encode(["status" => "success", "data" => $db['consultations'], "total" => count($db['consultations'])], JSON_UNESCAPED_UNICODE)];
}

function get_consultation($params) {
    global $dataFile;
    $p = (array)$params;
    $consultation_id = isset($p['consultation_id']) ? (int)$p['consultation_id'] : 0;

    $db = loadData($dataFile);
    foreach ($db['consultations'] as $c) {
        if ($c['id'] === $consultation_id) {
            return ["return" => json_encode(["status" => "success", "data" => $c], JSON_UNESCAPED_UNICODE)];
        }
    }
    return ["return" => json_encode(["status" => "error", "message" => "Consultation introuvable"])];
}

function changer_statut($params) {
    global $dataFile;
    $p = (array)$params;
    $consultation_id = isset($p['consultation_id']) ? (int)$p['consultation_id'] : 0;
    $nouveau_statut  = isset($p['nouveau_statut']) ? trim($p['nouveau_statut']) : '';

    $valides = ["planifiée", "terminée", "annulée"];
    if (!in_array($nouveau_statut, $valides)) {
        return ["return" => json_encode(["status" => "error", "message" => "Statut invalide. Valeurs autorisées : " . implode(', ', $valides)])];
    }

    $db = loadData($dataFile);
    foreach ($db['consultations'] as &$c) {
        if ($c['id'] === $consultation_id) {
            $c['statut'] = $nouveau_statut;
            saveData($dataFile, $db);
            return ["return" => json_encode(["status" => "success", "message" => "Statut mis à jour", "data" => $c], JSON_UNESCAPED_UNICODE)];
        }
    }
    return ["return" => json_encode(["status" => "error", "message" => "Consultation introuvable"])];
}

function consultations_par_patient($params) {
    global $dataFile;
    $p = (array)$params;
    $patient_id = isset($p['patient_id']) ? (int)$p['patient_id'] : 0;

    $db = loadData($dataFile);
    $result = array_values(array_filter($db['consultations'], fn($c) => $c['patient_id'] === $patient_id));
    return ["return" => json_encode(["status" => "success", "data" => $result, "total" => count($result)], JSON_UNESCAPED_UNICODE)];
}

// ─── Serveur SOAP ─────────────────────────────────────
$wsdl = __DIR__ . "/consultations.wsdl";
$server = new SoapServer($wsdl);
$server->addFunction('creer_consultation');
$server->addFunction('lister_consultations');
$server->addFunction('get_consultation');
$server->addFunction('changer_statut');
$server->addFunction('consultations_par_patient'); // Désormais présente et bien détectée !
$server->handle();