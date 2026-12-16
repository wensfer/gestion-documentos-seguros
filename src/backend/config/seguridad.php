<?php

return [

    // HU-020 RN-02: proxies de los que se acepta X-Forwarded-For para conocer la IP
    // del cliente. Lista separada por comas; "*" = solo quien se conecta directamente.
    // Use "*" únicamente si la API no es alcanzable sin pasar por el proxy (Docker).
    // No ponga rangos privados completos: un equipo de la red interna podría
    // falsificar su IP. Vacío = no se confía en ninguno y la cabecera se ignora: detrás
    // de nginx, los eventos guardarían entonces la IP del proxy y no la del cliente.
    'proxies_confianza' => env('TRUSTED_PROXIES', ''),

    // HU-020: días que se conservan los eventos de seguridad (mínimo 30). La
    // depuración es una tarea programada; la API no puede borrarlos (RN-03).
    'eventos_retencion_dias' => (int) env('EVENTOS_SEGURIDAD_RETENCION_DIAS', 365),

];
