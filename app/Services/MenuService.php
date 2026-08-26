<?php

namespace App\Services;

class MenuService
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function getMenuTree(string $role): array
    {
        // Ambil semua menu yang diizinkan untuk role ini
        $allMenus = $this->db->table('menus m')
            ->select('m.*')
            ->join('role_menus rm', 'rm.id_menu = m.id')
            ->where('rm.role', $role)
            ->where('rm.tampil', 1)
            ->orderBy('m.urutan', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($allMenus)) {
            return [];
        }

        // Build tree (parent-child)
        $menuMap = [];
        foreach ($allMenus as $menu) {
            $menuMap[$menu['id']] = $menu;
        }

        $menuTree = [];
        foreach ($menuMap as $id => $menu) {
            if ($menu['parent_id'] === null) {
                $menuTree[$id] = [
                    'parent' => $menu,
                    'sub' => []
                ];
            }
        }

        foreach ($menuMap as $id => $menu) {
            if ($menu['parent_id'] !== null && isset($menuTree[$menu['parent_id']])) {
                $menuTree[$menu['parent_id']]['sub'][] = $menu;
            }
        }

        // Reset array keys
        return array_values($menuTree);
    }
}
