<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="<?= base_url('dashboard') ?>" class="app-brand-link">
            <span class="app-brand-text demo menu-text fw-bolder ms-2 text-uppercase">SisisFour</span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <?php if (isset($menuTree) && !empty($menuTree)): ?>
            <?php foreach ($menuTree as $item): ?>
                <?php
                    $parent = $item['parent'];
                $subs = $item['sub'] ?? [];
                $parentLink = $parent['link'] ?? '#';

                // Cek apakah menu ini aktif
                $isActive = false;
                if (uri_string() == ltrim($parentLink, '/')) {
                    $isActive = true;
                } else {
                    foreach ($subs as $sub) {
                        if (uri_string() == ltrim($sub['link'] ?? '', '/')) {
                            $isActive = true;
                            break;
                        }
                    }
                }
                ?>
                
                <?php if (empty($subs)): ?>
                    <!-- Menu tanpa sub -->
                    <li class="menu-item <?= $isActive ? 'active' : '' ?>">
                        <a href="<?= base_url($parentLink) ?>" class="menu-link">
                            <i class="menu-icon tf-icons <?= $parent['icon'] ?? 'bx bx-circle' ?>"></i>
                            <div data-i18n="<?= esc($parent['nama_menu']) ?>"><?= esc($parent['nama_menu']) ?></div>
                        </a>
                    </li>
                <?php else: ?>
                    <!-- Menu dengan sub -->
                    <li class="menu-item <?= $isActive ? 'active open' : '' ?>">
                        <a href="javascript:void(0);" class="menu-link menu-toggle">
                            <i class="menu-icon tf-icons <?= $parent['icon'] ?? 'bx bx-circle' ?>"></i>
                            <div data-i18n="<?= esc($parent['nama_menu']) ?>"><?= esc($parent['nama_menu']) ?></div>
                        </a>
                        <ul class="menu-sub">
                            <?php foreach ($subs as $sub): ?>
                                <?php
                                    $subLink = $sub['link'] ?? '#';
                                $isSubActive = (uri_string() == ltrim($subLink, '/'));
                                ?>
                                <li class="menu-item <?= $isSubActive ? 'active' : '' ?>">
                                    <a href="<?= base_url($subLink) ?>" class="menu-link">
                                        <div data-i18n="<?= esc($sub['nama_menu']) ?>"><?= esc($sub['nama_menu']) ?></div>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <!-- Fallback -->
            <li class="menu-item">
                <a href="<?= base_url('dashboard') ?>" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-home-circle"></i>
                    <div data-i18n="Dashboard">Dashboard</div>
                </a>
            </li>
        <?php endif; ?>
        
        <!-- Logout -->
        <li class="menu-item mt-3">
            <a href="<?= base_url('auth/logout') ?>" class="menu-link text-danger">
                <i class="menu-icon tf-icons bx bx-log-out"></i>
                <div data-i18n="Logout">Logout</div>
            </a>
        </li>
    </ul>
</aside>