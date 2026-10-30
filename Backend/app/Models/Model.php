<?php

namespace App\Models;

use App\Models\Concerns\ApiSerializes;
use Illuminate\Database\Eloquent\Model as EloquentModel;

/**
 * 业务模型统一基类。
 *
 * 职责边界（后端代码开发规则手册 一、4）：模型只做数据访问
 * （表映射、关联关系、查询作用域、数据转换），禁止编写业务逻辑。
 * 统一约定集中在此：接口序列化（camelCase 键名、ID 转字符串、时间 Y-m-d H:i:s）；
 * 后续业务模型一律继承本类，不再直接继承 Eloquent Model。
 */
abstract class Model extends EloquentModel
{
    use ApiSerializes;
}
