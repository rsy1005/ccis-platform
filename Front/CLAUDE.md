# 华西前端约束

在这个仓库里改代码时遵守以下约定。

> **⚠️ 写代码前必读**：完整读取同目录下的 `AGENTS.md`（详版手册，共 17 节），14 条红线只是摘要，真正的约束（依赖方向、SFC 骨架、Mock 机制、门禁命令、AI 工作流）都在详版里。读完再动手。

- 技术栈是 Vue 3、TypeScript、Pinia、Element Plus、Vite、Axios。
- 目录、组件和组合式函数的命名以 `CONTRIBUTING.md` 为准。禁止新增同名文件。
- Vue 单文件保持「依赖、类型、Props、Store、状态、计算、侦听、生命周期、方法」的顺序。
- 页面通过 `shared/api` 访问接口，通过 `useDict` 显示字典，通过 `formatDate`、`formatMoney` 做格式化。
- 不新增接口字段。`src/mocks` 中的字段是演示数据，不能扩散成正式类型。
- 不使用 `as any` 和 `@ts-ignore`。
- 不引入未经说明的新依赖。
- 不把结构化业务数据写入 `localStorage` 或 `sessionStorage`。
- 单文件不超过 600 行。Store 不超过 200 行。
- 改动范围限于当前需求，不顺手重构无关文件。
