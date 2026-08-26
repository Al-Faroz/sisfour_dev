<!DOCTYPE html>
<html lang="id" class="light-style layout-menu-fixed" dir="ltr" data-theme="theme-default">
<head>
    <?= $this->include('_header') ?>
</head>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            
            <!-- Sidebar -->
            <?= $this->include('_sidebar') ?>

            <div class="layout-page">
                
                <!-- Navbar -->
                <?= $this->include('_navbar') ?>

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        
                        <!-- Flash Messages -->
                        <?= $this->include('_flash') ?>

                        <!-- Main Content -->
                        <?= $this->renderSection('content') ?>

                    </div>
                    
                    <!-- Footer -->
                    <?= $this->include('_footer') ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <?= $this->include('_scripts') ?>
</body>
</html>