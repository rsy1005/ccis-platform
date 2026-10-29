# 架构说明

## 模块关系

```text
页面 features
  -> composables / stores
  -> shared/api
  -> utils/request
  -> 后端 /api
```

- `features` 之间不互相引用内部状态。
- 登录态在 `useUserStore`，权限码在 `usePermissionStore`，字典在 `useDictStore`。
- 页面跳转使用路由。需要带回跳地址时只接受以 `/` 开头的站内路径。
- 令牌过期由请求层调用 `clearSession()`，再回到登录页。Store 自己不操作路由。

## 通信

| 场景                     | 做法                                          |
| ------------------------ | --------------------------------------------- |
| 父子组件                 | props 向下，emit 向上                         |
| 兄弟或跨页面             | Pinia                                         |
| 跨层级但只服务一棵组件树 | provide / inject，并在 provide 处写明下游文件 |
| 全局会话、权限、字典     | Pinia                                         |

当前框架没有使用 provide / inject。需要时在提供数据的位置写明每一个下游文件，否则不使用。

事件总线使用 `mitt` 前，需要先说明为什么 Pinia 或 provide / inject 不合适。框架暂未安装 `mitt`。

## 启动顺序

1. 安装 Pinia
2. 把静态字典写入字典 Store
3. 注册令牌失效后的清理函数
4. 如果本地已有令牌，请求会话并恢复权限
5. 安装路由和 Element Plus
6. 注册 `v-permission`
7. 挂载应用

## 权限

路由 `meta.permission` 在权限加载完成后参与判断。指令 `v-permission` 会监听权限码变化，权限消失时隐藏元素。

演示账号拥有 `example:view`、`example:create`。
