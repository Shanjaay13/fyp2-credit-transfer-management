<?php

namespace App\Services;

class OidcRedirect extends \RuntimeException
{
    public function __construct(public string $url)
    {
        parent::__construct('OIDC authorization redirect');
    }
}
