#!/usr/bin/env node
/* eslint-disable no-console */
/**
 * generate-daily-log.mjs
 * ──────────────────────────────────────────────────────────
 * 每日前端开发变更与复盘记录 · 自动生成脚本
 *
 * 能力：
 *   1. 读取 scripts/daily-log.config.json 配置
 *   2. 扫描 git 变更（sinceDays 天内 commit + 未提交）
 *   3. 填充 docs/每日检查/TEMPLATE.md → 今日实际记录
 *   4. 写入 scripts/logs/daily-log-YYYY-MM-DD.log 执行日志
 *   5. 失败自动重试（最多 retry.maxAttempts 次）
 *
 * 用法：
 *   node scripts/generate-daily-log.mjs              # 手动生成今日
 *   node scripts/generate-daily-log.mjs --date 2026-11-04   # 生成指定日期
 *
 * 依赖：无第三方包，只用 Node 内置模块。
 * 定时触发：通过 register-daily-schedule.ps1 注册到 Windows 任务计划程序。
 */

import { execSync } from 'node:child_process'
import { appendFileSync, existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { dirname, join, resolve } from 'node:path'
import process from 'node:process'
import { fileURLToPath } from 'node:url'

// ───────────────────────────────────────────────────────────
// 路径初始化
// ───────────────────────────────────────────────────────────
const __filename = fileURLToPath(import.meta.url)
const __dirname = dirname(__filename)
const REPO_ROOT = resolve(__dirname, '..')

// ───────────────────────────────────────────────────────────
// 配置加载
// ───────────────────────────────────────────────────────────
let CONFIG
function loadConfig() {
  const cfgPath = join(__dirname, 'daily-log.config.json')
  if (!existsSync(cfgPath)) {
    throw new Error(`配置文件不存在: ${cfgPath}`)
  }
  CONFIG = JSON.parse(readFileSync(cfgPath, 'utf-8'))
}

// ───────────────────────────────────────────────────────────
// 日志系统
// ───────────────────────────────────────────────────────────
let logFilePath = ''

function setupLogger(todayStr) {
  const logDir = join(REPO_ROOT, CONFIG.logs.dir)
  if (!existsSync(logDir)) { mkdirSync(logDir, { recursive: true }) }
  logFilePath = join(logDir, CONFIG.logs.fileNamePattern.replace('YYYY-MM-DD', todayStr))
  // 初始化
  appendFileSync(logFilePath, `===== Daily Log Generator · ${todayStr} =====\n`, 'utf-8')
}

function log(level, message) {
  const now = new Date().toISOString().replace('T', ' ').slice(0, 19)
  const line = `[${now}] [${level}] ${message}\n`
  appendFileSync(logFilePath, line, 'utf-8')
  // 重要级别也输出到 console
  if (level === 'ERROR' || level === 'SUCCESS') {
    console.log(line.trim())
  }
}

// ───────────────────────────────────────────────────────────
// 日期工具
// ───────────────────────────────────────────────────────────
function formatDate(date) {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

function getDateArg() {
  const args = process.argv.slice(2)
  const dateIdx = args.indexOf('--date')
  if (dateIdx !== -1 && args[dateIdx + 1]) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(args[dateIdx + 1])) {
      throw new Error('--date 参数格式错误，应为 YYYY-MM-DD')
    }
    return args[dateIdx + 1]
  }
  return formatDate(new Date())
}

// ───────────────────────────────────────────────────────────
// Git 变更扫描
// ───────────────────────────────────────────────────────────
const GIT_TYPE_MAP = {
  A: { label: '🆕 新增', desc: '新建文件' },
  M: { label: '✏️ 修改', desc: '修改已有文件' },
  D: { label: '🗑️ 删除', desc: '删除文件' },
  R: { label: '♻️ 重构', desc: '重命名/重构' },
  C: { label: '♻️ 重构', desc: '复制' },
  T: { label: '♻️ 重构', desc: '类型变更' },
}

function runGit(cmd) {
  // -c core.quotepath=false 防止 git 把中文路径转义成 \346\257\217 这种 octal 编码
  // 自动去掉参数里可能存在的 "git " 前缀，避免重复
  const bareCmd = cmd.replace(/^git\s+/, '')
  const safeCmd = `git -c core.quotepath=false ${bareCmd}`
  try {
    const result = execSync(safeCmd, {
      cwd: REPO_ROOT,
      encoding: 'utf-8',
      stdio: ['pipe', 'pipe', 'pipe'],
      env: { ...process.env, LANG: 'en_US.UTF-8' },
    })
    return result.trim()
  } catch (e) {
    // 无变更时 git 返回空是正常情况
    if (e.stderr && !e.stdout) { return '' }
    throw new Error(`git 命令失败 [${cmd}]: ${e.message}`)
  }
}

function collectGitChanges(sinceDays) {
  const changes = []
  const sinceStr = `${sinceDays} days ago`

  // 1) 已提交变更（sinceDays 天内）
  const logOut = runGit(`git log --since="${sinceStr}" --name-status --pretty=format:"__COMMIT__ %h %s"`)
  if (logOut) {
    const commitMeta = [] // 收集 commit hash + message
    const lines = logOut.split('\n')
    for (const line of lines) {
      if (line.startsWith('__COMMIT__')) {
        commitMeta.push(line.replace('__COMMIT__ ', ''))
        continue
      }
      if (!line.trim()) { continue }
      const parts = line.split('\t')
      if (parts.length < 2) { continue }
      const code = parts[0][0] // A/M/D/R
      const file = parts[parts.length - 1]
      const meta = GIT_TYPE_MAP[code] || { label: code, desc: code }
      changes.push({
        path: file,
        type: meta.label,
        rawType: code,
        commit: commitMeta[commitMeta.length - 1]?.slice(0, 7) || '',
      })
    }
  }

  // 2) 未提交变更（含 staged + unstaged）
  if (CONFIG.contentRules.includeUncommitted) {
    const statusOut = runGit('git diff --name-status HEAD')
    if (statusOut) {
      for (const line of statusOut.split('\n')) {
        if (!line.trim()) { continue }
        const parts = line.split('\t')
        if (parts.length < 2) { continue }
        const code = parts[0][0]
        const file = parts[parts.length - 1]
        // 避免重复（已在 commit 中的）
        if (changes.some(c => c.path === file)) { continue }
        const meta = GIT_TYPE_MAP[code] || { label: code, desc: code }
        changes.push({
          path: file,
          type: meta.label,
          rawType: code,
          commit: '(未提交)',
        })
      }
    }
    // untracked 文件
    const untrackedOut = runGit('git ls-files --others --exclude-standard')
    if (untrackedOut) {
      for (const file of untrackedOut.split('\n')) {
        if (!file.trim()) { continue }
        changes.push({
          path: file,
          type: '🆕 新增',
          rawType: 'A',
          commit: '(未追踪)',
        })
      }
    }
  }

  return changes
}

function formatFileTable(changes) {
  if (changes.length === 0) {
    return '| - | （今日无变更文件） | - | - |'
  }
  return changes
    .map((c, i) =>
      `| ${i + 1} | \`${c.path}\` | ${c.type} | ${c.commit || '-'} |`,
    )
    .join('\n')
}

function formatStats(changes) {
  const added = changes.filter(c => c.rawType === 'A').length
  const modified = changes.filter(c => c.rawType === 'M').length
  const deleted = changes.filter(c => c.rawType === 'D').length
  const refactored = changes.filter(c => ['R', 'C', 'T'].includes(c.rawType)).length
  return { added, modified, deleted, refactored, total: changes.length }
}

// ── 已知技术债 Backlog（自动回填到每日记录） ──
// 新增/修改技术债时只改这里，不要手动编辑自动生成的文档
const DEBT_BACKLOG = [
  {
    debt: 'GIS 大屏 `GisMapView.vue` 约 1400 行，严重超标（≤600 行）',
    priority: 'P1',
    note: '需拆分：FeedDetail 常量 → `constants/screen-board-details.ts`；聚焦逻辑 → `utils/board-focus.ts`',
  },
  {
    debt: 'GIS 大屏聚焦位移未计入 1.25 倍放大系数',
    priority: 'P2',
    note: '夹取计算用缩放前 rect，聚焦后面板可能溢出约 12.5%',
  },
  {
    debt: '聚焦窗口 resize 时偏移量不重算',
    priority: 'P2',
    note: '需监听 resize 事件重触发 focusBoard',
  },
  {
    debt: '3 个 FeedDetail 依赖 now 每秒更新',
    priority: 'P3',
    note: '每秒重算 3 次，可优化为按需计算',
  },
]
  .map((d, i) => `| ${i + 1} | ${d.debt} | ${d.priority} | ${d.note} |`)
  .join('\n')

// ───────────────────────────────────────────────────────────
// 模板填充（全自动，无手动填写区域）
// ───────────────────────────────────────────────────────────
function fillTemplate(template, todayStr, changes) {
  const stats = formatStats(changes)
  const generatedAt = new Date().toISOString().replace('T', ' ').slice(0, 19)

  const fileTable = formatFileTable(changes)
  const existingDebt = DEBT_BACKLOG
  const gate = runGateChecks()
  const codeFileCount = changes.filter(c => /\.(?:vue|ts|js|mjs)$/.test(c.path)).length

  // 把模板按行切分，逐行处理
  const lines = template.split('\n')
  const result = []
  let inFileTable = false

  for (let i = 0; i < lines.length; i++) {
    const line = lines[i]
    const trimmed = line.trim()

    // ── 仓库标识 ──
    if (trimmed.startsWith('> **仓库标识**：')) {
      result.push(`> **仓库标识**：\`github.com/${CONFIG.repo.owner}/${CONFIG.repo.name}\`（${CONFIG.repo.path}）`)
      continue
    }

    // ── 模板版本 ──
    if (trimmed.startsWith('> **模板版本**：')) {
      result.push('> **模板版本**：v2.0（全自动，无手动填写）')
      continue
    }

    // ── 生成时间 ──
    if (trimmed.startsWith('> **生成时间**：')) {
      result.push(`> **生成时间**：${generatedAt}`)
      continue
    }

    // ── 标题日期 ──
    if (trimmed === '# YYYY-MM-DD 前端开发变更与复盘记录') {
      result.push(`# ${todayStr} 前端开发变更与复盘记录`)
      continue
    }

    // ── 文件清单表格 ──
    if (trimmed.startsWith('| 1 | （脚本自动填充')) {
      result.push(fileTable)
      inFileTable = true
      continue
    }
    if (inFileTable) {
      if (trimmed.startsWith('|')) {
        continue // 跳过后续占位行
      } else {
        inFileTable = false
        // 当前非表格行要保留，不跳过
      }
    }

    // ── 技术债表格 ──
    if (trimmed.startsWith('| 1 | （脚本自动回填已知债务）')) {
      result.push(existingDebt)
      // 跳过后续占位债务行
      let j = i + 1
      while (j < lines.length) {
        const next = lines[j].trim()
        if (next.startsWith('|')) {
          j++
          continue
        }
        break
      }
      i = j - 1
      continue
    }

    // ── 门禁状态 ──
    if (trimmed.startsWith('| `pnpm check:filenames` |')) {
      result.push(`| \`pnpm check:filenames\` | ${gate.filenames.status} | ${gate.filenames.note} |`)
      continue
    }
    if (trimmed.startsWith('| `pnpm lint`（eslint 0 警告）')) {
      result.push(`| \`pnpm lint\`（eslint 0 警告） | ${gate.lint.status} | ${gate.lint.note} |`)
      continue
    }
    if (trimmed.startsWith('| `pnpm build`（vue-tsc -b）')) {
      result.push(`| \`pnpm build\`（vue-tsc -b） | ${gate.build.status} | ${gate.build.note} |`)
      continue
    }
    if (trimmed.startsWith('| 单文件 ≤600 行 |')) {
      if (codeFileCount > 0) {
        result.push('| 单文件 ≤600 行 | ⚠️ | 有代码文件变更，建议检查 |')
      } else {
        result.push('| 单文件 ≤600 行 | ⏭️ | 无代码变更 |')
      }
      continue
    }

    // ── 今日统计 ──
    if (trimmed.startsWith('| 变更文件数 |')) {
      result.push(`| 变更文件数 | ${stats.total} |`)
      continue
    }
    if (trimmed.startsWith('| 新增 |')) {
      result.push(`| 新增 | ${stats.added} |`)
      continue
    }
    if (trimmed.startsWith('| 修改 |')) {
      result.push(`| 修改 | ${stats.modified} |`)
      continue
    }
    if (trimmed.startsWith('| 删除 |')) {
      result.push(`| 删除 | ${stats.deleted} |`)
      continue
    }
    if (trimmed.startsWith('| 重构 |')) {
      result.push(`| 重构 | ${stats.refactored} |`)
      continue
    }
    if (trimmed.startsWith('| 含代码文件')) {
      result.push(`| 含代码文件（.vue/.ts/.js/.mjs） | ${codeFileCount} |`)
      continue
    }

    result.push(line)
  }

  return result.join('\n')
}

function runGateChecks() {
  const checks = {
    filenames: { status: '⏭️', note: '未自动执行，需手动 `pnpm check:filenames`' },
    lint: { status: '⏭️', note: '未自动执行，需手动 `pnpm lint`' },
    build: { status: '⏭️', note: '未自动执行，需手动 `pnpm build`' },
  }
  // 仅当有 .vue/.ts/.js 变更时提示跑门禁
  const changedCodeFiles = getChangedCodeFiles()
  if (changedCodeFiles.length > 0) {
    checks.filenames.status = '⚠️'
    checks.filenames.note = `有 ${changedCodeFiles.length} 个代码文件变更，建议手动跑`
    checks.lint = { ...checks.filenames }
    checks.build = { ...checks.filenames }
  }
  return checks
}

function getChangedCodeFiles() {
  const changes = collectGitChanges(CONFIG.contentRules.gitSinceDays)
  return changes.filter(c => /\.(?:vue|ts|js|mjs)$/.test(c.path))
}

// ───────────────────────────────────────────────────────────
// 重试执行
// ───────────────────────────────────────────────────────────
async function executeWithRetry(fn, taskName) {
  const maxAttempts = CONFIG.retry.maxAttempts
  const intervalMs = CONFIG.retry.intervalMs

  for (let attempt = 1; attempt <= maxAttempts; attempt++) {
    try {
      log('INFO', `${taskName} · 第 ${attempt}/${maxAttempts} 次尝试`)
      const result = fn()
      log('INFO', `${taskName} · 第 ${attempt} 次成功`)
      return result
    } catch (e) {
      log('WARN', `${taskName} · 第 ${attempt} 次失败: ${e.message}`)
      if (attempt < maxAttempts) {
        log('INFO', `${taskName} · ${intervalMs}ms 后重试...`)
        await new Promise(r => setTimeout(r, intervalMs))
      } else {
        log('ERROR', `${taskName} · 全部 ${maxAttempts} 次尝试失败: ${e.message}`)
        throw e
      }
    }
  }
}

// ───────────────────────────────────────────────────────────
// 主入口
// ───────────────────────────────────────────────────────────
async function main() {
  let exitCode = 0
  let todayStr = formatDate(new Date())

  try {
    loadConfig()
    todayStr = getDateArg()
    setupLogger(todayStr)
    log('INFO', `===== Daily Log Generator Start =====`)
    log('INFO', `Repository: github.com/${CONFIG.repo.owner}/${CONFIG.repo.name}`)
    log('INFO', `Target date: ${todayStr}`)

    // 检查输出目录
    const outDir = join(REPO_ROOT, CONFIG.output.dir)
    if (!existsSync(outDir)) {
      mkdirSync(outDir, { recursive: true })
      log('INFO', `创建输出目录: ${outDir}`)
    }

    // 检查模板
    const tplPath = join(REPO_ROOT, CONFIG.output.templatePath)
    if (!existsSync(tplPath)) {
      throw new Error(`模板文件不存在: ${tplPath}`)
    }
    log('INFO', `模板就绪: ${tplPath}`)

    // 扫描变更（带重试）
    const changes = await executeWithRetry(
      () => collectGitChanges(CONFIG.contentRules.gitSinceDays),
      'git 变更扫描',
    )
    log('INFO', `扫描到 ${changes.length} 个变更文件`)

    // 填充模板（带重试）
    const templateContent = readFileSync(tplPath, 'utf-8')
    const filledContent = await executeWithRetry(
      () => fillTemplate(templateContent, todayStr, changes),
      '模板填充',
    )

    // 写入文件（带重试）
    const outPath = join(outDir, CONFIG.output.fileNamePattern.replace('YYYY-MM-DD', todayStr))
    await executeWithRetry(
      () => {
        writeFileSync(outPath, filledContent, 'utf-8')
        if (!existsSync(outPath)) { throw new Error('文件写入后不存在') }
      },
      '文件写入',
    )
    log('SUCCESS', `已生成: ${outPath}`)
    console.log(`✅ 每日变更记录已生成 → ${CONFIG.output.dir}/`)
  } catch (e) {
    exitCode = 1
    log('ERROR', `最终失败: ${e.message}`)
    if (logFilePath) {
      appendFileSync(logFilePath, `===== FAILED at ${new Date().toISOString()} =====\n`, 'utf-8')
    }
    console.error(`❌ 生成失败: ${e.message}`)
  }

  process.exit(exitCode)
}

main()
