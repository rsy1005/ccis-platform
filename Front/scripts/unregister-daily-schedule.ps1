# unregister-daily-schedule.ps1
# ──────────────────────────────────────────────────────────
# 取消注册每日前端变更记录自动生成任务
#
# 用法：.\unregister-daily-schedule.ps1
# ──────────────────────────────────────────────────────────

$TaskName = "ECCIS-Frontend-Daily-Log"

Write-Host "取消任务: $TaskName" -ForegroundColor Cyan

$existing = schtasks /query /TN $TaskName 2>$null
if ($LASTEXITCODE -ne 0) {
    Write-Host "ℹ️  任务不存在，无需取消" -ForegroundColor Yellow
    exit 0
}

schtasks /delete /TN $TaskName /F
if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ 已取消注册" -ForegroundColor Green
} else {
    Write-Host "❌ 取消失败（需要管理员权限？）" -ForegroundColor Red
    exit 1
}
