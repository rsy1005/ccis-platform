<?php

/*
|--------------------------------------------------------------------------
| 业务接口 v1（/api/v1）
|--------------------------------------------------------------------------
|
| 前缀与限流由 RouteServiceProvider 统一挂载，本文件只写端点，不再加 prefix。
|
| 分模块拆分：新增模块时建 routes/modules/{module}.php，并在此 require。
| 不要把 200 多个接口堆进同一个文件（后端手册 6.1 体量控制）。
|
| 模块目录建议（与接口文档、app/Http/Controllers 对齐）：
|   auth / users / dispatch / patients / consultations
|   warning / monitoring / critical / transfer / bed / device / center
|   quality / support / handover
|
| 已注册模块（随开发进度补充）：
|   device —— 床旁设备（接口文档 02 §4.4）
|   warning —— 院内早期预警（接口文档 02 §4.1.1 — §4.1.5）
|   message —— 统一消息（接口文档 02 §4.1.6 — §4.1.9）
|
*/

require __DIR__.'/modules/device.php';
require __DIR__.'/modules/warning.php';
require __DIR__.'/modules/message.php';
