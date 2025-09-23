# DWK Api Printjobs Client PHP

Dieser PHP-Client macht es Dir als Druckpartner einfach, auf unsere API zuzugreifen. Er ermöglicht Dir a) das Übermitteln von Status-Updates, b) die Einsicht in die Status-Historie eines Jobs, der bei Euch produziert wird, sowie c) das Auslesen aller Objektdaten, die für das Handling unserer Printjobs relevant sind – und schafft damit eine klare, effiziente Schnittstelle für die Zusammenarbeit.

So einfach bestätigst Du z. B. die Annahme eines Druckauftrages:
```
$response = $client->confirm(
    8932,           // Unsere Job-Id
    348763328,      // Eure Job-Id
    119.00          // Euer Preis
);
```

---
## Inhalt
- [Voraussetzungen](#voraussetzungen)
- [Installation](#installation)
- [Setup (.env)](#setup-env)
- [Schnellstart](#schnellstart)
- [Client-Methoden](#client-methoden)
- [Beispiele](#beispiele)
- [Response-Envelope](#response-envelope)
- [Fehlerbehandlung](#fehlerbehandlung)
- [Sicherheitshinweise](#sicherheitshinweise)
- [Lizenz](#lizenz)

---

## Voraussetzungen
- **PHP >= 8.1**
- **Composer**
- **Guzzle** (wird als Abhängigkeit installiert)
- Zugang zur **DWK API** (Base-URL & Bearer-Token)

---

## Installation

Als Library:
```bash
composer require designerkarten/dwk-api-v1-printjobs-client-php
```


Autoloading via **PSR-4**:
- Namespace-Root: `Designerkarten\DWK\Api\PrintjobsClient`
- Hauptklasse: `Designerkarten\DWK\Api\PrintjobsClient\PrintjobsClient`

---

## Setup .env

Wenn Du Umgebungsvariablen verwenden möchtest, lege eine `.env` an (basierend auf `.env.example`):

```dotenv
API_URI=
API_TOKEN=

# Just for testing
PRINTJOB_TEST_ID=
PRINTJOB_TEST_YOUR_JOB_ID=
```

**Bedeutung:**
- `API_URI` – Basis-URL der API
- `API_TOKEN` – Bearer-Token für Auth
- `PRINTJOB_TEST_ID` – Beispiel-Printjob-ID für Tests/Examples
- `PRINTJOB_TEST_YOUR_JOB_ID` – Beispiel `job_id` für Status 100



---

## Schnellstart

```php
<?php
require __DIR__ . '/vendor/autoload.php';

use Designerkarten\DWK\Api\PrintjobsClient\PrintjobsClient;
use Designerkarten\DWK\Api\PrintjobsClient\Exception\ApiException;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

// Client erstellen (SSL-Validierung per Env steuerbar)
$client = new PrintjobsClient(
    env('API_URI'), 
    env('API_TOKEN')
);

// Getting object map as array
$map = $client->getObjectMap()->toArray();

```

---

## Client-Methoden

```php
getObjectMap(): PrintjobsResponse                                           // GET /info/printjobs/objectmap
getHistory(int $id): PrintjobsResponse                                      // GET /printjobs/{id}/state/history
updateStatus(int $id, int $status, array $extra = []): PrintjobsResponse    // PATCH /printjobs/{id}/state

// Status setzen einfach gemacht:
confirm(int $id, string $jobId, float $price): PrintjobsResponse      // status 1
reject(int $id, string $message, float $price): PrintjobsResponse     // status 2
reportException(int $id, string $message): PrintjobsResponse          // status 10
cancellationConfirm(int $id): PrintjobsResponse                       // status 91
productionStarted(int $id): PrintjobsResponse                         // status 200
furtherProcessingStarted(int $id): PrintjobsResponse                  // status 300
shippingPreparationStarted(int $id): PrintjobsResponse                // status 400
shippingLabelCreated(int $id, string $trackingId): PrintjobsResponse  // status 500
shipped(int $id): PrintjobsResponse                                   // status 600
```


## Beispiele

### Auftrag bestätigen
```php
$resp = $client->confirm(
    id: env('PRINTJOB_TEST_ID'),
    jobId: env('PRINTJOB_TEST_YOUR_JOB_ID'),
    price: 12.50
);
```

### Auftrag ablehnen
```php
$resp = $client->reject(
    id: env('PRINTJOB_TEST_ID'),
    message: 'Ein guter Grund'
);
```

### Fehler melden
```php
$resp = $client->reportException(
    id: env('PRINTJOB_TEST_ID'),
    message: 'Anschnitt falsch'
);
```

### Stornierung bestätigen
```php
$resp = $client->cancellationConfirm(
    id: env('PRINTJOB_TEST_ID')
);
```

### Versandlabel erstellt
```php
$resp = $client->shippingLabelCreated(
    id: env('PRINTJOB_TEST_ID'),
    trackingId: '00340434161234567890'
);
```

### Historie abrufen
```php
$history = $client->getHistory(env('PRINTJOB_TEST_ID'));
```

---

## Response-Envelope

**Erfolg**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": { "status": "600" }
  }
}
```

**Fehler**
```json
{
  "error": {
    "message": "'tracking_id' field is required"
  }
}
```


---
## Fehlerbehandlung

```php
$response = $client->shipped(30920942);
$response->toJson(); // {"error":{"message":"Printjob 30920942 does not exist","data":[]}}
```
---

## Sicherheitshinweise
- Token **nur** via `Authorization: Bearer <TOKEN>`.
- `.env` **nie committen**; nur `.env.example` versionieren.
---

## Lizenz
No license