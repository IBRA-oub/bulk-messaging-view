# 📱 Guide d'Intégration - POC WhatsApp avec Laravel

## Table des Matières

1. [Vue d'ensemble](#vue-densemble)
2. [Architecture](#architecture)
3. [Installation](#installation)
4. [Configuration](#configuration)
5. [Utilisation](#utilisation)
6. [API Complète](#api-complète)
7. [Exemples Pratiques](#exemples-pratiques)
8. [Best Practices](#best-practices)
9. [Troubleshooting](#troubleshooting)
10. [Tests](#tests)

---

## Vue d'ensemble

Ce POC fournit une solution complète pour envoyer des messages WhatsApp (texte, image, audio) à une liste de numéros marocains via un fichier CSV, avec gestion des délais aléatoires pour éviter le rate-limiting.

### Composants Principaux

- **Package Laravel** : `cloudfret/ultra-msg` (réutilisable)
- **Contrôleur** : `WhatsAppController` (métier)
- **Job** : `SendWhatsAppMessage` (asynchrone)
- **Queue** : Database (configurable)
- **Validation** : Images et audio avec support base64

### Fonctionnalités

✅ Upload CSV de numéros téléphoniques marocains  
✅ Envoi de messages texte, images et audio  
✅ Gestion des délais aléatoires (min/max secondes)  
✅ Traitement asynchrone avec Laravel Queue  
✅ Validation robuste (base64 et URLs)  
✅ Support des formats: mp3, aac, ogg (audio) et jpg, png, gif, etc. (images)  
✅ Taille max 16MB pour les fichiers  
✅ Formatage automatique des numéros marocains (+212)  

---

## Architecture

```
┌─────────────────────────────────────────────────────┐
│                   Web Application                    │
│  GET /whatsapp        → Page Upload CSV              │
│  POST /whatsapp/upload → Traite CSV et dispatch jobs │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│            WhatsAppController                        │
│  • Validation du CSV                                │
│  • Validation des images/audio                      │
│  • Formatage des numéros                            │
│  • Dispatch des jobs avec délais cumulatifs         │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│          SendWhatsAppMessage Job                    │
│  • Génère délai aléatoire                           │
│  • Envoie via UltraMsg Facade                       │
│  • Log les résultats                                │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│          cloudfret/ultra-msg Package                │
│  • WhatsAppHelper (validation, formatage, délai)    │
│  • UltraMsgManager (manager de l'API)               │
│  • Configuration centralisée                        │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│          UltraMsg WhatsApp API                      │
│  • sendMessage(), sendImage(), sendDocument()       │
└─────────────────────────────────────────────────────┘
```

---

## Installation

### 1. Prérequis

- PHP >= 7.4
- Laravel >= 8.0
- Composer
- Base de données SQLite ou MySQL
- Queue worker configurée

### 2. Installer Le Package

Le package est déjà installé localement. Pour une nouvelle installation:

```bash
composer require cloudfret/ultra-msg
```

### 3. Configurer l'Application

#### Publier la Configuration

```bash
php artisan vendor:publish --provider="Cloudfret\UltraMsg\UltraMsgServiceProvider"
```

Cette commande crée `config/ultramsg.php`.

#### Configurer `.env`

Ajouter les variables d'environnement:

```env
# UltraMsg Configuration
ULTRAMSG_TOKEN=votre_token_ultramsg
ULTRAMSG_INSTANCE_ID=votre_instance_id

# Message Delay Configuration (en secondes)
ULTRAMSG_DELAY_ENABLED=true
ULTRAMSG_DELAY_MIN=1
ULTRAMSG_DELAY_MAX=5

# Queue Configuration
QUEUE_CONNECTION=database
```

#### Créer les Tables de Queue

```bash
php artisan migrate
```

Cela crée la table `jobs` nécessaire pour la queue.

### 4. Démarrer le Queue Worker

```bash
php artisan queue:work
```

Ou avec le mode development:

```bash
php artisan queue:work --tries=1 --timeout=0
```

---

## Configuration

### Configuration Principale

**File**: `config/ultramsg.php`

```php
return [
    'token' => env('ULTRAMSG_TOKEN'),
    'instance_id' => env('ULTRAMSG_INSTANCE_ID'),
    
    'delay' => [
        'min' => (int) env('ULTRAMSG_DELAY_MIN', 0),
        'max' => (int) env('ULTRAMSG_DELAY_MAX', 2),
        'enabled' => (bool) env('ULTRAMSG_DELAY_ENABLED', true),
    ],
];
```

### Paramètres de Délai

| Paramètre | Type | Défaut | Description |
|-----------|------|--------|-------------|
| `ULTRAMSG_DELAY_MIN` | int | 0 | Délai minimum en secondes |
| `ULTRAMSG_DELAY_MAX` | int | 2 | Délai maximum en secondes |
| `ULTRAMSG_DELAY_ENABLED` | bool | true | Activer/désactiver les délais |

### Exemples de Configuration

**Configuration pour rate-limiting modéré:**
```env
ULTRAMSG_DELAY_MIN=2
ULTRAMSG_DELAY_MAX=7
```

**Configuration sans délai (test):**
```env
ULTRAMSG_DELAY_ENABLED=false
```

**Configuration pour bulk sending:**
```env
ULTRAMSG_DELAY_MIN=0
ULTRAMSG_DELAY_MAX=3
```

---

## Utilisation

### Workflow Complet

#### 1. Accéder à la Page d'Upload

```
GET /whatsapp (après login)
```

#### 2. Préparer le Fichier CSV

Format : une colonne `phone` avec les numéros

```csv
phone
0612345678
0712345679
+212612345680
212612345681
```

Numéros acceptés:
- `0612345678` (format marocain)
- `+212612345678` (format international)
- `212612345678` (sans +)

#### 3. Sélectionner le Type de Message

- **Texte** : Message simple
- **Image** : Image (URL ou base64) + texte
- **Audio** : Audio (URL ou base64) + texte

#### 4. Remplir les Détails

- **Message Content** : Texte du message (max 4096 caractères)
- **Image/Audio URL** : Lien HTTPS vers le fichier

#### 5. Soumettre

Le système va:
1. Valider le CSV
2. Valider les fichiers (images/audio)
3. Parser les numéros
4. Créer des jobs avec délais cumulatifs
5. Envoyer progressivement

### Accès Direct via Code Laravel

```php
use App\Jobs\SendWhatsAppMessage;

// Envoyer un message texte
SendWhatsAppMessage::dispatch(
    '+212612345678',
    'text',
    'Bonjour!'
)->delay(0); // 0 secondes

// Envoyer une image
SendWhatsAppMessage::dispatch(
    '+212612345678',
    'image',
    'Voici mon image',
    'https://example.com/image.jpg'
)->delay(5); // après 5 secondes

// Envoyer un audio
SendWhatsAppMessage::dispatch(
    '+212612345678',
    'audio',
    'Voici mon audio',
    null,
    'https://example.com/audio.mp3'
)->delay(10); // après 10 secondes
```

---

## API Complète

### WhatsAppHelper - Méthodes Utiles

#### `validatePhoneNumber($phone)`

Valide un numéro téléphonique.

```php
use Cloudfret\UltraMsg\Helpers\WhatsAppHelper;

if (WhatsAppHelper::isValidPhone('0612345678')) {
    // Numéro valide
}
```

#### `formatPhoneNumber($phone, $countryCode = '212')`

Convertit un numéro au format international (+212...).

```php
$formatted = WhatsAppHelper::formatPhoneNumber('0612345678');
// Retourne: '+212612345678'

$formatted = WhatsAppHelper::formatPhoneNumber('612345678', '212');
// Retourne: '+212612345678'
```

#### `getRandomDelay($min = null, $max = null)`

Génère un délai aléatoire en secondes.

```php
// Utilise la configuration
$delay = WhatsAppHelper::getRandomDelay();
// Retourne: int entre min et max configurés

// Avec valeurs custom
$delay = WhatsAppHelper::getRandomDelay(1, 5);
// Retourne: int entre 1 et 5
```

#### `validateMessage($message)`

Valide un message (pas vide, max 4096 caractères).

```php
if (WhatsAppHelper::validateMessage('Hello')) {
    // Message valide
}
```

#### `isValidUrl($url)`

Valide une URL.

```php
if (WhatsAppHelper::isValidUrl('https://example.com/image.jpg')) {
    // URL valide
}
```

#### `isValidFileSize($fileSize, $maxSize = 16777216)`

Valide la taille d'un fichier (max 16MB).

```php
if (WhatsAppHelper::isValidFileSize(1000000)) {
    // Taille OK (1MB)
}
```

#### `generateReferenceId($prefix = 'MSG')`

Génère un ID de référence unique.

```php
$id = WhatsAppHelper::generateReferenceId('MSG');
// Retourne: 'MSG_1712691234_507f1f77bcf86cd799439011'
```

### WhatsAppController - Méthodes

#### `upload(Request $request)`

Traite l'upload du CSV.

**Validation attendue:**
```php
[
    'csv_file' => 'required|file|mimes:csv,txt|max:2048',
    'message_type' => 'required|in:text,image,audio',
    'message_content' => 'required|string',
    'image_url' => 'nullable|string|required_if:message_type,image',
    'audio_url' => 'nullable|string|required_if:message_type,audio',
]
```

**Retours:**
- Succès : Redirect avec message "Messages en cours d'envoi à X numéros"
- Erreur : Back avec erreurs de validation

### SendWhatsAppMessage - Job

**Propriétés publiques:**

```php
public $phone;           // Numéro formaté
public $type;            // 'text', 'image', ou 'audio'
public $content;         // Texte du message
public $imageUrl;        // URL ou base64 image
public $audioUrl;        // URL ou base64 audio
public $delayInSeconds;  // Délai calculé
```

**Comportement:**
- Délai calculé au construction
- Log les succès et erreurs
- Retry automatique par Laravel Queue

---

## Exemples Pratiques

### Exemple 1: Envoyer un Message Simple

```php
// Route
GET /whatsapp
POST /whatsapp/upload

// CSV (phones.csv)
phone
0612345678
0712345679

// Form Data
csv_file: phones.csv
message_type: text
message_content: Bienvenue!

// Résultat
Messages envoyés à 2 numéros avec délais aléatoires de 1-5 secondes
```

### Exemple 2: Envoyer des Images

```php
// Avec URL
POST /whatsapp/upload
{
    csv_file: phones.csv,
    message_type: image,
    message_content: Belle photo!,
    image_url: https://example.com/photo.jpg
}

// Avec base64
POST /whatsapp/upload
{
    csv_file: phones.csv,
    message_type: image,
    message_content: Photo encodée,
    image_url: data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAA...
}
```

### Exemple 3: Bulk Sending Programmé

```php
use App\Jobs\SendWhatsAppMessage;
use App\Models\User;

// Récupérer les utilisateurs
$users = User::whereNotNull('whatsapp_number')->get();

$delayInSeconds = 0;
$config = config('ultramsg.delay', []);

foreach ($users as $user) {
    SendWhatsAppMessage::dispatch(
        $user->whatsapp_number,
        'text',
        'Notification importante!',
    )->delay($delayInSeconds);
    
    // Ajouter le délai pour le prochain
    if ($config['enabled'] ?? true) {
        $min = $config['min'] ?? 0;
        $max = $config['max'] ?? 2;
        $delayInSeconds += random_int($min, $max);
    }
}
```

### Exemple 4: Validation Personnalisée

```php
use Cloudfret\UltraMsg\Helpers\WhatsAppHelper;

// Valider avant envoi
if (!WhatsAppHelper::isValidPhone($phone)) {
    throw new \Exception("Numéro invalide: $phone");
}

if (!WhatsAppHelper::validateMessage($message)) {
    throw new \Exception("Message invalide");
}

if ($type === 'image' && !WhatsAppHelper::isValidUrl($imageUrl)) {
    throw new \Exception("URL image invalide");
}
```

---

## Best Practices

### 1. Configuration des Délais

**Pour éviter le rate-limiting:**
```env
ULTRAMSG_DELAY_MIN=2
ULTRAMSG_DELAY_MAX=10
```

**Pour test rapide:**
```env
ULTRAMSG_DELAY_ENABLED=false
```

### 2. Gestion des Erreurs

Toujours tracé dans les logs. Vérifier:
```bash
tail -f storage/logs/laravel.log
```

### 3. Monitoring

Vérifier la queue:
```bash
# Voir les jobs en attente
php artisan queue:failed

# Relancer les jobs échoués
php artisan queue:retry all
```

### 4. Sécurité

- Protéger la route `/whatsapp` avec authentification ✅
- Valider tous les inputs ✅
- Logger toutes les tentatives d'envoi ✅
- Rate-limit les uploads (optionnel)

### 5. Performance

**CSV volumineux:**
```php
// Utiliser chunk au lieu de foreach
$phones = $this->parseCsv($path);
collect($phones)->chunk(100)->each(function($chunk) {
    // Dispatch jobs par batch
});
```

### 6. Documentation APIs

Pour utiliser UltraMsg directement:

```php
use Cloudfret\UltraMsg\Facades\UltraMsg;

// Message texte
UltraMsg::sendMessage($phone, $message);

// Image
UltraMsg::sendImage($phone, $imageUrl, $caption, 10, '', true);

// Document/Audio
UltraMsg::sendDocument($phone, $filename, $docUrl, $caption, 10, '', true);
```

---

## Troubleshooting

### Problème: Les messages ne s'envoient pas

**Causes possibles:**

1. **Queue worker non actif**
   ```bash
   php artisan queue:work
   ```

2. **Credentials UltraMsg invalides**
   ```bash
   php artisan config:clear
   # Vérifier .env
   ```

3. **Base de données queue non créée**
   ```bash
   php artisan migrate
   ```

### Problème: Rate-limiting WhatsApp

**Solution:**
```env
ULTRAMSG_DELAY_MIN=5
ULTRAMSG_DELAY_MAX=15
```

### Problème: Images/Audio non valides

**Erreur:**
```
URL ou base64 d'image invalide
```

**Solutions:**
- Vérifier extension (jpg, png, gif, svg, webp, bmp)
- Vérifier taille < 16MB
- Vérifier format base64 valide

### Problème: Numéros formatés incorrectement

**Point de contrôle:**
```php
// Tester le formatage
use Cloudfret\UltraMsg\Helpers\WhatsAppHelper;

$formatted = WhatsAppHelper::formatPhoneNumber('0612345678');
// Doit retourner: +212612345678
```

### Problème: CSV non parsé correctement

**Versions acceptées:**
```csv
phone
0612345678

numero
0612345678

Tel
0612345678
```

Le système cherche une colonne case-insensitive.

---

## Tests

### Exécuter les Tests

```bash
# Tous les tests
php artisan test

# Tests WhatsApp seulement
php artisan test --filter=WhatsApp

# Tests avec coverage
php artisan test --coverage
```

### Structure des Tests

```
tests/
├── Unit/
│   ├── SendWhatsAppMessageTest.php      (6 tests)
│   ├── WhatsAppControllerTest.php       (7 tests)
│   ├── WhatsAppHelperTest.php           (15 tests)
│
└── Feature/
    └── WhatsAppUploadTest.php           (8 tests)
```

### Points de Test Couverts

✅ Parsing CSV  
✅ Formatage numéros  
✅ Validation images (URL et base64)  
✅ Validation audio (URL et base64)  
✅ Génération délai aléatoire  
✅ Submission formulaire  
✅ Authentification requise  
✅ Dispatch jobs  
✅ Logging  

---

## Déploiement

### Pre-Production Checklist

```
☐ Variables .env configurées
☐ Queue worker démarré
☐ Database migrée
☐ UltraMsg credentials testés
☐ Tests passent
☐ Logs configurés
☐ Rate limiting en place
☐ Monitoring activé
```

### En Production

```bash
# Setup
php artisan migrate --force
php artisan config:cache
php artisan route:cache

# Queue (supervisord recommend)
[program:app-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/app/artisan queue:work
```

### Monitoring

```bash
# Vérifier la santé
php artisan queue:failed --limit=10

# Stats
php artisan queue:work --verbose
```

---

## Support et Documentation

- **Package GitHub**: [cloudfret/ultra-msg](./Packages/cloudfret/cf-ultra-msg-pk)
- **API UltraMsg**: [Documentation Officielle](https://ultramsg.com/api)
- **Queue Laravel**: [Laravel Queue Documentation](https://laravel.com/docs/queue)
- **Aide**: Vérifier `storage/logs/laravel.log`

---

**Version**: 1.0.0  
**Date**: April 2026  
**Status**: Production Ready ✨
