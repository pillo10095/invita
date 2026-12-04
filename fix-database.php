<?php
$files = [
    'C:\Users\migue\invita\public\admin\index.php',
    'C:\Users\migue\invita\public\api\check-payment-status.php',
    'C:\Users\migue\invita\public\cliente\evento\editar.php',
    'C:\Users\migue\invita\public\cliente\evento\fotos.php',
    'C:\Users\migue\invita\public\cliente\evento\invitados.php',
    'C:\Users\migue\invita\public\cliente\panel.php',
    'C:\Users\migue\invita\public\cliente\toggle_evento.php',
    'C:\Users\migue\invita\public\invitacion.php',
    'C:\Users\migue\invita\public\recuperar.php',
    'C:\Users\migue\invita\public\rsvp_buscar.php',
    'C:\Users\migue\invita\public\rsvp_responder.php',
    'C:\Users\migue\invita\public\subir_foto.php',
    'C:\Users\migue\invita\public\webhook\mercadopago.php',
];

foreach ($files as $file) {
    $content = file_get_contents($file);
    $newContent = str_replace('$db = new Database();', '$db = Database::getInstance();', $content);
    if ($content !== $newContent) {
        file_put_contents($file, $newContent);
        echo "Fixed: $file\n";
    } else {
        echo "No change: $file\n";
    }
}
echo "Done!\n";