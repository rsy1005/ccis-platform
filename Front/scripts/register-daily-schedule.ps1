# register-daily-schedule.ps1
# ──────────────────────────────────────────────────────────
# 注册每日前端变更记录自动生成任务到 Windows 任务计划程序
#
# 用法：
#   .\register-daily-schedule.ps1                    # 使用配置文件中的时间
#   .\register-daily-schedule.ps1 -Time "09:00"      # 覆盖触发时间
#   .\register-daily-schedule.ps1 -Preview           # 预览配置，不实际注册
#
# 前提：已安装 Node.js 20+，pnpm/npm 可用
# ──────────────────────────────────────────────────────────

param(
    [string]$Time,
    [switch]$Preview
)

$TaskName = "ECCIS-Frontend-Daily-Log"
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$RepoRoot = Split-Path -Parent $ScriptDir
$ConfigPath = Join-Path $ScriptDir "daily-log.config.json"

# 读取配置
if (-not (Test-Path $ConfigPath)) {
    Write-Host "❌ 配置文件不存在: $ConfigPath" -ForegroundColor Red
    exit 1
}
$Config = Get-Content $ConfigPath -Raw | ConvertFrom-Json
if (-not $Time) { $Time = $Config.schedule.triggerTime }

# 校验时间格式
if ($Time -notmatch '^\d{2}:\d{2}$') {
    Write-Host "❌ 时间格式错误，应为 HH:mm（24h 制），当前: $Time" -ForegroundColor Red
    exit 1
}

# 定位 Node.js
$NodePath = (Get-Command node -ErrorAction SilentlyContinue).Source
if (-not $NodePath) {
    Write-Host "❌ 未找到 node，请先安装 Node.js 20+" -ForegroundColor Red
    exit 1
}
$GenScript = Join-Path $ScriptDir "generate-daily-log.mjs"

# 预览模式
Write-Host ""
Write-Host "═══════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "  每日前端变更记录 · 任务计划注册" -ForegroundColor Cyan
Write-Host "═══════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "  任务名称   : $TaskName"
Write-Host "  触发时间   : 每日 $Time"
Write-Host "  工作目录   : $RepoRoot"
Write-Host "  Node 路径  : $NodePath"
Write-Host "  脚本路径   : $GenScript"
Write-Host "  仓库       : $($Config.repo.owner)/$($Config.repo.name)"
Write-Host "  输出目录   : $($Config.output.dir)"
Write-Host "  日志目录   : $($Config.logs.dir)"
Write-Host "═══════════════════════════════════════════════" -ForegroundColor Cyan

if ($Preview) {
    Write-Host "`n🔍 预览模式：未实际注册" -ForegroundColor Yellow
    exit 0
}

# 先检查是否已存在
$existing = schtasks /query /TN $TaskName 2>$null
if ($LASTEXITCODE -eq 0) {
    Write-Host "⚠️  任务已存在，先取消旧任务..." -ForegroundColor Yellow
    schtasks /delete /TN $TaskName /F
    if ($LASTEXITCODE -ne 0) {
        Write-Host "❌ 旧任务取消失败" -ForegroundColor Red
        exit 1
    }
}

# 注册任务
# /SC DAILY — 每日触发
# /ST HH:MM — 触发时间
# /TR "node script" — 要执行的命令
# /RL HIGHEST — 最高权限（可选）
# /F — 强制覆盖
$Action = "`"$NodePath`" `"$GenScript`""
$CreateCmd = "schtasks /create /TN `"$TaskName`" /SC DAILY /ST `"$Time`" /TR `"$Action`" /RL HIGHEST /F"
Write-Host "`n执行: $CreateCmd" -ForegroundColor DarkGray

Invoke-Expression $CreateCmd

if ($LASTEXITCODE -eq 0) {
    Write-Host "`n✅ 注册成功！每日 $Time 自动执行" -ForegroundColor Green
    Write-Host "   查看任务: schtasks /query /TN `"$TaskName`"" -ForegroundColor DarkGray
    Write-Host "   立即测试: schtasks /run /TN `"$TaskName`"" -ForegroundColor DarkGray
    Write-Host "   取消注册: .\unregister-daily-schedule.ps1" -ForegroundColor DarkGray
} else {
    Write-Host "`n❌ 注册失败（exit code: $LASTEXITCODE）" -ForegroundColor Red
    Write-Host "   请检查：1) 需管理员权限运行  2) Node.js 路径正确" -ForegroundColor Yellow
    exit 1
}
