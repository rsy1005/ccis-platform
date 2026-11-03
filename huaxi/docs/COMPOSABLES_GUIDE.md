# 组合式函数

路径都在 `src/composables`。一个函数只做一类事情，并且要在组件的 `setup` 里调用。

| 函数              | 职责                                                                    |
| ----------------- | ----------------------------------------------------------------------- |
| `usePagination`   | 只保存 `pageNum`、`pageSize`、`total`                                   |
| `useTable`        | 组合加载状态、列表、查询、重置、防抖搜索和翻页                          |
| `usePermission`   | 判断权限码。模板里的隐藏交给 `v-permission`                             |
| `useDict`         | 读取字典。远程字典由 Store 缓存，不在每个页面重复请求                   |
| `useUpload`       | 生成预览地址，并在组件卸载时释放                                        |
| `useExport`       | 下载文件并释放对象地址。返回 JSON 错误时不把技术内容展示给用户          |
| `useImport`       | 包住导入过程的加载状态                                                  |
| `useFormValidate` | 调用 Element Plus 表单的校验和重置。规则放在 `constants/validation.ts`  |
| `useRequest`      | 管理一次请求的 `loading`、`data`、`error`，后返回的旧请求不会覆盖新结果 |
| `useDebounce`     | 默认延迟 300 毫秒，组件卸载时清掉定时器                                 |

输入框搜索使用 `searchDebounced`。状态下拉和点击查询使用立即执行的 `search`。重置会清空条件并回到第 1 页。翻页不会清空查询条件。

请求飞行数量由 `useRequestLoading()` 统计，定义在 `src/utils/request.ts`。页面自己的按钮和表格仍然使用各自的 `loading`。
