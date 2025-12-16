<?php

$key        = 'L/ouEM9aCZSBZJTe8BRrrtFRSGVs9PLIcMExxMZDxTA=';
$iv         = 'aKn2y7oHIV9OvZOqGrLGfQ==';
$cipherText = 'CRZPlgsdLCEImQZ%2FyshDyTX3ltzWDweEfzN4raEslr350Lh3%2BTcjaWxOwOtClp0ey9Ij%2FpOhVlnwr2BCXnFl9NxdEkfukJJbnncH0m4%2Fws8pCpZROsuCrW%2BeXSrG%2BuxxObqtfzGsOg%2FWFsOKFHkhCw%3D%3D';

function AES256Decrypt($cipherText, $key, $iv)
{
    $key = base64_decode($key);
    $iv  = base64_decode($iv);

    // Step 1: URL decode
    $cipherText = urldecode($cipherText);

    // Step 2: Base64 decode
    $cipherRaw = base64_decode($cipherText);

    if ($cipherRaw === false) {
        echo "❌ Base64 decoding failed\n";
        return null;
    }

    // Try different flag combinations
    $options = [
        OPENSSL_RAW_DATA,
        OPENSSL_ZERO_PADDING,
        OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
    ];

    foreach ($options as $opt) {
        $decrypted = openssl_decrypt($cipherRaw, 'aes-256-cbc', $key, $opt, $iv);
        if (! empty($decrypted)) {
            echo "✅ Decrypted (flag=$opt):\n$decrypted\n";
            return $decrypted;
        }
    }

    echo "❌ All decryption attempts failed.\n";
    return null;
}

AES256Decrypt($cipherText, $key, $iv);
