<?php

namespace App\Services;

use Jumbojett\OpenIDConnectClient;

class PortalOidc extends OpenIDConnectClient
{
    protected function startSession() {}

    protected function commitSession() {}

    protected function getSessionKey(string $key)
    {
        return session()->get('oidc.'.$key, false);
    }

    protected function setSessionKey(string $key, $value)
    {
        session()->put('oidc.'.$key, $value);
    }

    protected function unsetSessionKey(string $key)
    {
        session()->forget('oidc.'.$key);
    }

    public function redirect(string $url)
    {
        throw new OidcRedirect($url);
    }
}
