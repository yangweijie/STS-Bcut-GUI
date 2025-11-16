<?php

namespace Yangweijie\StsBcutGui;

class AudioFile
{
    public string $fullName;
    public string $fullPath;
    public bool $isSelected = false;
    public string $progress = ""; // 进度信息
    
    public function __construct(string $fullPath)
    {
        $this->fullPath = $fullPath;
        $this->fullName = basename($fullPath);
    }
}