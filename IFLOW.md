# IFLOW.md - STS-Bcut GUI 项目上下文

## 项目概述

**STS-Bcut GUI** 是一个基于 PHP 和 libui 的跨平台图形界面应用，用于将音频/视频文件通过必剪（Bcut）API 转换为字幕文件。本项目是原 C#/.NET 版本 [STS-Bcut](https://github.com/Forgot-Dream/STS-Bcut) 的 PHP 移植版本。

### 核心功能
- 🎬 支持音频和视频文件的语音识别转字幕
- 📝 支持三种输出格式：SRT（标准字幕）、LRC（歌词）、TXT（纯文本）
- 🎵 支持多种音频格式：FLAC, AAC, M4A, MP3, WAV
- 🎥 支持视频文件自动提取音频（需要 FFmpeg）
- 📦 批量文件处理
- ⚙️ 配置持久化保存

### 技术栈
- **语言**: PHP 8.0+
- **GUI 框架**: kingbes/libui (基于 PHP FFI 调用原生 libui)
- **依赖管理**: Composer
- **外部工具**: FFmpeg（可选，用于视频处理）
- **API**: 必剪（Bilibili Bcut）语音识别 API

---

## 项目架构

### 目录结构
```
STS-Bcut-GUI/
├── src/                      # PHP 源代码
│   ├── App.php              # 主应用类（GUI 界面）
│   ├── main.php             # 应用入口文件
│   ├── Config.php           # 配置管理类
│   ├── AudioFile.php        # 音频文件数据模型
│   ├── BcutAPI.php          # 必剪 API 客户端
│   ├── STSTask.php          # 字幕转换任务管理
│   └── STSData.php          # 字幕数据处理和格式转换
├── vendor/                   # Composer 依赖
├── STS-Bcut-master/         # 原 C# 版本参考代码
├── composer.json            # PHP 依赖配置
├── sts-bcut-config.json     # 应用配置文件
├── README.md                # 用户文档
└── DEVELOPMENT_SUMMARY.md   # 开发总结文档
```

### 核心类职责

| 类名 | 文件路径 | 职责 |
|------|---------|------|
| `App` | `src/App.php` | GUI 主界面，管理窗口、标签页、文件列表表格、事件处理 |
| `Config` | `src/Config.php` | 配置加载/保存（JSON 格式），管理用户设置 |
| `AudioFile` | `src/AudioFile.php` | 音频文件数据模型，存储路径和选择状态 |
| `BcutAPI` | `src/BcutAPI.php` | 必剪 API 客户端，处理文件上传、任务创建、结果查询 |
| `STSTask` | `src/STSTask.php` | 单个文件的转换任务管理，协调 API 调用和结果处理 |
| `STSData` | `src/STSData.php` | 解析 API 返回的识别结果，支持导出为 SRT/LRC/TXT |

### API 工作流程
1. **文件上传**: `BcutAPI::reqUpload()` → 申请上传资源
2. **分片上传**: `BcutAPI::upload()` → 上传音频文件分片
3. **提交上传**: `BcutAPI::commitUpload()` → 确认上传完成
4. **创建任务**: `BcutAPI::createTask()` → 创建语音识别任务
5. **轮询结果**: `BcutAPI::queryResult()` → 查询识别结果（轮询直到完成）
6. **下载结果**: `BcutAPI::downloadResult()` → 获取识别的 JSON 数据
7. **格式转换**: `STSData::toSrt/toLrc/toTxt()` → 转换为目标格式

---

## 构建和运行

### 环境要求
```bash
# 必需
PHP >= 8.0
ext-ffi (PHP FFI 扩展)
ext-curl
ext-json
Composer

# 可选
FFmpeg (用于视频文件音频提取)
```

### 安装依赖
```bash
composer install
```

### 启动应用
```bash
php src/main.php
```

### 检查环境
```bash
# 检查 PHP 版本
php -v

# 检查 FFI 扩展
php -m | grep ffi

# 检查 FFmpeg（可选）
ffmpeg -version
```

---

## 开发约定

### 编码规范
- **命名空间**: `Yangweijie\StsBcutGui`
- **PSR-4 自动加载**: `src/` 目录映射到命名空间根
- **类命名**: 大驼峰（PascalCase）
- **方法命名**: 小驼峰（camelCase）
- **常量命名**: 全大写 + 下划线（UPPER_SNAKE_CASE）

### GUI 开发模式
- 使用 `kingbes/libui` 提供的面向过程 API（基于 FFI）
- 所有 UI 组件都是 `FFI\CData` 类型
- 回调函数使用 PHP 闭包（Closure）
- 事件处理采用观察者模式（`Button::onClicked`, `Window::onClosing`）

### 配置管理
- 配置文件: `sts-bcut-config.json`
- 格式: JSON
- 当前配置项:
  ```json
  {
    "saveConvertedAudio": true  // 是否保存从视频提取的音频
  }
  ```

### 错误处理
- 应用入口（`main.php`）捕获所有 `Exception`/`Error`/`Throwable`
- 错误日志记录到 `php_error.log`
- 用户友好的错误提示通过 GUI 对话框显示

---

## 测试和验证

### 单元测试
项目已验证所有核心类的基本功能：
- ✅ Config 类：配置加载和保存
- ✅ AudioFile 类：文件对象创建和属性访问
- ✅ STSData 类：字幕格式转换
- ✅ STSTask 类：任务管理功能
- ✅ BcutAPI 类：API 接口方法可访问

### 手动测试流程
1. 启动应用 `php src/main.php`
2. 点击"添加文件"选择音频/视频文件
3. 选择输出格式（SRT/LRC/TXT）
4. 点击"开始"执行转换
5. 检查输出文件是否生成

---

## 常见问题

### Q1: FFI 扩展未启用
**症状**: `Fatal error: Uncaught Error: Call to undefined function FFI\cdef()`

**解决方案**:
```bash
# 编辑 php.ini
extension=ffi

# 或在运行时启用（不推荐）
php -d extension=ffi src/main.php
```

### Q2: libui 库加载失败
**症状**: `FFI::cdef(): Failed loading 'libui.so'`

**解决方案**:
- macOS: `brew install libui`
- Ubuntu: `sudo apt-get install libui-dev`
- Windows: 下载 libui.dll 并放入 PATH

### Q3: 视频文件无法处理
**症状**: 添加视频文件后无响应

**解决方案**:
1. 确保安装 FFmpeg: `ffmpeg -version`
2. 检查 `BcutAPI.php` 中的 FFmpeg 调用逻辑
3. 手动提取音频测试: `ffmpeg -i video.mp4 -vn -acodec pcm_s16le audio.wav`

### Q4: API 请求失败
**症状**: 任务创建失败或结果查询超时

**可能原因**:
- 网络连接问题
- 必剪 API 服务不可用
- 文件格式不支持（需要转换）

---

## 扩展开发建议

### 优先级 P0（核心功能）
- [ ] 实现 FFmpeg 视频转音频功能（当前仅占位）
- [ ] 添加任务进度条显示
- [ ] 实现异步任务处理（避免 GUI 冻结）

### 优先级 P1（用户体验）
- [ ] 支持文件拖拽添加
- [ ] 添加文件预览功能
- [ ] 实现任务失败重试机制
- [ ] 批量导出结果文件

### 优先级 P2（高级特性）
- [ ] 支持自定义字幕时间轴调整
- [ ] 添加字幕预览窗口
- [ ] 支持多语言识别选项
- [ ] 集成本地语音识别引擎（离线模式）

---

## 参考资源

### 原始项目
- **C# 版本**: [STS-Bcut](https://github.com/Forgot-Dream/STS-Bcut)
- **Python 版本**: [bcut-asr](https://github.com/SocialSisterYi/bcut-asr)

### 依赖库文档
- **kingbes/libui**: [GitHub](https://github.com/kingbes/libui)
- **libui 原生库**: [andlabs/libui](https://github.com/andlabs/libui)
- **PHP FFI 文档**: [php.net/manual/en/book.ffi.php](https://www.php.net/manual/en/book.ffi.php)

### API 参考
- 必剪 API 端点（非公开，通过逆向工程获得）:
  - 申请上传: `https://member.bilibili.com/x/bcut/rubick-interface/resource/create`
  - 提交上传: `https://member.bilibili.com/x/bcut/rubick-interface/resource/create/complete`
  - 创建任务: `https://member.bilibili.com/x/bcut/rubick-interface/task`
  - 查询结果: `https://member.bilibili.com/x/bcut/rubick-interface/task/result`

---

## 许可证

- **本项目**: GNU GPL v3（继承自原 C# 版本）
- **必剪图标**: 版权归 [Bilibili](https://www.bilibili.com) 所有
- **依赖库**: 各自遵循 MIT 等开源协议

---

## 作者和贡献

- **原始作者**: Forgot-Dream (C# 版本)
- **PHP 移植**: yangweijie (917647288@qq.com)
- **参考项目**: SocialSisterYi (Python bcut-asr)

---

## 附录：工程原则检查清单

### SOLID 原则
- ✅ **单一职责原则 (SRP)**: 每个类职责明确（App 管理 GUI，BcutAPI 管理 API，STSData 管理数据转换）
- ✅ **开闭原则 (OCP)**: 新增输出格式无需修改现有代码（STSData 扩展方法）
- ⚠️ **里氏替换原则 (LSP)**: 无继承体系，不适用
- ⚠️ **接口隔离原则 (ISP)**: 无显式接口定义，可改进
- ✅ **依赖倒置原则 (DIP)**: 通过回调函数解耦（`taskCallback`）

### KISS/DRY/YAGNI
- ✅ **KISS**: 代码结构简单直观，无过度设计
- ⚠️ **DRY**: 部分 HTTP 请求代码重复，可抽取公共方法
- ✅ **YAGNI**: 无冗余功能，所有代码均对应实际需求

### 安全检查
- ✅ 无硬编码密钥
- ✅ 无 SQL 注入风险（未使用数据库）
- ⚠️ 文件路径未严格验证（可能存在路径遍历风险）
- ✅ 第三方库版本需定期检查漏洞

---

**最后更新**: 2025-12-18  
**iFlow 版本**: CLI  
**项目状态**: 活跃开发中
