<style>
    .navbar {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        padding: 0;
        margin: 0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .navbar-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 70px;
    }

    .navbar-brand {
        font-size: 1.5rem;
        font-weight: 700;
        color: white;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .navbar-brand:hover {
        color: #667eea;
        transition: color 0.3s ease;
    }

    .nav-menu {
        display: flex;
        list-style: none;
        margin: 0;
        padding: 0;
        gap: 0;
        align-items: center;
    }

    .nav-item {
        position: relative;
        height: 100%;
        display: flex;
        align-items: center;
    }

    .nav-link {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 0 18px;
        height: 100%;
        color: #cbd5e1;
        text-decoration: none;
        font-weight: 500;
        font-size: 0.95rem;
        transition: all 0.3s ease;
        border-bottom: 3px solid transparent;
        position: relative;
    }

    .nav-link::before {
        content: '';
        position: absolute;
        bottom: -3px;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        transform: scaleX(0);
        transform-origin: right;
        transition: transform 0.3s ease;
    }

    .nav-link:hover {
        color: white;
        background: rgba(102, 126, 234, 0.1);
    }

    .nav-link:hover::before {
        transform: scaleX(1);
        transform-origin: left;
    }

    .nav-link.active {
        color: #667eea;
        background: rgba(102, 126, 234, 0.1);
    }

    .nav-link.active::before {
        transform: scaleX(1);
    }

    .nav-icon {
        font-size: 1.1rem;
    }

    @media (max-width: 768px) {
        .navbar-container {
            padding: 0 15px;
            height: 60px;
        }

        .navbar-brand {
            font-size: 1.3rem;
        }

        .nav-link {
            padding: 0 12px;
            font-size: 0.85rem;
        }

        .nav-icon {
            font-size: 1rem;
        }
    }

    @media (max-width: 480px) {
        .navbar-brand {
            font-size: 1.1rem;
            gap: 5px;
        }

        .nav-link {
            padding: 0 8px;
            font-size: 0.75rem;
        }
    }
</style>

<nav class="navbar">
    <div class="navbar-container">
        <a href="/socialnet/index.php" class="navbar-brand">
            <span>🔗</span>
            <span>SocialNet</span>
        </a>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="/socialnet/index.php" class="nav-link">
                    <span class="nav-icon">🏠</span>
                    <span>Home</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="/socialnet/profile.php" class="nav-link">
                    <span class="nav-icon">👤</span>
                    <span>Profile</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="/socialnet/setting.php" class="nav-link">
                    <span class="nav-icon">⚙️</span>
                    <span>Setting</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="/socialnet/about.php" class="nav-link">
                    <span class="nav-icon">ℹ️</span>
                    <span>About</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="/socialnet/signout.php" class="nav-link" style="color: #f87171;">
                    <span class="nav-icon">🚪</span>
                    <span>Sign Out</span>
                </a>
            </li>
        </ul>
    </div>
</nav>