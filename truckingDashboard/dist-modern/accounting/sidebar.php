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
                    <a class="nav-link <?= ($activePage === 'booking') ? 'active' : ''; ?>" href="booking.php">
                        <i class="bi bi-calendar-check"></i>
                        <span>Booking</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'eir') ? 'active' : ''; ?>" href="eir.php">
                        <i class="bi bi-receipt"></i>
                        <span>EIR</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'billing') ? 'active' : ''; ?>" href="billing.php">
                        <i class="bi bi-receipt"></i>
                        <span>Billing</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'employees') ? 'active' : ''; ?>" href="employees.php">
                        <i class="bi bi-receipt"></i>
                        <span>Employees</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'refund') ? 'active' : ''; ?>" href="refund.php">
                        <i class="bi bi-receipt"></i>
                        <span>Refunds</span>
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

<!-- Floating Hamburger Menu -->
<button class="hamburger-menu" type="button" data-sidebar-toggle aria-label="Toggle sidebar">
    <i class="bi bi-list"></i>
</button>