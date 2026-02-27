<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'description',
        'guard_name',
    ];

    /* -------------------------------------------------------------------------- */
    /*                               Relationships                                */
    /* -------------------------------------------------------------------------- */

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles');
    }

    /* -------------------------------------------------------------------------- */
    /*                                  Helpers                                   */
    /* -------------------------------------------------------------------------- */

    /**
     * Assign a permission to the role
     */
    public function grantPermission(Permission $permission)
    {
        if (!$this->permissions->contains($permission)) {
            $this->permissions()->attach($permission);
        }
    }

    /**
     * Remove a permission from the role
     */
    public function revokePermission(Permission $permission)
    {
        $this->permissions()->detach($permission);
    }

    /**
     * Check if role has permission
     */
    public function hasPermission(string $permissionName): bool
    {
        return $this->permissions()->where('name', $permissionName)->exists();
    }

    /**
     * Scope to get admin roles
     */
    public function scopeAdminRoles($query)
    {
        return $query->whereIn('name', ['Super Admin', 'Admin', 'Manager']);
    }

    /**
     * Scope to get user roles
     */
    public function scopeUserRoles($query)
    {
        return $query->whereIn('name', ['User', 'Viewer']);
    }
}
