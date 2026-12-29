<?php
putenv('OPENSSL_CONF=C:/xampp/apache/conf/openssl.cnf');

require __DIR__ . '/vendor/autoload.php';

$key = openssl_pkey_new([
    'curve_name'       => 'prime256v1',
    'private_key_type' => OPENSSL_KEYTYPE_EC,
]);

if (!$key) {
    while ($msg = openssl_error_string()) {
        echo "OpenSSL error: $msg\n";
    }
    die("Échec openssl_pkey_new\n");
}

echo "openssl_pkey_new OK\n";

use Minishlink\WebPush\VAPID;
$keys = VAPID::createVapidKeys();

echo "Public: " . $keys['publicKey'] . "\n";
echo "Private: " . $keys['privateKey'] . "\n";