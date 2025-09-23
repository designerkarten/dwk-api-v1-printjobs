<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

use Designerkarten\DWK\Api\PrintjobsClient\PrintjobsClient;
use Designerkarten\DWK\Api\PrintjobsClient\Exception\ApiException;

$client = new PrintjobsClient(
    env('API_URI'), 
    env('API_TOKEN')
);

$client->verify(false);

try {
    // Objectmap laden
    $response = $client->getObjectMap();
    header('Content-Type: application/json');
    exit($response->toJson());

    // Error
    // $response = $client->shipped(30920942);
    // header('Content-Type: application/json');
    // exit($response->toJson());

    // Status 1 - Auftrag bestätigt
    // $response = $client->confirm(
    //     env('PRINTJOB_TEST_ID'), 
    //     env('PRINTJOB_TEST_YOUR_JOB_ID'), 
    //     119.00
    // );
    // header('Content-Type: application/json');
    // exit($response->toJson());

    // Status 2 - Auftrag abgelehnt
    // $response = $client->reject(
    //     env('PRINTJOB_TEST_ID'), 
    //     'Bla, bla'
    // );
    // header('Content-Type: application/json');
    // exit($response->toJson());
    
    // Status  - Auftrag abgelehnt
    // $response = $client->cancellationConfirm(
    //     env('PRINTJOB_TEST_ID'),
    // );
    // header('Content-Type: application/json');
    // exit($response->toJson());

    

    // Status 500 - Versandlabel erstellt
    // $response = $client->shippingLabelCreated(
    //     env('PRINTJOB_TEST_ID'), 
    //     '00340434161234567890'
    // );
    // header('Content-Type: application/json');
    // exit($response->toJson());

    // Historie
    // $response = $client->getHistory(
    //      env('PRINTJOB_TEST_ID'), 
    // );
    // header('Content-Type: application/json');
    // exit($response->toJson());

// } catch (ApiException $e) {
//     if ($e->getResponseJson() !== null) {
//         header('Content-Type: application/json');
//         exit(json_encode($e->getResponseJson(), JSON_PRETTY_PRINT));
//     } elseif ($e->getRawBody() !== null) {
        
//         exit($e->getRawBody());
//     }
    
//     exit($e->getMessage());
// }

} catch (Exception $e) {
    exit($e->getMessage());
}