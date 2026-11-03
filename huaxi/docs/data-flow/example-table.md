# 列表示例的数据流

1. 页面调用 `useTable`，传入默认查询条件和 `fetchExampleList`。
2. `fetchExampleList` 在模拟模式下读取 `src/mocks/example-table-mock.ts`，否则请求 `GET /examples`。
3. 名称输入经过 300 毫秒防抖后，从第 1 页重新查询。状态变化立即查询。
4. 翻页沿用当前的 `query`，只改变 `pageNum` 或 `pageSize`。
5. 打开详情时清空上一次的数据，同时加载详情和分类。详情区、分类下拉、确定按钮各自有加载状态。
6. 保存成功后关闭弹窗，并调用 `refresh()` 重新拉取当前页。
7. 状态文案来自 `useDict('user_status')`，不在表格里写死「启用 / 禁用」。
