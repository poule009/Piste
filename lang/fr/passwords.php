<?php

return [
    'reset' => 'Votre mot de passe a été réinitialisé.',
    'sent' => 'Si un compte correspond à cet email, un lien de réinitialisation vient d’être envoyé.',
    'throttled' => 'Veuillez patienter avant de réessayer.',
    'token' => 'Ce lien de réinitialisation est invalide ou a expiré.',
    // Volontairement identique à 'sent' : on ne révèle pas qu'un compte
    // n'existe pas (anti-énumération, brief §8).
    'user' => 'Si un compte correspond à cet email, un lien de réinitialisation vient d’être envoyé.',
];
