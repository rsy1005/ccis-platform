# ADR 001：初始化 Vue 3 管理后台框架

## 背景

新前端需要同时满足《开发手册》和《前端开发规范与最佳实践》：Vue 3、Pinia、TypeScript、统一报错、可复用的列表能力，以及可检查的目录命名。

## 决策

- 使用 Vite、Vue 3、Vue Router、Pinia、Element Plus、Axios、Sass。
- 顶层按职责拆成 `app`、`features`、`shared`、`composables`、`stores`、`utils`、`constants`。
- 静态字典放在 `constants/dict.ts`，运行时只从 `useDictStore` 读取。页面不直接引用常量映射。
- 校验规则放在 `constants/validation.ts`。`useFormValidate` 只负责调用表单实例，不保存规则。
- `usePagination` 只管理页码和条数。`useTable` 负责加载、列表、查询、重置和翻页。
- 开发环境用 `VITE_USE_MOCK=true` 提供登录和列表示例。模拟数据集中在 `src/mocks`，并在文件头标明不是正式接口字段。
- 代码检查使用 `@antfu/eslint-config`，格式使用 Prettier：行宽 100、单引号、无分号、尾逗号。
- TypeScript 固定在 5.9，以匹配当前 ESLint 解析器支持的版本。

## 后果

- 新页面可以沿列表示例接上真实接口，替换 `shared/api` 中的模拟分支即可。
- 模拟字段一旦被业务页面继续使用，就会和正式接口文档冲突。对接时必须删掉对应 mock 调用。
- 整库注册了 Element Plus。业务组件仍然不能全局注册，除非满足规范里的三条标准。
