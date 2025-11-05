<?php

return [
    'mysql' => [
        'host' => 'localhost',
        'port' => 3306,
        'username' => 'root',
        'password' => '',
    ],
    
    'databases' => [
        'mysqli',
        'quan_ly_nhan_su',
        'sangkienct'
    ],
    
    'backup_path' => 'D:\\Backup',
    
    'mysql_bin_path' => 'C:\\xampp\\mysql\\bin',
    
    'sqlite' => [
        'path' => __DIR__ . '/../data/scheduler.db'
    ]
];

