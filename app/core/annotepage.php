<?php
// annotepage (https://annotepage.com) : notes de relecture posées sur l'outil par les membres qu'un administrateur
// choisit. Chargé pour eux seuls, une fois connectés. Les notes sont chiffrées dans le navigateur avec la clé
// de l'installation (créée une fois, stable, à partager avec qui lit les notes) : le serveur annotepage ne voit rien.
declare(strict_types=1);

// Client pinned to one release and its digest (same as the project site, docs/annotepage.js)
const ANNOTEPAGE_CLIENT = 'https://cdn.jsdelivr.net/npm/annotepage-client@2.33.0/dist/annotepage.js';
const ANNOTEPAGE_INTEGRITE = 'sha384-z7+ADpaUbIFjt8C2aZYeCJOAHwvqL/yRodW7VCoOly5BcFphOUygRPgqfBz1yTAY';
const ANNOTEPAGE_SERVEUR = 'https://api.annotepage.com/api.php';

// The installation key: 32 random bytes, base64url without padding (43 characters), created on first use
function annotepage_cle(): string
{
    $cle = (string) setting('annotepage_cle', '');
    if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $cle)) {
        $cle = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        setting_set('annotepage_cle', $cle);
    }
    return $cle;
}

function annotepage_ids(): array
{
    return array_values(array_filter(array_map('intval', explode(',', (string) setting('annotepage_membres', '')))));
}

function annotepage_actif(?array $member): bool
{
    return $member !== null && in_array((int) $member['id'], annotepage_ids(), true);
}

function annotepage_regler(int $memberId, bool $actif): void
{
    $ids = array_diff(annotepage_ids(), [$memberId]);
    if ($actif) {
        $ids[] = $memberId;
    }
    setting_set('annotepage_membres', implode(',', array_unique($ids)));
}

function annotepage_balise(): string
{
    return '<script src="' . e(ANNOTEPAGE_CLIENT) . '" integrity="' . e(ANNOTEPAGE_INTEGRITE) . '" crossorigin="anonymous" data-server="'
        . e(ANNOTEPAGE_SERVEUR) . '" data-key="' . e(annotepage_cle()) . '" data-version="' . e(boussole_version()['version']) . '"></script>';
}
