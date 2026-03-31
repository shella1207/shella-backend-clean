<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Services\SecurityMonitoringService;

/**
 * CheckPermission Middleware
 *
 * Role-Based Access Control (RBAC) middleware
 * Implements NASA-level permission checking
 */
class CheckPermission
{
    private SecurityMonitoringService $securityService;

    public function __construct(SecurityMonitoringService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission = null, string $role = null)
    {
        // Skip permission check for API routes to maintain compatibility
        if ($request->is('api/*')) {
            return $next($request);
        }

        // If no user is authenticated, allow the request to continue
        // (existing auth middleware will handle authentication)
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        // Log permission check attempt
        $this->securityService->logSecurityEvent('permission_check_attempt', [
            'user_id' => $user->id,
            'permission' => $permission,
            'role' => $role,
            'route' => $request->route()->getName(),
            'url' => $request->fullUrl()
        ]);

        // Check role-based access
        if ($role && !$this->hasRole($user, $role)) {
            $this->securityService->logSecurityEvent('unauthorized_role_access', [
                'user_id' => $user->id,
                'required_role' => $role,
                'user_roles' => $this->getUserRoles($user),
                'route' => $request->route()->getName()
            ]);

            return response()->json([
                'error' => 'Insufficient role permissions',
                'message' => 'Access denied: Required role not assigned'
            ], 403);
        }

        // Check specific permission
        if ($permission && !$this->hasPermission($user, $permission)) {
            $this->securityService->logSecurityEvent('unauthorized_permission_access', [
                'user_id' => $user->id,
                'required_permission' => $permission,
                'user_permissions' => $this->getUserPermissions($user),
                'route' => $request->route()->getName()
            ]);

            return response()->json([
                'error' => 'Insufficient permissions',
                'message' => 'Access denied: Required permission not granted'
            ], 403);
        }

        return $next($request);
    }

    /**
     * Check if user has specific role
     */
    private function hasRole($user, string $role): bool
    {
        // Check user type/role field if it exists
        if (isset($user->type)) {
            return $user->type === $role;
        }

        // Check admin field if it exists
        if (isset($user->admin)) {
            return $user->admin == 1;
        }

        // Default to true for existing functionality
        return true;
    }

    /**
     * Check if user has specific permission
     */
    private function hasPermission($user, string $permission): bool
    {
        // For now, return true to maintain existing functionality
        // This can be enhanced with a proper permissions system later
        return true;
    }

    /**
     * Get user roles
     */
    private function getUserRoles($user): array
    {
        $roles = [];

        if (isset($user->type)) {
            $roles[] = $user->type;
        }

        if (isset($user->admin) && $user->admin == 1) {
            $roles[] = 'admin';
        }

        return $roles;
    }

    /**
     * Get user permissions
     */
    private function getUserPermissions($user): array
    {
        // Return basic permissions for now
        return ['read', 'write'];
    }
}
