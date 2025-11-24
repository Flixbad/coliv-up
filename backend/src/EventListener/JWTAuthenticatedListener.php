<?php

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTAuthenticatedEvent;

final class JWTAuthenticatedListener
{
    public function onJWTAuthenticated(JWTAuthenticatedEvent $event): void
    {
        // Optionnel : logique supplémentaire après authentification JWT
    }
}

