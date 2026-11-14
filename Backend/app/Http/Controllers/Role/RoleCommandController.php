<?php

namespace App\Http\Controllers\Role;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\CreateRoleRequest;
use App\Http\Requests\Role\SaveRolePermissionsRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Services\Role\RoleCreateService;
use App\Services\Role\RolePermissionSaveService;
use App\Services\Role\RoleUpdateService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class RoleCommandController extends Controller
{
    public function __construct(
        private readonly RoleCreateService $createService,
        private readonly RoleUpdateService $updateService,
        private readonly RolePermissionSaveService $permissionSaveService,
    ) {}

    /**
     * 新增角色。
     */
    public function store(CreateRoleRequest $request): JsonResponse
    {
        return Result::success('创建成功', $this->createService->create($request->validated()));
    }

    /**
     * 编辑角色。
     */
    public function update(UpdateRoleRequest $request, string $id): JsonResponse
    {
        return Result::success('更新成功', $this->updateService->update($id, $request->validated()));
    }

    /**
     * 保存角色权限（全量覆盖）。
     */
    public function savePermissions(SaveRolePermissionsRequest $request, string $id): JsonResponse
    {
        return Result::success('保存成功', $this->permissionSaveService->save($id, $request->validated()));
    }
}
