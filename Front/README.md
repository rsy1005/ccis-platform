# Front 前端子项目

危急重症救治一体化系统 —— 前端部分。

## 技术栈

| 依赖 | 版本 | 说明 |
| --- | --- | --- |
| Vue | 3.5.42 | 组合式 API（`<script setup>`） |
| Vite | 8.3.0 | 构建工具 / 开发服务器 |
| Element Plus | 2.14.5 | UI 组件库（Vue 3 版，已全局注册并配置中文语言包） |

> Element Plus 是 element-ui 的 Vue 3 版本，两者 API 不通用。本项目使用 Element Plus。

## 开发

```bash
npm install     # 安装依赖
npm run dev     # 启动开发服务器，默认 http://localhost:5173
npm run build   # 生产构建，输出到 dist/
npm run preview # 本地预览构建产物
```

## 目录结构

```
Front/
├── index.html          # 入口 HTML
├── vite.config.js      # Vite 配置
├── public/             # 静态资源，原样拷贝到构建产物
└── src/
    ├── main.js         # 应用入口，注册 Element Plus
    ├── style.css       # 全局基础样式（仅重置，组件样式由 Element Plus 提供）
    ├── App.vue         # 根组件
    └── components/     # 通用组件
```

## 待办

- 引入 `vue-router` 做路由，引入 `pinia` 做状态管理
- 封装 `axios` 请求层，对接后端 API
- 替换 `public/favicon.svg`（当前仍是 Vite 默认图标）
- 当前为全量引入 Element Plus，打包含量约 983 kB（gzip 316 kB）。若需优化，改用 `unplugin-vue-components` + `unplugin-auto-import` 按需引入

> 说明：本目录所在仓库已包含 `Backend/`（后端 Laravel 应用）。前后端分离部署，前端通过 HTTP API 与后端通信。
