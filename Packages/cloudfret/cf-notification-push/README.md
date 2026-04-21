# Cloudfret Expo Push

Package Laravel pour envoyer des notifications Expo depuis une application cliente.

## Installation

```bash
composer require cloudfret/cf-notification-push
```

## Configuration

Publiez le fichier de configuration si nécessaire :

```bash
php artisan vendor:publish --provider="Cloudfret\CfNotificationPush\ExpoPushServiceProvider" --tag=expo-push-config
```

Puis ajoutez dans `.env` :

```env
EXPO_PUSH_ENDPOINT=https://exp.host/--/api/v2/push/send
EXPO_PUSH_ACCESS_TOKEN=your_expo_access_token
EXPO_PUSH_QUEUE_ENABLED=true
EXPO_PUSH_QUEUE_NAME=default
EXPO_PUSH_CHUNK_SIZE=100
```

## Exemple d’intégration

```php
use Cloudfret\CfNotificationPush\Facades\ExpoPush;

ExpoPush::send(
    [
        'ExponentPushToken[xxx]',
        'ExponentPushToken[yyy]',
    ],
    'Titre',
    'Message',
    ['extra' => 'value']
);
```

## Comportement

- Le package reçoit un tableau de tokens Expo
- Il transforme chaque token en message Expo
- Il envoie les notifications en chunks de `100` messages maximum
- Il supporte l’envoi synchrone ou via queue Laravel
