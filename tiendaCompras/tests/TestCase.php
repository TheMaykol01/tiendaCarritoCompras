<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Symfony\Component\HttpFoundation\Cookie;

abstract class TestCase extends BaseTestCase
{
    /**
     * Start a visitor session in the test and keep its cookie for the
     * following requests, so carts keyed by session stay consistent.
     */
    protected function startGuestCartSession(): self
    {
        $this->withCredentials();

        $response = $this->getJson(route('cart.index'));

        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn (Cookie $cookie): bool => $cookie->getName() === config('session.cookie'));

        if ($sessionCookie !== null) {
            $this->withUnencryptedCookies([$sessionCookie->getName() => (string) $sessionCookie->getValue()]);
        }

        return $this;
    }
}
