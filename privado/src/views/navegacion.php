<?php
declare(strict_types=1);

function render_navegacion(array $u): void
{
    $p = $_GET['p'] ?? '';
    ?>
    <header class="barra">
        <div class="contenedor">
            <a class="marca" href="?p=inicio">
                <img class="logo" src="assets/img/emblema_ipss.png" alt="Emblema Instituto Profesional San Sebastián">
                <span class="marca-texto">
                    <span class="marca-titulo">Hacking Game</span>
                    <span class="marca-subtitulo">Instituto Profesional San Sebastián</span>
                </span>
            </a>
            <nav>
                <ul class="menu">
                    <li><a href="?p=inicio"<?= $p === 'inicio' ? ' class="activo"' : '' ?>>Inicio</a></li>
                    <li><a href="?p=desafios"<?= ($p === 'desafios' || $p === 'desafio') ? ' class="activo"' : '' ?>>Desafíos</a></li>
                    <li><a href="?p=clasificacion"<?= $p === 'clasificacion' ? ' class="activo"' : '' ?>>Clasificación</a></li>
                    <?php if (($u['rol'] ?? '') === 'administrador'): ?>
                    <li><a href="?p=solicitudes"<?= $p === 'solicitudes' ? ' class="activo"' : '' ?>>Solicitudes</a></li>
                    <li><a href="?p=admin_usuarios"<?= $p === 'admin_usuarios' ? ' class="activo"' : '' ?>>Usuarios</a></li>
                    <li><a href="?p=admin_desafios"<?= $p === 'admin_desafios' ? ' class="activo"' : '' ?>>Desafíos (admin)</a></li>
                    <li><a href="?p=reporte_clasificacion">Reporte CSV</a></li>
                    <?php endif; ?>
                    <?php if (($u['rol'] ?? '') === 'docente'): ?>
                    <li><a href="?p=evaluaciones"<?= $p === 'evaluaciones' ? ' class="activo"' : '' ?>>Evaluaciones</a></li>
                    <li><a href="?p=reporte_clasificacion">Reporte CSV</a></li>
                    <?php endif; ?>
                    <li>
                        <form method="post" action="?p=salir">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <button type="submit" class="boton-chico">Salir (<?= e((string) ($u['nickname'] ?? '')) ?>)</button>
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
    </header>
    <?php
}
