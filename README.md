# Eric's Mac Space（艾瑞克·吴的麦克电脑空间）

一个跑在 Mac 上的**局域网文件服务**：

- 自我介绍首页 + 网页文件管理器（新建 / 查看 / 编辑保存 / 重命名 / 上传 / 下载 / 删除，即完整 CRUD）
- PHP 内置服务器，监听 `0.0.0.0:80`，注册为 macOS LaunchDaemon：**开机自启、崩溃自动拉起**
- 局域网 IP 自动探测，页面 / 安装脚本会动态显示当前访问地址
- 另附 SMB 文件共享配置脚本，Mac / Windows 均可访问

## 目录结构

```
Sites/
├── README.md                    # 本说明
├── LICENSE                      # MIT
├── .gitignore
├── public/                      # Web 根目录（唯一对浏览器暴露的目录）
│   ├── index.php                # 自我介绍首页
│   ├── files.php                # 文件管理器（CRUD）
│   └── _guard.php               # 可选 HTTP Basic 认证守卫
├── config/
│   ├── com.ericwu.sites-httpd.plist  # LaunchDaemon 配置（80 端口 / 开机自启）
│   └── auth.example.php         # 认证配置示例（复制为 auth.php 后生效）
├── scripts/
│   ├── install_httpd.sh         # 安装/更新 80 端口系统服务（需 sudo）
│   └── setup_share.sh           # 配置 SMB 访客共享（需 sudo）
├── storage/                     # 文件管理数据根目录（在 Web 根之外，不可被浏览器直接下载）
│   └── example.json
├── docs/
│   ├── DEPLOY.md                # 部署 / 迁移 / SMB 共享详细说明
│   └── SECURITY.md              # 安全设计与使用边界
└── logs/                        # 服务日志（git 忽略）
```

分层原则：**浏览器只能看到 `public/`**；配置、脚本、上传数据、日志都在 Web 根之外。

## 快速开始

```bash
# 1. 安装并启动 80 端口服务（开机自启）
sudo bash scripts/install_httpd.sh

# 2. （可选）配置 SMB 访客共享
sudo bash scripts/setup_share.sh
```

访问（IP 自动探测，以脚本 / 首页显示为准）：

```
http://<局域网IP>/
http://<局域网IP>/files.php
```

依赖：macOS + PHP CLI（Homebrew 安装即可，路径见 `config/com.ericwu.sites-httpd.plist`）。

## 文档

- 部署、迁移、SMB 共享：[docs/DEPLOY.md](docs/DEPLOY.md)
- 安全设计与风险边界：[docs/SECURITY.md](docs/SECURITY.md)

## License

MIT
