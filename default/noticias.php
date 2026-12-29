<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

adminAsegurarTablaNoticias($conexion);

$esAdmin        = adminTieneAcceso([7]);
$dniActual      = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
$categoriasInfo = adminCategoriasNoticias();
$alerta         = null;
$idEditar       = ($esAdmin && isset($_GET['editar'])) ? (int) $_GET['editar'] : 0;
$abrirEditor    = ($esAdmin && (isset($_GET['nueva']) || $idEditar > 0));

// Acciones del constructor de noticias (solo Administrador)
if ($esAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'guardar_noticia') {
        $idEditPost = (int) ($_POST['id_noticia'] ?? 0);
        $resGuardar = adminGuardarNoticia($conexion, $_POST, $dniActual, $idEditPost);
        $alerta     = ['tipo' => $resGuardar['tipo'], 'mensaje' => $resGuardar['mensaje']];

        if ($resGuardar['ok']) {
            $idEditar    = 0;
            $abrirEditor = false;
        } else {
            $idEditar    = $idEditPost;
            $abrirEditor = true;
        }
    } elseif ($accion === 'toggle_estado') {
        $idNot  = (int) ($_POST['id_noticia'] ?? 0);
        $campo  = trim((string) ($_POST['campo'] ?? ''));
        $valor  = (int) ($_POST['valor'] ?? 0);
        $resEst = adminCambiarEstadoNoticia($conexion, $idNot, $campo, $valor);
        $alerta = ['tipo' => $resEst['tipo'], 'mensaje' => $resEst['mensaje']];
    } elseif ($accion === 'eliminar_noticia') {
        $idNot  = (int) ($_POST['id_noticia'] ?? 0);
        $resDel = adminEliminarNoticia($conexion, $idNot);
        $alerta = ['tipo' => $resDel['tipo'], 'mensaje' => $resDel['mensaje']];
    }
}

// Datos para el formulario del editor
$formNoticia = [
    'id'         => 0,
    'titulo'     => '',
    'copete'     => '',
    'contenido'  => '',
    'categoria'  => 'Institucional',
    'imagen_url' => '',
    'destacada'  => 0,
    'publicada'  => 1,
];

if ($esAdmin && $idEditar > 0) {
    $notEdit = adminObtenerNoticia($conexion, $idEditar);
    if ($notEdit !== null) {
        $formNoticia = [
            'id'         => (int) $notEdit['id'],
            'titulo'     => (string) $notEdit['titulo'],
            'copete'     => (string) $notEdit['copete'],
            'contenido'  => (string) $notEdit['contenido'],
            'categoria'  => (string) $notEdit['categoria'],
            'imagen_url' => (string) ($notEdit['imagen_url'] ?? ''),
            'destacada'  => (int) $notEdit['destacada'],
            'publicada'  => (int) $notEdit['publicada'],
        ];
        $abrirEditor = true;
    }
}

// Filtros del portal
$filtroCat = isset($_GET['cat']) ? trim((string) $_GET['cat']) : 'todas';
if ($filtroCat !== 'todas' && !isset($categoriasInfo[$filtroCat])) {
    $filtroCat = 'todas';
}
$busqueda = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

// El admin ve también borradores; los demás perfiles solo ven publicadas
$noticias = adminListarNoticias($conexion, !$esAdmin, $filtroCat, $busqueda);

// Separar noticia destacada principal para el hero (si existe y está publicada o la ve el admin)
$noticiaHero   = null;
$noticiasGrilla = [];
foreach ($noticias as $n) {
    if ($noticiaHero === null && !empty($n['destacada']) && ($esAdmin || !empty($n['publicada']))) {
        $noticiaHero = $n;
    } else {
        $noticiasGrilla[] = $n;
    }
}

$totalPublicadas = 0;
$totalBorradores = 0;
foreach ($noticias as $n) {
    if (!empty($n['publicada'])) {
        $totalPublicadas++;
    } else {
        $totalBorradores++;
    }
}

$urlBase = 'index.php?vista=noticias&cat=' . urlencode($filtroCat) . '&q=' . urlencode($busqueda);
?>

<style>
.news-hero-banner {
    background: linear-gradient(125deg, #0f172a 0%, #1e3a8a 55%, #0284c7 100%);
    border-radius: 16px;
}
.news-card {
    border-radius: 14px;
    overflow: hidden;
    transition: transform 0.22s ease, box-shadow 0.22s ease;
}
.news-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 0.75rem 1.5rem rgba(15, 23, 42, 0.12) !important;
}
.news-cover {
    height: 175px;
    background-size: cover;
    background-position: center;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}
.news-cover-hero {
    min-height: 290px;
    background-size: cover;
    background-position: center;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}
.news-cover-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(15, 23, 42, 0.72), rgba(15, 23, 42, 0.18));
}
.news-cover-icon {
    font-size: 3.2rem;
    color: rgba(255, 255, 255, 0.88);
    position: relative;
    z-index: 1;
}
.news-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<div class="pb-4">
    <!-- Encabezado gráfico del Portal de Noticias -->
    <div class="news-hero-banner text-white p-4 mb-4 shadow-sm">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="./images/ui/escudo.png" alt="Escudo E.E.S.T. N°2" style="width: 56px; height: auto;" class="bg-white rounded-3 p-1 shadow-sm">
                <div>
                    <span class="badge text-bg-light text-primary mb-1">Portal Oficial · E.E.S.T. N°2 "República Argentina"</span>
                    <h2 class="mb-0 text-start fw-bold">
                        <?= $esAdmin ? 'Constructor del Portal de Noticias' : 'Noticias y Comunicados' ?>
                    </h2>
                    <p class="mb-0 small opacity-75">
                        <?= $esAdmin
                            ? 'Creá, editá, destacá y publicá comunicados institucionales visibles para toda la comunidad educativa.'
                            : 'Novedades académicas, proyectos de taller, fechas importantes y comunicados de la escuela.' ?>
                    </p>
                </div>
            </div>

            <?php if ($esAdmin): ?>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge text-bg-success px-3 py-2"><?= $totalPublicadas ?> publicadas</span>
                    <span class="badge text-bg-secondary px-3 py-2"><?= $totalBorradores ?> borradores</span>
                    <?php if ($formNoticia['id'] > 0): ?>
                        <a href="index.php?vista=noticias" class="btn btn-light btn-sm fw-semibold">
                            <i class="bx bx-x me-1"></i>Cancelar edición
                        </a>
                    <?php else: ?>
                        <button
                            class="btn btn-warning btn-sm fw-semibold"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseConstructorNoticias"
                            aria-expanded="<?= $abrirEditor ? 'true' : 'false' ?>"
                            aria-controls="collapseConstructorNoticias"
                        >
                            <i class="bx bx-plus-circle me-1"></i>Nueva noticia
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($alerta !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alerta['mensaje'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <!-- Constructor / Editor de Noticias con vista previa en vivo (solo Administrador) -->
    <?php if ($esAdmin): ?>
        <div class="collapse <?= $abrirEditor ? 'show' : '' ?> mb-4" id="collapseConstructorNoticias">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
                    <span class="fw-semibold">
                        <i class="bx <?= $formNoticia['id'] > 0 ? 'bx-edit' : 'bx-paint' ?> me-1"></i>
                        <?= $formNoticia['id'] > 0 ? 'Editando noticia #' . (int) $formNoticia['id'] : 'Constructor de nueva publicación' ?>
                    </span>
                    <span class="small opacity-75">Vista previa en tiempo real</span>
                </div>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <!-- Formulario -->
                        <div class="col-lg-7">
                            <form method="POST" action="<?= htmlspecialchars($urlBase, ENT_QUOTES, 'UTF-8') ?>" class="row g-3">
                                <input type="hidden" name="accion" value="guardar_noticia">
                                <input type="hidden" name="id_noticia" value="<?= (int) $formNoticia['id'] ?>">

                                <div class="col-md-8">
                                    <label for="not_titulo" class="form-label fw-semibold">Título *</label>
                                    <input
                                        type="text"
                                        id="not_titulo"
                                        name="titulo"
                                        class="form-control"
                                        maxlength="140"
                                        placeholder="Ej. Expo Técnica 2026: Invitación a las familias"
                                        value="<?= htmlspecialchars($formNoticia['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                    >
                                </div>

                                <div class="col-md-4">
                                    <label for="not_categoria" class="form-label fw-semibold">Categoría *</label>
                                    <select id="not_categoria" name="categoria" class="form-select">
                                        <?php foreach ($categoriasInfo as $catNombre => $catData): ?>
                                            <option value="<?= htmlspecialchars((string) $catNombre, ENT_QUOTES, 'UTF-8') ?>" <?= $formNoticia['categoria'] === (string) $catNombre ? 'selected' : '' ?>>
                                                <?= htmlspecialchars((string) $catNombre, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label for="not_copete" class="form-label fw-semibold">Copete / Resumen breve *</label>
                                    <input
                                        type="text"
                                        id="not_copete"
                                        name="copete"
                                        class="form-control"
                                        maxlength="260"
                                        placeholder="Resumen llamativo que se verá en la tarjeta del portal..."
                                        value="<?= htmlspecialchars($formNoticia['copete'], ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                    >
                                </div>

                                <div class="col-12">
                                    <label for="not_imagen" class="form-label fw-semibold">Imagen de portada (opcional)</label>
                                    <div class="input-group">
                                        <input
                                            type="text"
                                            id="not_imagen"
                                            name="imagen_url"
                                            class="form-control"
                                            maxlength="255"
                                            placeholder="./images/ui/background_escuela.jpg o URL https://..."
                                            value="<?= htmlspecialchars($formNoticia['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnUsarFotoEscuela">
                                            <i class="bx bx-image me-1"></i>Foto escuela
                                        </button>
                                    </div>
                                    <div class="form-text">Si se deja vacío, se genera automáticamente una portada gráfica según la categoría.</div>
                                </div>

                                <div class="col-12">
                                    <label for="not_contenido" class="form-label fw-semibold">Cuerpo del comunicado *</label>
                                    <textarea
                                        id="not_contenido"
                                        name="contenido"
                                        class="form-control"
                                        rows="5"
                                        placeholder="Escribí el desarrollo completo de la noticia..."
                                        required
                                    ><?= htmlspecialchars($formNoticia['contenido'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="col-12 d-flex flex-wrap gap-4 pt-1">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="not_publicada" name="publicada" value="1" <?= !empty($formNoticia['publicada']) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-medium" for="not_publicada">Publicar en el portal</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="not_destacada" name="destacada" value="1" <?= !empty($formNoticia['destacada']) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-medium" for="not_destacada">Fijar como noticia destacada principal</label>
                                    </div>
                                </div>

                                <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                                    <a href="index.php?vista=noticias" class="btn btn-outline-secondary btn-sm">Cancelar</a>
                                    <button type="submit" class="btn btn-primary btn-sm px-3">
                                        <i class="bx bx-send me-1"></i><?= $formNoticia['id'] > 0 ? 'Guardar cambios' : 'Publicar noticia' ?>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Vista previa en vivo -->
                        <div class="col-lg-5">
                            <div class="text-muted small fw-semibold text-uppercase mb-2">
                                <i class="bx bx-show me-1"></i>Vista previa en el portal
                            </div>
                            <div class="card border-0 shadow news-card" id="previewNoticiaCard">
                                <div class="news-cover" id="previewCover" style="background: <?= htmlspecialchars($categoriasInfo[$formNoticia['categoria']]['gradiente'] ?? $categoriasInfo['Institucional']['gradiente'], ENT_QUOTES, 'UTF-8') ?>;">
                                    <div class="news-cover-overlay"></div>
                                    <i class="bx <?= htmlspecialchars($categoriasInfo[$formNoticia['categoria']]['icono'] ?? 'bx-news', ENT_QUOTES, 'UTF-8') ?> news-cover-icon" id="previewIcon"></i>
                                    <span class="position-absolute top-0 start-0 m-3 badge <?= htmlspecialchars($categoriasInfo[$formNoticia['categoria']]['badge'] ?? 'text-bg-primary', ENT_QUOTES, 'UTF-8') ?>" id="previewBadge" style="z-index: 2;">
                                        <?= htmlspecialchars($formNoticia['categoria'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="position-absolute top-0 end-0 m-3 badge text-bg-warning <?= !empty($formNoticia['destacada']) ? '' : 'd-none' ?>" id="previewDestacada" style="z-index: 2;">
                                        <i class="bx bxs-star me-1"></i>Destacada
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="small text-muted mb-1"><i class="bx bx-calendar me-1"></i>Hoy · Dirección</div>
                                    <h5 class="card-title fw-bold mb-2" id="previewTitulo">
                                        <?= $formNoticia['titulo'] !== '' ? htmlspecialchars($formNoticia['titulo'], ENT_QUOTES, 'UTF-8') : 'Título de la noticia' ?>
                                    </h5>
                                    <p class="card-text text-muted small news-clamp-3 mb-3" id="previewCopete">
                                        <?= $formNoticia['copete'] !== '' ? htmlspecialchars($formNoticia['copete'], ENT_QUOTES, 'UTF-8') : 'Acá se verá el resumen llamativo de tu comunicado tal como lo verán alumnos, familias y docentes.' ?>
                                    </p>
                                    <span class="btn btn-sm btn-outline-primary disabled">Leer nota completa</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Barra de categorías y buscador -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex flex-wrap gap-1">
            <a href="index.php?vista=noticias&cat=todas&q=<?= urlencode($busqueda) ?>" class="btn btn-sm rounded-pill <?= $filtroCat === 'todas' ? 'btn-dark' : 'btn-outline-dark' ?>">
                Todas
            </a>
            <?php foreach ($categoriasInfo as $catNom => $catMeta): ?>
                <a href="index.php?vista=noticias&cat=<?= urlencode((string) $catNom) ?>&q=<?= urlencode($busqueda) ?>" class="btn btn-sm rounded-pill <?= $filtroCat === (string) $catNom ? 'btn-primary' : 'btn-outline-secondary' ?>">
                    <i class="bx <?= htmlspecialchars($catMeta['icono'], ENT_QUOTES, 'UTF-8') ?> me-1"></i><?= htmlspecialchars((string) $catNom, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="index.php" class="d-flex gap-1" style="min-width: 260px;">
            <input type="hidden" name="vista" value="noticias">
            <input type="hidden" name="cat" value="<?= htmlspecialchars($filtroCat, ENT_QUOTES, 'UTF-8') ?>">
            <input type="search" name="q" class="form-control form-control-sm rounded-pill px-3" placeholder="Buscar comunicado..." value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3"><i class="bx bx-search"></i></button>
        </form>
    </div>

    <!-- Noticia destacada principal (Hero Card) -->
    <?php if ($noticiaHero !== null):
        $heroCat   = (string) $noticiaHero['categoria'];
        $heroMeta  = $categoriasInfo[$heroCat] ?? $categoriasInfo['Institucional'];
        $heroImg   = trim((string) ($noticiaHero['imagen_url'] ?? ''));
        $heroStyle = $heroImg !== ''
            ? "background-image: url('" . htmlspecialchars($heroImg, ENT_QUOTES, 'UTF-8') . "');"
            : 'background: ' . htmlspecialchars($heroMeta['gradiente'], ENT_QUOTES, 'UTF-8') . ';';
        $heroAutor = trim((string) ($noticiaHero['autorApellido'] ?? '') . ' ' . (string) ($noticiaHero['autorNombre'] ?? ''));
        if ($heroAutor === '') {
            $heroAutor = 'Dirección E.E.S.T. N°2';
        }
        $heroFecha = date('d/m/Y', strtotime((string) $noticiaHero['fecha_publicacion']));
        ?>
        <div class="card border-0 shadow news-card mb-4">
            <div class="row g-0">
                <div class="col-lg-5 news-cover-hero" style="<?= $heroStyle ?>">
                    <div class="news-cover-overlay"></div>
                    <?php if ($heroImg === ''): ?>
                        <i class="bx <?= htmlspecialchars($heroMeta['icono'], ENT_QUOTES, 'UTF-8') ?> news-cover-icon"></i>
                    <?php endif; ?>
                    <span class="position-absolute top-0 start-0 m-3 badge text-bg-warning px-3 py-2" style="z-index: 2;">
                        <i class="bx bxs-star me-1"></i>Noticia destacada
                    </span>
                    <?php if (empty($noticiaHero['publicada'])): ?>
                        <span class="position-absolute bottom-0 start-0 m-3 badge text-bg-dark" style="z-index: 2;">Borrador</span>
                    <?php endif; ?>
                </div>
                <div class="col-lg-7 d-flex flex-column justify-content-between p-4">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge <?= htmlspecialchars($heroMeta['badge'], ENT_QUOTES, 'UTF-8') ?>">
                                <i class="bx <?= htmlspecialchars($heroMeta['icono'], ENT_QUOTES, 'UTF-8') ?> me-1"></i><?= htmlspecialchars($heroCat, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="small text-muted"><i class="bx bx-calendar me-1"></i><?= htmlspecialchars($heroFecha, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="small text-muted">· <?= htmlspecialchars($heroAutor, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <h3 class="fw-bold mb-2"><?= htmlspecialchars((string) $noticiaHero['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="text-muted mb-3"><?= htmlspecialchars((string) $noticiaHero['copete'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                        <button
                            type="button"
                            class="btn btn-primary btn-sm px-3 js-leer-noticia"
                            data-bs-toggle="modal"
                            data-bs-target="#modalLeerNoticia"
                            data-titulo="<?= htmlspecialchars((string) $noticiaHero['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                            data-copete="<?= htmlspecialchars((string) $noticiaHero['copete'], ENT_QUOTES, 'UTF-8') ?>"
                            data-contenido="<?= htmlspecialchars((string) $noticiaHero['contenido'], ENT_QUOTES, 'UTF-8') ?>"
                            data-categoria="<?= htmlspecialchars($heroCat, ENT_QUOTES, 'UTF-8') ?>"
                            data-fecha="<?= htmlspecialchars($heroFecha, ENT_QUOTES, 'UTF-8') ?>"
                            data-autor="<?= htmlspecialchars($heroAutor, ENT_QUOTES, 'UTF-8') ?>"
                            data-imagen="<?= htmlspecialchars($heroImg, ENT_QUOTES, 'UTF-8') ?>"
                            data-gradiente="<?= htmlspecialchars($heroMeta['gradiente'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <i class="bx bx-book-reader me-1"></i>Leer comunicado completo
                        </button>

                        <?php if ($esAdmin): ?>
                            <div class="d-flex gap-1">
                                <a href="<?= htmlspecialchars($urlBase . '&editar=' . (int) $noticiaHero['id'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                    <i class="bx bx-edit"></i>
                                </a>
                                <form method="POST" action="<?= htmlspecialchars($urlBase, ENT_QUOTES, 'UTF-8') ?>" class="d-inline">
                                    <input type="hidden" name="accion" value="toggle_estado">
                                    <input type="hidden" name="id_noticia" value="<?= (int) $noticiaHero['id'] ?>">
                                    <input type="hidden" name="campo" value="publicada">
                                    <input type="hidden" name="valor" value="<?= empty($noticiaHero['publicada']) ? '1' : '0' ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= empty($noticiaHero['publicada']) ? 'Publicar' : 'Pasar a borrador' ?>">
                                        <i class="bx <?= empty($noticiaHero['publicada']) ? 'bx-show' : 'bx-hide' ?>"></i>
                                    </button>
                                </form>
                                <form method="POST" action="<?= htmlspecialchars($urlBase, ENT_QUOTES, 'UTF-8') ?>" class="d-inline" onsubmit="return confirm('¿Eliminar esta noticia?');">
                                    <input type="hidden" name="accion" value="eliminar_noticia">
                                    <input type="hidden" name="id_noticia" value="<?= (int) $noticiaHero['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Grilla de noticias -->
    <?php if (empty($noticiasGrilla) && $noticiaHero === null): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bx bx-news fs-1 d-block mb-2"></i>
                No hay noticias que coincidan con tu búsqueda.
            </div>
        </div>
    <?php elseif (!empty($noticiasGrilla)): ?>
        <div class="row g-4">
            <?php foreach ($noticiasGrilla as $not):
                $notCat   = (string) $not['categoria'];
                $notMeta  = $categoriasInfo[$notCat] ?? $categoriasInfo['Institucional'];
                $notImg   = trim((string) ($not['imagen_url'] ?? ''));
                $notStyle = $notImg !== ''
                    ? "background-image: url('" . htmlspecialchars($notImg, ENT_QUOTES, 'UTF-8') . "');"
                    : 'background: ' . htmlspecialchars($notMeta['gradiente'], ENT_QUOTES, 'UTF-8') . ';';
                $notAutor = trim((string) ($not['autorApellido'] ?? '') . ' ' . (string) ($not['autorNombre'] ?? ''));
                if ($notAutor === '') {
                    $notAutor = 'Dirección E.E.S.T. N°2';
                }
                $notFecha = date('d/m/Y', strtotime((string) $not['fecha_publicacion']));
                $esBorr   = empty($not['publicada']);
                ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100 news-card <?= $esBorr ? 'opacity-75' : '' ?>">
                        <div class="news-cover" style="<?= $notStyle ?>">
                            <div class="news-cover-overlay"></div>
                            <?php if ($notImg === ''): ?>
                                <i class="bx <?= htmlspecialchars($notMeta['icono'], ENT_QUOTES, 'UTF-8') ?> news-cover-icon"></i>
                            <?php endif; ?>
                            <span class="position-absolute top-0 start-0 m-3 badge <?= htmlspecialchars($notMeta['badge'], ENT_QUOTES, 'UTF-8') ?>" style="z-index: 2;">
                                <?= htmlspecialchars($notCat, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <?php if ($esBorr): ?>
                                <span class="position-absolute top-0 end-0 m-3 badge text-bg-dark" style="z-index: 2;">Borrador</span>
                            <?php endif; ?>
                        </div>

                        <div class="card-body d-flex flex-column">
                            <div class="small text-muted mb-1">
                                <i class="bx bx-calendar me-1"></i><?= htmlspecialchars($notFecha, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($notAutor, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <h5 class="card-title fw-bold mb-2"><?= htmlspecialchars((string) $not['titulo'], ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="card-text text-muted small news-clamp-3 mb-3 flex-grow-1">
                                <?= htmlspecialchars((string) $not['copete'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <div class="d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary js-leer-noticia"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalLeerNoticia"
                                    data-titulo="<?= htmlspecialchars((string) $not['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-copete="<?= htmlspecialchars((string) $not['copete'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-contenido="<?= htmlspecialchars((string) $not['contenido'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-categoria="<?= htmlspecialchars($notCat, ENT_QUOTES, 'UTF-8') ?>"
                                    data-fecha="<?= htmlspecialchars($notFecha, ENT_QUOTES, 'UTF-8') ?>"
                                    data-autor="<?= htmlspecialchars($notAutor, ENT_QUOTES, 'UTF-8') ?>"
                                    data-imagen="<?= htmlspecialchars($notImg, ENT_QUOTES, 'UTF-8') ?>"
                                    data-gradiente="<?= htmlspecialchars($notMeta['gradiente'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    Leer nota
                                </button>

                                <?php if ($esAdmin): ?>
                                    <div class="d-flex gap-1">
                                        <a href="<?= htmlspecialchars($urlBase . '&editar=' . (int) $not['id'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                            <i class="bx bx-edit"></i>
                                        </a>
                                        <form method="POST" action="<?= htmlspecialchars($urlBase, ENT_QUOTES, 'UTF-8') ?>" class="d-inline">
                                            <input type="hidden" name="accion" value="toggle_estado">
                                            <input type="hidden" name="id_noticia" value="<?= (int) $not['id'] ?>">
                                            <input type="hidden" name="campo" value="destacada">
                                            <input type="hidden" name="valor" value="1">
                                            <button type="submit" class="btn btn-sm btn-outline-info" title="Fijar como destacada">
                                                <i class="bx bx-star"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= htmlspecialchars($urlBase, ENT_QUOTES, 'UTF-8') ?>" class="d-inline">
                                            <input type="hidden" name="accion" value="toggle_estado">
                                            <input type="hidden" name="id_noticia" value="<?= (int) $not['id'] ?>">
                                            <input type="hidden" name="campo" value="publicada">
                                            <input type="hidden" name="valor" value="<?= $esBorr ? '1' : '0' ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= $esBorr ? 'Publicar' : 'Pasar a borrador' ?>">
                                                <i class="bx <?= $esBorr ? 'bx-show' : 'bx-hide' ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= htmlspecialchars($urlBase, ENT_QUOTES, 'UTF-8') ?>" class="d-inline" onsubmit="return confirm('¿Eliminar esta noticia?');">
                                            <input type="hidden" name="accion" value="eliminar_noticia">
                                            <input type="hidden" name="id_noticia" value="<?= (int) $not['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal lector de noticia completa -->
<div class="modal fade" id="modalLeerNoticia" tabindex="-1" aria-labelledby="modalLeerNoticiaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 overflow-hidden">
            <div id="lectorHeader" class="p-4 text-white position-relative" style="min-height: 150px; background-size: cover; background-position: center;">
                <div class="news-cover-overlay"></div>
                <div class="position-relative" style="z-index: 2;">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="badge text-bg-light text-dark mb-2" id="lectorCategoria">Institucional</span>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <h4 class="fw-bold mb-1" id="modalLeerNoticiaLabel"></h4>
                    <div class="small opacity-75" id="lectorMeta"></div>
                </div>
            </div>
            <div class="modal-body p-4">
                <p class="lead fs-6 fw-semibold text-dark mb-3" id="lectorCopete"></p>
                <div id="lectorContenido" class="text-secondary" style="white-space: pre-line; line-height: 1.7;"></div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // Modal lector de noticias
    const botonesLeer = document.querySelectorAll('.js-leer-noticia');
    const lectorHeader = document.getElementById('lectorHeader');
    const lectorCategoria = document.getElementById('lectorCategoria');
    const lectorTitulo = document.getElementById('modalLeerNoticiaLabel');
    const lectorMeta = document.getElementById('lectorMeta');
    const lectorCopete = document.getElementById('lectorCopete');
    const lectorContenido = document.getElementById('lectorContenido');

    botonesLeer.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (lectorTitulo) lectorTitulo.textContent = btn.dataset.titulo || '';
            if (lectorCategoria) lectorCategoria.textContent = btn.dataset.categoria || '';
            if (lectorMeta) lectorMeta.textContent = (btn.dataset.fecha || '') + ' · ' + (btn.dataset.autor || '');
            if (lectorCopete) lectorCopete.textContent = btn.dataset.copete || '';
            if (lectorContenido) lectorContenido.textContent = btn.dataset.contenido || '';
            if (lectorHeader) {
                const img = btn.dataset.imagen || '';
                lectorHeader.style.background = img ? '' : (btn.dataset.gradiente || '');
                lectorHeader.style.backgroundImage = img ? `url('${img}')` : '';
                if (!img && btn.dataset.gradiente) {
                    lectorHeader.style.background = btn.dataset.gradiente;
                }
            }
        });
    });

    // Vista previa en vivo del Constructor de Noticias (solo admin)
    const categorias = <?= json_encode($categoriasInfo, JSON_UNESCAPED_UNICODE) ?>;
    const inTitulo = document.getElementById('not_titulo');
    const inCopete = document.getElementById('not_copete');
    const inCat = document.getElementById('not_categoria');
    const inImg = document.getElementById('not_imagen');
    const inDest = document.getElementById('not_destacada');
    const btnFotoEsc = document.getElementById('btnUsarFotoEscuela');

    const prevCover = document.getElementById('previewCover');
    const prevIcon = document.getElementById('previewIcon');
    const prevBadge = document.getElementById('previewBadge');
    const prevDest = document.getElementById('previewDestacada');
    const prevTitulo = document.getElementById('previewTitulo');
    const prevCopete = document.getElementById('previewCopete');

    function actualizarPreview() {
        if (!inTitulo) return;
        const cat = inCat ? inCat.value : 'Institucional';
        const meta = categorias[cat] || categorias['Institucional'];
        const img = inImg ? inImg.value.trim() : '';

        if (prevTitulo) prevTitulo.textContent = inTitulo.value.trim() || 'Título de la noticia';
        if (prevCopete) prevCopete.textContent = inCopete.value.trim() || 'Acá se verá el resumen llamativo de tu comunicado tal como lo verán alumnos, familias y docentes.';
        if (prevBadge) {
            prevBadge.textContent = cat;
            prevBadge.className = 'position-absolute top-0 start-0 m-3 badge ' + meta.badge;
        }
        if (prevDest && inDest) {
            prevDest.classList.toggle('d-none', !inDest.checked);
        }
        if (prevCover) {
            if (img) {
                prevCover.style.background = '';
                prevCover.style.backgroundImage = `url('${img}')`;
                prevCover.style.backgroundSize = 'cover';
                prevCover.style.backgroundPosition = 'center';
                if (prevIcon) prevIcon.classList.add('d-none');
            } else {
                prevCover.style.backgroundImage = '';
                prevCover.style.background = meta.gradiente;
                if (prevIcon) {
                    prevIcon.className = 'bx ' + meta.icono + ' news-cover-icon';
                }
            }
        }
    }

    if (inTitulo) {
        [inTitulo, inCopete, inCat, inImg, inDest].forEach((el) => {
            if (el) {
                el.addEventListener('input', actualizarPreview);
                el.addEventListener('change', actualizarPreview);
            }
        });
        if (btnFotoEsc && inImg) {
            btnFotoEsc.addEventListener('click', () => {
                inImg.value = './images/ui/background_escuela.jpg';
                actualizarPreview();
            });
        }
        actualizarPreview();
    }
})();
</script>
