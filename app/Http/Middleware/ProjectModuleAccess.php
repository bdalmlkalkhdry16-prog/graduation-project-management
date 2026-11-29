<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * وحدة مشاريع التخرج مخصّصة لأطرافها: الطالب والمشرف (عضو هيئة التدريس) والمدير.
 * بقية الأدوار (موظف، محاسب، كنترول، إعلامي…) لا تصل إليها ولا ترى بياناتها.
 */
class ProjectModuleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && ($user->isStudent() || $user->isSupervisor() || $user->isAdmin()), 403, 'هذه الصفحة خاصة بأطراف مشاريع التخرج.');

        return $next($request);
    }
}
