<?php

use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Encryption\Algorithm\ContentEncryption\A256GCM;
use Jose\Component\Encryption\Algorithm\KeyEncryption\RSAOAEP256;
use Jose\Component\Encryption\JWEBuilder;
use Jose\Component\Encryption\Serializer\CompactSerializer as JWESerializer;
use Jose\Component\Signature\Algorithm\RS256;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\Serializer\CompactSerializer as JWSSerializer;
use Jose\Component\KeyManagement\JWKFactory;
use Jose\Component\Encryption\JWEDecrypter;
use Jose\Component\Signature\JWSVerifier;
use Jose\Component\Signature\Serializer\CompactSerializer;

class AxisSecurity {

    private $clientPrivateKey;
    private $axisPublicKey;

    public function __construct($clientPrivateKeyPath, $axisPublicKeyPath) {
        // Load keys as JWK (JSON Web Keys)
        $this->clientPrivateKey = JWKFactory::createFromKeyFile($clientPrivateKeyPath, null, ['use' => 'sig']);
        $this->axisPublicKey = JWKFactory::createFromKeyFile($axisPublicKeyPath, null, ['use' => 'enc']);
    }

    /**
     * Encrypts and then Signs the payload (Request Logic)
     * Matches Java: jweEncryptAndSign [cite: 518]
     */
    public function encryptAndSign($payload) {
        // 1. Encrypt (JWE) using Axis Public Key
        // Algorithms: RSA-OAEP-256 (Key) + A256GCM (Content) 
        $keyEncryption = new RSAOAEP256();
        $contentEncryption = new A256GCM();
        $jweAlgorithmManager = new AlgorithmManager([$keyEncryption, $contentEncryption]);
        
        $jweBuilder = new JWEBuilder($jweAlgorithmManager);
        $jwe = $jweBuilder
            ->create()
            ->withPayload($payload)
            ->withSharedProtectedHeader([
                'alg' => 'RSA-OAEP-256',
                'enc' => 'A256GCM'
            ])
            ->addRecipient($this->axisPublicKey)
            ->build();

        $serializer = new JWESerializer();
        $encryptedToken = $serializer->serialize($jwe, 0);

        // 2. Sign (JWS) using Client Private Key
        // Algorithm: RS256 [cite: 404]
        $jwsAlgorithmManager = new AlgorithmManager([new RS256()]);
        $jwsBuilder = new JWSBuilder($jwsAlgorithmManager);
        
        $jws = $jwsBuilder
            ->create()
            ->withPayload($encryptedToken)
            ->withSharedProtectedHeader(['alg' => 'RS256'])
            ->addSignature($this->clientPrivateKey)
            ->build();

        $jwsSerializer = new JWSSerializer();
        return $jwsSerializer->serialize($jws, 0);
    }

    /**
     * Verifies Signature and Decrypts (Response Logic)
     * Matches Java: jweVerifyAndDecrypt [cite: 532]
     */
    public function verifyAndDecrypt($encryptedResponse) {
        // 1. Verify Signature (JWS) using Axis Public Key
        // Note: In production, you might need a separate Signing Public Key from Axis if it differs from their Encryption key.
        $jwsAlgorithmManager = new AlgorithmManager([new RS256()]);
        $jwsVerifier = new JWSVerifier($jwsAlgorithmManager);
        $serializer = new CompactSerializer();
        
        $jws = $serializer->unserialize($encryptedResponse);
        
        // Verify with Axis Public Key
        if (!$jwsVerifier->verifyWithKey($jws, $this->axisPublicKey, 0)) {
            throw new Exception("Signature Verification Failed");
        }
        
        $encryptedPayload = $jws->getPayload();

        // 2. Decrypt (JWE) using Client Private Key
        $jweAlgorithmManager = new AlgorithmManager([new RSAOAEP256(), new A256GCM()]);
        $jweDecrypter = new JWEDecrypter($jweAlgorithmManager);
        
        $jweSerializer = new JWESerializer();
        $jwe = $jweSerializer->unserialize($encryptedPayload);

        if (!$jweDecrypter->decryptUsingKey($jwe, $this->clientPrivateKey, 0)) {
            throw new Exception("Decryption Failed");
        }

        return $jwe->getPayload();
    }
    
    /**
     * Helper to calculate Checksum
     * PDF says "calculated only on attributes within body" [cite: 58]
     * WARNING: PDF samples show different lengths (MD5 vs SHA1). 
     * You must confirm with Axis support which algorithm to use.
     * Below is a standard recursive implementation.
     */
    public function generateChecksum($data) {
        // Flatten the data values to a string? Or hash the JSON? 
        // Banks usually require concatenating values in a specific order.
        // Assuming MD5 of the JSON string for this example based on Sample 2 length.
        return md5(json_encode($data)); 
    }
}
?>