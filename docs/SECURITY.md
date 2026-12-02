# 安全设计与使用边界

## 已内置的安全分层

1. **单一 Web 根**：浏览器只能访问 `public/`。
   - `config/`（LaunchDaemon、认证配置）、`scripts/`、`storage/`、`docs/`、`logs/` 都在 Web 根之外，HTTP 无法直接下载。
   - 上传的文件存放在 `storage/`，只能通过 `/api/file.php` 的查看 / 下载接口受控读取。
2. **路径穿越防护**：`backend/lib/files.php` 对所有用户输入的路径做归一化（剥离 `..`）+ `realpath` 校验，必须落在 `storage/` 内；根目录自身不可删除。
3. **可关闭的鉴权**：`config/auth.php` 存在且 `enabled=true` 时，**所有 API 接口**（`/api/*.php`）强制 HTTP Basic 认证（`password_hash` 存储，不用明文）。页面 HTML 本身不拦截，但数据全部经接口，未授权拿不到任何文件内容。
   - `config/auth.php` 已加入 `.gitignore`，不会提交到仓库；仓库里只有 `auth.example.php`。
4. **服务隔离**：PHP 内置服务器只绑定本项目 `public/`，以 LaunchDaemon 运行，日志集中在 `logs/`（git 忽略）。
5. **原型站框架（`/p/`）**：站点包在 `sites/`（Web 根之外），只能经 `backend/proto/dispatch.php` 访问。
   - 站点 id / 视图名 / 接口名走白名单正则；静态文件先 `realpath` 必须落在包内目录，再过扩展名白名单（不含 php / html）。
   - `site.json`、`views/`、`api/` 源码、`state/`、`data/raw/` 没有路由，HTTP 拿不到；`data/*.json` 只读开放顶层文件。
   - 站点接口和 `api/changes`（写迭代记录）**没有鉴权**，与文件管理一样仅限可信内网；对外的站不要放可写的接口。
   - 服务以 root 运行：框架写文件一律原地覆盖，新建的 `state/*.json` 放开为 666，避免 git 跟踪的文件变成 root 所有。
6. **仓库卫生**：`.gitignore` 排除日志、上传数据、原型站运行时状态（`sites/*/state/*`）、macOS 垃圾文件（`.DS_Store` / `.localized`）和真实认证配置。

## 使用边界（务必阅读）

- 这是一个**内网工具**，无 CSRF Token、无上传类型白名单、无速率限制。
- 默认配置下 `http://<IP>/` 在局域网内**免登录可读写文件**。
- 请勿直接暴露到公网；若需要公网或半可信网络，至少做到：
  1. 打开 `config/auth.php` 的 Basic 认证；
  2. 或在前面加一层 Nginx / 反代做鉴权和 HTTPS；
  3. 或把 plist 的 `0.0.0.0` 改成具体内网 IP / 使用防火墙限制来源。
- SMB 访客共享同样是免密的，敏感目录不要放进共享根目录。

## 提交到 GitHub 前的自查清单

- [ ] `git status` 中没有 `config/auth.php`、`logs/`、`storage/` 里的真实文件
- [ ] 未提交任何真实 IP 之外的密钥 / 密码（本项目默认没有密钥）
- [ ] `docs/SECURITY.md` 保留在仓库里，让使用者知道风险
