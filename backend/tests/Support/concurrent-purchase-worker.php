<?php

declare(strict_types=1);

use App\Kernel;
use App\Purchase\Application\CreatePurchaseCommand;
use App\Purchase\Application\ProcessPurchase;
use App\Purchase\Application\PurchaseItemCommand;
use Symfony\Component\Dotenv\Dotenv;

if (\PHP_SAPI !== 'cli' || !isset($argv[0]) || 'concurrent-purchase-worker.php' !== basename((string) $argv[0])) {
    return;
}

require dirname(__DIR__, 2).'/vendor/autoload.php';

$_SERVER['APP_ENV'] = 'test';
$_SERVER['APP_DEBUG'] = '0';
$_ENV['APP_ENV'] = 'test';
$_ENV['APP_DEBUG'] = '0';
putenv('APP_ENV=test');
putenv('APP_DEBUG=0');

(new Dotenv())->bootEnv(dirname(__DIR__, 2).'/.env');

$_SERVER['APP_ENV'] = 'test';
$_ENV['APP_ENV'] = 'test';

$payloadFile = $argv[1] ?? '';

if ('' === $payloadFile || !is_readable($payloadFile)) {
    fwrite(\STDERR, 'missing payload');
    exit(1);
}

$payload = json_decode((string) file_get_contents($payloadFile), true, 512, \JSON_THROW_ON_ERROR);

if (!\is_array($payload)) {
    fwrite(\STDERR, 'invalid payload');
    exit(1);
}

$kernel = new Kernel('test', false);
$kernel->boot();
$container = $kernel->getContainer()->get('test.service_container');
$processPurchase = $container->get(ProcessPurchase::class);

$result = $processPurchase(new CreatePurchaseCommand(
    (string) $payload['reference'],
    (string) $payload['amount'],
    (string) $payload['discount'],
    new DateTimeImmutable((string) $payload['purchasedAt']),
    (string) $payload['customerName'],
    (string) $payload['customerEmail'],
    (string) $payload['customerCpf'],
    [new PurchaseItemCommand(
        (string) $payload['productName'],
        (int) $payload['quantity'],
        (string) $payload['unitPrice'],
    )],
    isset($payload['notes']) ? (string) $payload['notes'] : null,
));

fwrite(\STDOUT, json_encode([
    'created' => $result->created,
    'id' => $result->purchase->getId(),
    'amount' => $result->purchase->getAmount(),
], \JSON_THROW_ON_ERROR));
