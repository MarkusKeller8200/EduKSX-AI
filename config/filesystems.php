<?php

// Anhänge und Dateien der Wissenssammlungen: privat, Inhalt vor dem Ablegen verschlüsselt (App\Support\EncryptedFiles).
return [
    'default' => 'local',
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false, 'throw' => true],
    ],
];
