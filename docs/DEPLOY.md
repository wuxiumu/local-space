# 部署 / 迁移 / SMB 共享说明

## 1. HTTP 服务（端口 80）

### 安装

```bash
sudo bash scripts/install_httpd.sh
```

脚本会：

1. 把 `config/com.ericwu.sites-httpd.plist` 安装到 `/Library/LaunchDaemons/`
2. `launchctl load -w` 加载服务（`RunAtLoad` + `KeepAlive`：开机自启、崩溃自动拉起）
3. 自动探测局域网 IP（Wi-Fi `en0` 优先，其次 `en1`/`en2`），输出访问地址

### 验证

```bash
launchctl print system/com.ericwu.sites-httpd   # state = running
curl -I http://127.0.0.1/
/usr/sbin/ipconfig getifaddr en0                # 当前局域网 IP
```

访问：

- 网站首页：`http://<IP>/`
- 文件管理：`http://<IP>/finder.html`

### 卸载 / 停用

```bash
sudo launchctl unload -w /Library/LaunchDaemons/com.ericwu.sites-httpd.plist
```

### 迁移到其他目录 / 机器

1. 整体拷贝本项目目录
2. 按需修改 `config/com.ericwu.sites-httpd.plist` 里的：
   - `-t <web根目录>`（指向项目下的 `public/`）
   - 日志 `StandardOutPath` / `StandardErrorPath`
3. 重新执行 `sudo bash scripts/install_httpd.sh`

## 2. SMB 文件共享（Mac / Windows）

### Mac 访问

1. Finder → **前往 → 连接服务器**（`⌘K`）
2. 输入 `smb://<IP>/Sites`
3. 「连接身份」选 **访客**

终端方式：`open 'smb://<IP>/Sites'`

### Windows 访问

1. `Win + R` → 输入 `\\<IP>\Sites`
2. 凭据窗口选 **来宾（Guest）**，密码留空
3. 也可在「此电脑」右键「映射网络驱动器」填 `\\<IP>\Sites`

### Windows 提示“不安全来宾访问”的修复

**方法 A（专业版）**：`gpedit.msc` → 计算机配置 → 管理模板 → 网络 → Lanman 工作站 → 「启用不安全的来宾登录」→ 已启用 → `gpupdate /force`

**方法 B（家庭版）**：管理员 PowerShell 执行：

```powershell
New-ItemProperty -Path "HKLM:\SYSTEM\CurrentControlSet\Services\LanmanWorkstation\Parameters" -Name AllowInsecureGuestAuth -Value 1 -PropertyType DWord -Force
```

### 配置 / 重配 SMB

```bash
sudo bash scripts/setup_share.sh
```

- 共享名 `Sites`，路径项目根目录，SMB + 访客开启，默认可读写
- 改只读：编辑脚本，把 `-R 1` 那行取消注释
- Windows 缓存旧凭据：凭据管理器删除记录，或 `net use * /delete`

## 3. 可选：开启网页登录鉴权

```bash
cp config/auth.example.php config/auth.php
# 编辑 config/auth.php：enabled => true
# 生成密码哈希并填入 password_hash：
php -r "echo password_hash('你的密码', PASSWORD_DEFAULT), PHP_EOL;"
```

启用后首页和文件管理都需要账号密码（HTTP Basic）。

## 4. 排错速查

| 现象 | 处理 |
| --- | --- |
| 打不开网站 | 确认同网；`/usr/sbin/ipconfig getifaddr en0` 看 IP；`launchctl print system/com.ericwu.sites-httpd` 看服务 |
| 80 端口被占 | `lsof -nP -iTCP:80 -sTCP:LISTEN` 找占用者，或改 plist 端口后重装 |
| Mac 防火墙拦截 | 系统设置 → 网络 → 防火墙，允许「文件共享」/ `php` |
| Windows 连不上 SMB | 见上文“不安全来宾访问”修复 + 清 Windows 凭据缓存 |
| 日志 | `logs/http.log`、`logs/http.error.log` |
