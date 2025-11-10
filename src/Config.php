<?php

namespace Yangweijie\StsBcutGui;

class Config
{
    public bool $saveConvertedAudio = false;
    
    public static function getConfigPath(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . "sts-bcut-config.json";
    }
    
    public static function load(): Config
    {
        $config = new Config();
        $configPath = self::getConfigPath();
        
        if (file_exists($configPath)) {
            $json = file_get_contents($configPath);
            $data = json_decode($json, true);
            
            if (json_last_error() === JSON_ERROR_NONE) {
                $config->saveConvertedAudio = $data['saveConvertedAudio'] ?? false;
            }
        }
        
        return $config;
    }
    
    public function save(): void
    {
        $configPath = self::getConfigPath();
        $data = [
            'saveConvertedAudio' => $this->saveConvertedAudio
        ];
        
        file_put_contents($configPath, json_encode($data, JSON_PRETTY_PRINT));
    }
}