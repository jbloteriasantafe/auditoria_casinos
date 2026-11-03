<?php
 
return [
 
    // e.g. https://api.example.com/api/  (paths in requests go without a leading "/")
    'base_uri' => env('CMS_API_URL','https://dapp.santafe.gob.ar/api-autoexclusiones/api.php'),
    'https_proxy' => env('CMS_HTTPS_PROXY',null),
    'https_proxy_port' => env('CMS_HTTPS_PROXY_PORT',null),
 
    // Our certificate and key: the certificate must be the one registered on the API
    'cert'       => env('CMS_API_CERT', storage_path('app/cms/dev-Sistemon.crt')),
    'key'        => env('CMS_API_KEY', storage_path('app/cms/dev-Sistemon.key')),
    'passphrase' => env('CMS_API_KEY_PASSPHRASE', ''),
    'api_gateway_key'  => env('CMS_API_GATEWAY_KEY'),
 
    // The API's certificate: its CN is X-API-Destination, and responses must be signed by it
    'api_cert' => env('CMS_API_SERVER_CERT', storage_path('app/cms/dev-api-autoexclusiones.crt')),
 
    'timeout' => env('CMS_API_TIMEOUT', 60),
    'connect_timeout' => env('CMS_API_CONNECT_TIMEOUT', 10),

    // CA bundle for the HTTPS certificate, if the system one is missing or outdated
    // (e.g. a cacert.pem from https://curl.se/docs/caextract.html). Empty: system default.
    'ca_bundle' => env('CMS_API_CA_BUNDLE', ''),

    // Path to the openssl binary (e.g. /usr/bin/openssl) to sign with SHA-256 when
    // PHP is linked against OpenSSL 1.0.x. Empty: sign with openssl_pkcs7_sign().
    'openssl_bin' => env('CMS_API_OPENSSL_BIN', ''),

];