<?php

namespace Yangweijie\StsBcutGui;

use Exception;

class BcutAPI
{
    // API端点
    private const API_REQ_UPLOAD = "https://member.bilibili.com/x/bcut/rubick-interface/resource/create";
    private const API_COMMIT_UPLOAD = "https://member.bilibili.com/x/bcut/rubick-interface/resource/create/complete";
    private const API_CREATE_TASK = "https://member.bilibili.com/x/bcut/rubick-interface/task";
    private const API_QUERY_RESULT = "https://member.bilibili.com/x/bcut/rubick-interface/task/result";
    
    // 支持的音频格式
    private array $supportedAudioFormats = [".flac", ".aac", ".m4a", ".mp3", ".wav"];
    
    private string $inBossKey = "";
    private string $resourceId = "";
    private string $uploadId = "";
    private array $uploadUrls = [];
    private int $clipsPerSize = 0;
    private int $clips = 0;
    private array $etags = [];
    private string $downloadUrl = "";
    private string $taskId = "";
    
    private string $soundData = "";
    private string $soundFormat = "";
    private string $soundName = "";
    
    private $taskCallback;
    
    // 状态机相关
    private const STATE_INIT = 0;
    private const STATE_DATA_SET = 1;
    private const STATE_UPLOADED = 2;
    private const STATE_TASK_CREATED = 3;
    private const STATE_QUERYING = 4;
    private const STATE_COMPLETED = 5;
    
    private int $currentState = self::STATE_INIT;
    private ?STSData $result = null;
    private int $queryAttempts = 0;
    private int $maxQueryAttempts = 60; // 最多查询60次（60秒）
    
    public function __construct(?callable $taskCallback = null)
    {
        $this->taskCallback = $taskCallback;
    }
    
    public function setTaskCallback(callable $callback): void
    {
        $this->taskCallback = $callback;
    }
    
    private function updateMessage(string $message, int $stepIncrement = 1): void
    {
        if ($this->taskCallback) {
            call_user_func($this->taskCallback, $message, $stepIncrement);
        }
    }

    /**
     * @throws Exception
     */
    public function setData(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new Exception("文件不存在: " . $filePath);
        }
        
        $this->soundName = basename($filePath);
        $this->soundFormat = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        // 检查是否需要转换格式
        $isNeedConvert = !in_array("." . $this->soundFormat, $this->supportedAudioFormats);
        
        if ($isNeedConvert) {
            $this->updateMessage("非支持音频文件，需要转换格式");
            // 这里应该调用FFMPEG进行转换
            // 暂时直接读取原文件
        }
        
        $this->soundData = file_get_contents($filePath);
    }

    /**
     * 重置状态机
     */
    public function reset(): void
    {
        $this->currentState = self::STATE_INIT;
        $this->result = null;
        $this->queryAttempts = 0;
    }
    
    /**
     * 检查是否完成
     */
    public function isCompleted(): bool
    {
        return $this->currentState === self::STATE_COMPLETED;
    }
    
    /**
     * 获取结果
     */
    public function getResult(): ?STSData
    {
        return $this->result;
    }
    
    /**
     * 处理下一个步骤（非阻塞）
     * @throws Exception
     */
    public function processNextStep(string $filePath): bool
    {
        switch ($this->currentState) {
            case self::STATE_INIT:
                $this->setData($filePath);
                $this->currentState = self::STATE_DATA_SET;
                return true;
                
            case self::STATE_DATA_SET:
                $this->upload();
                $this->currentState = self::STATE_UPLOADED;
                return true;
                
            case self::STATE_UPLOADED:
                $this->createTask();
                $this->currentState = self::STATE_TASK_CREATED;
                return true;
                
            case self::STATE_TASK_CREATED:
            case self::STATE_QUERYING:
                $this->currentState = self::STATE_QUERYING;
                $data = $this->queryResult();
                
                if ($data !== null) {
                    $this->result = $data;
                    $this->currentState = self::STATE_COMPLETED;
                    return true;
                }
                
                $this->queryAttempts++;
                if ($this->queryAttempts >= $this->maxQueryAttempts) {
                    throw new Exception("查询超时，已尝试 {$this->queryAttempts} 次");
                }
                return true;
                
            case self::STATE_COMPLETED:
                return false; // 已完成，无需继续
                
            default:
                throw new Exception("未知状态: " . $this->currentState);
        }
    }
    
    /**
     * 同步运行（兼容旧接口）
     * @throws Exception
     */
    public function run(string $filePath): STSData
    {
        $this->reset();
        
        while (!$this->isCompleted()) {
            $this->processNextStep($filePath);
            
            // 如果在查询状态且未完成，等待1秒
            if ($this->currentState === self::STATE_QUERYING && !$this->isCompleted()) {
                sleep(1);
            }
        }
        
        return $this->getResult();
    }

    /**
     * @throws Exception
     */
    public function upload(): void
    {
        $this->updateMessage("准备上传文件", 1);
        
        // 准备上传数据
        $uploadData = [
            "model_id" => "7",
            "type" => 2,
            "name" => $this->soundName,
            "size" => strlen($this->soundData),
            "ResourceFileType" => $this->soundFormat
        ];
        
        // 发送上传请求
        $response = $this->apiPost(self::API_REQ_UPLOAD, $uploadData);

        if (!isset($response['data'])) {
            throw new Exception("上传请求失败");
        }
        
        $data = $response['data'];
        $this->inBossKey = $data['in_boss_key'] ?? "";
        $this->resourceId = $data['resource_id'] ?? "";
        $this->uploadId = $data['upload_id'] ?? "";
        $this->uploadUrls = $data['upload_urls'] ?? [];
        $this->clipsPerSize = $data['per_size'] ?? 0;
        $this->clips = count($this->uploadUrls);
        
        $this->updateMessage("开始上传分片", 1);
        
        // 上传分片
        $this->uploadParts();
        
        $this->updateMessage("分片上传完成", 1);
        
        // 提交上传
        $this->commitUpload();
    }

    /**
     * @throws Exception
     */
    private function uploadParts(): void
    {
        $this->etags = [];
        
        for ($clip = 0; $clip < $this->clips; $clip++) {
            $startRange = $clip * $this->clipsPerSize;
            $size = min(strlen($this->soundData) - $startRange, $this->clipsPerSize);
            
            // 提取分片数据
            $partData = substr($this->soundData, $startRange, $size);
            
            // 上传分片
            $response = $this->apiPut($this->uploadUrls[$clip], $partData);
            
            if ($response !== false) {
                // 解析ETag
                // 注意：这里简化处理，实际应该从响应头中获取ETag
                $etag = md5($partData); // 临时使用MD5作为ETag
                $this->etags[] = $etag;
                $this->updateMessage("上传分片: " . ($clip + 1) . "/" . $this->clips, 1);
            }
        }
    }

    /**
     * @throws Exception
     */
    private function commitUpload(): void
    {
        $commitData = [
            "model_id" => "7",
            "InBossKey" => $this->inBossKey,
            "ResourceId" => $this->resourceId,
            "Etags" => implode(",", $this->etags),
            "UploadId" => $this->uploadId
        ];
        
        $response = $this->apiPost(self::API_COMMIT_UPLOAD, $commitData);
        
        if (!isset($response['data'])) {
            throw new Exception("提交上传失败");
        }
        
        $this->downloadUrl = $response['data']['download_url'] ?? "";
        $this->updateMessage("提交上传完成", 1);
    }

    /**
     * @throws Exception
     */
    public function createTask(): void
    {
        $taskData = [
            "model_id" => "7",
            "resource" => $this->downloadUrl
        ];
        
        $response = $this->apiPost(self::API_CREATE_TASK, $taskData);
        
        if (!isset($response['data'])) {
            throw new Exception("创建任务失败");
        }
        
        $this->taskId = $response['data']['task_id'] ?? "";
        $this->updateMessage("任务已创建", 1);
    }

    /**
     * @throws Exception
     */
    public function queryResult(): ?STSData
    {
        $params = [
            "task_id" => $this->taskId,
            "model_id" => "7"
        ];
        
        $response = $this->apiGet(self::API_QUERY_RESULT, $params);
        
        if (!isset($response['data'])) {
            throw new Exception("查询结果失败");
        }
        
        $data = $response['data'];
        $state = $data['state'] ?? 0;
        
        switch ($state) {
            case 4: // COMLETE
                $this->updateMessage("任务已完成", 1);
                return new STSData($data['result'] ?? "");
                
            case 0: // WAITING
                $this->updateMessage("任务等待中", 0);
                break;
                
            case 1: // RUNNING
                $this->updateMessage("任务正在识别中", 1);
                break;
                
            case 3: // ERROR
                throw new Exception("任务错误");
                
            default:
                throw new Exception("未知任务状态: " . $state);
        }
        
        return null;
    }

    /**
     * @throws Exception
     */
    private function apiPost(string $url, array $data): array
    {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_error($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception("HTTP请求错误: " . $error);
        }
        
        curl_close($ch);
        
        if ($httpCode >= 400) {
            throw new Exception("HTTP错误: " . $httpCode);
        }
        
        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON解析错误: " . json_last_error_msg());
        }
        
        return $result;
    }

    /**
     * @throws Exception
     */
    private function apiPut(string $url, string $data): bool
    {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => "PUT",
            CURLOPT_POSTFIELDS => $data,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_error($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception("HTTP请求错误: " . $error);
        }
        
        curl_close($ch);
        
        return $httpCode >= 200 && $httpCode < 300;
    }

    /**
     * @throws Exception
     */
    private function apiGet(string $url, array $params): array
    {
        // 构建带参数的URL
        $query = http_build_query($params);
        $fullUrl = $url . ($query ? "?" . $query : "");
        
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $fullUrl,
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_error($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception("HTTP请求错误: " . $error);
        }
        
        curl_close($ch);
        
        if ($httpCode >= 400) {
            throw new Exception("HTTP错误: " . $httpCode);
        }
        
        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON解析错误: " . json_last_error_msg());
        }
        
        return $result;
    }
}