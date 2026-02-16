
<header class="admin-header">
    <div class="header-content">
        <div class="header-left">
            <button class="sidebar-toggle" id="sidebarToggle">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <h1 class="admin-title">Bethel Admin</h1>
        </div>
        
        <div class="header-right">
            <div class="admin-user">
                <span class="admin-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <div class="admin-dropdown">
                    <button class="dropdown-toggle">⚙️</button>
                    <div class="dropdown-menu">
                        <a href="profile.php">Profile</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
