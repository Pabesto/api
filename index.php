<?php
require 'vendor/autoload.php';
require 'AxisSecurity.php';
require 'AxisBankingClient.php';

// Configuration
$clientId = 'YOUR_IBM_CLIENT_ID';
$clientSecret = 'YOUR_IBM_CLIENT_SECRET';
$channelId = 'YOUR_CHANNEL_ID'; // e.g., TXB
$corpCode = 'YOUR_CORP_CODE';

// File Paths
$clientPrivateKey = 'path/to/your_private.key';
$axisPublicKey = 'path/to/axis_public.pem'; 
$sslCert = 'path/to/your_ssl_cert.pem'; // For Mutual TLS
$sslKey = 'path/to/your_ssl_key.key';

try {
    // Initialize Security and Client
    $security = new AxisSecurity($clientPrivateKey, $axisPublicKey);
    $client = new AxisBankingClient($clientId, $clientSecret, $channelId, $sslCert, $sslKey, $security);

    // Prepare Transfer Data [cite: 65]
    $transferData = [
        'corpCode' => $corpCode,
        'details' => [
            'txnPaymode' => 'NE', // NEFT
            'custUniqRef' => 'REF' . time(),
            'corpAccNum' => '1234567890',
            'valueDate' => date('Y-m-d'),
            'txnAmount' => '100.00',
            'beneName' => 'Test Beneficiary',
            'beneAccNum' => '0987654321',
            'beneIfscCode' => 'UTIB0000001',
            // ... add other mandatory fields from Page 6
        ]
    ];

    // Execute Transfer
    $response = $client->transferPayment($transferData);

    echo "Response:\n";
    print_r($response);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>