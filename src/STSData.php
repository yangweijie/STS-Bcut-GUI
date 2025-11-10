<?php

namespace Yangweijie\StsBcutGui;

class STSData
{
    public array $utterances = [];
    public string $version = "";
    
    public function __construct(string $jsonResult = "")
    {
        if ($jsonResult) {
            $data = json_decode($jsonResult, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $this->utterances = $data['utterances'] ?? [];
                $this->version = $data['version'] ?? "";
            }
        }
    }
    
    public function hasData(): bool
    {
        return count($this->utterances) > 0;
    }
    
    public function toTxt(): string
    {
        $lines = [];
        foreach ($this->utterances as $utterance) {
            $lines[] = $utterance['transcript'] ?? "";
        }
        return implode("\n", $lines);
    }
    
    public function toSrt(): string
    {
        $srt = [];
        foreach ($this->utterances as $index => $utterance) {
            $startTime = $utterance['start_time'] ?? 0;
            $endTime = $utterance['end_time'] ?? 0;
            $transcript = $utterance['transcript'] ?? "";
            
            $srt[] = ($index + 1);
            $srt[] = $this->formatSrtTime($startTime) . " --> " . $this->formatSrtTime($endTime);
            $srt[] = $transcript;
            $srt[] = ""; // 空行
        }
        return implode("\n", $srt);
    }
    
    public function toLrc(): string
    {
        $lrc = [];
        foreach ($this->utterances as $utterance) {
            $startTime = $utterance['start_time'] ?? 0;
            $transcript = $utterance['transcript'] ?? "";
            
            $lrc[] = "[" . $this->formatLrcTime($startTime) . "]" . $transcript;
        }
        return implode("\n", $lrc);
    }
    
    private function formatSrtTime(int $timeMs): string
    {
        $hours = floor($timeMs / 3600000);
        $minutes = floor(($timeMs % 3600000) / 60000);
        $seconds = floor(($timeMs % 60000) / 1000);
        $milliseconds = $timeMs % 1000;
        
        return sprintf("%02d:%02d:%02d,%03d", $hours, $minutes, $seconds, $milliseconds);
    }
    
    private function formatLrcTime(int $timeMs): string
    {
        $minutes = floor($timeMs / 60000);
        $seconds = floor(($timeMs % 60000) / 1000);
        $centiseconds = floor(($timeMs % 1000) / 10);
        
        return sprintf("%02d:%02d.%02d", $minutes, $seconds, $centiseconds);
    }
}