<?php

namespace App\Http\Controllers\Role;

use App\Http\Controllers\Controller;
use App\Services\Role\RoleListService;
use App\Services\Role\RolePermissionQueryService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class RoleQueryController extends Controller
{
    public function __construct(
        private readonly RoleListService $listService,
        private readonly RolePermissionQueryService $permissionQueryService,
    ) {}

    /**
     * 角色权限列表。
     */
    public function index(): JsonResponse
    {
        return Result::success('查询成功', $this->listService->list());
    }

    /**
     * 全部可分配权限点。
     */
    public function permissions(): JsonResponse
    {
        return Result::success('查询成功', $this->permissionQueryService->allPermissions());
    }

    /**
     * 角色权限详情。
     */
    public function showPermissions(string $id): JsonResponse
    {
        return Result::success('查询成功', $this->permissionQueryService->detail($id));
    }
}
