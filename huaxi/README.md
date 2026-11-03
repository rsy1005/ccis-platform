# 华西前端

Vue 3 管理后台框架。技术栈与目录按《前端开发规范与最佳实践》和《开发手册》落地。

## 技术栈

- Vue 3 + TypeScript + Vite
- Vue Router、Pinia
- Element Plus
- Axios
- Sass
- ESLint（`@antfu/eslint-config`）+ Prettier
- husky + lint-staged
- Vitest

## 本地启动

```bash
pnpm install
pnpm dev
```

开发环境默认开启模拟数据。登录页填写任意用户名和密码即可进入。

接口代理指向 `http://127.0.0.1:8000`，前缀为 `/api`。关闭模拟数据时，把 `.env.development` 里的 `VITE_USE_MOCK` 改为 `false`。

## 常用命令

| 命令                   | 作用                 |
| ---------------------- | -------------------- |
| `pnpm dev`             | 启动开发服务器       |
| `pnpm lint`            | ESLint，警告也算失败 |
| `pnpm test`            | 单元测试             |
| `pnpm build`           | 类型检查并构建       |
| `pnpm check:filenames` | 检查重名文件和命名   |

## 目录

```text
src/
├── app/            路由、布局、全局样式、启动流程
├── features/       按业务划分的页面
├── shared/         跨模块的界面、接口和类型
├── composables/    可复用的组合式函数
├── stores/         Pinia，按业务域拆分
├── utils/          请求、格式化等纯工具
├── constants/      静态字典和校验规则
├── directives/     全局指令
├── mocks/          仅开发演示使用的模拟数据
└── assets/         静态资源
```

同一仓库内不允许出现同名文件。目录使用 kebab-case，组件文件使用 PascalCase，组合式函数文件使用 camelCase。别名 `@` 指向 `src`。

## 布局

尺寸定义在 `src/app/styles/design-tokens.scss`。

- 页面最小宽度 1366px
- 顶栏 64px，侧栏 240px，页脚 48px
- 内容区最大宽度 1440px
- 表格在内容区内滚动，表头保持可见

标准屏是 1366px。侧栏占 240px 后，内容区大约 1100px，因此内容区不设 1200px 的硬性最小宽度，避免标准分辨率出现横向滚动条。

## 字典

静态字典写在 `src/constants/dict.ts`，启动时写入 `useDictStore`。页面只通过 `useDict()` 读取，不在组件里再写一套映射。

## 提交说明

格式：`时间+方向+具体操作内容`。多个操作用 `+` 连接。

```text
2026/10/21-前端-初始化 Vue3 项目框架
```

更多约定见 `CONTRIBUTING.md`。
