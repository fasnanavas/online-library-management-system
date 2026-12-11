
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$cloudFrontDomain = 'd1su3xqiqebyvt.cloudfront.net';
$publicKeyId = 'K1RXSGMBRCHYGA';

$pdfPath = '/books/Introduction_to_Computer_Science_Sample.pdf';

$privateKeyPath = '/var/www/library-config/cloudfront/cloudfront-private-key.pem';

$expires = time() + 600;

$resourceUrl = "https://$cloudFrontDomain$pdfPath";

// Create compact policy without escaping URL slashes
$policy = json_encode([
    'Statement' => [
        [
            'Resource' => $resourceUrl,
            'Condition' => [
                'DateLessThan' => [
                    'AWS:EpochTime' => $expires
                ]
            ]
        ]
    ]
], JSON_UNESCAPED_SLASHES);

$privateKeyContent = file_get_contents($privateKeyPath);

if ($privateKeyContent === false) {
    http_response_code(500);
    exit('Unable to access signing key.');
}

$privateKey = openssl_pkey_get_private($privateKeyContent);

if ($privateKey === false) {
    http_response_code(500);
    exit('Unable to load signing key.');
}

$signature = '';

if (!openssl_sign($policy, $signature, $privateKey, OPENSSL_ALGO_SHA1)) {
    http_response_code(500);
    exit('Unable to generate signed URL.');
}

openssl_free_key($privateKey);

// CloudFront URL-safe Base64 conversion
$encodedSignature = str_replace(
    ['+', '=', '/'],
    ['-', '_', '~'],
    base64_encode($signature)
);

$signedUrl = $resourceUrl
    . '?Expires=' . $expires
    . '&Signature=' . $encodedSignature
    . '&Key-Pair-Id=' . $publicKeyId;

header("Location: $signedUrl");
exit;
?>

