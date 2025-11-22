<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-content">
        <nav class="sidebar-nav">
            <ul class="nav flex-column">

                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'dashboard') ? 'active' : ''; ?>" href="index.php">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'gatepass') ? 'active' : ''; ?>" href="gatepass.php">
                        <i class="bi bi-card-checklist"></i>
                        <span>Gatepass</span>
                    </a>
                </li>

                
                <li class="nav-item mt-auto pt-3 border-top">
                    <a class="nav-link" href="logout.php"> 
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </a>
                </li>
                </ul>
        </nav>
    </div>
</aside>