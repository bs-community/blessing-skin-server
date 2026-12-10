# MariaDB 数据库验证

此验证只针对 **MariaDB 11.8.10 Windows x64 便携 ZIP + PHP 8.6.0 + Laravel 13.44.1 + Passport 13.12.0**。它不代替生产数据库演习，也不证明其他数据库或版本可用。

## 复现方法

在仓库根目录运行（Windows，Python 3.12+、Git、可信 OpenSSL，以及装好 `composer.lock` 依赖、启用 PDO MySQL/GD/OpenSSL/Argon2id 的 PHP 8.6.0）。归档、PHP、OpenSSL、证据和 ASCII `TEMP` 路径均须在仓库外；证据文件名必须尚不存在。脚本不读取本机的项目 `.env`、已部署凭证、数据库或材质目录。

```powershell
$php = '../审计工作/runtime/php-8.6.0/php.exe'
$zip = '../审计工作/runtime/mariadb-11.8.10-winx64-mirror.zip'
$openssl = 'C:/Program Files/Git/usr/bin/openssl.exe'
$evidence = '../审计工作/php86-evidence/database/mariadb-lab.txt'
python tools/database-lab/fetch.py $zip  # 一次性；已有通过校验的 ZIP 可跳过
python tools/database-lab/run.py --archive $zip --php $php --openssl $openssl --evidence $evidence
```

`fetch.py` 只下载官方发布路径的固定版本 ZIP：每段验证 HTTP 206 的起止位置和长度，拼接后校验整个 ZIP 的 SHA-256，且不覆盖现有文件。来源是 [MariaDB 官方 11.8 元数据](https://downloads.mariadb.org/rest-api/mariadb/11.8/)，可从其[官方归档](https://archive.mariadb.org/mariadb-11.8.10/winx64-packages/mariadb-11.8.10-winx64.zip)或校验和匹配的镜像获取。SHA-256：`05d04b46763ea3dc9111bfc82dc061e0a158c682a73d31ba34b13f2653c88d17`（99,027,722 字节）。执行前再次校验 ZIP。

脚本建立受当前 Windows 用户及 SYSTEM ACL 约束的临时目录。MariaDB 实例无服务安装、仅 IPv4 loopback 随机端口，连接前核对监听 PID；使用独立的数据库、RSA 密钥、APP_KEY 和一次性合成账户。结束时关闭本脚本创建的实例并删除临时目录。日志只留版本、已脱敏的命令和退出码、数据库/文件等完整性摘要；不留 SQL、密钥、密码或令牌。工作树包含他人未提交的修改时，必须以 `.manifest.sha256` 的逐文件记录识别测试副本，不应仅凭 `HEAD` 代替实际内容。

## 演习边界

- 先分别以无前缀和 `bs86_` 新装。核对数据库安装状态、迁移账本、InnoDB 和关键唯一约束，验证新增超级管理员密码；再次安装应拒绝，当前版本升级应为空操作。
- 升级起点为 Git `14035c50621b4495c7543d7fda4a194395f3aaea` 导出的 20 个应用迁移与默认选项，外加按该提交 `composer.lock` 中 Passport 11.8.4 (`b6b68fad1d02e39c6c659705159487f643393cdd`) 建模的 5 个 OAuth 迁移状态。它们在当前 Laravel 上生成私有合成数据库；未运行 6.0.2 Web 应用，未接触生产数据。
- 在旧库写入合成账户、玩家、衣柜和 PNG 材质，验证显式 `--adopt-legacy`、旧角色与密码支持、玩家/材质关联、合成 OAuth 客户端字段、旧授权记录撤销以及旧记住登录/验证标记清除。新普通账户走当前用户模型密码服务，新增材质走当前 blob 服务；不宣称验证了注册、登录或 OAuth 端到端交互。
- 在带前缀的 `jobs` 与 `failed_jobs` 中核对实际 `SendAccountMail` 的加密命令及已认证解密结果。无 worker、无邮件投递，仅使用 `.test` 地址。
- 分别在升级前后停止测试应用写入，执行 `mariadb-dump --single-transaction`，同时备份独立的材质目录与应用身份（APP_KEY 和 Passport RSA 密钥对）；分别还原到同一临时实例的另一个空库和存储目录。旧备份重演升级，目标版备份使用原身份核对数据库和文件；更换 APP_KEY 后保持未就绪、拒绝升级且数据库不变。HTTP 状态和 PNG 响应经 Laravel HTTP Kernel 断言：磁盘原文件 SHA-256 不变，公开响应按现存行为剥离附属块，解码后的尺寸/像素不变；不涉及 TLS/反向代理。

运行必须最终报告 `RESULT=PASS` 且进程退出 `0`；预期拒绝的 CLI 命令单独记退出 `1`。本演习的隔离、合成数据与权限设置不是生产备份/恢复手册；实际部署必须另行验证自己的 DB、材质、凭证和备份。

## 实测记录：run-08

**通过（`RESULT=PASS`，运行器退出 0）。** MariaDB 监听 PID 核对通过；该实例正常关闭并退出 0，临时目录已清除。

原始命令、退出码和校验和见仓库外的 [mariadb-run-08.txt](<../../审计工作/php86-evidence/database/mariadb-run-08.txt>)，日志 SHA-256 为 `64599aa97ab71fd973b73bfd05a262ce151bcd035a1ed085517afb8d4035eca9`。对应的 [逐文件 SHA-256 清单](<../../审计工作/php86-evidence/database/mariadb-run-08.manifest.sha256>) 整体 SHA-256 为 `402b737fe74d6b0b0447d0b5207cea997ec04865ccc38871e4549a1d749e16fd`；与当时工作树中的 530 个非 `vendor` 文件及 10,140 个 `vendor` 文件逐字节核对，无增、删或变更。日志记录的 `composer.lock` SHA-256 为 `fde02cc5851b8c92c20fe4bb2dc707cd58c1606cfd73a328232fb9f9d5dc83d9`。

| 检查 | 实测结果 |
| --- | --- |
| 新装，无前缀与 `bs86_` | 两种空库 `/healthz` 均为 503；`bs:install --password-stdin` 退出 0 后均为 200。各有 25 条候选迁移和 22 张 InnoDB 表；重复安装退出 1，当前版本升级退出 0。 |
| `bs86_` 旧库 6.0.2 → 6.0.3 | 无 `--adopt-legacy` 退出 1，SQL 摘要不变；显式采纳退出 0，`/healthz` 从 503 变为 200。旧账户、玩家、衣柜、合成 OAuth 客户端及旧材质通过完整性检查；新账户和新材质写入、读取均通过。 |
| `bs86_` 数据库队列 | `jobs` 和 `failed_jobs` 的密文完整性及已认证解密检查退出 0；未运行 worker，未发送邮件。 |
| 恢复旧备份 | 导入退出 0，重新导出的 SQL 与原始备份同为 `942688aaea852db33d903a0e746eccbe3db0ead5a34322b8dbc5cff3b0f53c46`；两份材质和应用身份复制校验通过；再执行显式采纳后 `/healthz` 为 200。 |
| 恢复升级后备份 | 导入退出 0，重新导出的 SQL 与原始备份同为 `64d9a0211993eb98f95b84ef2cfdbeb79ab71b51deea5da1c8882481cdbb3f5a`；四份材质和应用身份复制校验通过。错误 APP_KEY 返回 503，升级退出 1 且 SQL 摘要不变；还原原 APP_KEY 后状态、账户和材质检查退出 0，`/healthz` 为 200。 |

未实测 PostgreSQL、Oracle MySQL、其他 MariaDB 版本、跨实例灾备、生产数据或原生 HTTP/TLS。这里的通过是数据库演习通过，不是整个候选发布版本的上线结论。
