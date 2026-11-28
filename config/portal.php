<?php

return [
    'require_staff_mfa' => (bool) env('PORTAL_REQUIRE_STAFF_MFA', false),
    'mail_capture' => (bool) env('MAIL_LOCAL_CAPTURE', false),
    'sso' => ['enabled' => (bool) env('SSO_ENABLED', false), 'issuer' => env('SSO_ISSUER'), 'client_id' => env('SSO_CLIENT_ID'), 'client_secret' => env('SSO_CLIENT_SECRET'), 'redirect_uri' => env('SSO_REDIRECT_URI')],
];
