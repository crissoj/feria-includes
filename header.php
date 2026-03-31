<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feria Pro - Tu Mercado Barrial Inteligente</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/custom_pro.css">

    <style>
        /* --- Estilos de Navegación Premium --- */
        .navbar { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
        .avatar-nav {
            width: 35px;
            height: 35px;
            background: #6366f1;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }
        .dropdown-menu { border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-radius: 15px; }
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #0d6efd;
            transform: translateX(5px);
            transition: all 0.2s ease-in-out;
        }
        .dropdown-item { transition: all 0.2s ease-in-out; border-radius: 8px; margin: 0 8px; }
        .nav-link { transition: color 0.3s; }
        
        /* Notificaciones */
        .bell-shake { animation: swing 2s infinite; }
        .precio-borroso {
            filter: blur(5px);
            user-select: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .precio-borroso:hover {
            filter: blur(3px);
        }
        .badge-plan {
            font-size: 0.7rem;
            padding: 3px 8px;
            vertical-align: middle;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
        <span class="text-primary"><i class="fas fa-shopping-basket me-2"></i>FERIA</span><span class="text-dark">PRO</span>
    </a>
    
    <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav ms-auto align-items-center">
        
        <li class="nav-item dropdown me-2">
            <a class="nav-link dropdown-toggle fw-bold text-dark" href="#" id="navbarDropdownCats" role="button" data-bs-toggle="dropdown">
                <i class="fas fa-th me-1 text-primary"></i> CATEGORÍAS
            </a>
            <ul class="dropdown-menu border-0 shadow-lg py-2" style="min-width: 250px;">
                <li>
                    <a class="dropdown-item d-flex justify-content-between align-items-center py-2" href="<?= BASE_URL ?>index.php">
                        <span><i class="fas fa-border-all me-2 opacity-50"></i> Todas</span>
                        <?php $total_p = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn(); ?>
                        <span class="badge bg-light text-dark rounded-pill border"><?= $total_p ?></span>
                    </a>
                </li>
                <li><hr class="dropdown-divider opacity-25"></li>
                <?php
                $menu_cats = $pdo->query("SELECT c.*, COUNT(p.id) as total FROM categorias c LEFT JOIN productos p ON c.id = p.id_categoria GROUP BY c.id ORDER BY c.nombre ASC");
                while($m_cat = $menu_cats->fetch()): ?>
                    <li>
                        <a class="dropdown-item d-flex justify-content-between align-items-center py-2" href="<?= BASE_URL ?>categoria.php?id=<?= $m_cat['id'] ?>">
                            <div class="d-flex align-items-center">
                                <i class="<?= $m_cat['icono'] ?> text-primary me-3" style="width: 20px;"></i>
                                <span class="small fw-semibold"><?= strtoupper($m_cat['nombre']) ?></span>
                            </div>
                            <span class="badge rounded-pill <?= $m_cat['total'] > 0 ? 'bg-primary-subtle text-primary' : 'bg-light text-muted' ?>" style="font-size: 10px;">
                                <?= $m_cat['total'] ?>
                            </span>
                        </a>
                    </li>
                <?php endwhile; ?>
            </ul>
        </li>

        <?php
        $paginas_menu = $pdo->query("SELECT titulo, slug FROM paginas WHERE en_menu = 1 ORDER BY orden ASC");
        while($pm = $paginas_menu->fetch()): ?>
            <li class="nav-item">
                <a class="nav-link small fw-semibold px-3 text-dark" href="<?= BASE_URL ?>page.php?s=<?= $pm['slug'] ?>"><?= $pm['titulo'] ?></a>
            </li>
        <?php endwhile; ?>

        <?php if(isset($_SESSION['user_id'])): ?>
            
            <?php 
            // Corregimos error de Rol no definido
            $rol_actual = $_SESSION['rol'] ?? 'cliente';
            if($rol_actual == 'vendedor'): 
            ?>
                <?php
                    $uid = $_SESSION['user_id'];
                    $pid = $pdo->query("SELECT id FROM locales_puestos WHERE usuario_id = $uid")->fetchColumn();
                    $notif_count = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE id_puesto = '$pid' AND estado = 'pendiente'")->fetchColumn();
                ?>
                <li class="nav-item px-2">
                    <a href="<?= BASE_URL ?>locales/comandera.php" class="nav-link position-relative">
                        <i class="fas fa-bell fa-lg <?= ($notif_count > 0) ? 'text-danger bell-shake' : 'text-muted' ?>"></i>
                        <?php if($notif_count > 0): ?>
                            <span class="position-absolute top-1 start-100 translate-middle badge rounded-circle bg-danger border border-light p-1" style="font-size: 0.6rem;">
                                <?= $notif_count ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endif; ?>

            <li class="nav-item dropdown ms-2">
                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                    <?php 
                        // SOLUCIÓN A LOS ERRORES: Definimos variables seguras
                        $nombre_completo = $_SESSION['nombre'] ?? $_SESSION['user_nombre'] ?? 'Usuario';
                        $inicial = strtoupper(substr($nombre_completo, 0, 1));
                        $primer_nombre = strtoupper(explode(' ', $nombre_completo)[0]);
                    ?>
                    <div class="avatar-nav me-2 shadow-sm"><?= $inicial ?></div>
                    <span class="small fw-bold text-dark d-none d-md-block"><?= $primer_nombre ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg animate__animated animate__fadeIn">
                    
                    <?php if($rol_actual == 'admin'): ?>
                        <li><a class="dropdown-item py-2 fw-semibold" href="<?= BASE_URL ?>admin/command_center.php">
                            <i class="fas fa-shield-halved me-2 text-primary"></i> Panel Admin</a></li>
                        <li><hr class="dropdown-divider opacity-50"></li>
                    <?php endif; ?>
                    
                    <?php if($rol_actual == 'vendedor'): ?>
                        <li class="px-3 py-1 small text-muted fw-bold text-uppercase" style="font-size: 10px;">Mi Negocio</li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>locales/dashboard.php"><i class="fas fa-chart-line me-2 text-primary"></i> Panel Control</a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>locales/config_puesto.php"><i class="fas fa-store me-2 text-info"></i> Configurar Tienda</a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>locales/mis_productos.php"><i class="fas fa-box me-2 text-warning"></i> Mis Productos</a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>locales/comandera.php"><i class="fas fa-receipt me-2 text-success"></i> Comandera</a></li>
                    <?php else: ?>
                        <li class="px-3 py-1 small text-muted fw-bold">MI CUENTA</li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>perfil.php">
                            <i class="fas fa-shopping-bag me-2 text-success"></i> Mis Compras y Tokens</a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>editar_perfil.php">
                            <i class="fas fa-user-edit me-2 text-success"></i> Editar Datos</a></li>
                    <?php endif; ?>
                    
                    <li><hr class="dropdown-divider opacity-50"></li>
                    <li><a class="dropdown-item py-2 text-danger fw-bold" href="<?= BASE_URL ?>logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i> Cerrar Sesión</a></li>
                </ul>
            </li>

        <?php else: ?>
            <li class="nav-item ms-lg-3">
                <a href="<?= BASE_URL ?>login.php" class="btn btn-primary rounded-pill px-4 fw-bold small shadow-sm">
                    INGRESAR <i class="fas fa-chevron-right ms-2 small"></i>
                </a>
            </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div id="global-alerts-container" class="container mt-3"></div>

<div class="pb-4"></div>