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
        Button::onClicked($startButton, function ($btn) {
            $this->startProcessing();
        });
        
        Box::append($topBox, $addButton, 0);
        Box::append($topBox, $deleteButton, 0);
        Box::append($topBox, $startButton, 0);
        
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
        
        // 创建任务并开始处理
        $this->tasks = [];
        foreach ($this->files as $index => $file) {
            $task = new STSTask($index + 1, $this->outputFormat, $file);
            $this->tasks[] = $task;
        }
        
        // 在实际应用中，这里应该显示进度条并异步处理任务
        // 为了简化，我们同步处理第一个任务
        if (!empty($this->tasks)) {
            $task = $this->tasks[0];
            $success = $task->run();
            if ($success) {
                Window::msgBox($this->window, "成功", "文件处理完成");
            } else {
                Window::msgBox($this->window, "错误", "文件处理失败");
            }
        }
    }
    
    public function run(): void
    {
        // 显示窗口
        \Kingbes\Libui\Control::show($this->window);
        
        // 运行应用
        LibuiApp::main();
    }
}
