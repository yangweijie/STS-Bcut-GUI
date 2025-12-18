# 基于步骤的进度计算系统

## 概述

新的进度系统基于任务处理的实际步骤来计算进度百分比，提供更精确和平滑的进度反馈。

## 进度计算公式

```
总步骤数 = 文件数量 × 每文件步骤数
当前进度 = (已完成步骤数 / 总步骤数) × 100%
```

## 每个文件的处理步骤

每个文件的处理过程被分解为以下步骤：

| 步骤 | 描述 | 步骤增量 |
|------|------|---------|
| 1 | 准备上传文件 | +1 |
| 2 | 开始上传分片 | +1 |
| 3-N | 上传分片 1/N, 2/N, ... | +1 × N |
| N+1 | 分片上传完成 | +1 |
| N+2 | 提交上传完成 | +1 |
| N+3 | 任务已创建 | +1 |
| N+4 | 任务正在识别中 | +1 × M |
| N+5 | 任务已完成 | +1 |
| N+6 | 正在保存字幕文件 | +1 |
| N+7 | 字幕已导出 | +1 |

**默认预估**: 每个文件 10 个步骤（可根据实际情况调整）

## 实现细节

### 1. App 类中的进度管理

```php
// 进度相关属性
private $currentStep = 0;        // 当前总步骤
private $totalSteps = 0;         // 总步骤数
private $stepsPerFile = 10;      // 每个文件预估步骤数

// 初始化
$this->totalSteps = $this->totalTasks * $this->stepsPerFile;

// 进度回调
$task = new STSTask($index + 1, $this->outputFormat, $file, 
    function($message, $stepIncrement = 1) {
        // 更新步骤进度
        $this->currentStep += $stepIncrement;
        
        // 计算百分比
        $percentage = min(100, (int)(($this->currentStep / $this->totalSteps) * 100));
        ProgressBar::setValue($this->progressBar, $percentage);
        
        // 更新状态标签
        $progressText = sprintf("[%d%%] 文件 %d/%d: %s - %s", 
            $percentage,
            $this->currentTaskIndex, 
            $this->totalTasks, 
            $fileName,
            $message
        );
        Label::setText($this->progressLabel, $progressText);
    }
);
```

### 2. STSTask 类中的步骤追踪

```php
public function onTaskUpdate(string $message, int $stepIncrement = 1): void
{
    $this->tip = $message;
    
    // 调用外部进度回调，传递步骤增量
    if ($this->progressCallback !== null) {
        call_user_func($this->progressCallback, $message, $stepIncrement);
    }
}
```

### 3. BcutAPI 类中的步骤报告

```php
private function updateMessage(string $message, int $stepIncrement = 1): void
{
    if ($this->taskCallback) {
        call_user_func($this->taskCallback, $message, $stepIncrement);
    }
}

// 在关键步骤调用
$this->updateMessage("准备上传文件", 1);
$this->updateMessage("上传分片: 1/2", 1);
$this->updateMessage("上传分片: 2/2", 1);
$this->updateMessage("提交上传完成", 1);
$this->updateMessage("任务已创建", 1);
$this->updateMessage("任务正在识别中", 1);
$this->updateMessage("任务已完成", 1);
```

## 进度显示格式

### 状态标签格式
```
[进度百分比] 文件 当前索引/总数: 文件名 - 当前步骤描述
```

### 示例
```
[15%] 文件 1/3: audio1.mp3 - 上传分片: 1/2
[28%] 文件 1/3: audio1.mp3 - 任务正在识别中
[35%] 文件 1/3: audio1.mp3 - 字幕已导出
[45%] 文件 2/3: audio2.mp3 - 准备上传文件
```

## 优势

### ✅ 精确度
- 基于实际步骤而非文件数量
- 反映真实处理进度

### ✅ 平滑性
- 进度条更新更频繁
- 避免长时间停滞

### ✅ 可视性
- 显示当前正在执行的步骤
- 用户清楚了解处理状态

### ✅ 可扩展性
- 易于添加新步骤
- 可根据文件大小动态调整步骤数

## 步骤增量策略

### 固定增量步骤
- 准备上传: +1
- 创建任务: +1
- 保存文件: +1

### 可变增量步骤
- 上传分片: +1 × 分片数量
- 识别轮询: +1 × 查询次数（限制最大值）

### 零增量步骤
- 任务等待中: +0（不增加进度）
- 错误状态: +0

## 示例：处理单个文件的完整流程

```
步骤  进度  消息
----  ----  ----
0     0%    开始处理
1     10%   准备上传文件
2     20%   开始上传分片
3     30%   上传分片: 1/2
4     40%   上传分片: 2/2
5     50%   分片上传完成
6     60%   提交上传完成
7     70%   任务已创建
8     80%   任务正在识别中
9     90%   任务已完成
10    100%  字幕已导出
```

## 示例：处理多个文件

假设有 3 个文件，每个文件 10 个步骤，总共 30 个步骤：

```
文件1: 步骤 1-10   (0% → 33%)
文件2: 步骤 11-20  (33% → 67%)
文件3: 步骤 21-30  (67% → 100%)
```

## 调优建议

### 1. 动态调整步骤数
根据文件大小和分片数量动态计算：
```php
$stepsPerFile = 6 + $clips + $estimatedQueryCount;
```

### 2. 权重分配
为耗时较长的步骤分配更多权重：
```php
$this->updateMessage("任务正在识别中", 3); // 识别步骤权重更高
```

### 3. 最大进度限制
确保进度不超过 100%：
```php
$percentage = min(100, (int)(($this->currentStep / $this->totalSteps) * 100));
```

## 未来改进

### 1. 自适应步骤计算
```php
// 根据文件大小估算步骤数
$fileSize = filesize($filePath);
$clips = ceil($fileSize / $clipsPerSize);
$stepsPerFile = 6 + $clips + 3; // 6个固定步骤 + 分片数 + 3次查询
```

### 2. 时间估算
```php
// 显示预计剩余时间
$elapsedTime = time() - $startTime;
$avgTimePerStep = $elapsedTime / $this->currentStep;
$remainingSteps = $this->totalSteps - $this->currentStep;
$estimatedTime = $avgTimePerStep * $remainingSteps;
```

### 3. 步骤缓存
```php
// 记录每个步骤的耗时，用于优化预估
$stepTimings = [
    'upload' => 2.5,
    'create_task' => 0.5,
    'query' => 1.0,
];
```

## 总结

基于步骤的进度系统提供了更精确、更平滑的进度反馈，显著提升了用户体验。通过细粒度的步骤追踪，用户可以清楚地了解当前处理状态，避免了长时间等待时的焦虑感。

---

**作者**: yangweijie  
**日期**: 2025-12-18  
**版本**: 1.0
