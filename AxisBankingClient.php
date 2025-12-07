<?php

class AxisBankingClient {
    private $baseUrl = 'https://sakshamuat.axisbank.co.in/gateway/api/txb/v3/';
    private $clientId;
    private $clientSecret;
    private $channelId;
    private $sslCertPath;
    private $sslKeyPath;
    private $security;

    public function __construct($clientId, $clientSecret, $channelId, $sslCert, $sslKey, AxisSecurity $security) {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->channelId = $channelId;
        $this->sslCertPath = $sslCert;
        $this->sslKeyPath = $sslKey;
        $this->security = $security;
    }

    public function transferPayment($transferData) {
        $endpoint = 'payments/transfer-payment';
        
        // 1. Prepare Data Structure [cite: 61]
        $requestBody = [
            'Data' => [
                'channelId' => $this->channelId,
                'corpCode' => $transferData['corpCode'],
                'paymentDetails' => [$transferData['details']], // Array of payments
                'checksum' => $this->security->generateChecksum($transferData['details']),
            ],
            'Risk' => new stdClass() // Empty object as per sample [cite: 127]
        ];

        return $this->sendRequest($endpoint, $requestBody);
    }

    private function sendRequest($endpoint, $data) {
        $jsonPayload = json_encode($data);

        // 2. Encrypt and Sign Payload
        $encryptedPayload = $this->security->encryptAndSign($jsonPayload);

        // 3. Prepare Headers [cite: 32]
        $headers = [
            'Content-Type: text/plain', // Encrypted body is text
            'x-fapi-epoch-millis: ' . round(microtime(true) * 1000),
            'x-fapi-channel-id: ' . $this->channelId,
            'x-fapi-uuid: ' . uniqid(),
            'x-fapi-serviceId: OpenApi',
            'x-fapi-serviceVersion: 1.0',
            'X-IBM-Client-Id: ' . $this->clientId,
            'X-IBM-Client-Secret: ' . $this->clientSecret
        ];

        // 4. cURL with Two-Way SSL [cite: 392]
        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $encryptedPayload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Mutual TLS Certificates
        curl_setopt($ch, CURLOPT_SSLCERT, $this->sslCertPath);
        curl_setopt($ch, CURLOPT_SSLKEY, $this->sslKeyPath);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            throw new Exception('Curl Error: ' . curl_error($ch));
        }
        curl_close($ch);

        // 5. Verify and Decrypt Response
        if ($httpCode == 200) {
            // Decrypt the response body
            $decryptedJson = $this->security->verifyAndDecrypt($response);
            return json_decode($decryptedJson, true);
        } else {
            return ['error' => 'HTTP ' . $httpCode, 'raw_response' => $response];
        }
    }
}
?>