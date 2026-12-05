<header class="mb-5">
    <div class="header-top">
        <div class="container">
            <div class="logo">
                <a href="index.php?page=home"><span style="font-size: 22px; font-weight: bold; color: #fff;">SmartCity User</span></a>
            </div>
            <div class="header-top-right">
                
                <!-- Menu déroulant du profil utilisateur (comme sur ta capture) -->
                <div class="dropdown">
                    <a href="#" id="topbarUserDropdown" class="user-dropdown d-flex align-items-center dropend dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar avatar-md2">
                            <img src="<?= ASSETS_URL ?>compiled/png/1.png" alt="Avatar">
                        </div>
                        <div class="text">
                            <h6 class="user-dropdown-name">John Ducky</h6>
                            <p class="user-dropdown-status text-muted text-sm">Membre</p>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="topbarUserDropdown">
                        <li><a class="dropdown-item" href="#">Mon Profil</a></li>
                        <li><a class="dropdown-item" href="#">Mes Requêtes</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="index.php?page=dashboard">🔒 Espace Admin</a></li>
                    </ul>
                </div>

                <!-- Bouton Burger pour mobile -->
                <a href="#" class="burger-btn d-block d-xl-none ms-3">
                    <i class="bi bi-justify fs-3"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Barre de navigation horizontale avec les onglets -->
    <nav class="main-navbar">
        <div class="container">
            <ul>
                <li class="menu-item">
                    <a href="index.php?page=home" class="menu-link">
                        <i class="bi bi-grid-fill"></i>
                        <span>Tableau de bord</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="#" class="menu-link">
                        <i class="bi bi-stack"></i>
                        <span>Services</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="#" class="menu-link">
                        <i class="bi bi-file-earmark-medical-fill"></i>
                        <span>Signalements</span>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="#" class="menu-link">
                        <i class="bi bi-chat-dots-fill"></i>
                        <span>Contact</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
</header>