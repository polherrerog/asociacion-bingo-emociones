<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/auth.php';

exigir_metodo('POST');
cerrar_sesion_segura();

responder_json(['cerrada' => true], 200);
