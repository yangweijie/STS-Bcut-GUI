<?php

namespace Yangweijie\StsBcutGui;

use Kingbes\Libui\App as LibuiApp;
use Kingbes\Libui\Control;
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
    private $progressLabel; // 保存进度标签引用
    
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
        $addButton = Button::create("添加文件");
        Button::onClicked($addButton, function ($btn) {
            $this->addFiles();
        });
        
        // 删除选中项按钮
        $deleteButton = Button::create("删除选中项");
        Button::onClicked($deleteButton, function ($btn) {
            $this->deleteSelectedFiles();
        });
        
        // 开始按钮
        $startButton = Button::create("开始");

        // 进度标签
        $this->progressLabel = Label::create("");
        
        Box::append($topBox, $addButton, 0);
        Box::append($topBox, $deleteButton, 0);
        Box::append($topBox, $startButton, 0);
        Box::append($topBox, $this->progressLabel, 0);
        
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
        
        // 创建文件列表标签
        $fileListLabel = Label::create("文件列表:");
        Box::append($fileBox, $fileListLabel, 0);
        
        // 创建文件表格
        $this->createFileTable($fileBox);
        
        // 添加控件到文件页面
        Box::append($fileBox, $topBox, 0);
        Box::append($fileBox, $formatBox, 0);
        Box::append($fileBox, Separator::createHorizontal(), 0);

        Button::onClicked($startButton, function ($btn) {
            LibuiApp::queueMain(function() {
                $this->startProcessing();
            });
        });
        
        return $fileBox;
    }
    
    private function createFileTable(CData $parent): void
    {
        // 表格模型处理器
        $getTableModelHandler = function() {
            return Table::modelHandler(
                3, // 列数：序号、文件名、进度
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
                    } else if ($column == 2) {
                        // 进度列
                        return Table::createValueStr($this->files[$row]->progress ?? "");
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
        Table::appendTextColumn($this->fileTable, "进度", 2, false);
        
        // 添加表格到父容器
        Box::append($parent, $this->fileTable, 1);
    }
    
    private function updateFileTable(): void
    {
        // 更新表格显示
        // 先删除所有现有行（从后往前删除避免索引问题）
        $rowCount = count($this->files);
        for ($i = $rowCount - 1; $i >= 0; $i--) { 
            Table::modelRowDeleted($this->tableModel, $i);
        }
        
        // 添加新的行
        for ($i = 0; $i < count($this->files); $i++) {
            Table::modelRowInserted($this->tableModel, $i);
        }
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
        
        // 重置所有文件的进度
        foreach ($this->files as $file) {
            $file->progress = "";
        }
        $this->updateFileTable();

        Label::setText($this->progressLabel, "");

        // 创建任务并开始处理
        $this->tasks = [];
        foreach ($this->files as $index => $file) {
            $task = new STSTask($index + 1, $this->outputFormat, $file, $this);
            $this->tasks[] = $task;
        }
        
        // 异步处理所有任务
        $this->processTasksAsync();
    }
    
    private function processTasksAsync(): void
    {
        // 使用单独的线程或异步方式处理任务
        // 这里使用简单的循环模拟异步处理
        $this->processNextTask(0);
    }
    
    private function processNextTask(int $index): void
    {
        if ($index >= count($this->tasks)) {
            // 所有任务处理完成
            // 在进度标签中显示完成信息
            Label::setText($this->progressLabel, "所有文件处理完成");
            return;
        }

        // 更新当前文件进度
        $this->files[$index]->progress = "转换中";
        $this->updateFileTable();
        
        // 更新整体进度
        $progressText = "正在处理: " . $this->files[$index]->fullName;
        Label::setText($this->progressLabel, $progressText);

        // 获取当前任务
        $task = $this->tasks[$index];
        
        // 创建一个闭包来处理任务完成后的回调
        $onTaskComplete = function() use ($index) {
            // 更新当前文件进度为已完成
            $this->files[$index]->progress = "已转换";
            $this->updateFileTable();
            
            // 处理下一个任务
            $this->processNextTask($index + 1);
        };
        
        // 在后台运行任务
        // 注意：这里需要确保STSTask的run方法不会阻塞UI线程
        // 在实际应用中，可能需要使用真正的异步机制
        $this->runTaskInBackground($task, $onTaskComplete);
    }
    
    private function runTaskInBackground(STSTask $task, callable $onComplete): void
    {
        // 在实际应用中，这里应该使用真正的异步机制
        // 例如使用ReactPHP、Swoole或其他异步库
        // 为了简化，我们直接运行任务并调用回调
        $task->run();
        // 使用queueMain确保回调在主线程中执行
        LibuiApp::queueMain($onComplete);
    }
    
    public function run(): void
    {
        // 显示窗口
        Control::show($this->window);
        
        // 运行应用
        LibuiApp::main();
    }
    
    // 公共方法，用于更新进度标签
    public function updateProgressLabel(string $message): void
    {
        if ($this->progressLabel) {
            var_dump('111');
            LibuiApp::queueMain(function() use($message){
                Label::setText($this->progressLabel, $message);
            });
        }
    }
}
