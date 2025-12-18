# 异步任务处理实现说明

## 概述

本项目实现了基于 `LibuiApp::queueMain()` 的异步任务处理机制，有效避免了长时间任务导致的 GUI 冻结问题。

## 技术原理

### 1. 问题背景

在单线程 GUI 应用中，如果在主线程中执行耗时操作（如网络请求、文件处理），会导致：
- GUI 窗口无响应
- 进度条无法更新
- 用户无法操作界面

### 2. 解决方案

使用 **任务队列 + 递归调用 + queueMain** 的方式实现异步处理：

```php
// 1. 创建任务队列
$this->taskQueue = [...];

// 2. 启动第一个任务
$this->processNextTask();

// 3. 在 processNextTask 中使用 queueMain 异步执行
LibuiApp::queueMain(function() use ($task) {
    $task->run();  // 执行任务
    $this->processNextTask();  // 递归处理下一个
});
```

### 3. 核心机制

#### LibuiApp::queueMain()
- **作用**: 将回调函数加入主事件循环队列
- **特点**: 
  - 回调在主线程中执行
  - 不会阻塞 GUI 事件循环
  - 允许 GUI 在任务间隙刷新

#### 任务队列
```php
private $taskQueue = [];      // 待处理任务队列
private $isProcessing = false; // 处理状态标志
private $currentTaskIndex = 0; // 当前任务索引
```

#### 递归处理
```php
private function processNextTask(): void
{
    if (empty($this->taskQueue)) {
        $this->onAllTasksComplete();  // 全部完成
        return;
    }
    
    $task = array_shift($this->taskQueue);
    
    LibuiApp::queueMain(function() use ($task) {
        $task->run();
        $this->processNextTask();  // 递归调用
    });
}
```

## 实现细节

### 1. 状态管理

```php
// 开始处理时
$this->isProcessing = true;
Button::disable($this->addButton);
Button::disable($this->deleteButton);
Button::disable($this->startButton);

// 完成处理时
$this->isProcessing = false;
Button::enable($this->addButton);
Button::enable($this->deleteButton);
Button::enable($this->startButton);
```

### 2. 进度更新

```php
// 任务进度
$progress = (int)(($this->currentTaskIndex / $this->totalTasks) * 100);
ProgressBar::setValue($this->progressBar, $progress);

// 状态文本
$progressText = sprintf("正在处理 %d/%d: %s", 
    $this->currentTaskIndex, 
    $this->totalTasks, 
    $file->fullName
);
Label::setText($this->progressLabel, $progressText);
```

### 3. 任务回调

```php
$task = new STSTask($index + 1, $this->outputFormat, $file, function($message) {
    // 实时更新任务状态
    $progressText = sprintf("正在处理 %d/%d: %s - %s", 
        $this->currentTaskIndex, 
        $this->totalTasks, 
        $this->files[$this->currentTaskIndex - 1]->fullName,
        $message
    );
    Label::setText($this->progressLabel, $progressText);
});
```

## 优势

### ✅ GUI 响应性
- 窗口可以移动、最小化、关闭
- 进度条实时刷新
- 其他 UI 元素保持可交互（除被禁用的按钮）

### ✅ 用户体验
- 实时进度反馈
- 清晰的状态提示
- 防止重复点击（按钮禁用）

### ✅ 错误处理
```php
try {
    $success = $task->run();
    if ($success) {
        $this->successCount++;
    } else {
        $this->failCount++;
    }
} catch (\Exception $e) {
    $this->failCount++;
    echo "任务执行错误: " . $e->getMessage() . "\n";
}
```

### ✅ 完成统计
```php
$resultText = sprintf("处理完成！成功: %d, 失败: %d", 
    $this->successCount, 
    $this->failCount
);
```

## 与真正的多线程对比

| 特性 | queueMain 方案 | 真正的多线程 |
|------|---------------|-------------|
| GUI 响应性 | ✅ 良好 | ✅ 优秀 |
| 实现复杂度 | ✅ 简单 | ⚠️ 复杂 |
| 资源占用 | ✅ 低 | ⚠️ 较高 |
| PHP 支持 | ✅ 原生支持 | ⚠️ 需要扩展 |
| 并发执行 | ❌ 串行 | ✅ 并行 |
| 线程安全 | ✅ 无需考虑 | ⚠️ 需要同步 |

## 适用场景

### ✅ 适合
- GUI 应用中的耗时任务
- 需要实时进度反馈
- 任务可以串行执行
- 单线程环境

### ⚠️ 不适合
- 需要真正并行处理
- CPU 密集型计算
- 对性能要求极高的场景

## 未来改进方向

### 1. 真正的异步 I/O
使用 ReactPHP 或 Swoole 实现真正的异步网络请求：
```php
// 示例：使用 ReactPHP
$loop = React\EventLoop\Factory::create();
$browser = new React\Http\Browser($loop);

$browser->get($url)->then(function ($response) {
    // 处理响应
});

$loop->run();
```

### 2. 进程池
使用多进程处理任务：
```php
// 示例：使用 Symfony Process
$process = new Process(['php', 'worker.php', $taskId]);
$process->start();

// 监控进程状态
while ($process->isRunning()) {
    // 更新进度
}
```

### 3. 任务优先级
为任务队列添加优先级支持：
```php
class PriorityTask {
    public int $priority;
    public STSTask $task;
}

usort($this->taskQueue, function($a, $b) {
    return $b->priority - $a->priority;
});
```

## 总结

当前实现通过 `queueMain` 机制在单线程环境下有效避免了 GUI 冻结问题，提供了良好的用户体验。虽然不是真正的多线程，但对于大多数场景已经足够，且实现简单、稳定可靠。

---

**作者**: yangweijie  
**日期**: 2025-12-18  
**版本**: 1.0
