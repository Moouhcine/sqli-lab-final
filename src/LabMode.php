<?php
declare(strict_types=1);

const LAB_MODE_FILE = '/var/lib/sqli-lab-control/mode';

function labCurrentMode(): string
{
    $mode = @file_get_contents(LAB_MODE_FILE);
    return in_array(trim((string) $mode), ['vulnerable', 'corrected'], true)
        ? trim((string) $mode)
        : 'corrected';
}

function labSetMode(string $mode): void
{
    if (!in_array($mode, ['vulnerable', 'corrected'], true)) {
        throw new InvalidArgumentException('Mode de labo invalide.');
    }
    $temporary = LAB_MODE_FILE . '.' . bin2hex(random_bytes(6));
    if (file_put_contents($temporary, $mode . "\n", LOCK_EX) === false || !rename($temporary, LAB_MODE_FILE)) {
        @unlink($temporary);
        throw new RuntimeException('Impossible d’enregistrer le mode global du labo.');
    }
}
