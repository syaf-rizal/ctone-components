<?php

namespace App\Services\Authorization;

use App\Models\Menu;
use App\Models\MenuRole;
use App\Models\MenuUser;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class MenuAccessService
{
    public function canAccessUrl(User $user, string $url): bool
    {
        $menu = Menu::query()
            ->where('MENU_URL', $url)
            ->where('MENU_STATUS', 1)
            ->first();

        if (! $menu) {
            return false;
        }

        return $this->isMenuAllowed($user, (string) $menu->MENU_ID);
    }

    public function isMenuAllowed(User $user, string $menuId): bool
    {
        $allowed = $this->getAllowedMenuIds($user);

        return in_array($menuId, $allowed, true);
    }

    public function getAllowedMenuIds(User $user): array
    {
        $version = (int) ($user->permission_version ?? 1);
        $cacheKey = sprintf('%s:user:%d:v%d:ids', config('menu_access.cache_prefix'), $user->ID, $version);

        return Cache::remember($cacheKey, config('menu_access.cache_ttl_seconds'), function () use ($user) {
            $now = Carbon::now();

            $userAllowIds = MenuUser::query()
                ->where('USER_ID', $user->ID)
                ->where('EFFECT', 'allow')
                ->where(function ($query) use ($now) {
                    $query->whereNull('START_AT')->orWhere('START_AT', '<=', $now);
                })
                ->where(function ($query) use ($now) {
                    $query->whereNull('END_AT')->orWhere('END_AT', '>=', $now);
                })
                ->pluck('MENU_ID')
                ->map(fn ($v) => (string) $v)
                ->all();

            $userDenyIds = MenuUser::query()
                ->where('USER_ID', $user->ID)
                ->where('EFFECT', 'deny')
                ->where(function ($query) use ($now) {
                    $query->whereNull('START_AT')->orWhere('START_AT', '<=', $now);
                })
                ->where(function ($query) use ($now) {
                    $query->whereNull('END_AT')->orWhere('END_AT', '>=', $now);
                })
                ->pluck('MENU_ID')
                ->map(fn ($v) => (string) $v)
                ->all();

            $roleAllowIds = MenuRole::query()
                ->where('MENU_GROUP', $user->USER_GROUP)
                ->where('MENU_ROLE_ID', $user->USER_ROLE)
                ->where('ALLOW', 1)
                ->pluck('MENU_ID')
                ->map(fn ($v) => (string) $v)
                ->all();

            $result = array_unique(array_merge($roleAllowIds, $userAllowIds));

            return array_values(array_diff($result, $userDenyIds));
        });
    }

    public function getAccessibleMenuTree(User $user): array
    {
        $allowedIds = $this->getAllowedMenuIds($user);
        $version = (int) ($user->permission_version ?? 1);
        $cacheKey = sprintf('%s:user:%d:v%d:tree', config('menu_access.cache_prefix'), $user->ID, $version);

        return Cache::remember($cacheKey, config('menu_access.cache_ttl_seconds'), function () use ($allowedIds) {
            $menus = Menu::query()
                ->where('MENU_STATUS', 1)
                ->whereIn('MENU_ID', $allowedIds)
                ->orderBy('MENU_ORDER')
                ->get([
                    'MENU_ID',
                    'MENU_PARENT',
                    'MENU_NAME',
                    'MENU_URL',
                    'MENU_CLASS',
                    'MENU_ORDER',
                ])
                ->map(fn ($menu) => [
                    'id' => (string) $menu->MENU_ID,
                    'parent' => $menu->MENU_PARENT ? (string) $menu->MENU_PARENT : null,
                    'name' => $menu->MENU_NAME,
                    'url' => $menu->MENU_URL,
                    'class' => $menu->MENU_CLASS,
                    'order' => (int) $menu->MENU_ORDER,
                    'children' => [],
                ])
                ->all();

            $indexed = [];
            foreach ($menus as $node) {
                $indexed[$node['id']] = $node;
            }

            $roots = [];
            foreach ($indexed as $id => $node) {
                $parentId = Arr::get($node, 'parent');
                if ($parentId && isset($indexed[$parentId])) {
                    $indexed[$parentId]['children'][] = &$indexed[$id];
                    continue;
                }

                $roots[] = &$indexed[$id];
            }

            return $roots;
        });
    }

    public function forgetUserCache(int $userId, int $version): void
    {
        Cache::forget(sprintf('%s:user:%d:v%d:ids', config('menu_access.cache_prefix'), $userId, $version));
        Cache::forget(sprintf('%s:user:%d:v%d:tree', config('menu_access.cache_prefix'), $userId, $version));
    }
}
