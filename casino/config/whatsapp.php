<?php

return [
    'token' => env('WHATSAPP_CLOUD_TOKEN', ''),
    'phone_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
    'version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),
    'template' => env('WHATSAPP_TEMPLATE_NAME', 'verification_code'),
    'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en_US'),
    'url_button' => env('WHATSAPP_TEMPLATE_URL_BUTTON', false),
];
