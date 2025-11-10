<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Yangweijie\StsBcutGui\App;

// 启用错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'php_error.log');

echo "开始启动应用...\n";
echo "PHP 版本: " . PHP_VERSION . "\n";
echo "FFI 扩展: " . (extension_loaded('ffi') ? '已启用' : '未启用') . "\n";

try {
    echo "创建应用实例...\n";
    $app = new App();
    echo "运行应用...\n";
    $app->run();
} catch (Exception $e) {
    echo "应用启动失败 (Exception): " . $e->getMessage() . "\n";
    echo "堆栈跟踪: " . $e->getTraceAsString() . "\n";
    exit(1);
} catch (Error $e) {
    echo "应用启动失败 (Error): " . $e->getMessage() . "\n";
    echo "堆栈跟踪: " . $e->getTraceAsString() . "\n";
    exit(1);
} catch (Throwable $e) {
    echo "应用启动失败 (Throwable): " . $e->getMessage() . "\n";
    echo "堆栈跟踪: " . $e->getTraceAsString() . "\n";
    exit(1);
}
