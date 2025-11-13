<?php
$currentUrl = uri_string(); // Mendapatkan URL saat ini (misal: dashboard, user)
$role = session()->get('role'); // Mendapatkan role pengguna dari session
$canAccessTemuan = in_array($role, ['admin', 'auditor', 'spi', 'unit_kerja', 'direktur']);
?>

<div id="sidebar" class="sidebar responsive ace-save-state">
    <script type="text/javascript">
        try {
            ace.settings.loadState('sidebar');
        } catch (e) {}
    </script>
    <ul class="nav nav-list">
        <li class="<?= $currentUrl === 'dashboard' ? 'active' : '' ?>">
            <a href="<?= site_url('dashboard') ?>">
                <i class="menu-icon fa fa-home"></i>
                <span class="menu-text"> Dashboard </span>
            </a>
            <b class="arrow"></b>
        </li>

        <?php if ($role === 'admin'): ?>
            <!-- Admin: Kelola Users -->
            <li class="<?= $currentUrl === 'user' ? 'active' : '' ?>">
                <a href="<?= site_url('user') ?>">
                    <i class="menu-icon fa fa-user"></i>
                    <span class="menu-text"> Kelola User </span>
                </a>
                <b class="arrow"></b>
            </li>

            <!-- Admin: Kelola Units -->
            <li class="<?= $currentUrl === 'unit' ? 'active' : '' ?>">
                <a href="<?= site_url('unit') ?>">
                    <i class="menu-icon fa fa-building"></i>
                    <span class="menu-text"> Kelola Unit </span>
                </a>
                <b class="arrow"></b>
            </li>

            <!-- Admin: Kelola Bidangs -->
            <li class="<?= $currentUrl === 'bidang' ? 'active' : '' ?>">
                <a href="<?= site_url('bidang') ?>">
                    <i class="menu-icon fa fa-sitemap"></i>
                    <span class="menu-text"> Kelola Bidang </span>
                </a>
                <b class="arrow"></b>
            </li>
        <?php endif; ?>

        <!-- Menu Temuan untuk role yang berwenang -->
        <?php if ($canAccessTemuan): ?>
            <li class="<?= $currentUrl === 'temuan' ? 'active' : '' ?>">
                <a href="<?= site_url('temuan') ?>">
                    <i class="menu-icon fa fa-exclamation-triangle"></i>
                    <span class="menu-text"> Kelola Temuan </span>
                </a>
                <b class="arrow"></b>
            </li>
        <?php endif; ?>
    </ul>
    <div class="sidebar-toggle sidebar-collapse" id="sidebar-collapse">
        <i id="sidebar-toggle-icon" class="ace-icon fa fa-chevron-left ace-save-state" data-icon1="ace-icon fa fa-chevron-left" data-icon2="ace-icon fa fa-chevron-right"></i>
    </div>
</div>