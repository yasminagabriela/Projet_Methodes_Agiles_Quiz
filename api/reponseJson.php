<?php
// Répondre en JSON puis arrêter le script (utilisé par tous les fichiers de api/)
function repondre(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}
