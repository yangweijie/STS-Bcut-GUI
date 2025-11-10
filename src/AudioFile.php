<?php

namespace Yangweijie\StsBcutGui;

class AudioFile
{
    public string $fullName;
    public string $fullPath;
    public bool $isSelected = false;
    
    public function __construct(string $fullPath)
    {
        $this->fullPath = $fullPath;
        $this->fullName = basename($fullPath);
    }
}