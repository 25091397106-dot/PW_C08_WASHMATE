<?php
return [
    'db_host' => getenv('WASHMATE_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('WASHMATE_DB_PORT') ?: '3306',
    'db_name' => getenv('WASHMATE_DB_NAME') ?: 'washmate_uas',
    'db_user' => getenv('WASHMATE_DB_USER') ?: 'root',
    'db_pass' => getenv('WASHMATE_DB_PASS') ?: '',
    // Isi nomor WA bisnis dengan kode negara, misalnya 628... (tanpa +).
    'whatsapp' => '6285123456789'
];
