<nav class="topnav">
    <div class="topnav-left">
        <button class="topnav-hamburger" id="mobile-menu-toggle" aria-label="Open menu">
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
        </button>
        <a href="/" class="topnav-logo">
            <img src="/public/img/vn-full-logo.png" alt="VestraNuvia" class="topnav-logo-img">
        </a>
    </div>
    <div class="topnav-right">
        <div class="topnav-user-dropdown">
            <button class="topnav-user-toggle" id="topnav-user-btn">
                <span class="topnav-user-icon"><i class="fa-solid fa-user-circle"></i></span>
                <span class="topnav-username"><?php echo $_SESSION['username'] ?? 'User'; ?></span>
                <span class="topnav-arrow"><i class="fa-solid fa-chevron-down"></i></span>
            </button>
            <div class="topnav-dropdown-menu">
                <div class="topnav-dropdown-header"><?php echo $_SESSION['email'] ?? $_SESSION['username'] ?? 'user@example.com'; ?></div>
                <a href="/settings" class="topnav-dropdown-item">
                    <i class="fa-solid fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="/logout" class="topnav-dropdown-item logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Log out</span>
                </a>
            </div>
        </div>
    </div>
</nav>