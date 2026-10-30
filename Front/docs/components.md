# 通用组件

业务组件目前都没有达到全局注册条件，所以没有在 `src/main.ts` 里注册。

## SearchForm

- 路径：`src/shared/ui/SearchForm.vue`
- 用途：查询区的外壳，提供查询和重置按钮。
- 插槽：默认插槽，放入 `el-form-item`。
- 事件：`search`、`reset`。

```vue
<SearchForm @search="search" @reset="reset">
  <el-form-item label="名称">
    <el-input v-model="query.keyword" @input="searchDebounced" />
  </el-form-item>
</SearchForm>
```

## DataTable

- 路径：`src/shared/ui/DataTable.vue`
- 用途：带加载、空状态和分页的表格外壳。表格高度跟随容器，表体内部滚动。
- Props：`data`、`loading`、`total`、`pageNum`、`pageSize`、`rowKey`（默认 `id`）。
- 事件：`pageChange`、`pageSizeChange`。
- 插槽：默认插槽放列定义，`toolbar` 放表格上方按钮。

```vue
<DataTable
  :data="list"
  :loading="loading"
  :total="total"
  :page-num="pageNum"
  :page-size="pageSize"
  @page-change="handlePageChange"
  @page-size-change="handlePageSizeChange"
>
  <el-table-column prop="name" label="名称" />
</DataTable>
```

## PageBack

- 路径：`src/shared/ui/PageBack.vue`
- 用途：子页面返回上一级。返回目标取路由 `meta.back`，按钮文案取 `meta.backLabel`（默认「返回上一级」）；未配置 `meta.back` 时不渲染。
- 逻辑：浏览历史上一页正是返回目标时回退历史，否则直接跳转，兼容外部链接直接打开子页面的情况。

```ts
// router.ts 路由 meta
meta: { back: { name: 'patients' }, backLabel: '返回患者列表' }
```

```vue
<PageBack class="detail-page__back" />
```

## 指令

`v-permission` 定义在 `src/directives/permission-directive.ts`。传入一个权限码或权限码数组，权限变化后会重新判断并隐藏元素。
