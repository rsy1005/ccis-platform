# 协作约定

## 命名

- 目录使用 kebab-case，统一用复数，例如 `components`、`composables`。
- 组件文件使用 PascalCase，例如 `SearchForm.vue`。
- 组合式函数以 `use` 开头，文件名使用 camelCase，例如 `usePagination.ts`。
- 全仓库禁止同名文件，包括不同目录。
- `src` 下目录深度不超过 4 层。
- 引用使用 `@/`，不写连续的 `../`。

这些规则由 `pnpm check:filenames` 检查。

## Vue 文件顺序

1. 外部依赖
2. 类型
3. Props 与 Emits
4. Store 与 Composable
5. 响应式数据
6. 计算属性
7. 侦听
8. 生命周期
9. 方法

`<style>` 使用 `scoped`。只有动态计算的宽高、位置可以写内联样式，并在旁边说明原因。

## 状态

- 跨模块数据走 Pinia，或走 `shared/api`。
- 不要在一个模块里改另一个模块的响应式数据。
- 父子组件使用 props 向下、emit 向上。子组件不直接修改 props。
- `localStorage` 只保存令牌和界面偏好，不保存用户资料、列表和权限。

## 接口

- 字段以接口文档为准，不根据页面自己编字段名。
- `src/mocks` 里的数据只服务于框架演示。对接文档后删除对应调用。
- 分页参数使用 `pageNum`、`pageSize`。
- 输入框搜索防抖 300 毫秒。翻页时保留当前查询条件。

## 组件升格

预计被两个以上页面使用的组件，先同步用途和 Props，再开发，并更新 `docs/components.md`。

同时满足下面三条，才可以在 `src/main.ts` 注册为全局组件：

1. 至少 5 个页面使用
2. 没有写死的业务字段
3. 只通过 Props 和 Slots 与外部通信

## 提交

```bash
git add .
git commit -m "时间-前端-具体操作"
git pull origin 分支名
git push origin 分支名
```

提交说明示例：`2026/10/21-前端-初始化 Vue3 项目框架`。

提交前会执行 `lint-staged` 和文件名检查。单文件超过 600 行时先拆分，不要把整页逻辑继续堆在一个文件里。
