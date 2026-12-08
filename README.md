# 网站监控报表（PHP 7.x + Nginx / 宝塔面板版）

一个零依赖的网站访问统计与监控报表系统。基于 Nginx access_log / error_log 增量采集，提供与宝塔「网站监控报表」类似的 10 个功能页面。全部数据保存在本地 `data/` 目录，不需要 MySQL、Redis 或 Composer。

## 功能

| 页面 | 说明 |
| --- | --- |
| 概览 | PV / UV / IP / 流量 / 请求 / 实时流量 / 每秒请求，按小时或按天趋势图，支持前一天、上同期对比与悬浮提示 |
| 网站列表 | 添加/编辑/删除站点，配置 access_log 与 error_log 路径，手动立即采集，查看最近采集时间 |
| 蜘蛛统计 | 百度、Google、必应、360、搜狗、神马、字节等爬虫抓取次数、独立 IP、错误与流量 |
| 客户端统计 | 浏览器、操作系统、设备类型分布及占比 |
| IP 统计 | 请求数最多 IP、流量、错误请求、最近访问时间，支持搜索 |
| URI 统计 | 热门 URI 排行、独立 IP、流量、错误数，支持搜索与 CSV 导出 |
| 错误日志 | Nginx error_log 解析结果，按级别/客户端/关键字筛选，分页与导出 |
| 网站日志 | 访问明细，按 IP/URI/状态码/UA 筛选，分页与导出 |
| 统计报告 | 按站点、按日期汇总日报/周报/月报，导出 CSV；默认只显示顶部选中的站点，勾选「全部站点」可查看所有站点 |
| 全局设置 | 时区、数据保留期、分页大小、访问密码、UV Cookie、排除 IP/扩展名、过期数据清理 |

## 环境要求

- Linux 稳定版 10.0.2 宝塔面板
- PHP 7.x（推荐 7.4，PHP 7.0+ 均可运行）
- Nginx（作为 Web 引擎）
- 网站日志文件可读（PHP-FPM 运行用户一般为 `www`）

## 安装部署

### 1. 上传程序

将本目录上传到服务器，例如 `/www/wwwroot/monitor`，然后设置权限：

```bash
chown -R www:www /www/wwwroot/monitor
chmod -R 755 /www/wwwroot/monitor
chmod -R 775 /www/wwwroot/monitor/data
```

### 2. 宝塔创建站点

在宝塔面板「网站」中添加站点，根目录指向 `/www/wwwroot/monitor`，PHP 版本选择 7.4，无需数据库，无需伪静态。

### 3. 保护数据目录

在宝塔站点「配置文件」中加入（或参考 `nginx.conf.example`）：

```nginx
location ~ ^/(data|inc|pages)/ {
    deny all;
    return 404;
}
```

> 注意：`data/` 内含统计数据，`inc/` 内含代码，绝不能被公网直接访问。

### 4. 配置 Nginx 日志格式

程序已直接兼容你现有的 `wwwlogs` 格式，无需改动 Nginx：

```nginx
log_format wwwlogs '$remote_addr – $remote_user [$time_local] "$request" '
                   '$status $body_bytes_sent "$http_referer" '
                   '"$http_user_agent" $http_x_forwarded_for';
access_log /www/wwwlogs/你的域名.log wwwlogs;
error_log  /www/wwwlogs/你的域名.error.log;
```

解析说明：

- `$remote_addr – $remote_user` 中的分隔符可以是 `-` 或 `–`，程序都支持。
- 末尾 `$http_x_forwarded_for` 无需加引号；日志值为 `-` 时视为无代理。
- 默认取 XFF 中第一个 IP 作为客户端 IP（适用于 CDN / 反向代理）。如果 Nginx 直连用户、担心 XFF 伪造，到「全局设置 → 信任 XFF」选择「否」。
- 同时也兼容标准 `combined` 日志以及第 9 个引号字段为 Cookie 的格式（用于精确 UV）。

如果想启用精确 UV（不改动 `wwwlogs` 结构时可加在末尾），可在 http 段增加：

```nginx
map $http_cookie $wmu_id {
    default "";
    "~*__wmu=(?<wmu>[^;]+)" $wmu;
}
log_format wwwlogs '$remote_addr – $remote_user [$time_local] "$request" '
                   '$status $body_bytes_sent "$http_referer" '
                   '"$http_user_agent" $http_x_forwarded_for "__wmu=$wmu_id"';
```

修改后执行 `nginx -t && nginx -s reload`（或在宝塔面板重启 Nginx）。

### 5. 配置需要统计的网站

登录报表 → 「网站列表」→ 添加站点，填写访问日志和错误日志的完整路径，例如：

```
/www/wwwlogs/download.bt.cn.log
/www/wwwlogs/download.bt.cn.error.log
```

点击「立即采集日志」验证能否读取。若提示不可读，检查文件权限与 PHP-FPM 运行用户。

### 6. 配置定时采集（必须）

宝塔面板 → 计划任务 → 添加 Shell 脚本任务：

```bash
*/5 * * * * /www/server/php/74/bin/php /www/wwwroot/monitor/cron.php >> /www/wwwroot/monitor/data/cron.log 2>&1
```

请根据实际 PHP 版本调整路径（如 `/www/server/php/73/bin/php`）。采集采用断点续读与文件锁，不会重复统计，且支持 Nginx 日志切割。

### 7. 可选的访客标识 Cookie

若希望 UV 更准确，在被监控网站所有页面 `<head>` 中加入（需已按第 4 步配置日志格式）：

```html
<script>
(function () {
    var key = '__wmu';
    if (!document.cookie.match(/(?:^|;\s*)__wmu=[^;]+/)) {
        var id = Math.random().toString(36).slice(2) + Date.now().toString(36);
        document.cookie = key + '=' + id + ';max-age=31536000;path=/';
    }
})();
</script>
```

## 指标口径

- **浏览量(PV)**：状态码 < 400 且 URI 不是 JS/CSS/图片/字体等静态资源的请求。
- **访客量(UV)**：优先使用日志中的 `__wmu` Cookie 去重；没有 Cookie 时使用 IP + UA 指纹。
- **IP数**：去重后的独立 IP 数量；默认使用 X-Forwarded-For 首个 IP，可在「全局设置」改为始终使用 remote_addr。
- **流量**：日志中的 `$body_bytes_sent` 之和。
- **请求**：全部访问日志条数（含静态资源）。
- **实时流量**：最近 5 分钟的响应流量；**每秒请求**：最近 60 秒请求数 / 60。
- **蜘蛛**：按 User-Agent 关键字识别。
- 「实时流量 / 每秒请求」依赖采集频率，建议 1~5 分钟执行一次定时采集。

## 本地演示

在本目录运行 `php demo.php` 会生成最近 9 天的模拟数据（会清空 demo 站点的旧数据），再运行 `php -S 127.0.0.1:8080` 后访问 `http://127.0.0.1:8080/index.php` 即可查看完整界面。

## 常见问题

1. **页面没有数据**：进入「网站列表」点「诊断日志」，会显示每个站点的日志路径是否存在/可读、首行能否解析、已采集位置和已生成数据文件数。再点该行的「采集」或顶部「采集全部站点」，弹窗会显示实际采集条数与错误提示。确认定时任务已执行；检查 `data/offsets/` 与 `data/records/` 是否生成文件。采集按钮与顶部时间下拉框无关，不会采错站点。
2. **采集位置已到文件末尾但数据文件=0**：说明 `data/offsets/` 的断点还在、但 `data/records/` 被删过。新版会自动重置；也可在网站列表点该行「重置」从日志头重新采集。若仍无效，点该行「重建」——会删除该站点已有统计并从日志头完整重建。手动处理：删除 `data/offsets/` 下对应站点的 `_access.json` / `_error.json` 后重新采集。
3. **能采集但统计始终为 0 / 数据文件不生成**：多半是 `data/` 目录属主不对。执行 `chown -R www:www /www/wwwroot/monitor/data && chmod -R 775 /www/wwwroot/monitor/data`，然后把对应站点点「重建」。新版在写入失败时会明确提示且不再推进断点。
4. **提示日志不可读**：宝塔默认日志属主为 `www`，如手动改过权限请执行 `chown www:www /www/wwwlogs/*.log`。
5. **日志切割后数据重复/丢失**：程序通过 inode + 偏移量自动识别切割，并跳过切割前已导入的旧记录。
6. **中文乱码**：程序统一 UTF-8；CSV 导出带 BOM，可直接用 Excel 打开。
7. **数据占用过大**：在「全局设置」调整保留天数并点击「清理过期数据」。

## 安全建议

- 在「全局设置」中设置访问密码（保存在 `data/settings.json`）。
- 确认 nginx 已禁止访问 `data/` 与 `inc/`。
- 日志格式只记录访客标识 Cookie，不要记录完整会话 Cookie。
