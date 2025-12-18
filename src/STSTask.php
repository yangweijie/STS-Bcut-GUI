<?php

namespace Yangweijie\StsBcutGui;

use Exception;

class STSTask
{
    private int $taskNumber;
    private string $statusColor = "blue";
    private string $tip = "等待识别中...";
    private bool $showProgressBar = true;
    private bool $showIcon = false;
    private string $iconKind = "success";
    
    private AudioFile $audioFile;
    private int $outputFormat;
    private $progressCallback;
    
    // 异步处理相关
    private ?BcutAPI $bcutAPI = null;
    private bool $isProcessing = false;
    private bool $isCompleted = false;
    private bool $isSuccess = false;
    
    public function __construct(int $number, int $outputFormat, AudioFile $audioFile, ?callable $progressCallback = null)
    {
        $this->taskNumber = $number;
        $this->outputFormat = $outputFormat;
        $this->audioFile = $audioFile;
        $this->progressCallback = $progressCallback;
    }
    
    /**
     * 重置任务状态
     */
    public function reset(): void
    {
        $this->bcutAPI = null;
        $this->isProcessing = false;
        $this->isCompleted = false;
        $this->isSuccess = false;
    }
    
    /**
     * 检查任务是否完成
     */
    public function isTaskCompleted(): bool
    {
        return $this->isCompleted;
    }
    
    /**
     * 检查任务是否成功
     */
    public function isTaskSuccess(): bool
    {
        return $this->isSuccess;
    }
    
    /**
     * 处理下一个步骤（非阻塞）
     */
    public function processNextStep(): bool
    {
        try {
            // 初始化 API
            if ($this->bcutAPI === null) {
                $this->bcutAPI = new BcutAPI([$this, 'onTaskUpdate']);
                $this->isProcessing = true;
            }
            
            // 检查 API 是否完成
            if ($this->bcutAPI->isCompleted()) {
                // 保存结果
                $data = $this->bcutAPI->getResult();
                $this->onTaskUpdate("正在保存字幕文件", 1);
                
                $outputPath = $this->getOutputPath();
                $content = $this->formatOutput($data);
                file_put_contents($outputPath, $content);
                
                // 标记完成
                $this->statusColor = "green";
                $this->tip = "字幕已导出";
                $this->showProgressBar = false;
                $this->showIcon = true;
                $this->isCompleted = true;
                $this->isSuccess = true;
                
                $this->onTaskUpdate("字幕已导出", 1);
                return false; // 无需继续处理
            }
            
            // 处理下一步
            $this->bcutAPI->processNextStep($this->audioFile->fullPath);
            return true; // 需要继续处理
            
        } catch (Exception $e) {
            $this->statusColor = "red";
            $this->tip = "错误: " . $e->getMessage();
            $this->showProgressBar = false;
            $this->showIcon = true;
            $this->iconKind = "error";
            $this->isCompleted = true;
            $this->isSuccess = false;
            
            $this->onTaskUpdate("错误: " . $e->getMessage(), 0);
            return false; // 停止处理
        }
    }
    
    public function run(): bool
    {
        try {
            $bcutAPI = new BcutAPI([$this, 'onTaskUpdate']);
            $data = $bcutAPI->run($this->audioFile->fullPath);
            
            // 保存结果到文件
            $this->onTaskUpdate("正在保存字幕文件", 1);
            $outputPath = $this->getOutputPath();
            $content = $this->formatOutput($data);
            
            file_put_contents($outputPath, $content);
            
            // 更新状态
            $this->statusColor = "green";
            $this->tip = "字幕已导出";
            $this->showProgressBar = false;
            $this->showIcon = true;
            
            $this->onTaskUpdate("字幕已导出", 1);
            
            return true;
        } catch (Exception $e) {
            $this->statusColor = "red";
            $this->tip = "错误: " . $e->getMessage();
            $this->showProgressBar = false;
            $this->showIcon = true;
            $this->iconKind = "error";
            
            $this->onTaskUpdate("错误: " . $e->getMessage(), 0);
            
            return false;
        }
    }
    
    public function onTaskUpdate(string $message, int $stepIncrement = 1): void
    {
        $this->tip = $message;
        
        // 调用外部进度回调
        if ($this->progressCallback !== null) {
            call_user_func($this->progressCallback, $message, $stepIncrement);
        }
        
        // 调试输出
        echo "任务 #{$this->taskNumber}: $message\n";
    }
    
    private function getOutputPath(): string
    {
        $pathInfo = pathinfo($this->audioFile->fullPath);
        $dir = $pathInfo['dirname'];
        $filename = $pathInfo['filename'];
        
        switch ($this->outputFormat) {
            case 1: // lrc
                return $dir . DIRECTORY_SEPARATOR . $filename . ".lrc";
            case 2: // txt
                return $dir . DIRECTORY_SEPARATOR . $filename . ".txt";
            case 0: // srt
            default:
                return $dir . DIRECTORY_SEPARATOR . $filename . ".srt";
        }
    }
    
    private function formatOutput(STSData $data): string
    {
        switch ($this->outputFormat) {
            case 1: // lrc
                return $data->toLrc();
            case 2: // txt
                return $data->toTxt();
            case 0: // srt
            default:
                return $data->toSrt();
        }
    }
    
    // Getter methods for UI
    public function getTaskNumber(): int
    {
        return $this->taskNumber;
    }
    
    public function getStatusColor(): string
    {
        return $this->statusColor;
    }
    
    public function getTip(): string
    {
        return $this->tip;
    }
    
    public function showProgressBar(): bool
    {
        return $this->showProgressBar;
    }
    
    public function showIcon(): bool
    {
        return $this->showIcon;
    }
    
    public function getIconKind(): string
    {
        return $this->iconKind;
    }
}