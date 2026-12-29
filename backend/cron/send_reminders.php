<?php
putenv('OPENSSL_CONF=C:/xampp/apache/conf/openssl.cnf');

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../config/connexion_bdd.php';

use Dotenv\Dotenv;
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

$vapidPublicKey  = $_ENV['VAPID_PUBLIC_KEY'];
$vapidPrivateKey = $_ENV['VAPID_PRIVATE_KEY'];
$vapidSubject    = $_ENV['VAPID_SUBJECT'];

$webPush = new WebPush([
    'VAPID' => [
        'subject'    => $vapidSubject,
        'publicKey'  => $vapidPublicKey,
        'privateKey' => $vapidPrivateKey,
    ],
]);

try {
    $req = $conn->query("SELECT * FROM push_subscriptions");
    $subscriptions = $req->fetchAll();

    foreach ($subscriptions as $sub) {
        $userId = (int)$sub['utilisateur_id'];

        $reqTaches = $conn->prepare(
            "SELECT titre FROM taches
             WHERE utilisateur_id = :uid AND fait = 0
             ORDER BY id DESC
             LIMIT 5"
        );
        $reqTaches->execute(['uid' => $userId]);
        $taches = $reqTaches->fetchAll();

        if (empty($taches)) continue;

        $titres = array_column($taches, 'titre');
        $body   = "Tâches à faire :\n" . implode("\n", array_map(
            fn($t) => '• ' . $t,
            $titres
        ));

        $payload = json_encode([
            'title' => 'TaskFlow — Rappel',
            'body'  => $body,
            'url'   => '/mon-app/accueil.html'
        ]);

        $subscription = Subscription::create([
            'endpoint'  => $sub['endpoint'],
            'publicKey' => $sub['p256dh'],
            'authToken' => $sub['auth'],
        ]);

        $webPush->queueNotification($subscription, $payload);
    }

    foreach ($webPush->flush() as $report) {
        echo ($report->isSuccess() ? "✅ Envoyé" : "❌ Échec") . "\n";
        echo "Endpoint : " . $report->getEndpoint() . "\n";

        if (!$report->isSuccess()) {
            echo "Raison : " . $report->getReason() . "\n";
        }

        if ($report->isSubscriptionExpired()) {
            $endpoint = $report->getEndpoint();
            $conn->prepare("DELETE FROM push_subscriptions WHERE endpoint = :endpoint")
                 ->execute(['endpoint' => $endpoint]);
            echo "→ abonnement expiré supprimé\n";
        }
    }

} catch (Throwable $e) {
    echo "Erreur : " . $e->getMessage() . "\n";
}