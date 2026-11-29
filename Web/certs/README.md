# SMTP trust bundle

`certs/cacert.pem` is the Mozilla root CA bundle distributed by curl.se, downloaded 2026-11-26. SHA-256: 427c064216761a1e72a8b30f0d954d08cb6e4435a82091fb865afd20c8497285.

Source: https://curl.se/ca/cacert.pem. License: MPL-2.0 (Mozilla CA store). Keep PHP/PHPMailer peer and hostname verification enabled; refresh the bundle from the official source periodically.