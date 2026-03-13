<?php 

$navbar_menu_usuario=
<<<HTML
<style>
/* Mejora de contraste y visibilidad del menú de usuario en el sitio público */
.sm-user-menu {
  background: rgba(0,0,0,0.60);
  border: 1px solid rgba(255,255,255,0.15);
  border-radius: 10px;
  box-shadow: 0 2px 12px rgba(0,0,0,.35);
  padding: .75rem;
}
.sm-user-menu .list-group { margin: 0; }
.sm-user-menu .list-group-item {
  background: rgba(255,255,255,0.10) !important;
  border-color: rgba(255,255,255,0.12) !important;
  color: var(--sm-primary-contrast, #ffffff) !important;
}
.sm-user-menu .list-group-item + .list-group-item { border-top-color: rgba(255,255,255,0.10) !important; }
.sm-user-menu .list-group-item a.site-nav {
  color: var(--sm-primary, #d4af37) !important;
  text-decoration: none;
  display: block;
}
.sm-user-menu .list-group-item a.site-nav:hover { color: #ffffff !important; }
.sm-user-menu .list-group-item.active,
.sm-user-menu .list-group-item:hover {
  background: rgba(255,255,255,0.18) !important;
}
/* Evitar fondos heredados que vuelvan transparente el panel */
.sm-user-menu .sidebar_widget,
.sm-user-menu .widget-content,
.sm-user-menu ul {
  background: transparent;
}
</style>

<div class="sm-user-menu" style="max-width:340px; margin:auto;">
  <div style="background:rgba(0,0,0,0.85); border-radius:10px; box-shadow:0 2px 12px rgba(0,0,0,.45); border:1px solid rgba(255,255,255,0.18); padding:1rem;">
    <ul class="list-group" style="background:transparent;">
      <li class="list-group-item" style="background:rgba(255,255,255,0.10); border-color:rgba(255,255,255,0.12); color:var(--sm-primary-contrast,#fff);">
        <a href="mi_cuenta" class="site-nav active" style="color:var(--sm-primary,#d4af37); font-weight:600; text-decoration:none; display:block;"><i class="fas fa-user"></i> Mi Cuenta</a>
      </li>
      <li class="list-group-item" style="background:rgba(255,255,255,0.10); border-color:rgba(255,255,255,0.12); color:var(--sm-primary-contrast,#fff);">
        <a href="mis_pedidos" class="site-nav" style="color:var(--sm-primary,#d4af37); font-weight:600; text-decoration:none; display:block;"><i class="fas fa-list"></i> Mis Pedidos</a>
      </li>
      <!-- Items internos de reparto removidos del menú de usuario público -->
      <li class="list-group-item" style="background:rgba(255,255,255,0.10); border-color:rgba(255,255,255,0.12); color:var(--sm-primary-contrast,#fff);">
        <a class="site-nav" href="login?cerrarSesion" name="cerrarSesion" style="color:var(--sm-primary,#d4af37); font-weight:600; text-decoration:none; display:block;"><i class="fas fa-sign-out-alt"></i> Cerrar Sesion</a>
      </li>
    </ul>
  </div>
</div>

HTML;


 ?>