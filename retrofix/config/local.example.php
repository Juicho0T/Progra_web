<?php
// Copiar como local.php si se necesita cambiar la configuración. No publicar secretos.
return [
    'host'=>'127.0.0.1', 'port'=>'3308', 'name'=>'retrofix', 'user'=>'root', 'pass'=>'',
    'ia'=>[
        'activo'=>false,
        'url'=>'http://127.0.0.1:11434',
        'modelo'=>'qwen2.5:3b',
        'timeout'=>25,
        'temperatura'=>0.3,
    ],
];
