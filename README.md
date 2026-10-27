# 转绘工作台

## 当前代码实现开发清单

**M1 基础闭环**：管理员开户、用户登录、项目与模型规则快照、8MiB分片断点上传、ZIP安全解压和集/Part/提示词/图片视频资产解析。

所有项目代码位于 `D:\workflow\上线转绘\web`。运行数据在 `DATA_ROOT` （容器默认为 `/data`），不写进代码目录。

## 技术栈

- **前端**：Vue 3、TypeScript、Vite、Element Plus。
- **API**：Python 3.12、FastAPI、SQLAlchemy 2、Alembic、MySQL 8.4。
- **后台任务**：Celery + Redis 7；ZIP导入不阻塞API。
- **上传**：浏览器分片、每片SHA-256、服务端验总哈希校验和续传。
- **部署**：Docker Compose、Nginx；外部域名/TLS建议由云负载均衡或经审核的 HTTPS反向代理承载。
