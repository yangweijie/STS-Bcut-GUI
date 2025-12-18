<?php

namespace Yangweijie\StsBcutGui;

use Kingbes\Libui\App as LibuiApp;
use Kingbes\Libui\Window;
use Kingbes\Libui\Box;
use Kingbes\Libui\Button;
use Kingbes\Libui\Label;
use Kingbes\Libui\Combobox;
use Kingbes\Libui\Checkbox;
use Kingbes\Libui\Tab;
use Kingbes\Libui\Table;
use Kingbes\Libui\TableValueType;
use Kingbes\Libui\Group;
use Kingbes\Libui\Separator;
use Kingbes\Libui\ProgressBar;
use Kingbes\Libui\Control;
use FFI\CData;

class App
{
    private $window;
    private $files = [];
    private $outputFormat = 0; // 0=srt, 1=lrc, 2=txt
    private $tasks = [];
    private $config;
    private $tab; // 保存标签页引用
    private $fileTabPage; // 保存文件标签页引用
    private $fileTable; // 保存文件表格引用
    private $tableModel; // 保存表格模型引用
    private $progressBar; // 进度条
    private $progressLabel; // 进度标签
    private $currentTaskIndex = 0; // 当前任务索引
    private $totalTasks = 0; // 总任务数
    
    // 异步任务处理相关
    private $isProcessing = false; // 是否正在处理任务
    private $taskQueue = []; // 任务队列
    private $currentTask = null; // 当前正在处理的任务
    private $startButton; // 开始按钮引用
    private $addButton; // 添加按钮引用
    private $deleteButton; // 删除按钮引用
    private $successCount = 0; // 成功计数
    private $failCount = 0; // 失败计数
    
    // 进度步骤定义（每个文件的处理步骤）
    private const STEP_PREPARE = 1;      // 准备上传
    private const STEP_UPLOAD_PARTS = 2; // 上传分片（可能多个）
    private const STEP_COMMIT = 3;       // 提交上传
    private const STEP_CREATE_TASK = 4;  // 创建任务
    private const STEP_QUERY = 5;        // 查询结果（可能多次）
    private const STEP_COMPLETE = 6;     // 完成
    
    private $currentStep = 0;        // 当前总步骤
    private $totalSteps = 0;         // 总步骤数
    private $stepsPerFile = 10;      // 每个文件预估步骤数
    
    public function __construct()
    {
        // 初始化UI
        LibuiApp::init();
        
        // 加载配置
        $this->config = Config::load();
        
        // 创建主窗口
        $this->window = Window::create("STS-Bcut - 语音转字幕工具", 800, 600, 1);
        Window::setMargined($this->window, 1);
        
        // 设置窗口关闭事件
        Window::onClosing($this->window, function ($window) {
            // 保存配置
            $this->config->save();
            LibuiApp::quit();
            return 1;
        });
        
        // 创建界面
        $this->createUI();
    }
    
    private function createUI(): void
    {
        // 创建主容器
        $mainBox = Box::newVerticalBox();
        Box::setPadded($mainBox, 1);
        
        // 创建标签页面板
        $this->tab = Tab::create();
        
        // 创建文件操作页面
        $this->fileTabPage = $this->createFilePage();
        Tab::append($this->tab, "文件", $this->fileTabPage);
        
        // 创建设置页面
        $settingsBox = $this->createSettingsPage();
        Tab::append($this->tab, "设置", $settingsBox);
        
        // 创建关于页面
        $aboutBox = $this->createAboutPage();
        Tab::append($this->tab, "关于", $aboutBox);
        
        // 将标签页面板添加到主容器
        Box::append($mainBox, $this->tab, 1);
        
        // 设置窗口内容
        Window::setChild($this->window, $mainBox);
    }
    
    private function createFilePage(): CData
    {
        $fileBox = Box::newVerticalBox();
        Box::setPadded($fileBox, 1);
        
        // 创建顶部按钮区域
        $topBox = Box::newHorizontalBox();
        Box::setPadded($topBox, 1);
        
        // 添加文件按钮
        $this->addButton = Button::create("添加文件");
        Button::onClicked($this->addButton, function ($btn) {
            $this->addFiles();
        });
        
        // 删除选中项按钮
        $this->deleteButton = Button::create("删除选中项");
        Button::onClicked($this->deleteButton, function ($btn) {
            $this->deleteSelectedFiles();
        });
        
        // 开始按钮
        $this->startButton = Button::create("开始");
        Button::onClicked($this->startButton, function ($btn) {
            $this->startProcessing();
        });
        
        Box::append($topBox, $this->addButton, 0);
        Box::append($topBox, $this->deleteButton, 0);
        Box::append($topBox, $this->startButton, 0);
        
        // 创建输出格式选择
        $formatLabel = Label::create("输出格式:");
        $formatCombo = Combobox::create();
        Combobox::append($formatCombo, "srt");
        Combobox::append($formatCombo, "lrc");
        Combobox::append($formatCombo, "txt");
        Combobox::setSelected($formatCombo, $this->outputFormat);
        
        Combobox::onSelected($formatCombo, function ($combo) {
            $this->outputFormat = Combobox::selected($combo);
        });
        
        $formatBox = Box::newHorizontalBox();
        Box::setPadded($formatBox, 1);
        Box::append($formatBox, $formatLabel, 0);
        Box::append($formatBox, $formatCombo, 1);
        
        // 添加控件到文件页面（按正确顺序）
        Box::append($fileBox, $topBox, 0);
        Box::append($fileBox, $formatBox, 0);
        Box::append($fileBox, Separator::createHorizontal(), 0);
        
        // 创建文件列表标签
        $fileListLabel = Label::create("文件列表:");
        Box::append($fileBox, $fileListLabel, 0);
        
        // 创建文件表格
        $this->createFileTable($fileBox);
        
        // 添加分隔线
        Box::append($fileBox, Separator::createHorizontal(), 0);
        
        // 创建进度显示区域
        $this->progressLabel = Label::create("就绪");
        Box::append($fileBox, $this->progressLabel, 0);
        
        // 创建进度条
        $this->progressBar = ProgressBar::create();
        ProgressBar::setValue($this->progressBar, 0);
        Box::append($fileBox, $this->progressBar, 0);
        
        return $fileBox;
    }
    
    private function createFileTable(CData $parent): void
    {
        // 表格模型处理器
        $getTableModelHandler = function() {
            return Table::modelHandler(
                2, // 列数：序号、文件名
                TableValueType::String, // 列类型
                count($this->files), // 行数
                function ($handler, $row, $column) { // 单元格值获取回调
                    // 检查行索引是否有效
                    if ($row >= count($this->files)) {
                        return Table::createValueStr("");
                    }
                    
                    if ($column == 0) {
                        // 序号列
                        return Table::createValueStr((string)($row + 1));
                    } else if ($column == 1) {
                        // 文件名列
                        return Table::createValueStr($this->files[$row]->fullName ?? "");
                    }
                    return Table::createValueStr("");
                },
                null // 不需要设置回调
            );
        };
        
        // 创建表格模型
        $this->tableModel = Table::createModel($getTableModelHandler());
        
        // 创建表格
        $this->fileTable = Table::create($this->tableModel, -1);
        
        // 表格追加文本列
        Table::appendTextColumn($this->fileTable, "序号", 0, false);
        Table::appendTextColumn($this->fileTable, "文件名", 1, false);
        
        // 添加表格到父容器
        Box::append($parent, $this->fileTable, 1);
    }
    
    private function updateFileTable(): void
    {
        if (!isset($this->tableModel) || !isset($this->fileTable)) {
            return;
        }
        
        static $lastFileCount = 0;
        $currentFileCount = count($this->files);
        
        if ($currentFileCount > $lastFileCount) {
            // 新增文件：只插入新增的行
            for ($i = $lastFileCount; $i < $currentFileCount; $i++) {
                Table::modelRowInserted($this->tableModel, $i);
            }
        } elseif ($currentFileCount < $lastFileCount) {
            // 删除文件：从后往前删除
            for ($i = $lastFileCount - 1; $i >= $currentFileCount; $i--) {
                Table::modelRowDeleted($this->tableModel, $i);
            }
        } else {
            // 文件数量相同，可能是内容变化，刷新所有行
            for ($i = 0; $i < $currentFileCount; $i++) {
                Table::modelRowChanged($this->tableModel, $i);
            }
        }
        
        $lastFileCount = $currentFileCount;
    }
    
    private function createSettingsPage(): CData
    {
        $settingsBox = Box::newVerticalBox();
        Box::setPadded($settingsBox, 1);
        
        // 创建设置组
        $settingsGroup = Group::create("设置");
        Group::setMargined($settingsGroup, 1);
        
        $groupBox = Box::newVerticalBox();
        Box::setPadded($groupBox, 1);
        
        // 保存转换后的音频文件选项
        $saveAudioCheckbox = Checkbox::create("保存转换后的音频文件");
        Checkbox::setChecked($saveAudioCheckbox, $this->config->saveConvertedAudio ? 1 : 0);
        
        Checkbox::onToggled($saveAudioCheckbox, function ($checkbox) {
            $this->config->saveConvertedAudio = Checkbox::checked($checkbox) ? true : false;
        });
        
        Box::append($groupBox, $saveAudioCheckbox, 0);
        
        Group::setChild($settingsGroup, $groupBox);
        Box::append($settingsBox, $settingsGroup, 0);
        
        return $settingsBox;
    }
    
    private function createAboutPage(): CData
    {
        $aboutBox = Box::newVerticalBox();
        Box::setPadded($aboutBox, 1);
        
        $titleLabel = Label::create("STS-Bcut - 语音转字幕工具");
        $versionLabel = Label::create("版本: 1.0.0");
        $descLabel = Label::create("使用必剪API进行语音转字幕");
        $copyrightLabel = Label::create("Copyright © 2023-2024");
        $sourceLabel = Label::create("项目基于 Forgot-Dream 的 STS-Bcut 项目");
        
        Box::append($aboutBox, $titleLabel, 0);
        Box::append($aboutBox, $versionLabel, 0);
        Box::append($aboutBox, $descLabel, 0);
        Box::append($aboutBox, $copyrightLabel, 0);
        Box::append($aboutBox, $sourceLabel, 0);
        
        return $aboutBox;
    }
    
    private function addFiles(): void
    {
        // 打开文件选择对话框
        $filePath = Window::openFile($this->window);
        if ($filePath !== '') {
            if (file_exists($filePath)) {
                $audioFile = new AudioFile($filePath);
                $this->files[] = $audioFile;
                // 更新文件表格显示
                $this->updateFileTable();
            } else {
                Window::msgBox($this->window, "错误", "文件不存在: " . $filePath);
            }
        }
    }
    
    private function deleteSelectedFiles(): void
    {
        if (empty($this->files)) {
            return;
        }
        
        // 在实际应用中，这里应该让用户选择要删除的文件
        // 为了简化，我们删除所有文件
        $this->files = [];
        
        // 更新文件表格显示
        $this->updateFileTable();
    }
    
    private function startProcessing(): void
    {
        if (empty($this->files)) {
            Window::msgBox($this->window, "提示", "请先添加要处理的文件");
            return;
        }
        
        if ($this->isProcessing) {
            Window::msgBox($this->window, "提示", "任务正在处理中，请稍候...");
            return;
        }
        
        // 初始化任务队列和状态
        $this->isProcessing = true;
        $this->taskQueue = [];
        $this->totalTasks = count($this->files);
        $this->currentTaskIndex = 0;
        $this->successCount = 0;
        $this->failCount = 0;
        
        // 初始化基于步骤的进度
        $this->currentStep = 0;
        $this->totalSteps = $this->totalTasks * $this->stepsPerFile;
        
        // 创建任务队列
        foreach ($this->files as $index => $file) {
            $task = new STSTask($index + 1, $this->outputFormat, $file, function($message, $stepIncrement = 1) {
                // 更新步骤进度
                $this->currentStep += $stepIncrement;
                
                // 计算百分比
                $percentage = min(100, (int)(($this->currentStep / $this->totalSteps) * 100));
                ProgressBar::setValue($this->progressBar, $percentage);
                
                // 更新任务状态信息
                if ($this->currentTaskIndex > 0 && $this->currentTaskIndex <= count($this->files)) {
                    $progressText = sprintf("[%d%%] 文件 %d/%d: %s - %s", 
                        $percentage,
                        $this->currentTaskIndex, 
                        $this->totalTasks, 
                        $this->files[$this->currentTaskIndex - 1]->fullName,
                        $message
                    );
                    Label::setText($this->progressLabel, $progressText);
                }
            });
            $this->taskQueue[] = $task;
        }
        
        // 禁用操作按钮
        Control::disable($this->addButton);
        Control::disable($this->deleteButton);
        Control::disable($this->startButton);
        
        // 重置进度条
        ProgressBar::setValue($this->progressBar, 0);
        Label::setText($this->progressLabel, "开始处理任务...");
        
        // 开始处理第一个任务
        $this->processNextTask();
    }
    
    private function processNextTask(): void
    {
        // 检查是否还有任务
        if (empty($this->taskQueue)) {
            $this->onAllTasksComplete();
            return;
        }
        
        // 取出下一个任务
        $this->currentTask = array_shift($this->taskQueue);
        $this->currentTaskIndex++;
        
        // 重置任务状态
        $this->currentTask->reset();
        
        // 启动定时器处理任务步骤
        $this->scheduleTaskStep();
    }
    
    private function scheduleTaskStep(): void
    {
        // 使用 queueMain 调度下一个步骤
        LibuiApp::queueMain(function() {
            $this->processTaskStep();
        });
    }
    
    private function processTaskStep(): void
    {
        if ($this->currentTask === null) {
            return;
        }
        
        try {
            // 处理当前任务的下一个步骤
            $needsContinue = $this->currentTask->processNextStep();
            
            if ($needsContinue) {
                // 需要继续处理，调度下一个步骤（100ms 后）
                $this->scheduleTaskStep();
            } else {
                // 当前任务完成，统计结果
                if ($this->currentTask->isTaskSuccess()) {
                    $this->successCount++;
                } else {
                    $this->failCount++;
                }
                
                // 处理下一个任务
                $this->currentTask = null;
                $this->processNextTask();
            }
        } catch (\Exception $e) {
            $this->failCount++;
            echo "任务执行错误: " . $e->getMessage() . "\n";
            
            // 处理下一个任务
            $this->currentTask = null;
            $this->processNextTask();
        }
    }
    
    private function onAllTasksComplete(): void
    {
        // 完成后显示结果
        $resultText = sprintf("处理完成！成功: %d, 失败: %d", 
            $this->successCount, 
            $this->failCount
        );
        Label::setText($this->progressLabel, $resultText);
        ProgressBar::setValue($this->progressBar, 100);
        
        // 启用操作按钮
        Control::enable($this->addButton);
        Control::enable($this->deleteButton);
        Control::enable($this->startButton);
        
        // 重置处理状态
        $this->isProcessing = false;
        
        // 显示完成对话框
        Window::msgBox($this->window, "完成", $resultText);
    }
    
    public function run(): void
    {
        // 显示窗口
        \Kingbes\Libui\Control::show($this->window);
        
        // 运行应用
        LibuiApp::main();
    }
}
