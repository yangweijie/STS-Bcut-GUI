# IFLOW.md - STS-Bcut GUI 项目上下文

## 1. 项目概述

这是一个使用 PHP 和 kingbes/libui 库开发的图形界面应用程序，名为 STS-Bcut GUI。其主要功能是将音频或视频文件转换为字幕文件（SRT、LRC、TXT格式）。它通过调用必剪（Bilibili Cut）的API来实现语音识别功能。

## 2. 核心技术栈

- **语言**: PHP 8.0 或更高版本
- **GUI库**: kingbes/libui (基于 FFI 调用原生 libui)
- **依赖管理**: Composer
- **API**: 必剪语音识别 API
- **可选依赖**: FFmpeg (用于从视频文件中提取音频)

## 3. 项目结构

```
STS-Bcut-GUI/
├── src/                     # 核心源代码目录
│   ├── App.php              # 主应用类，负责GUI界面和交互逻辑
│   ├── Config.php           # 配置管理类
│   ├── AudioFile.php        # 音频文件数据模型
│   ├── STSTask.php          # 单个文件转换任务管理类
│   ├── STSData.php          # 语音识别结果数据处理类
│   ├── BcutAPI.php          # 必剪API接口封装类
│   └── main.php             # 应用入口文件
├── vendor/                  # Composer依赖库
├── composer.json            # Composer配置文件
├── sts-bcut-config.json     # 应用配置文件
├── README.md                # 项目说明文档
└── DEVELOPMENT_SUMMARY.md   # 开发总结文档
```

## 4. 核心组件说明

### 4.1 App类 (`src/App.php`)
这是应用的核心类，负责创建和管理整个图形用户界面。
- 使用 kingbes/libui 库构建窗口、标签页、按钮、表格等GUI元素。
- 管理文件列表、用户交互事件（如添加文件、删除文件、开始转换）。
- 协调其他组件（如Config、STSTask）的工作。

### 4.2 BcutAPI类 (`src/BcutAPI.php`)
负责与必剪的语音识别API进行交互。
- 处理文件上传、任务创建、结果查询等API调用。
- 封装了API的认证和错误处理逻辑。

### 4.3 STSTask类 (`src/STSTask.php`)
管理单个文件的转换任务。
- 使用BcutAPI执行具体的语音识别操作。
- 根据用户选择的输出格式，将识别结果保存为SRT、LRC或TXT文件。

### 4.4 其他辅助类
- **Config类** (`src/Config.php`): 管理用户配置（如是否保存转换后的音频文件）。
- **AudioFile类** (`src/AudioFile.php`): 表示一个音频文件对象。
- **STSData类** (`src/STSData.php`): 处理语音识别返回的数据，并支持导出为不同字幕格式。

## 5. 构建和运行

### 5.1 环境准备
1. 安装 PHP 8.0 或更高版本，并确保启用了 FFI 扩展。
2. 安装 Composer 依赖管理器。
3. (可选) 安装 FFmpeg 以支持视频文件处理。

### 5.2 安装依赖
在项目根目录下执行：
```bash
composer install
```

### 5.3 运行应用
在项目根目录下执行：
```bash
php src/main.php
```

## 6. 开发约定

### 6.1 代码规范
- 遵循 PSR-4 自动加载规范。
- 使用 PHP 命名空间组织代码。
- 类名使用大写字母开头的驼峰命名法。

### 6.2 错误处理
- 使用 try-catch 块捕获和处理异常。
- 在 `main.php` 中启用了详细的错误报告和日志记录。

### 6.3 依赖管理
- 所有外部依赖通过 Composer 管理。
- 核心GUI功能依赖于 kingbes/libui 库。