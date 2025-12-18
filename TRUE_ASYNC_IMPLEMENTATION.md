# 真正的异步实现 - 状态机 + 事件循环

## 问题分析

### 之前的问题
虽然使用了 `LibuiApp::queueMain()`，但任务的 `run()` 方法是**同步阻塞**的：

```php
// ❌ 问题代码
LibuiApp::queueMain(function() use ($task) {
    $task->run();  // 这里会阻塞，直到整个任务完成
    $this->processNextTask();
});
```

这导致：
- GUI 在任务执行期间仍然冻结
- 进度更新无法实时显示
- 只有任务完成后才能看到最终结果

### 根本原因
`BcutAPI::run()` 方法内部有阻塞操作：
```php
// ❌ 阻塞代码
while ($data === null) {
    $data = $this->queryResult();
    if ($data === null) {
        sleep(1);  // 阻塞 1 秒
    }
}
```

## 解决方案：状态机 + 事件循环

### 核心思想
将长时间运行的任务分解为多个**短小的步骤**，每个步骤执行后立即返回到事件循环，让 GUI 有机会刷新。

```
任务 = 步骤1 → 返回事件循环 → 步骤2 → 返回事件循环 → 步骤3 → ...
```

### 架构设计

```
┌─────────────┐
│   App.php   │  主应用
└──────┬──────┘
       │ 调度
       ↓
┌─────────────┐
│ STSTask.php │  任务管理（状态机）
└──────┬──────┘
       │ 驱动
       ↓
┌─────────────┐
│ BcutAPI.php │  API 调用（状态机）
└─────────────┘
```

## 实现细节

### 1. BcutAPI 状态机

#### 状态定义
```php
private const STATE_INIT = 0;           // 初始状态
private const STATE_DATA_SET = 1;       // 数据已设置
private const STATE_UPLOADED = 2;       // 已上传
private const STATE_TASK_CREATED = 3;   // 任务已创建
private const STATE_QUERYING = 4;       // 查询中
private const STATE_COMPLETED = 5;      // 已完成
```

#### 核心方法
```php
public function processNextStep(string $filePath): bool
{
    switch ($this->currentState) {
        case self::STATE_INIT:
            $this->setData($filePath);
            $this->currentState = self::STATE_DATA_SET;
            return true; // 需要继续
            
        case self::STATE_DATA_SET:
            $this->upload();
            $this->currentState = self::STATE_UPLOADED;
            return true;
            
        case self::STATE_UPLOADED:
            $this->createTask();
            $this->currentState = self::STATE_TASK_CREATED;
            return true;
            
        case self::STATE_QUERYING:
            $data = $this->queryResult();
            if ($data !== null) {
                $this->result = $data;
                $this->currentState = self::STATE_COMPLETED;
            }
            return true;
            
        case self::STATE_COMPLETED:
            return false; // 已完成，无需继续
    }
}
```

**关键点**：每个 `case` 只执行一个步骤，然后立即返回。

### 2. STSTask 状态机

#### 核心方法
```php
public function processNextStep(): bool
{
    // 初始化 API
    if ($this->bcutAPI === null) {
        $this->bcutAPI = new BcutAPI([$this, 'onTaskUpdate']);
    }
    
    // 检查 API 是否完成
    if ($this->bcutAPI->isCompleted()) {
        // 保存结果
        $data = $this->bcutAPI->getResult();
        $this->saveResult($data);
        $this->isCompleted = true;
        return false; // 完成
    }
    
    // 处理下一步
    $this->bcutAPI->processNextStep($this->audioFile->fullPath);
    return true; // 需要继续
}
```

### 3. App 事件循环驱动

#### 调度机制
```php
private function scheduleTaskStep(): void
{
    // 使用 queueMain 调度下一个步骤
    LibuiApp::queueMain(function() {
        $this->processTaskStep();
    });
}

private function processTaskStep(): void
{
    // 处理当前任务的下一个步骤
    $needsContinue = $this->currentTask->processNextStep();
    
    if ($needsContinue) {
        // 需要继续处理，调度下一个步骤
        $this->scheduleTaskStep();
    } else {
        // 当前任务完成，处理下一个任务
        $this->processNextTask();
    }
}
```

## 执行流程图

```
用户点击"开始"
    ↓
startProcessing()
    ↓
processNextTask()
    ↓
scheduleTaskStep()
    ↓
┌─→ queueMain()
│       ↓
│   processTaskStep()
│       ↓
│   task.processNextStep()  ← 执行一个步骤
│       ↓                     （非阻塞）
│   更新进度条和标签
│       ↓
│   GUI 刷新              ← 关键：返回事件循环
│       ↓
│   需要继续？
│   ├─ 是 ──┘
│   └─ 否
│       ↓
└── processNextTask()
        ↓
    所有任务完成
```

## 关键优势

### ✅ 真正的非阻塞
每个步骤执行后立即返回事件循环：
```php
// ✅ 非阻塞
processStep1() → 返回 → GUI刷新
processStep2() → 返回 → GUI刷新
processStep3() → 返回 → GUI刷新
```

### ✅ 实时进度更新
每个步骤都可以更新 UI：
```php
$this->updateMessage("准备上传文件", 1);  → GUI 立即显示
$this->updateMessage("上传分片: 1/2", 1); → GUI 立即显示
$this->updateMessage("任务已创建", 1);    → GUI 立即显示
```

### ✅ GUI 保持响应
用户可以：
- 移动窗口
- 最小化/最大化
- 看到实时进度
- （未来）取消任务

## 与之前方案的对比

| 特性 | 旧方案 (queueMain) | 新方案 (状态机) |
|------|-------------------|----------------|
| GUI 响应性 | ⚠️ 部分阻塞 | ✅ 完全响应 |
| 进度更新 | ❌ 只显示最终结果 | ✅ 实时显示每个步骤 |
| 实现复杂度 | ✅ 简单 | ⚠️ 中等 |
| 可取消性 | ❌ 不支持 | ✅ 易于实现 |
| 错误处理 | ⚠️ 基本 | ✅ 精细控制 |

## 测试验证

### 预期行为
1. 点击"开始"按钮
2. **立即**看到进度标签更新为"准备上传文件"
3. 进度条从 0% 开始**平滑增长**
4. **实时**看到每个步骤的状态更新：
   - 准备上传文件 (10%)
   - 开始上传分片 (20%)
   - 上传分片: 1/2 (30%)
   - 上传分片: 2/2 (40%)
   - ...
5. 窗口可以**自由移动**，不会卡顿
6. 进度条**连续更新**，不会跳跃

### 调试输出
控制台会实时输出：
```
任务 #1: 准备上传文件
任务 #1: 开始上传分片
任务 #1: 上传分片: 1/2
任务 #1: 上传分片: 2/2
任务 #1: 分片上传完成
任务 #1: 提交上传完成
任务 #1: 任务已创建
任务 #1: 任务正在识别中
任务 #1: 任务已完成
任务 #1: 正在保存字幕文件
任务 #1: 字幕已导出
```

## 未来扩展

### 1. 任务取消
```php
public function cancelTask(): void
{
    $this->currentTask = null;
    $this->taskQueue = [];
    $this->isProcessing = false;
}
```

### 2. 任务暂停/恢复
```php
private $isPaused = false;

public function pauseTask(): void
{
    $this->isPaused = true;
}

public function resumeTask(): void
{
    $this->isPaused = false;
    $this->scheduleTaskStep();
}
```

### 3. 任务优先级
```php
private function insertTaskWithPriority(STSTask $task, int $priority): void
{
    // 按优先级插入队列
}
```

## 性能考虑

### 调度频率
- 当前：每个步骤立即调度下一个
- 优化：可以添加小延迟（如 50ms）减少 CPU 占用

### 内存管理
- 状态机模式内存占用极小
- 每个任务独立，无内存泄漏风险

### 网络优化
- 查询状态时使用 1 秒间隔（避免频繁请求）
- 可配置最大查询次数（防止无限等待）

## 总结

通过**状态机 + 事件循环**的架构，我们实现了真正的异步任务处理：

1. ✅ GUI 完全响应，无任何阻塞
2. ✅ 进度实时更新，每个步骤可见
3. ✅ 架构清晰，易于维护和扩展
4. ✅ 为未来功能（取消、暂停）奠定基础

这是 PHP + libui 环境下实现异步 GUI 的最佳实践！

---

**作者**: yangweijie  
**日期**: 2025-12-18  
**版本**: 2.0
