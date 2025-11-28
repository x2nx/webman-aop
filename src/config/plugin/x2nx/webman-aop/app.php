<?php
/**
 * WebmanAop 配置文件
 */

return [
    // 是否启用 AOP
    'enable' => true,
    
    // 扫描目录（会递归扫描子目录）
    'scan_dirs' => [
        app_path(),
    ],
    
    // 排除目录（不扫描这些目录）
    'exclude_dirs' => [
        'vendor',
        'runtime',
        'config',
        'public',
    ],
];
