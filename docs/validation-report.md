# Blessing Skin 6.0.3 · PHP 8.6 验证报告与复现

报告区分**已验证的组件和拓扑**与**逐包发布门禁**。整包只有在其独立验收记录写明 `PASS` 且记录中 SHA-256 与该 ZIP 一致时才算通过；不能用另一构建的运行记录替代。所有本地实验均为隔离合成数据，不接触生产。

## PHP 8.6 与依赖

- [PHP 官方 8.6 发布页](https://www.php.net/releases/8.6/en.php)确认正式发布于 **2026-11-19**。实际验证 PHP **8.6.0 Windows x64 NTS** 的 CLI 和 `php-cgi`。官方 Windows ZIP 的 SHA-256 为 `d4783fffe1f4ab072600daff1622a7a2df936957a787a338c59e3dbd4d846d98`。锁文件未模拟平台；检查了真实扩展与 PHP 版本。
- 同一验证的 Composer **2.11.3**、Node.js **24.21.0** / npm **11.19.0**。`composer.lock` SHA-256：`fde02cc5851b8c92c20fe4bb2dc707cd58c1606cfd73a328232fb9f9d5dc83d9`；源码 `package-lock.json` SHA-256：`083482210ea72ab2c9f2f2799f0d8aa2190d3a9db02b929bc46e50386f2f9b01`。
- Windows 回环实验用 Nginx **1.30.8** Windows ZIP（SHA-256 `ccd0c03ff665d4534e6595e455624ededc9eeb11a81a6a128920fcc928be1151`，[nginx.org](https://nginx.org/en/download.html) 签名指纹 `D6786CE303D9A9022998DC6CC8464D549AF75C0A`）；浏览器为 Microsoft Edge **158.0.4370.33**，只以锁定的 `playwright-core@1.65.1` 驱动。

## 本地验证结果

| 层次 | 结果与范围 |
| --- | --- |
| PHP 单元、集成、核心与防御回归 | PHP 8.6.0 / PHPUnit 13.4.8。加入回环续接后的整合基线为 **226 个测试、1,862 条断言，退出 0**；包含密钥权限预检的全量结果以同一 ZIP 的独立验收记录为准。恢复原版插件子系统后，当前全量基线为 **248 个测试、退出 0**，覆盖插件管理/市场接口、解包与静态资产发布，以及装机与升级门禁、角色/会话/CSRF、规范源与可信代理、登录/账户恢复、真实授权码/PKCE/刷新与撤销、IPv4 批准和 IPv6 拒绝的回环续接、受限 API 作用域、通知读取和确认，以及材质解码、发布和授权隔离。 |
| JS/TS 与生成资产 | **通过：35 个 Jest 测试套件、344 个测试**。干净 `npm ci --ignore-scripts`、类型检查、ESLint 和 Webpack 生产构建退出 0；审阅 62 项生成资产/5 项本地加载片段。保留 4 条现有 Hooks 警告和 2 条来自保留 CSS 的标准兼容警告，见[剩余风险](security-hardening.md)。 |
| 依赖安全扫描 | **通过：锁定的 PHP 与 npm 图均无已报告公告**，PHP 含/不含开发依赖各一次（125 / 94 个），npm 含/不含开发依赖各一次（全锁 710 个，含平台可选项）。未排除高危或严重项；没有已弃用 PHP 包的审计结果。漏洞数据库会更新，发布时须对相同锁复查。运行时、系统库、容器 OS 与服务器不在依赖审计覆盖内。 |
| SQLite 真机备份恢复 | **通过**：Nginx HTTPS → PHP 8.6 CGI → 私有 SQLite，证书校验；未安装 503、显式 CLI 安装后 200。停止源服务后 `VACUUM INTO`，`integrity_check=ok`；另一个实验恢复数据/材质，错误身份保持 503，恢复正确的 APP_KEY 与 Passport 密钥后 200、同版升级幂等，材质原文件和受控 HTTP 响应 SHA-256 一致。 |
| MariaDB 迁移、前缀和备份恢复 | **通过**：MariaDB 11.8.10 Windows x64，空库无前缀/有前缀、6.0.2 合成旧库显式采纳、新旧账户与材质、数据库队列密文、升级前与升级后协调备份的真实 SQL/文件/密钥复原。每个新库 25 条迁移、22 张 InnoDB 表。错误 APP_KEY 下保留 503、升级拒绝且 SQL 不变。详见[数据库验证](database-validation.md)。 |
| 原生 Linux Apache/FPM | 隔离的 Alpine 3.24.4 x86-64 来宾（QEMU TCG），Apache 2.4.71、PHP 8.6.0 CLI/FPM 和 SQLite。从归档安装，TLS、旧入口拒绝、FPM Unix 套接字 `0660`、私有状态与不可写代码、重启后 200 均有实测；每一归档的结果和散列另见该包验收记录。 |
| 最终 ZIP 和浏览器 | 逐包验收：校验 ZIP 和生产依赖，使用内附清单从空目录启动，确认未就绪 503、安装后 200 及持久化。真实浏览器走登录、上传、3D 预览、派生 PNG、玩家/游戏与 CSL、缓存和私有授权、OAuth 同意及 CSRF/退出撤销；记录对应 SHA-256 与各项结果。不用组件通过代替逐包结果。 |

## 复现（在源码工作树运行测试）

在独立、无生产环境变量和配置的测试账户中，使用上述工具链。不要把下列命令指向旧站的 `.env`、数据库或上传空间。部署 ZIP 不携带 PHP/JS 测试、浏览器运行器或开发依赖；留存对应源码工作树和锁文件。

```sh
composer validate --strict
composer install --prefer-dist --no-interaction --no-plugins --no-scripts
composer check-platform-reqs --lock
composer audit --locked --format=json
composer audit --locked --no-dev --format=json
npm ci --registry=https://registry.npmjs.org --ignore-scripts
npm audit --registry=https://registry.npmjs.org --json
npm audit --registry=https://registry.npmjs.org --omit=dev --json
npm run lint
npm run type:check
npm run build
npm test -- --runInBand
php vendor/bin/phpunit --colors=never --log-junit phpunit-results.xml
```

运行 PHPUnit 前先构建静态资源。测试引导为每次实例生成临时应用密钥并强制本地 `:memory:` SQLite；不会继承站点数据库。建议开启 `E_ALL`，并将 lint、审计、JUnit、Jest 结果保存至独立日志目录。容器和原生部署步骤见[部署文档](deployment/README.md)。

### 逐包浏览器门禁：Linux Apache/FPM + SQLite

1. 通过[归档构建步骤](deployment/release.md)构建并核对可信验收记录中同一 ZIP 的 SHA-256。在全新隔离的 Linux x86-64 测试机或虚拟机上，用归档中的 [Apache/FPM 模板](deployment/linux-apache.md)设置直接 TLS、专用 FPM Unix 套接字与私有 SQLite。不要在已有站点上运行。只开放实验回环入口；使用 `APP_ENV=production`、`APP_DEBUG=false`、`APP_URL=https://localhost:<实验端口>`，禁止真实邮件投递。用 `curl --cacert` 核对实际服务证书、未安装 503、CLI 安装后 200 和重启仍为 200。
2. 将 `playwright-core@1.65.1` 安装在项目目录外（`npm install --prefix <目录> --save-exact --ignore-scripts --registry=https://registry.npmjs.org playwright-core@1.65.1`，核对 Registry 完整性值 `sha512-hqPpz7blSMPxWVdoeE1yiBSzXsKiVOd2k+kjCvmUywD2GPO2Dd9HfcWnq9NN0GHbNZDFgZ9JfBFr+X5/BLo0qw==`）。使用 Edge 及源码 `tests/E2E/browser.cjs`。从独立进程传入 `BS_LAB_URL`（仅 `https://localhost:<实验端口>`）、`BS_LAB_EMAIL`（独立 `.test` 账户）、`BS_LAB_PASSWORD`（临时测试密码）、`BS_PLAYWRIGHT_PATH`（锁定的模块目录）及 `BS_BROWSER_EXECUTABLE`。密码和密钥不出现在命令行或日志；退出时清除进程级变量。
3. 执行 `node tests/E2E/browser.cjs <证据目录>`。核对进程退出 `0`，`browser-results.json` 中全部七组为 PASS；再验证 SQLite 完整性、材质私有化、会话和 OAuth 退出撤销。测试浏览器允许一次性本机证书，仅用于隔离实验；不能代替步骤 1 的 TLS 验证或生产证书验收。核对独立验收记录中 ZIP 与浏览器结果的散列。

### Windows 回环对照（并非发布目标）

同样可在源码工作树使用 `tests/E2E/windows.ps1` 演习归档解包和安装。使用官方 PHP/Nginx、可信 OpenSSL 和未占用的回环端口。不安装 Windows 服务、不导入机器根证书。仅该实验允许 90 秒 PHP CGI、100 秒 FastCGI 冷启动执行预算；不要据此设置生产超时。示例：

```powershell
.\tests\E2E\windows.ps1 -ArchivePath C:\lab\blessing-skin-server-6.0.3.zip `
  -ExpectedSha256 $approvedSha256 -EvidencePath C:\lab\verification-603 `
  -PhpPath C:\tools\php-8.6.0\php.exe -NginxPath C:\tools\nginx-1.30.8\nginx.exe `
  -OpenSslPath 'C:\Program Files\Git\usr\bin\openssl.exe' `
  -PlaywrightPath C:\lab\browser-tools\node_modules\playwright-core `
  -BrowserPath 'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe' `
  -HttpsPort 18487 -FastCgiPort 19487
```

脚本只在私有目录启动已核对的归档，使用新生成的数据库与身份。`windows-lab.json` 记录归档摘要和三次健康状态；`browser-results.json` 独立记录浏览器结果。在初版归档对照中，TLS 启动、安装和浏览器登录通过，`POST /texture` 在 Nginx FastCGI 的 100 秒实验预算处返回 504，而合成库与 PNG 随后已有写入。该 Windows 拓扑不计为浏览器通过，失败请求不能未经查证就重复提交；已验证的发布浏览器拓扑以 Linux 归档验收记录为准。

## 验证边界

原生 Linux 启动验证使用隔离 QEMU 来宾，而不是宿主 WSL、Docker 或现网；实际容器镜像未构建、未运行。未测试实际域名和证书、生产负载、CDN/对象存储、多节点 ACL、Oracle MySQL、PostgreSQL、现网插件或生产 SMTP。部署到目标前须按 [部署说明](deployment/README.md) 验证真正的 TLS/代理、数据库驱动、私有权限、队列与邮件，并用备份副本复演。无依赖公告不等于无未知漏洞。
