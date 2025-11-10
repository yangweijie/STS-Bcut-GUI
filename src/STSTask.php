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
    
    public function __construct(int $number, int $outputFormat, AudioFile $audioFile)
    {
        $this->taskNumber = $number;
        $this->outputFormat = $outputFormat;
        $this->audioFile = $audioFile;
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
        // 在GUI中更新显示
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