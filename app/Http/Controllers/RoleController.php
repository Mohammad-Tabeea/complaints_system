<?php

namespace App\Http\Controllers;

use App\DTOs\AssignPermissionsDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignPermissionsRequest;
use App\Services\RoleService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RoleController extends Controller
{
    private RoleService $service;

    public function __construct(RoleService $service)
    {
        $this->middleware(['auth:sanctum','admin']);
        $this->service = $service;
    }

    public function index(): JsonResponse
    {
        return response()->json($this->service->listRoles());
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100']);
        $role = $this->service->createRole($request->input('name'));
        return response()->json($role, 201);
    }

    public function show(int $id): JsonResponse
    {
        $role = $this->service->listRoles()->find($id);
        if (!$role) return response()->json(['message'=>'Role not found'], 404);
        return response()->json($role);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100|alpha_dash']);
        $role = $this->service->updateRole($id, $request->input('name'));
        return response()->json($role);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->deleteRole($id);
        return response()->json(['message' => 'Role deleted successfully']);
    }
    public function assignPermissions(AssignPermissionsRequest $request, int $roleId): JsonResponse
    {
        try {

            $dto = new AssignPermissionsDTO(
                roleId:  $roleId,
                permissions: $request->permissions
            );

            $permissions = $this->service->assignPermissions($dto);

            return response()->json([
                'status' => true,
                'message' => 'Permissions assigned successfully',
                'role_id' => $dto->roleId,
                'permissions' => $permissions->pluck('name')
            ], 200);

        } catch (\Exception $e) {

            \Log::error("Failed to assign permissions in Controller: ".$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to assign permissions',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
