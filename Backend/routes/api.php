<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Consultation\ConsultationCancelController;
use App\Http\Controllers\Api\Consultation\ConsultationCommandController;
use App\Http\Controllers\Api\Consultation\ConsultationCoordinationController;
use App\Http\Controllers\Api\Consultation\ConsultationDoctorQueryController;
use App\Http\Controllers\Api\Consultation\ConsultationFinishController;
use App\Http\Controllers\Api\Consultation\ConsultationHandoverController;
use App\Http\Controllers\Api\Consultation\ConsultationHandoverHandleController;
use App\Http\Controllers\Api\Consultation\ConsultationHandoverQueryController;
use App\Http\Controllers\Api\Consultation\ConsultationJoinLinkController;
use App\Http\Controllers\Api\Consultation\ConsultationOpinionCommandController;
use App\Http\Controllers\Api\Consultation\ConsultationOpinionQueryController;
use App\Http\Controllers\Api\Consultation\ConsultationParticipantCommandController;
use App\Http\Controllers\Api\Consultation\ConsultationParticipantQueryController;
use App\Http\Controllers\Api\Consultation\ConsultationQueryController;
use App\Http\Controllers\Api\Consultation\ConsultationQuickCreateController;
use App\Http\Controllers\Api\Consultation\ConsultationStatsController;
use App\Http\Controllers\Api\Consultation\ConsultationWorkflowController;
use App\Http\Controllers\Api\Consultation\ConsultationWorkspaceController;
use App\Http\Controllers\Api\Consultation\VehicleConsultationStatusController;
use App\Http\Controllers\Api\DutyQueue\DutyQueueCommandController;
use App\Http\Controllers\Api\DutyQueue\DutyQueueController;
use App\Http\Controllers\Api\IngestController;
use App\Http\Controllers\Bed\BedAlertQueryController;
use App\Http\Controllers\Bed\BedDetailQueryController;
use App\Http\Controllers\Bed\BedDeviceQueryController;
use App\Http\Controllers\Bed\BedListQueryController;
use App\Http\Controllers\Bed\BedQueryController;
use App\Http\Controllers\Bed\BedReservedQueryController;
use App\Http\Controllers\Bed\BedSummaryQueryController;
use App\Http\Controllers\DepartmentMonitor\DepartmentMonitorAlertCategoriesController;
use App\Http\Controllers\DepartmentMonitor\DepartmentMonitorDepartmentsController;
use App\Http\Controllers\DepartmentMonitor\DepartmentMonitorIcuAlertsController;
use App\Http\Controllers\DepartmentMonitor\DepartmentMonitorInterventionsController;
use App\Http\Controllers\DepartmentMonitor\DepartmentMonitorInterventionWorkflowController;
use App\Http\Controllers\DepartmentMonitor\DepartmentMonitorSummaryController;
use App\Http\Controllers\Device\DeviceQueryController;
use App\Http\Controllers\EmergencyDispatch\DispatchTask\DispatchScreenController;
use App\Http\Controllers\EmergencyDispatch\DispatchTask\DispatchTaskCommandController;
use App\Http\Controllers\EmergencyDispatch\DispatchTask\DispatchTaskQueryController;
use App\Http\Controllers\EmergencyDispatch\Event\EventCommandController;
use App\Http\Controllers\EmergencyDispatch\Event\EventQueryController;
use App\Http\Controllers\EmergencyDispatch\Event\EventWorkflowController;
use App\Http\Controllers\EmergencyDispatch\ExternalCase\ExternalCaseController;
use App\Http\Controllers\EmergencyDispatch\Patient\IdentityLinkController;
use App\Http\Controllers\EmergencyDispatch\Patient\OcrController;
use App\Http\Controllers\EmergencyDispatch\Patient\PatientCommandController;
use App\Http\Controllers\EmergencyDispatch\Patient\PatientQueryController;
use App\Http\Controllers\EmergencyDispatch\Patient\PrehospitalRecordQueryController;
use App\Http\Controllers\EmergencyDispatch\Patient\RegistrationCommandController;
use App\Http\Controllers\Expert\ExpertCommandController;
use App\Http\Controllers\Expert\ExpertQueryController;
use App\Http\Controllers\Expert\ExpertWorkflowController;
use App\Http\Controllers\FiveCenters\FiveCentersOverviewController;
use App\Http\Controllers\FiveCenters\FiveCentersPatientListController;
use App\Http\Controllers\FiveCenters\FiveCentersReceiveConsultationActionController;
use App\Http\Controllers\FiveCenters\FiveCentersReceiveConsultationListController;
use App\Http\Controllers\GrassrootsMonitor\GrassrootsMonitorAdmissionDetailController;
use App\Http\Controllers\GrassrootsMonitor\GrassrootsMonitorAdmissionRecordsController;
use App\Http\Controllers\GrassrootsMonitor\GrassrootsMonitorAdmissionVitalsController;
use App\Http\Controllers\GrassrootsMonitor\GrassrootsMonitorSummaryController;
use App\Http\Controllers\GrassrootsMonitor\GrassrootsMonitorVitalsController;
use App\Http\Controllers\Quality\QualityIssueCommandController;
use App\Http\Controllers\Quality\QualityIssueQueryController;
use App\Http\Controllers\Quality\QualityRuleController;
use App\Http\Controllers\Quality\QualityStandardController;
use App\Http\Controllers\Quality\QualityStatisticsController;
use App\Http\Controllers\Message\MessageQueryController;
use App\Http\Controllers\Message\MessageReadController;
use App\Http\Controllers\Org\DepartmentCommandController;
use App\Http\Controllers\Org\DepartmentQueryController;
use App\Http\Controllers\Org\DepartmentWorkflowController;
use App\Http\Controllers\Role\RoleCommandController;
use App\Http\Controllers\Role\RoleQueryController;
use App\Http\Controllers\Upload\UploadController;
use App\Http\Controllers\User\UserCommandController;
use App\Http\Controllers\User\UserQueryController;
use App\Http\Controllers\User\UserWorkflowController;
use App\Http\Controllers\Vehicle\VehicleMileageQueryController;
use App\Http\Controllers\Vehicle\VehicleQueryController;
use App\Http\Controllers\Vehicle\VehicleStatusQueryController;
use App\Http\Controllers\Vehicle\VehicleVitalLatestQueryController;
use App\Http\Controllers\Warning\WarningActionController;
use App\Http\Controllers\Warning\WarningQueryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
| 约定：
|   - 业务接口统一走 /api/v1 分组（外层 prefix('v1')），不另建路由文件；
|   - 文件内按业务模块用注释分区，模块内部再按鉴权要求分组；
|   - 每条路由上方必须有一行中文注释，写清接口文档编号与用途。
|
*/

/*
|--------------------------------------------------------------------------
| 外部来源统一接入（R-026）
|--------------------------------------------------------------------------
|
| 所有外部来源共用此端点，由 source.auth 中间件按凭据识别来源身份。
| 这样来源治理集中在 source_registry 一处，不散落到路由定义里。
|
*/
// 外部来源统一接入
Route::middleware('source.auth')->post('/ingest', IngestController::class);

/*
|--------------------------------------------------------------------------
| 业务接口 v1（/api/v1）
|--------------------------------------------------------------------------
|
| 业务接口 Base URL 为 /api/v1（接口文档总览 §2），按业务模块分区；
| 各模块的鉴权要求不同，因此鉴权中间件下沉到模块分组内部声明：
| 需要登录的挂 auth:api + account.enabled，免鉴权的入口不挂。
|
*/
Route::prefix('v1')->group(function () {
    /*
    |----------------------------------------------------------------------
    | 登录认证（接口文档 05 §4.1）
    |----------------------------------------------------------------------
    |
    | 登录与刷新令牌是免鉴权入口（凭密码 / 凭刷新令牌换发）；
    | 退出登录需要当前访问令牌，因此单独挂 auth:api。
    |
    */
    // 4.1.1 登录：凭登录名与密码签发访问令牌与刷新令牌
    Route::post('/auth/login', [AuthController::class, 'store']);

    // 4.1.3 刷新访问令牌：凭刷新令牌一次性轮换换发新令牌
    Route::post('/auth/refresh-token', [AuthController::class, 'refresh']);

    // 4.1.2 退出登录：当前访问令牌失效并撤销刷新令牌
    Route::post('/auth/logout', [AuthController::class, 'destroy'])->middleware('auth:api');

    // 4.2.1 获取当前登录用户信息（主角色 roleCode + 页面权限码 pages）
    Route::get('/auth/me', [AuthController::class, 'me'])->middleware(['auth:api', 'account.enabled']);

    /*
    |----------------------------------------------------------------------
    | 远程会诊（接口文档 01 §4.3）
    |----------------------------------------------------------------------
    |
    | 鉴权：auth:api（JWT）+ account.enabled（停用账号即时失效）。
    | 权限：页面级 RBAC 已启用，系统配置类接口挂 permission 中间件；
    | 会诊等业务页面当前只做登录鉴权，待各角色授权数据就绪后逐步接入。
    |
    | 已实现：4.3.1 列表 / 4.3.2 发起 / 4.3.3 详情 /
    |         4.3.4 修改 / 4.3.5 接单分派 / 4.3.6 开始 / 4.3.7 结束 /
    |         4.3.8 取消 / 4.3.9 入会链接 / 4.3.10 参与人列表 / 4.3.11 追加参与人 /
    |         4.3.12 过程意见列表 / 4.3.13 提交过程意见 /
    |         4.3.18 会诊队列统计 / 4.3.19 可呼医生名录 / 4.3.20 车辆会诊状态 /
    |         4.3.21 会诊转交 / 4.3.22 接受转交 / 4.3.23 拒绝承接 / 4.3.24 转交记录查询。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->group(function () {
        // 4.3.1 会诊单列表查询
        Route::get('/consultations', [ConsultationQueryController::class, 'index']);

        // 4.3.2 发起远程会诊
        Route::post('/consultations', [ConsultationCommandController::class, 'store']);

        // 3.2.1 救护车一键发起（静态路径必须先于 /consultations/{id} 注册）
        Route::post('/consultations/quick', [ConsultationQuickCreateController::class, 'store']);

        // 4.3.18 会诊队列统计（静态路径必须先于 /consultations/{id} 注册）
        Route::get('/consultations/stats', [ConsultationStatsController::class, 'show']);

        // 4.3.19 可呼医生名录（静态路径必须先于 /consultations/{id} 注册）
        Route::get('/consultations/doctors', [ConsultationDoctorQueryController::class, 'index']);

        // 4.3.3 会诊单详情查询（路径参数非数字直接 404，不进 Service 做二次判断）
        Route::get('/consultations/{id}', [ConsultationQueryController::class, 'show'])->whereNumber('id');

        // 4.3.4 修改会诊单
        Route::put('/consultations/{id}', [ConsultationCommandController::class, 'update'])->whereNumber('id');

        // 4.3.5 会诊接单/分派
        Route::post('/consultations/{id}/accept', [ConsultationWorkflowController::class, 'accept'])->whereNumber('id');

        // 4.3.6 开始会诊
        Route::post('/consultations/{id}/start', [ConsultationWorkflowController::class, 'start'])->whereNumber('id');

        // 4.3.7 结束会诊
        Route::post('/consultations/{id}/finish', [ConsultationFinishController::class, 'finish'])->whereNumber('id');

        // 4.3.8 取消会诊
        Route::post('/consultations/{id}/cancel', [ConsultationCancelController::class, 'cancel'])->whereNumber('id');

        // 4.3.9 获取入会链接
        Route::get('/consultations/{id}/join-link', [ConsultationJoinLinkController::class, 'show'])->whereNumber('id');

        // 4.3.10 会诊参与人列表
        Route::get('/consultations/{id}/participants', [ConsultationParticipantQueryController::class, 'index'])->whereNumber('id');

        // 4.3.11 追加会诊参与人
        Route::post('/consultations/{id}/participants', [ConsultationParticipantCommandController::class, 'store'])->whereNumber('id');

        // 4.3.12 过程意见列表
        Route::get('/consultations/{id}/opinions', [ConsultationOpinionQueryController::class, 'index'])->whereNumber('id');

        // 4.3.13 提交过程意见
        Route::post('/consultations/{id}/opinions', [ConsultationOpinionCommandController::class, 'store'])->whereNumber('id');

        // 4.3.20 车辆会诊状态查询
        Route::get('/vehicles/{vehicleId}/consultation-status', [VehicleConsultationStatusController::class, 'show'])->whereNumber('vehicleId');

        // 4.3.21 会诊转交
        Route::post('/consultations/{id}/handover', [ConsultationHandoverController::class, 'store'])->whereNumber('id');

        // 4.3.22 接受转交
        Route::post('/consultations/{id}/handover/accept', [ConsultationHandoverHandleController::class, 'accept'])->whereNumber('id');

        // 4.3.23 拒绝承接
        Route::post('/consultations/{id}/handover/reject', [ConsultationHandoverHandleController::class, 'reject'])->whereNumber('id');

        // 4.3.24 转交记录查询
        Route::get('/consultations/{id}/handovers', [ConsultationHandoverQueryController::class, 'index'])->whereNumber('id');

        // 4.3.25 请求协调
        Route::post('/consultations/{id}/coordination', [ConsultationCoordinationController::class, 'store'])->whereNumber('id');

        // 4.3.28 会诊统一工作区
        Route::get('/consultations/{id}/workspace', [ConsultationWorkspaceController::class, 'show'])->whereNumber('id');
    });

    /*
    |--------------------------------------------------------------------------
    | 值班队列（接口文档 01 §4.3）
    |--------------------------------------------------------------------------
    |
    | 值班队列承载「机构、科室、值班时段、当班人员、兜底值班医生」配置，
    | 供待接单路由、超时提醒与兜底展示使用。
    |
    */
    Route::middleware(['auth:api', 'account.enabled', 'permission:system:duty'])->group(function () {
        // 4.3.26 值班队列查询
        Route::get('/duty-queues', [DutyQueueController::class, 'index']);

        // 4.3.27 值班队列维护
        Route::post('/duty-queues', [DutyQueueCommandController::class, 'store']);
        Route::put('/duty-queues/{id}', [DutyQueueCommandController::class, 'update'])->whereNumber('id');
        Route::put('/duty-queues/{id}/status', [DutyQueueCommandController::class, 'status'])->whereNumber('id');
    });

    /*
    |----------------------------------------------------------------------
    | 智慧急救调度
    |----------------------------------------------------------------------
    |
    | 急救事件 9 个接口 + 实时出警 6 个接口，路径以接口文档 V1.4 为基线。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->group(function () {
        // ========== 急救事件 ==========
        // 列表查询
        Route::get('/events', [EventQueryController::class, 'index']);
        // 接警建档
        Route::post('/events', [EventCommandController::class, 'store']);
        // 新增急救事件（手动创建，只报事件不派车）
        Route::post('/events/manual', [EventCommandController::class, 'storeManual']);
        // 事件详情
        Route::get('/events/{id}', [EventQueryController::class, 'show']);
        // 状态推进
        Route::post('/events/{id}/status', [EventWorkflowController::class, 'status']);
        // 救治方案查询
        Route::get('/events/{id}/treatment-plan', [EventQueryController::class, 'treatmentPlan']);
        // 修改事件信息
        Route::put('/events/{id}', [EventCommandController::class, 'update']);
        // 事件作废（软删除）
        Route::delete('/events/{id}', [EventCommandController::class, 'destroy']);
        // 关闭事件
        Route::post('/events/{id}/close', [EventWorkflowController::class, 'close']);
        // 一键出警
        Route::post('/events/{id}/dispatch', [EventWorkflowController::class, 'dispatch']);

        // ========== 实时报警 ==========
        // 120 待派车列表
        Route::get('/dispatch/tasks', [DispatchTaskQueryController::class, 'index']);
        // 手工创建
        Route::post('/dispatch/tasks', [DispatchTaskCommandController::class, 'store']);
        // 派车车辆下拉
        Route::get('/dispatch/vehicle-options', [DispatchTaskQueryController::class, 'vehicleOptions']);
        // 任务详情
        Route::get('/dispatch/tasks/{id}', [DispatchTaskQueryController::class, 'show']);
        // 实时调度大屏
        Route::get('/dispatch/screen', [DispatchScreenController::class, 'show']);
        // 120 推送病例
        Route::get('/dispatch/external-cases', [ExternalCaseController::class, 'show']);

        // 调度患者登记
        Route::post('/patients', [PatientCommandController::class, 'store']);

        /*
        |----------------------------------------------------------------------
        | 患者登记（接口文档 01 §4.4）
        |----------------------------------------------------------------------
        |
        | 44 列表 / 45 现场建档 / 46 修改 / 47 证件 OCR / 48 120 推送登记 /
        | 49、50 院前病历 / 51 体征时序 / 54、55 NEWS / 56 病历子记录 /
        | 57 用药 / 58 护理 / 59 临时编号预取 / 60 统一摘要 /
        | 61~64 身份关联；52、53 为内部接口，注册在 routes/internal.php。
        | 静态路由（/patients/temp-no 等）先于参数路由注册。
        |
        */
        // 4.4.1 患者列表查询
        Route::get('/patients', [PatientQueryController::class, 'index']);

        // 4.4.16 临时编号预取（静态路由，先于 /patients/{id} 注册）
        Route::post('/patients/temp-no', [PatientCommandController::class, 'tempNo']);

        // 4.4.3 患者信息修改
        Route::put('/patients/{id}', [PatientCommandController::class, 'update'])->whereNumber('id');

        // 4.4.2 现场登记建档
        Route::post('/registrations', [RegistrationCommandController::class, 'store']);

        // 4.4.5 120 患者推送登记
        Route::post('/registrations/120-push', [RegistrationCommandController::class, 'push120']);

        // 证件图片上传（返回 imageUrl，供 4.4.4 证件 OCR 识别使用）
        Route::post('/uploads/id-card', [UploadController::class, 'store']);

        // 4.4.4 证件 OCR 识别
        Route::post('/ocr/id-card', [OcrController::class, 'idCard']);

        // 4.4.6 院前病历列表查询
        Route::get('/prehospital-records', [PrehospitalRecordQueryController::class, 'index']);

        // 4.4.7 院前病历详情查询
        Route::get('/prehospital-records/{id}', [PrehospitalRecordQueryController::class, 'show'])->whereNumber('id');

        // 4.4.8 体征时序查询
        Route::get('/patients/{patientId}/vitals', [PatientQueryController::class, 'vitals'])->whereNumber('patientId');

        // 4.4.11 获取最新 NEWS 评分
        Route::get('/patients/{patientId}/news/latest', [PatientQueryController::class, 'newsLatest'])->whereNumber('patientId');

        // 4.4.12 NEWS 评分历史查询
        Route::get('/patients/{patientId}/news/history', [PatientQueryController::class, 'newsHistory'])->whereNumber('patientId');

        // 4.4.13 病历子记录查询
        Route::get('/patients/{patientId}/clinical-records', [PatientQueryController::class, 'clinicalRecords'])->whereNumber('patientId');

        // 4.4.14 用药记录列表
        Route::get('/patients/{patientId}/medication-records', [PatientQueryController::class, 'medicationRecords'])->whereNumber('patientId');

        // 4.4.15 护理记录列表
        Route::get('/patients/{patientId}/nursing-records', [PatientQueryController::class, 'nursingRecords'])->whereNumber('patientId');

        // 4.4.17 患者统一情况摘要
        Route::get('/patients/{patientId}/summary', [PatientQueryController::class, 'summary'])->whereNumber('patientId');

        // 4.4.18 正式档案候选查询
        Route::get('/patients/{patientId}/identity-candidates', [PatientQueryController::class, 'identityCandidates'])->whereNumber('patientId');

        // 4.4.19 确认身份关联
        Route::post('/patients/{patientId}/identity-link', [IdentityLinkController::class, 'store'])->whereNumber('patientId');

        // 4.4.20 关联记录查询
        Route::get('/patients/{patientId}/identity-links', [PatientQueryController::class, 'identityLinks'])->whereNumber('patientId');

        // 4.4.21 更正关联
        Route::post('/patients/{patientId}/identity-links/{linkId}/correct', [IdentityLinkController::class, 'correct'])->whereNumber('patientId', 'linkId');

        // ========== 人员管理 ==========
        Route::middleware('permission:system:user')->group(function () {
            // 4.3.1 医务人员列表
            Route::get('/users', [UserQueryController::class, 'index']);
            // 4.3.2 创建医务人员账号
            Route::post('/users', [UserCommandController::class, 'store']);
            // 4.3.3 获取人员详情
            Route::get('/users/{userId}', [UserQueryController::class, 'show']);
            // 4.3.4 更新人员信息
            Route::put('/users/{userId}', [UserWorkflowController::class, 'update']);
            // 4.3.5 启用/停用账号
            Route::put('/users/{userId}/status', [UserWorkflowController::class, 'status']);
            // 4.3.6 删除人员（软删除）
            Route::delete('/users/{id}', [UserWorkflowController::class, 'destroy']);
            // 4.3.7 重置密码
            Route::put('/users/{userId}/password', [UserWorkflowController::class, 'password']);
        });

        // ========== 科室管理（接口文档 06 §4.13） ==========
        Route::middleware('permission:system:department')->group(function () {
            // 4.13.1 科室列表
            Route::get('/departments', [DepartmentQueryController::class, 'index']);
            // 4.13.1 科室详情
            Route::get('/departments/{id}', [DepartmentQueryController::class, 'show'])->whereNumber('id');
            // 4.13.1 新增科室
            Route::post('/orgs/{orgId}/departments', [DepartmentCommandController::class, 'store'])->whereNumber('orgId');
            // 4.13.1 修改科室
            Route::put('/departments/{id}', [DepartmentCommandController::class, 'update'])->whereNumber('id');
            // 4.13.1 停用科室
            Route::delete('/departments/{id}', [DepartmentWorkflowController::class, 'destroy'])->whereNumber('id');
            // 4.13.2 启用/停用科室
            Route::put('/departments/{id}/status', [DepartmentWorkflowController::class, 'status'])->whereNumber('id');
        });
    });

    /*
    |----------------------------------------------------------------------
    | 系统配置 · 角色权限（角色权限接口文档）
    |----------------------------------------------------------------------
    |
    | 角色列表、可分配权限点、角色权限详情与全量覆盖保存。
    | 静态路径 /roles/permissions 必须先于 /roles/{id} 注册，避免被动态段吞掉。
    |
    */
    Route::middleware(['auth:api', 'account.enabled', 'permission:system:role'])->prefix('roles')->group(function () {
        // 1 获取角色权限列表
        Route::get('/', [RoleQueryController::class, 'index']);

        // 2 新增角色
        Route::post('/', [RoleCommandController::class, 'store']);

        // 4 获取全部可分配权限点（静态路径，先于 /roles/{id} 注册）
        Route::get('/permissions', [RoleQueryController::class, 'permissions']);

        // 5 获取角色权限详情
        Route::get('/{id}/permissions', [RoleQueryController::class, 'showPermissions'])->whereNumber('id');

        // 6 保存角色权限（全量覆盖，version 乐观锁）
        Route::put('/{id}/permissions', [RoleCommandController::class, 'savePermissions'])->whereNumber('id');

        // 3 编辑角色
        Route::put('/{id}', [RoleCommandController::class, 'update'])->whereNumber('id');
    });

    /*
    |----------------------------------------------------------------------
    | 专家库 · 专家管理（专家管理接口文档）
    |----------------------------------------------------------------------
    |
    | 专家档案与登录账号一一对应；新增时同步开通账号，删除时同步软删除。
    | 静态路径 /experts/operation-logs 先于 /experts/{id} 注册。
    |
    */
    Route::middleware(['auth:api', 'account.enabled', 'permission:system:expert'])->prefix('experts')->group(function () {
        // 1 专家列表
        Route::get('/', [ExpertQueryController::class, 'index']);

        // 3 新增专家（同步开通账号）
        Route::post('/', [ExpertCommandController::class, 'store']);

        // 10 查询专家操作日志（静态路径，先于 /experts/{id} 注册）
        Route::get('/operation-logs', [ExpertQueryController::class, 'operationLogs']);

        // 2 专家详情
        Route::get('/{id}', [ExpertQueryController::class, 'show'])->whereNumber('id');

        // 4 编辑专家
        Route::put('/{id}', [ExpertCommandController::class, 'update'])->whereNumber('id');

        // 5 删除专家（同步删除账号）
        Route::delete('/{id}', [ExpertCommandController::class, 'destroy'])->whereNumber('id');

        // 6 停用 / 恢复专家
        Route::put('/{id}/status', [ExpertWorkflowController::class, 'status'])->whereNumber('id');

        // 7 切换工作状态
        Route::put('/{id}/work-status', [ExpertWorkflowController::class, 'workStatus'])->whereNumber('id');

        // 8 重置登录密码
        Route::put('/{id}/password', [ExpertWorkflowController::class, 'password'])->whereNumber('id');

        // 9 启用 / 禁用登录账号
        Route::put('/{id}/account/status', [ExpertWorkflowController::class, 'accountStatus'])->whereNumber('id');
    });

    /*
    |----------------------------------------------------------------------
    | 床旁设备 / 院内早期预警 / 统一消息 / 科室监控（接口文档 02）
    |----------------------------------------------------------------------
    |
    | 固定路径必须先于 {id} 注册，否则会被 {id} 吞掉。
    | 权限：预警模块按页面权限码控制——台账/详情/处置 warning:ledger、
    | 总览 warning:overview、科室监控 warning:department、重点关注 warning:focus；
    | 无授权角色统一 403。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->prefix('warnings')->group(function () {
        // 4.1.2 获取预警处置台账（页面权限 warning:ledger）
        Route::get('/', [WarningQueryController::class, 'index'])
            ->middleware('permission:warning:ledger');

        // 4.1.1 获取预警总览（页面权限 warning:overview）
        Route::get('/overview', [WarningQueryController::class, 'overview'])
            ->middleware('permission:warning:overview');

        // 4.1.5 获取重点关注患者列表（页面权限 warning:focus）
        Route::get('/focus-patients', [WarningQueryController::class, 'focusPatients'])
            ->middleware('permission:warning:focus');

        // 4.2.1 科室维度预警汇总（页面权限 warning:department）
        Route::get('/departments', [WarningQueryController::class, 'departments'])
            ->middleware('permission:warning:department');

        // 4.2.2 单科室预警明细（页面权限 warning:department；静态路径先于 {id}）
        Route::get('/departments/{dept}/detail', [WarningQueryController::class, 'departmentDetail'])
            ->whereNumber('dept')
            ->middleware('permission:warning:department');

        // 4.2.3 科室摄像头清单（页面权限 warning:department；静态路径先于 {id}）
        Route::get('/departments/{dept}/cameras', [WarningQueryController::class, 'departmentCameras'])
            ->whereNumber('dept')
            ->middleware('permission:warning:department');

        // 4.1.3 获取预警详情；{id} 限制数字，非数字走路由 404（页面权限 warning:ledger）
        Route::get('/{id}', [WarningQueryController::class, 'show'])
            ->whereNumber('id')
            ->middleware('permission:warning:ledger');

        // 4.1.4 预警处置动作（页面权限 warning:ledger）
        Route::post('/{id}/actions', [WarningActionController::class, 'store'])
            ->whereNumber('id')
            ->middleware('permission:warning:ledger');
    });

    /*
    |----------------------------------------------------------------------
    | 统一消息（接口文档 02 §4.1.6 — §4.1.9）
    |----------------------------------------------------------------------
    |
    | 固定路径必须先于 /{id}/read 注册。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->prefix('messages')->group(function () {
        // 4.1.6 获取消息列表
        Route::get('/', [MessageQueryController::class, 'index']);

        // 4.1.9 获取未读消息数
        Route::get('/unread-count', [MessageQueryController::class, 'unreadCount']);

        // 4.1.8 消息全部已读
        Route::put('/read-all', [MessageReadController::class, 'readAll']);

        // 4.1.7 消息单条已读
        Route::put('/{id}/read', [MessageReadController::class, 'read'])->whereNumber('id');
    });

    /*
    |----------------------------------------------------------------------
    | 床旁设备（接口文档 02 §4.4）
    |----------------------------------------------------------------------
    |
    | 只读镜像：不提供新增 / 编辑 / 删除 / 绑定 / 解绑。
    | 静态路径 type-options 必须先于 {id} 注册，否则会被 {id} 吞掉。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->prefix('devices')->group(function () {
        // 4.4.1 获取设备列表
        Route::get('/', [DeviceQueryController::class, 'index']);

        // 4.4.3 获取设备类型选项
        Route::get('/type-options', [DeviceQueryController::class, 'typeOptions']);

        // 4.4.2 获取设备详情
        Route::get('/{id}', [DeviceQueryController::class, 'show'])->whereNumber('id');
    });

    /*
    |----------------------------------------------------------------------
    | 床位监控模块（接口文档 3.4）
    |----------------------------------------------------------------------
    |
    | 床位总览/汇总/列表/详情/告警/预留/绑定设备 8 个查询接口。
    | /beds/{id} 等参数路由必须注册在 /beds/stats 等静态路由之后，
    | 否则静态路径会被 {id} 通配吞掉。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->group(function () {
        // 获取床位总览统计（4.3.1）
        Route::get('/beds/stats', [BedQueryController::class, 'stats']);

        // 获取危重事件告警（4.3.6）
        Route::get('/beds/alerts', [BedAlertQueryController::class, 'list']);

        // 获取医院床位汇总（4.3.2）
        Route::get('/beds/hospitals', [BedSummaryQueryController::class, 'hospitals']);

        // 获取科室床位汇总（4.3.3）
        Route::get('/beds/departments', [BedSummaryQueryController::class, 'departments']);

        // 获取床位列表（4.3.4）
        Route::get('/beds', [BedListQueryController::class, 'list']);

        // 获取预留床位列表（4.3.7）
        Route::get('/beds/reserved', [BedReservedQueryController::class, 'reserved']);

        // 获取床位监护详情（4.3.5）；详情路由限制数字：非数字 ID 走路由 404，
        // 避免 pgsql bigint 类型转换 500
        Route::get('/beds/{id}', [BedDetailQueryController::class, 'detail'])->whereNumber('id');

        // 获取床位绑定设备列表（4.3.8）；{id} 的数字校验在 BedDeviceListRequest，
        // 非数字 ID 走参数错误（422/10001）而非路由级 404
        // —— 参数路由统一放最后，避免通配吞掉上面的静态路径
        Route::get('/beds/{id}/devices', [BedDeviceQueryController::class, 'devices']);
    });

    /*
    |----------------------------------------------------------------------
    | 车辆监控（接口文档 01 §4.5）
    |----------------------------------------------------------------------
    |
    | 台账、排班、轨迹、车载设备均为只读；写入走 /internal/v1（routes/internal.php）。
    | 鉴权：auth:api（JWT）+ account.enabled（停用账号即时失效），
    | 页面级权限暂缓（agent.md 第二节「RBAC 暂缓」口径一致）。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->group(function () {
        // 4.5.1 车辆台账列表查询
        Route::get('/vehicles', [VehicleQueryController::class, 'list']);

        // 4.5.2 车辆详情查询；非数字 ID 走路由 404，避免 pgsql bigint 类型转换 500
        Route::get('/vehicles/{id}', [VehicleQueryController::class, 'detail'])->whereNumber('id');

        // 4.5.3 班组排班查询
        Route::get('/vehicles/{id}/shifts', [VehicleQueryController::class, 'shifts'])->whereNumber('id');

        // 4.5.4 车辆轨迹查询回放（本地为空时回源 SimHub G-02 并落库）
        Route::get('/vehicles/{id}/track', [VehicleQueryController::class, 'track'])->whereNumber('id');

        // 车辆里程与工时（SimHub G-04，主系统调用模拟器接口文档 §5.5，透传不入库）
        Route::get('/vehicles/{id}/mileage', [VehicleMileageQueryController::class, 'show'])->whereNumber('id');

        // 车载监护最新一条（SimHub M-01 GET，主系统调用模拟器接口文档 §5.6）
        Route::get('/vehicles/{id}/vitals/latest', [VehicleVitalLatestQueryController::class, 'show'])->whereNumber('id');

        // 车辆状态实时查询（SimHub G-03，主系统调用模拟器接口文档 §5.3，不入库）
        Route::get('/vehicles/{id}/status', [VehicleStatusQueryController::class, 'show'])->whereNumber('id');

        // 4.5.6 车载设备查询（4.5.5 轨迹上报 / 4.5.7 设备状态上报为内部接口，走 /internal/v1）
        Route::get('/vehicles/{id}/devices', [VehicleQueryController::class, 'devices'])->whereNumber('id');
    });

    /*
    |----------------------------------------------------------------------
    | 科室监控（接口文档 02 §4.2）
    |----------------------------------------------------------------------
    |
    | 院内科室运行维度：总览、分类预警统计、科室运行概况，
    | 均为只读聚合，鉴权沿用 auth:api + account.enabled（RBAC 暂缓）。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->prefix('department-monitor')->group(function () {
        // 4.2.1 获取科室监控总览
        Route::get('/summary', [DepartmentMonitorSummaryController::class, 'summary']);

        // 4.2.2 获取分类预警统计
        Route::get('/alert-categories', [DepartmentMonitorAlertCategoriesController::class, 'index']);

        // 4.2.3 获取科室运行概况
        Route::get('/departments', [DepartmentMonitorDepartmentsController::class, 'index']);

        // 4.2.4 获取 ICU 预警筛查列表
        Route::get('/icu-alerts', [DepartmentMonitorIcuAlertsController::class, 'index']);

        // 4.2.5 获取待预测与干预记录
        Route::get('/interventions', [DepartmentMonitorInterventionsController::class, 'index']);

        // 4.2.6 干预记录复评（乐观锁）
        Route::post('/interventions/{id}/review', [DepartmentMonitorInterventionWorkflowController::class, 'review'])->whereNumber('id');

        // 4.2.7 干预记录归档（乐观锁）
        Route::post('/interventions/{id}/archive', [DepartmentMonitorInterventionWorkflowController::class, 'archive'])->whereNumber('id');
    });

    /*
    |----------------------------------------------------------------------
    | 基层重症监护（接口文档 02 §4.6）
    |----------------------------------------------------------------------
    |
    | 基层远程监护维度：汇总、体征一览、住院监护详情、分类记录、体征时序。
    | /admissions/{admissionId} 参数路由必须注册在其静态子路径之后。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->prefix('grassroots-monitor')->group(function () {
        // 4.6.1 获取基层监护汇总
        Route::get('/summary', [GrassrootsMonitorSummaryController::class, 'summary']);

        // 4.6.2 获取体征一览
        Route::get('/vitals', [GrassrootsMonitorVitalsController::class, 'index']);

        // 4.6.4 获取分类记录（静态子路径必须先于 /admissions/{admissionId} 注册）
        Route::get('/admissions/{admissionId}/records', [GrassrootsMonitorAdmissionRecordsController::class, 'index'])->whereNumber('admissionId');

        // 4.6.5 获取体征时序（静态子路径必须先于 /admissions/{admissionId} 注册）
        Route::get('/admissions/{admissionId}/vitals', [GrassrootsMonitorAdmissionVitalsController::class, 'index'])->whereNumber('admissionId');

        // 4.6.3 获取住院监护详情；admissionId 限制数字，非数字走路由 404
        Route::get('/admissions/{admissionId}', [GrassrootsMonitorAdmissionDetailController::class, 'show'])->whereNumber('admissionId');
    });

    /*
    |----------------------------------------------------------------------
    | 五大中心（接口文档 02 §3.6 / §4.5）
    |----------------------------------------------------------------------
    |
    | 胸痛 / 卒中 / 创伤 / 孕产 / 新生儿五大中心：中心概览、在管患者、接收会诊。
    | {code} 为中心编码（CHEST/STROKE/TRAUMA/MATERNAL/NEONATAL，非数字），
    | 取值在请求层以 Rule::in 校验，因此不做 whereNumber；
    | 鉴权沿用 auth:api + account.enabled（页面权限/RBAC 暂缓）。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->prefix('five-centers')->group(function () {
        // 4.5.1 获取中心概览
        Route::get('/{code}/overview', [FiveCentersOverviewController::class, 'overview']);

        // 4.5.2 获取中心患者列表
        Route::get('/{code}/patients', [FiveCentersPatientListController::class, 'list']);

        // 4.5.3 获取接收会诊列表
        Route::get('/{code}/receive-consultations', [FiveCentersReceiveConsultationListController::class, 'list']);

        // 4.5.4 接收会诊接单（{id} 限制数字，非数字走路由 404）
        Route::post('/{code}/receive-consultations/{id}/accept', [FiveCentersReceiveConsultationActionController::class, 'accept'])
            ->whereNumber('id');

        // 4.5.5 接收会诊完成处理（{id} 限制数字，非数字走路由 404）
        Route::post('/{code}/receive-consultations/{id}/complete', [FiveCentersReceiveConsultationActionController::class, 'complete'])
            ->whereNumber('id');
    });

    /*
    |----------------------------------------------------------------------
    | 医疗质控（接口文档 06）
    |----------------------------------------------------------------------
    |
    | 质控看板 / 质控标准 / 质控规则 / 质控统计四组接口。
    | 鉴权沿用 auth:api + account.enabled（页面级 RBAC 暂缓，待权限数据就绪
    | 后按 quality:board / quality:standard / quality:rule / quality:statistics
    | 权限码接入 permission 中间件）。
    | 静态子路径（metrics / stats 等）先于 {id} 动态段注册。
    |
    */
    Route::middleware(['auth:api', 'account.enabled'])->prefix('quality')->group(function () {
        // 4.1.1 质控问题列表
        Route::get('/issues', [QualityIssueQueryController::class, 'index']);

        // 4.1.2 登记质控问题
        Route::post('/issues', [QualityIssueCommandController::class, 'store']);

        // 4.1.3 质控问题详情（{id} 动态段注册在静态子路径之后）
        Route::get('/issues/{id}', [QualityIssueQueryController::class, 'show'])->whereNumber('id');

        // 4.1.4 整改处理
        Route::put('/issues/{id}/process', [QualityIssueCommandController::class, 'process'])->whereNumber('id');

        // 4.1.5 关闭问题
        Route::put('/issues/{id}/close', [QualityIssueCommandController::class, 'close'])->whereNumber('id');

        // 4.1.5 重开问题
        Route::put('/issues/{id}/reopen', [QualityIssueCommandController::class, 'reopen'])->whereNumber('id');

        // 4.2.1 质控标准列表
        Route::get('/standards', [QualityStandardController::class, 'index']);

        // 4.2.2 新增标准
        Route::post('/standards', [QualityStandardController::class, 'store']);

        // 4.2.3 编辑标准
        Route::put('/standards/{id}', [QualityStandardController::class, 'update'])->whereNumber('id');

        // 4.2.4 启停标准
        Route::put('/standards/{id}/enabled', [QualityStandardController::class, 'toggleEnabled'])->whereNumber('id');

        // 4.2.5 删除标准（被规则引用返回 409）
        Route::delete('/standards/{id}', [QualityStandardController::class, 'destroy'])->whereNumber('id');

        // 4.3.0 指标目录（静态路径必须先于 /rules/{id} 注册）
        Route::get('/rules/metrics', [QualityRuleController::class, 'metrics']);

        // 4.3.1 规则列表
        Route::get('/rules', [QualityRuleController::class, 'index']);

        // 4.3.2 新增规则
        Route::post('/rules', [QualityRuleController::class, 'store']);

        // 4.3.3 编辑规则
        Route::put('/rules/{id}', [QualityRuleController::class, 'update'])->whereNumber('id');

        // 4.3.4 启停规则
        Route::put('/rules/{id}/enabled', [QualityRuleController::class, 'toggleEnabled'])->whereNumber('id');

        // 4.3.5 规则试跑（只统计不落问题）
        Route::post('/rules/{id}/dry-run', [QualityRuleController::class, 'dryRun'])->whereNumber('id');

        // 4.3.6 规则执行（命中自动登记质控问题）
        Route::post('/rules/{id}/execute', [QualityRuleController::class, 'execute'])->whereNumber('id');

        // 4.3.7 执行记录列表
        Route::get('/rules/{id}/runs', [QualityRuleController::class, 'runs'])->whereNumber('id');

        // 4.4.1 统计总览
        Route::get('/statistics/overview', [QualityStatisticsController::class, 'overview']);

        // 4.4.2 科室维度统计
        Route::get('/statistics/departments', [QualityStatisticsController::class, 'departments']);

        // 4.4.3 医生维度统计
        Route::get('/statistics/doctors', [QualityStatisticsController::class, 'doctors']);

        // 4.4.4 统计导出（CSV 流式下载）
        Route::get('/statistics/export', [QualityStatisticsController::class, 'export']);
    });
});
