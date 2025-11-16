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
    private App $app; // 保存App实例引用
    
    public function __construct(int $number, int $outputFormat, AudioFile $audioFile, App $app)
    {
        $this->taskNumber = $number;
        $this->outputFormat = $outputFormat;
        $this->audioFile = $audioFile;
        $this->app = $app;
    }
    
    public function run(): bool
    {
        try {
            $bcutAPI = new BcutAPI([$this, 'onTaskUpdate']);
            $data = $bcutAPI->run($this->audioFile->fullPath);
            
            // 保存结果到文件
            $outputPath = $this->getOutputPath();
            $content = $this->formatOutput($data);
            
            file_put_contents($outputPath, $content);
            
            // 更新状态
            $this->statusColor = "green";
            $this->tip = "字幕已导出";
            $this->showProgressBar = false;
            $this->showIcon = true;
            
            return true;
        } catch (Exception $e) {
            $this->statusColor = "red";
            $this->tip = "错误: " . $e->getMessage();
            $this->showProgressBar = false;
            $this->showIcon = true;
            $this->iconKind = "error";
            
            return false;
        }
    }
    
    public function onTaskUpdate(string $message): void
    {
        $this->tip = $message;
        // 更新AudioFile对象的进度信息
        $this->audioFile->progress = $message;
        
        // 使用queueMain在主线程中更新UI
        \Kingbes\Libui\App::queueMain(function() use ($message) {
            // 在GUI中更新显示
            $msg = "任务 #{$this->taskNumber}: $message";
            echo $msg. "\n";
            // 更新App的progressLabel
            $this->app->updateProgressLabel($msg);
        });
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