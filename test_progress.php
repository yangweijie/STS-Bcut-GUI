<?php

require_once __DIR__ . '/vendor/autoload.php';

use Yangweijie\StsBcutGui\App;

// 启用错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== STS-Bcut GUI 异步任务处理测试 ===\n\n";
echo "PHP 版本: " . PHP_VERSION . "\n";
echo "FFI 扩展: " . (extension_loaded('ffi') ? '已启用' : '未启用') . "\n\n";

echo "功能特性：\n";
echo "✓ 异步任务处理 - GUI 不会冻结\n";
echo "✓ 实时进度更新 - 进度条和状态标签实时刷新\n";
echo "✓ 按钮状态管理 - 处理中自动禁用操作按钮\n";
echo "✓ 批量文件处理 - 支持多文件队列处理\n\n";

echo "测试步骤：\n";
echo "1. 点击'添加文件'按钮添加音频文件（可多次添加）\n";
echo "2. 选择输出格式（srt/lrc/txt）\n";
echo "3. 点击'开始'按钮启动处理\n";
echo "4. 观察以下特性：\n";
echo "   - 进度条实时更新（0-100%）\n";
echo "   - 进度标签显示当前处理的文件和状态\n";
echo "   - 操作按钮在处理中被禁用\n";
echo "   - GUI 窗口保持响应，不会冻结\n";
echo "5. 处理完成后查看统计结果\n\n";

echo "启动应用...\n\n";

try {
    $app = new App();
    $app->run();
} catch (Throwable $e) {
    echo "错误: " . $e->getMessage() . "\n";
    echo "堆栈: " . $e->getTraceAsString() . "\n";
    exit(1);
}
