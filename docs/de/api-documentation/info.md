# 📄 **DWK API – Printjobs**

Mit dieser REST-API können Druckpartner:
- den **Status von Printjobs aktualisieren**
- **Status-Historien abfragen**
- **Objekt-Referenzdaten abrufen**

---

## 🌐 Base URL

```
https://api.designer-weihnachtskarten.de/v1
```

---

## 🔐 Authentifizierung

Die Authentifizierung erfolgt über ein individuelles Token, das jedem Druckpartner zugewiesen wird.  

**Token-Übermittlung (Header):**
```
Authorization: Bearer <TOKEN>
```

> ⚠ Alle Endpunkte erfordern dieses Header-Format. Übergabe per Query-Parameter ist nicht vorgesehen.

---

## 🧱 Objekt-Referenzdaten abrufen (Objectmap)

Liefert eine Liste der **Referenzdaten**, die innerhalb von Printjobs nur über eine ID referenziert werden.  
Dazu gehören beispielsweise:
- Produkt-Typen
- Formate
- Falz-Modelle
- Substrate

### [GET] `/info/printjobs/objectmap`

Diese Ressource dient zur Auflösung von IDs in beschreibende Werte.  

---

## 🔁 Status aktualisieren

Aktualisiert den Status eines Printjobs. Die Ressource wird über die **ID des Printjobs** identifiziert.

### [PATCH] `/printjobs/{id}/state`

#### Pfadparameter:

| Name | Typ  | Pflicht | Beschreibung       |
|------|------|---------|--------------------|
| id   | int  | ja      | ID des Printjobs   |

#### Request-Body:
```json
{
  "status": <int>,
  "...": "weitere statusabhängige Felder"
}
```

### 📌 Status-Codes & Zusatzfelder

| Status | Beschreibung                     | Zusätzliche Felder                 |
|--------|----------------------------------|------------------------------------|
| 1      | Auftrag bestätigt                | `job_id`, `price`                  |
| 2      | Auftrag ablehnen                 | `msg`                              |
| 10     | Fehler beim Auftrag              | `msg`                              |
| 91     | Stornierung bestätigt            | -                                  |
| 200    | Druck gestartet                  | –                                  |
| 300    | Weiterverarbeitung gestartet     | –                                  |
| 400    | Versandvorbereitung              | –                                  |
| 500    | Versandlabel erstellt            | `tracking_id`                      |
| 600    | Versand erfolgt                  | –                                  |

---

## 📚 Status-Historie

Liefert die vollständige Status-Historie eines Printjobs.

### [GET] `/printjobs/{id}/state/history`

#### Pfadparameter:

| Name | Typ  | Pflicht | Beschreibung       |
|------|------|---------|--------------------|
| id   | int  | ja      | ID des Printjobs   |

---

## 🧾 Status-Update Beispiele

### ✅ Status [1] – Auftrag bestätigt
**Request:**
```json
{
  "status": 100,
  "job_id": "DEINE-JOB-ID",
  "price": 119.00
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": 1,
      "job_id": "DEINE-JOB-ID",
      "price": 119.00
    }
  }
}
```

**Response (400 Bad Request):**
```json
{
  "error": {
    "message": "'job_id' field is required"
  }
}
```

---


### ✅ Status [2] – Auftrag abgelehnt
**Request:**
```json
{
  "status": 2,
  "msg": "Guter Grund"
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": 2,
      "msg": "Guter Grund"
    }
  }
}
```

**Response (400 Bad Request):**
```json
{
  "error": {
    "message": "'msg' field is required"
  }
}
```

---


### ✅ Status [91] – Stornierung bestätigt
**Request:**
```json
{
  "status": 91
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": 91
    }
  }
}
```

---


### ⚠️ Status [10] – Fehler beim Auftrag
**Request:**
```json
{
  "status": 10,
  "msg": "Anschnitt falsch"
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": "10",
      "msg": "Anschnitt falsch"
    }
  }
}
```

**Response (400 Bad Request):**
```json
{
  "error": {
    "message": "'msg' field is required"
  }
}
```

---

### 🖨️ Status [200] – Druck gestartet
**Request:**
```json
{
  "status": 200
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": "200"
    }
  }
}
```

---

### 🧩 Status [300] – Weiterverarbeitung gestartet
**Request:**
```json
{
  "status": 300
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": "300"
    }
  }
}
```

---

### 📦 Status [400] – Versandvorbereitung
**Request:**
```json
{
  "status": 400
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": "400"
    }
  }
}
```

---

### 🏷️ Status [500] – Versandlabel erstellt
**Request:**
```json
{
  "status": 500,
  "tracking_id": "00340434161234567890"
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": "500",
      "tracking_id": "00340434161234567890"
    }
  }
}
```

**Response (400 Bad Request):**
```json
{
  "error": {
    "message": "'tracking_id' field is required"
  }
}
```

---

### 🚚 Status [600] – Versand erfolgt
**Request:**
```json
{
  "status": 600
}
```

**Response (200 OK):**
```json
{
  "success": {
    "message": "Status updated successfully",
    "data": {
      "status": "600"
    }
  }
}
```
