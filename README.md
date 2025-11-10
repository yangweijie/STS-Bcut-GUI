# STS-Bcut GUI

STS-Bcut GUI 是一个基于 PHP 和 libui 的图形界面应用，用于将音频/视频文件转换为字幕文件。它使用必剪API进行语音识别。

## 功能特性

- 图形界面操作
- 支持多种音频格式（flac, aac, m4a, mp3, wav）
- 支持视频文件自动提取音频（需要 FFmpeg）
- 支持三种输出格式：srt、lrc、txt
- 批量文件处理
- 配置保存功能

## 环境要求

- PHP 8.0 或更高版本
- 启用 FFI 扩展
- Composer 依赖管理器
- FFmpeg（用于视频文件处理，可选）

## 安装

1. 克隆项目：
   ```bash
   git clone <repository-url>
   cd STS-Bcut-GUI
   ```

2. 安装依赖：
   ```bash
   composer install
   ```

## 使用方法

运行应用：
```bash
php src/main.php
```

## 界面说明

### 文件标签页
- **添加文件**：选择要转换的音频或视频文件，添加后会自动显示在文件列表表格中
- **删除选中项**：删除已选择的文件，文件列表表格会自动更新
- **开始**：启动转换任务
- **输出格式**：选择字幕输出格式（srt/lrc/txt）
- **文件列表**：以表格形式显示已添加的文件，支持动态更新

### 设置标签页
- **保存转换后的音频文件**：是否保存从视频中提取的音频文件

### 关于标签页
- 显示应用信息和版权说明

## 支持的文件格式

### 音频格式
- FLAC (.flac)
- AAC (.aac)
- M4A (.m4a)
- MP3 (.mp3)
- WAV (.wav)

### 视频格式
- 支持所有常见视频格式（需要 FFmpeg 进行音频提取）

## 输出格式

1. **SRT**：标准字幕格式
2. **LRC**：歌词格式
3. **TXT**：纯文本格式

## 开发文档

详细的技术实现说明请参阅 [DEVELOPMENT_SUMMARY.md](DEVELOPMENT_SUMMARY.md)。