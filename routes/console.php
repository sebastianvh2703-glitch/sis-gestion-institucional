<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Minishlink\WebPush\ContentEncoding;
use Minishlink\WebPush\VAPID;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('push:generate-vapid {--force : Reemplazar un par de llaves existente}', function (): int {
    $envPath = base_path('.env');
    if (! is_file($envPath) || ! is_writable($envPath)) {
        $this->error('No se puede escribir .env. Crea el archivo desde .env.example y vuelve a ejecutar el comando.');
        return 1;
    }

    $contents = file_get_contents($envPath);
    if ($contents === false) {
        $this->error('No se pudo leer .env.');
        return 1;
    }

    $hasKeys = preg_match('/^VAPID_PUBLIC_KEY=.+$/m', $contents) === 1
        && preg_match('/^VAPID_PRIVATE_KEY=.+$/m', $contents) === 1;
    if ($hasKeys && ! $this->option('force')) {
        $this->info('Ya existen llaves VAPID; no se modificó .env. Usa --force para reemplazarlas.');
        return 0;
    }

    $opensslConfigs = array_filter([
        getenv('OPENSSL_CONF') ?: null,
        PHP_OS_FAMILY === 'Windows' ? dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf' : null,
        PHP_OS_FAMILY === 'Windows' ? dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'apache'.DIRECTORY_SEPARATOR.'conf'.DIRECTORY_SEPARATOR.'openssl.cnf' : null,
    ], static fn (?string $path): bool => $path !== null && is_file($path));
    $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
    if ($opensslConfigs !== []) {
        $options['config'] = array_values($opensslConfigs)[0];
    }
    $key = openssl_pkey_new($options);
    $details = $key === false ? false : openssl_pkey_get_details($key);
    if ($details === false || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
        $this->error('OpenSSL no pudo generar una llave P-256. Verifica openssl.cnf y que la extensión openssl esté habilitada.');
        return 1;
    }
    $base64Url = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    $keys = [
        'publicKey' => $base64Url("\x04".$details['ec']['x'].$details['ec']['y']),
        'privateKey' => $base64Url($details['ec']['d']),
    ];
    $decodeBase64Url = static fn (string $value): string|false => base64_decode(strtr($value, '-_', '+/'), true);
    $subject = (string) config('webpush.vapid.subject', 'mailto:soporte@aulacore.pe');
    $publicBytes = $decodeBase64Url($keys['publicKey']);
    $privateBytes = $decodeBase64Url($keys['privateKey']);
    try {
        if ($publicBytes === false || $privateBytes === false) {
            throw new \RuntimeException('El par P-256 no se pudo decodificar.');
        }
        VAPID::getVapidHeaders('https://push-service.example', $subject, $publicBytes, $privateBytes, ContentEncoding::aes128gcm);
    } catch (\Throwable) {
        $this->error('OpenSSL generó las llaves, pero Web Push no pudo firmar el JWT VAPID. Revisa la extensión openssl.');
        return 1;
    }
    $values = [
        'VAPID_PUBLIC_KEY' => $keys['publicKey'],
        'VAPID_PRIVATE_KEY' => $keys['privateKey'],
        'VAPID_SUBJECT' => $subject,
    ];

    foreach ($values as $name => $value) {
        $line = $name.'='.$value;
        if (preg_match('/^'.preg_quote($name, '/').'=.*$/m', $contents) === 1) {
            $contents = preg_replace('/^'.preg_quote($name, '/').'=.*$/m', $line, $contents, 1) ?? $contents;
        } else {
            $contents = rtrim($contents).PHP_EOL.$line.PHP_EOL;
        }
    }

    if (file_put_contents($envPath, $contents, LOCK_EX) === false) {
        $this->error('No se pudieron guardar las llaves en .env.');
        return 1;
    }

    $this->info('Llaves VAPID generadas en .env. Los valores privados no se muestran en consola.');
    return 0;
})->purpose('Genera el par de llaves VAPID para Web Push');
