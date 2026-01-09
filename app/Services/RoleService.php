<?php

namespace App\Services;

use App\DTOs\AssignPermissionsDTO;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Models\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use DomainException;


class RoleService
{
    public function listRoles()
    {
        return Role::all();
    }

   public function createRole(string $name): Role
{
    return DB::transaction(function () use ($name) {
        $name = trim($name);

        if (Role::where('name', $name)->exists()) {
            Log::warning('Attempt to create duplicate role', ['role' => $name]);
            throw new DomainException("Role already exists: {$name}");
        }

        if (Department::where('name', $name)->exists()) {
            Log::warning('Attempt to create role but department exists', ['role' => $name]);
            throw new DomainException("Department already exists with the same name: {$name}");
        }

        $role = Role::create([
            'name' => $name,
            'guard_name' => 'web',
        ]);

        $department = Department::create([
            'name' => $name,
            'description' => 'This is department ' . $name,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Log::info('Role and Department created', [
            'role_id' => $role->id,
            'role_name' => $role->name,
            'department_id' => $department->id,
            'department_name' => $department->name,
        ]);

        return $role;
    });
}


    public function updateRole(int $id, string $name): Role
    {
        return DB::transaction(function () use ($id, $name) {
            $role = Role::findOrFail($id);
            $role->update(['name' => $name]);
            Log::info("Role updated: {$role->name}");
            return $role;
        });
    }

    public function deleteRole(int $id): void
    {
        DB::transaction(function () use ($id) {
            $role = Role::findOrFail($id);
            $roleName = $role->name;
            $role->delete();
            Log::info("Role deleted: {$roleName}");
        });
    }
    public function assignPermissions(AssignPermissionsDTO $dto)
    {
        try {
            return DB::transaction(function () use ($dto) {

                $role = Role::find($dto->roleId);

                if (!$role) {
                    throw new \Exception("Role with ID '{$dto->roleId}' not found");
                }

                $role->givePermissionTo($dto->permissions);

                return $role->permissions;
            });
        } catch (\Exception $e) {
            Log::error("Failed to assign permissions in Service: ".$e->getMessage());
            throw $e;
        }
    }

}
