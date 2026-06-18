# TP APIs Hôpital — SoinConnect (PHP)
### Système de gestion hospitalière : API REST PHP + API SOAP PHP

---

## 🏗️ Structure du projet

```
tp_apis_hopital/
│
├── api_patients/
│   ├── index.php          ← API REST Patients (CRUD)
│   ├── .htaccess          ← Réécriture d'URL
│   └── patients.json      ← Créé automatiquement au 1er appel
│
├── api_medecins/
│   ├── index.php          ← API REST Médecins (CRUD)
│   ├── .htaccess
│   └── medecins.json      ← Créé automatiquement au 1er appel
│
├── api_soap/
│   ├── index.php          ← API SOAP (SoapServer PHP)
│   ├── consultations.wsdl ← Description du service SOAP
│   └── consultations.json ← Créé automatiquement au 1er appel
│
├── frontend/
│   └── index.html         ← Interface web
│
└── README.md
```

---

## 🚀 Installation et lancement

### Prérequis
- **XAMPP** (Windows/Linux) ou **WAMP** ou tout serveur Apache + PHP 8+
- Extensions PHP requises : `php_soap`, `php_json` (activées par défaut)

### Étapes

1. Copier le dossier `tp_apis_hopital/` dans le répertoire web :
   - XAMPP : `C:/xampp/htdocs/` ou `/opt/lampp/htdocs/`
   - WAMP  : `C:/wamp64/www/`

2. Activer `mod_rewrite` dans Apache (XAMPP : httpd.conf → décommenter `LoadModule rewrite_module`)

3. Démarrer Apache via XAMPP/WAMP

4. Ouvrir dans le navigateur :
   ```
   http://localhost/tp_apis_hopital/frontend/index.html
   ```

---

## ⚙️ Configuration des URLs

Si votre serveur est sur un chemin différent, modifier ces constantes dans `frontend/index.html` :

```javascript
const API_PAT  = "http://localhost/tp_apis_hopital/api_patients";
const API_MED  = "http://localhost/tp_apis_hopital/api_medecins";
const API_SOAP = "http://localhost/tp_apis_hopital/api_soap";
```

Et dans `api_soap/index.php` :
```php
define('API_PATIENTS', 'http://localhost/tp_apis_hopital/api_patients');
define('API_MEDECINS', 'http://localhost/tp_apis_hopital/api_medecins');
```

---

## 📡 Endpoints des APIs

### API REST Patients — `api_patients/index.php`

| Méthode | URL                        | Description              |
|---------|----------------------------|--------------------------|
| GET     | /api_patients/patients     | Lister tous les patients |
| GET     | /api_patients/patients/:id | Obtenir un patient       |
| POST    | /api_patients/patients     | Créer un patient         |
| PUT     | /api_patients/patients/:id | Modifier un patient      |
| DELETE  | /api_patients/patients/:id | Supprimer un patient     |

### API REST Médecins — `api_medecins/index.php`

| Méthode | URL                              | Description               |
|---------|----------------------------------|---------------------------|
| GET     | /api_medecins/medecins           | Lister tous les médecins  |
| GET     | /api_medecins/medecins?disponible=true | Filtrer               |
| GET     | /api_medecins/medecins/:id       | Obtenir un médecin        |
| POST    | /api_medecins/medecins           | Créer un médecin          |
| PUT     | /api_medecins/medecins/:id       | Modifier un médecin       |
| DELETE  | /api_medecins/medecins/:id       | Supprimer un médecin      |

### API SOAP Consultations — `api_soap/index.php`

WSDL : `http://localhost/tp_apis_hopital/api_soap/?wsdl`

| Opération SOAP              | Paramètres                             |
|-----------------------------|----------------------------------------|
| creer_consultation          | patient_id, medecin_id, motif, date    |
| lister_consultations        | —                                      |
| get_consultation            | consultation_id                        |
| changer_statut              | consultation_id, nouveau_statut        |
| consultations_par_patient   | patient_id                             |

---

## 🔄 Communication entre les 3 APIs

```
Frontend → POST SOAP → api_soap/index.php
                            ├── GET http://…/api_patients/patients/:id  (vérifie patient)
                            └── GET http://…/api_medecins/medecins/:id  (vérifie médecin + dispo)
                                    └── Consultation créée si tout est valide
```

---

## 👩‍💻 Auteure
GANDJI Merveille — GEI2 / IT & Télécommunications — INSTI Lokossa, UNSTIM
