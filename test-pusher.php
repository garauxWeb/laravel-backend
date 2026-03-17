<?php
require __DIR__ . '/vendor/autoload.php';

$pusher = new Pusher\Pusher(
    'b09ed337021e247144f1',
    'fdb9c2a87158ad62995f',
    '2087657',
    ['cluster' => 'eu', 'useTLS' => true]
);

$pusher->trigger('chat', 'MessageSent', ['message' => 'test']);
echo "Inviato!\n";
