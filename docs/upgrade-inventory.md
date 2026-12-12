# Blessing Skin 6.0.3：PHP 8.6 升级与替换清单

本交付是基于现有 Blessing Skin 6.0.2（原始提交 `14035c50621b4495c7543d7fda4a194395f3aaea`）的下游维护版本，不是上游官方发行版。原项目中未发现实际的 `.env`、数据库文件、已装插件或生产凭据；现有部署的数据库、材质、域名、邮件和第三方集成不能由源码反推，必须在停写前按下文盘点。新旧版本不可共用正被写入的数据库或状态目录。

## 运行时与依赖

[PHP 官方](https://www.php.net/releases/8.6/en.php)于 **2026-11-19** 正式发布 8.6。锁文件与安装门禁要求 `~8.6.0`（仅 8.6.x），不伪造 Composer `config.platform`，也不使用 `--ignore-platform-reqs`。实测官方 **PHP 8.6.0 Windows x64 NTS** CLI/CGI 与隔离 Alpine Linux 来宾的 **PHP 8.6.0** CLI/FPM。发布归档构建工具见[构建说明](deployment/release.md)。部署时选安全维护中的 8.6 补丁版本，并在目标环境重跑门禁与回归；本测试不等同于验证未来补丁、全部平台或操作系统依赖。

| 领域 | 6.0.2 基线 → 6.0.3 | 处理方式 |
| --- | --- | --- |
| PHP 扩展 | 原声明 `ctype`、GD、Imagick、JSON、mbstring、OpenSSL、PDO、tokenizer、XML、ZIP | 保留通用扩展并明确要求 cURL、DOM、fileinfo、Intl、session、Sodium；新增运行探测：Argon2id、GD PNG/WebP 和相应 PDO 驱动。移除 Imagick，ZIP 只用于构建归档。 |
| 框架与 OAuth | Laravel `10.48.25` → `13.44.1`；Passport `11.8.4` → `13.12.0` | 改用新授权中间件和客户端表结构。显式注册应用的 OAuth 路由/授权，并收紧为授权码、刷新和自助首方个人令牌；不启用密码、隐式、设备或客户端凭据模式。 |
| 页面与文本 | Twig `3.18.0` → `3.31.1`；TwigBridge `0.14.3` → `0.14.8`；CommonMark `2.6.1` → `2.10.8`；Spatie Translation Loader → `2.8.3` | HTML 默认转义；通知、页脚和插件说明采用净化及长度有限的 Markdown；启动数据内嵌为不可执行的 JSON，语言字典本地生成。原先依赖站点 CDN、自定义脚本或静态市场远端服务的行为不再运行。 |
| 通用 PHP 组件 | Symfony HttpFoundation `6.4.16` → `8.1.11`；Symfony Process、YAML 等 → `8.1` 系列；Guzzle `7.9.2` → `8.6.0`、PSR-7 `2.7.0` → `3.6.0`；phpseclib `3.0.43` → `4.0.4`；Carbon `2.72.6` → `3.15.1` | 随锁文件更新或重解依赖；改用 Laravel 本身的 schema builder、模型钩子和浏览器重定向处理。关闭 Composer 插件执行，不再让旧 PHP 调试包进入运行或开发锁。 |
| 本地安全适配 | `intervention/image` 2.x / `blessing/texture-renderer`、`vectorface/whip`、`lorisleiva/laravel-search-string`、`blessing/{filter,rejection}` | 以有预算的应用 GD 服务、可信代理规则和受限绑定查询替代；`Blessing\Filter`、`Blessing\Rejection` 作为小型 MIT 兼容实现保留调用契约，来源见 [NOTICE](../app/Compatibility/Blessing/NOTICE)。不保留在线下载器、Web 安装器、Debugbar 或独立 JWT guard。 |
| 校验与构建 | Gregwar CAPTCHA `1.2.1` → `2.1.1`；PHPUnit `10.5.41` → `13.4.8`；Yarn → npm `11.19.0`；Node `24.21.0`；Webpack `5.113.0`、TypeScript `5.9.3`、Jest `30.5.2` | CAPTCHA 本地生成、五分钟有效、只消费一次；移除 reCAPTCHA。开发使用写盘监听，不启动旧 Webpack 开发服务器；移除 Husky 生命周期脚本及终端安装相关 JS。 |
| 浏览器技术栈 | React 17 → `18.3.1`，ECharts 5 → `6.1.0`，Skinview3d 早期 3.x → `3.4.2`，DOMPurify `3.5.0`，Bootstrap `4.6.2`、jQuery `3.8.0` | 本地编译与加载脚本、字体和 3D 预览；保留 AdminLTE 3.2.0 的审阅过的 CSS 子集，不安装其 JS 或整套传递依赖。遗留 Bootstrap/jQuery 互操作与现代浏览器 WebGL 约束见[安全说明](security-hardening.md)。 |

完整的 PHP 和 npm 版本、传递关系和构建核验数据分别以 [Composer 锁](../composer.lock) 和源码的 `package-lock.json` 为准（部署 ZIP 不携带用于构建的 npm 锁）。基线审计共检查 181 个 Composer 和 1,316 个 Yarn 锁定包版本；迁移后 Composer 125 个（94 生产、31 开发），npm 锁 710 个（含按平台选装的包）。不同锁管理器的计数口径不构成漏洞数量直接对比；公告检查以最终测试报告为准。

## 数据、权限与功能迁移

| 领域 | 继续支持 | 行为变化、部署前确认 |
| --- | --- | --- |
| 数据库 | 保留 6.0.2 用户、角色、玩家、衣柜、选项、通知和材质关联。支持单机私有 SQLite 与 InnoDB MySQL/MariaDB 路径。 | 明确 `bs:install` 或 `bs:upgrade --adopt-legacy`。新增安装就绪账本、账户身份键/版本/限流/令牌、材质 blob 生命周期、邮件失败队列表。未完整验证的数据库变体见[部署验证边界](deployment/README.md#伺服拓扑与已知验证边界)。生产需核实实际 DB 版本、前缀、唯一索引、大小写冲突、表引擎和备份恢复。 |
| 私有存储 | 旧材质哈希/别名保留读取兼容，保留私有本地目录。新材质通过私有临时文件同卷原子发布并建引用。 | 检查 `LARAVEL_STORAGE_PATH`、`TEXTURES_DIR`、只读代码 ACL、同卷 rename 与锁；不要复制旧生成的 PHP 配置缓存，不在网络共享盘上推定相同语义。清理仅由 CLI 先预检，保留期后按引用删除，不发布原有数据。 |
| 缓存与会话 | 默认本机文件缓存和加密会话；独立邮箱队列默认数据库。 | 发布时不得带入旧缓存/会话。新 cookie 绑定 canonical HTTPS 源且 host-only；升级和安全相关账户操作会使旧会话或旧令牌失效。后台预览缓存刷新改为受保护 `POST` 且仅刷新派生空间。多节点须先确认数据库、队列、锁与私有存储一致性。 |
| 用户与后台 | 用户/管理员/超级管理员角色、注册、登录、个人资料、邮箱验证、角色管理仍在；保留基线密码验证后升级。 | 新密码用 Argon2id。旧 `PWD_METHOD` 必须与备份一致；邮箱按规范键去重，不能静默合并。退出、改密、安全状态变化触发撤销；超级管理员权限单独检查，禁止自删/破坏最后一个特权账号。上线前验证实际 SMTP 和队列。 |
| API 与第三方 | 公共 Minecraft/CSL JSON 和公开哈希纹理继续提供；站内通知、管理与 OAuth 保留相应职责。 | OAuth 必须送真实 Bearer 并通过 scope；通知 GET 不标记，使用 `Notification.Acknowledge` 的 POST 确认；旧 OAuth token 需重发，客户端需检查重定向、可信来源和 PKCE。POSIX 部署和恢复时须为同一对密钥配置 [受支持的文件模式](deployment/linux-apache.md#passport-文件密钥)，不必为权限修正旋转密钥。仅核查仓库内 API；现网自定义 Yggdrasil/AuthMe/Discuz 等插件接口需独立验证。 |
| 皮肤/披风 | 上传、衣柜、玩家搭配、WebGL 预览、PNG 派生、Web 头像均保留。 | GD 限制体积、边长、像素、形状、输出大小和并发；新图像净化成 PNG，旧 WebP 等按[材质策略](texture-policy.md)读取。私有素材仅授权站内读取，不可设置为公共游戏/头像，不恢复旧「未列出但公网可取」行为。客户端需按缓存头重验证。 |
| 插件与邮件 | 原工作树无实际第三方插件；本版本已恢复上游原版插件系统。 | 插件包位于 `PLUGINS_DIR` 目录，可经插件市场在线安装、上传压缩包或 URL 安装，并在后台或 `plugin:enable`/`plugin:disable` 启停；插件拥有应用全部权限、无沙箱，启用前须逐个评审代码与依赖，仅从受信市场（`PLUGINS_REGISTRY`）安装。恢复邮件只经 TLS 验证的 SMTP 与异步队列发送，不以日志替代。详见[插件规约](plugin-policy.md)及[安装、迁移与回滚](deployment/README.md)。 |

上线前逐项确认：规范域名/代理 IP 与转发头、服务身份与目录 ACL、DB 和私有材质一致备份、每实例密钥、队列和 SMTP、前端与 Minecraft 客户端版本、批准的插件、迁移窗口、回滚负责人及回滚触发条件。请使用独立测试环境和生产备份的隔离副本，不在原工作树或在线生产库试运行。
