<?php
// Challenge metadata for the secure checker.
// Expected answers are bcrypt hashes; the plaintext flags are not stored here.
return [
    'sqli1' => [
        'name' => 'SQL Injection 1 — product page',
        'hash' => '$2y$12$wQFo7F3rVCOaF/7CDXgnWeX47OyurBKohMb8cB5r4WjPdTzQqwRIq',
        'hints' => [
            'The product id is numeric and concatenated into the query; it ends with LIMIT 1. Try a UNION SELECT.',
            'The query has 5 columns; column 2 is rendered in the product <h1>. The flag is in the sqli_one table.',
        ],
    ],
    'sqli2' => [
        'name' => 'SQL Injection 2 — returns (blind)',
        'hash' => '$2y$12$Yc0LPHab7w5ly86m24GNRePodYvNajytfHWordj0U69319DvIF4e6',
        'hints' => [
            'The returns form order_number is numeric and the result is never shown. Use a time-based oracle.',
            '1 AND SLEEP(2)-- - proves it; use IF(condition,SLEEP(1),0) and binary-search the flag from sqli_two.',
        ],
    ],
    'lfi' => [
        'name' => 'Local File Inclusion',
        'hash' => '$2y$12$lmg2H7yOBGIgrAx1RlUrf.txqWyOMeMjUOmBzg.vZvIR2hp5DNRrK',
        'hints' => [
            'The image loader strips ../ only once. ....// becomes ../ after the filter.',
            'From /var/www/html/images/, four traversals reach /. Read /flag_lfi.txt.',
        ],
    ],
    'ssrf' => [
        'name' => 'SSRF — internal orders API',
        'hash' => '$2y$12$glt7EVLVLpBg8/SQJ26IieFAag12IGiQp3FUQa5TgRtCunbVP70yC',
        'hints' => [
            'The stock check takes server and validates only that it contains stock.',
            'Use the userinfo trick with the internal service: stock@internal-api:8084/orders# (bridge) or stock@127.0.0.1:8084/orders# (host networking). The # cuts the appended /product/<id>. Fetch Morgan Lee\'s order; the payment card is the answer.',
        ],
    ],
    'xxe' => [
        'name' => 'XXE — in-band (stock)',
        'hash' => '$2y$12$L8vvDeaGmlapljyf/LP6Fe7cK/OUNUb59YdWLIQzxvrfbb1z4kOyu',
        'hints' => [
            'The stock API has an ?xml mode; it parses the body before validating X-Token.',
            'Define a file:///flag_xxe.txt entity and put &xxe; inside <X-Token>; the value is reflected in the error.',
        ],
    ],
    'xxe_blind' => [
        'name' => 'XXE — blind (XLSX upload)',
        'hash' => '$2y$12$m3sFHmX/iqKz5KVKALIzW.gJWWVeE6eiJvQx8WHsiMFx7w6bsBEK6',
        'hints' => [
            'The XLSX timesheet upload parses xl/workbook.xml / sheet1.xml with external entities enabled.',
            'Use an external parameter entity (%remote;) pointing at a DTD; exfiltrate /flag_xxe_blind.txt base64 via php://filter to host.docker.internal:8888 (bridge) or 127.0.0.1:8888 (host networking).',
        ],
    ],
    'rce1' => [
        'name' => 'RCE 1 — campaign code',
        'hash' => '$2y$12$J4GfqMEwJUot6eSKrx0nruCFU7cbjgfh93gOBwJ/UFGzRY23P9D7.',
        'hints' => [
            'The marketing admin has default credentials; the campaign editor writes a .php file included by the public route.',
            'Log in at admin.vulnstore.local:8090/admin with admin:admin, set the code to <?php system($_GET["c"]); ?>, then view the campaign with ?c=cat /flag_rce1.txt.',
        ],
    ],
    'rce2' => [
        'name' => 'RCE 2 — PrinceXML',
        'hash' => '$2y$12$5BjKdyyRFN4f.r5B8IFmYeIeSbKsSHnVYhHUqivu88/KwQ.mhfiK6',
        'hints' => [
            'The PDF generator builds a shell command with the id inside double quotes. Only substitutions ($() or backticks) execute.',
            'Use a valid order id (e.g. 4) plus $(php -r ...) to call back to host.docker.internal:8888 (bridge) or 127.0.0.1:8888 (host networking) with /flag_rce2.txt base64.',
        ],
    ],
    'recon_ssn' => [
        'name' => 'Recon — Morgan Lee SSN',
        'hash' => '$2y$12$hPDypcvyl53o9vvURnnnm.GQyKtphUGzKCkMjCuK5Fnbwgew75xO2',
        'hints' => [
            'Enumerate the virtual hosts; there is a dev API.',
            'dev.vulnstore.local:8090/api/customers/?customer_id=2 returns Morgan Lee\'s SSN.',
        ],
    ],
    'idor_address' => [
        'name' => 'IDOR — first line of address',
        'hash' => '$2y$12$4rJPwyjxoyEy/Jm8yUNdQO4GKYY8Dz9EAp5MoJd6ZDJYB54r8O1hO',
        'hints' => [
            'The basket address_id is not ownership-checked.',
            'Change it to 3; the page renders Morgan Lee\'s address. Submit its first line.',
        ],
    ],
    'idor_date' => [
        'name' => 'IDOR — order 3 date/time',
        'hash' => '$2y$12$PMgQk9b4Dhv7PVj.THEKz.KkRkTtBWe7WwX3ouPsbwZvb/5ohoWVK',
        'hints' => [
            'The order detail page uses a sequential id and does not check ownership.',
            '/account/order.php?id=3 shows Morgan\'s order; submit its Order Date.',
        ],
    ],
];
