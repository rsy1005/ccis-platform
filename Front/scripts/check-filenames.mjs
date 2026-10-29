import { readdirSync } from 'node:fs'
import { basename, join, relative } from 'node:path'
import process from 'node:process'

const root = process.cwd()
const srcRoot = join(root, 'src')
const ignoredDirectories = new Set(['node_modules', 'dist', 'coverage', '.git', '.husky'])
const errors = []

function walk(directory, files) {
  for (const entry of readdirSync(directory, { withFileTypes: true })) {
    if (ignoredDirectories.has(entry.name)) {
      continue
    }
    const fullPath = join(directory, entry.name)
    if (entry.isDirectory()) {
      walk(fullPath, files)
    } else if (entry.isFile()) {
      files.push(fullPath)
    }
  }
}

function isKebab(value) {
  return /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value)
}

function checkSourceFile(file) {
  const relativePath = relative(srcRoot, file)
  if (relativePath.startsWith('..')) {
    return
  }
  const parts = relativePath.split(/[\\/]/)
  const directories = parts.slice(0, -1)
  const filename = parts.at(-1)
  if (directories.length > 4) {
    errors.push(`${relativePath} 超过 4 层目录`)
  }
  for (const directory of directories) {
    if (!isKebab(directory)) {
      errors.push(`${relativePath} 的目录 ${directory} 需要使用 kebab-case`)
    }
  }
  if (filename.endsWith('.vue') && !/^[A-Z][A-Za-z0-9]*\.vue$/.test(filename)) {
    errors.push(`${relativePath} 组件文件需要使用 PascalCase`)
  }
  if (filename.endsWith('.scss') && !/^[a-z0-9]+(?:-[a-z0-9]+)*\.scss$/.test(filename)) {
    errors.push(`${relativePath} 样式文件需要使用 kebab-case`)
  }
  if (filename.endsWith('.d.ts') && !/^[a-z0-9]+(?:-[a-z0-9]+)*\.d\.ts$/.test(filename)) {
    errors.push(`${relativePath} 类型声明文件需要使用 kebab-case`)
  } else if (filename.endsWith('.ts') && !filename.endsWith('.d.ts')) {
    const camelCase = /^[a-z][a-zA-Z0-9]*\.ts$/.test(filename)
    const kebabCase = /^[a-z0-9]+(?:-[a-z0-9]+)*\.ts$/.test(filename)
    if (!camelCase && !kebabCase) {
      errors.push(`${relativePath} 需要使用 camelCase 或 kebab-case`)
    }
  }
}

const files = []
walk(root, files)
const seen = new Map()
for (const file of files) {
  const name = basename(file).toLowerCase()
  const previous = seen.get(name)
  if (previous) {
    errors.push(`同名文件：${relative(root, previous)} 与 ${relative(root, file)}`)
  } else {
    seen.set(name, file)
  }
  checkSourceFile(file)
}

if (errors.length > 0) {
  console.error(errors.join('\n'))
  process.exit(1)
}

console.warn(`文件名检查通过，共 ${files.length} 个文件`)
