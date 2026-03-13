<?php 
$sistema=1;
include('includes.php');

// Procesamiento de formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_items') {
        $updated = 0;
        // Actualizar items padre
        if (!empty($_POST['items']) && is_array($_POST['items'])) {
            foreach ($_POST['items'] as $id => $data) {
                $upd = [
                    'orden' => isset($data['orden']) && is_numeric($data['orden']) ? intval($data['orden']) : 0,
                    'activo' => isset($data['activo']) ? 1 : 0
                ];
                insertarOActualizar($upd, 'items_sidebar', 'idItemSidebar', $id);
                $updated++;
            }
        }
        // Actualizar subitems
        if (!empty($_POST['subitems']) && is_array($_POST['subitems'])) {
            foreach ($_POST['subitems'] as $id => $data) {
                $upd = [
                    'orden' => isset($data['orden']) && is_numeric($data['orden']) ? intval($data['orden']) : 0,
                    'activo' => isset($data['activo']) ? 1 : 0
                ];
                insertarOActualizar($upd, 'items_sidebar_sub', 'idItemSidebarSub', $id);
                $updated++;
            }
        }
        alertar("Se actualizaron $updated elementos correctamente", 'success');
        redireccionarLento('gestion_sidebar');
        exit;
    }
}

$itemsSidebar = get('items_sidebar');
$itemsSidebarSub = get('items_sidebar_sub');

// Agrupar subitems por padre
$subsByParent = [];
foreach ($itemsSidebarSub as $sub) {
    $pid = $sub['idItemSidebar'] ?? 0;
    if (!isset($subsByParent[$pid])) { $subsByParent[$pid] = []; }
    $subsByParent[$pid][] = $sub;
}
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?=getIcono('menu')?> Gestión de Menú Sidebar</h1>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Editar Orden y Visibilidad de Items del Menú</h3>
                </div>
                <form method="POST" action="" id="formSidebar">
                    <input type="hidden" name="action" value="update_items">
                    <div class="card-body">
                        <p class="text-muted d-flex align-items-center" style="gap:8px;">
                            <i class="fas fa-info-circle"></i>
                            Ahora podés arrastrar y soltar para reordenar. El orden se guarda al presionar "Guardar Cambios".
                        </p>

                        <div id="listaPadres">
                        <?php foreach ($itemsSidebar as $item): 
                            $idItem = $item['idItemSidebar'];
                            $orden = $item['orden'] ?? 0;
                            $activo = isset($item['activo']) && $item['activo'] == 1;
                            $subs = $subsByParent[$idItem] ?? [];
                        ?>
                        <div class="card mb-3" style="border-left: 4px solid #007bff;" data-idpadre="<?=$idItem?>">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-1 text-center" title="Arrastrar para mover" style="cursor:grab;">
                                        <i class="fas fa-grip-vertical"></i>
                                        <input type="hidden" name="items[<?=$idItem?>][orden]" value="<?=$orden?>">
                                    </div>
                                    <div class="col-md-1">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="item_activo_<?=$idItem?>" name="items[<?=$idItem?>][activo]" <?=$activo?'checked':''?>>
                                            <label class="custom-control-label" for="item_activo_<?=$idItem?>">Activo</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <strong><?=htmlspecialchars($item['nombre'])?></strong>
                                        <?php if (!empty($item['nombre_archivo'])): ?>
                                            <span class="badge badge-secondary"><?=htmlspecialchars($item['nombre_archivo'])?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-4 text-right">
                                        <?=colorizarIconoSidebar($item['nombre'], $item['icono'])?>
                                    </div>
                                </div>

                                <?php if (!empty($subs)): ?>
                                <hr class="my-2">
                                <div class="ml-4 lista-subs" data-idpadre="<?=$idItem?>">
                                    <h6 class="text-muted mb-2">Subitems:</h6>
                                    <?php foreach ($subs as $sub):
                                        $idSub = $sub['idItemSidebarSub'] ?? 0;
                                        $ordenSub = $sub['orden'] ?? 0;
                                        $activoSub = isset($sub['activo']) && $sub['activo'] == 1;
                                    ?>
                                    <div class="row align-items-center mb-2" data-idsub="<?=$idSub?>">
                                        <div class="col-md-1 text-center" title="Arrastrar para mover" style="cursor:grab;">
                                            <i class="fas fa-grip-lines"></i>
                                            <input type="hidden" name="subitems[<?=$idSub?>][orden]" value="<?=$ordenSub?>">
                                        </div>
                                        <div class="col-md-1">
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="subitem_activo_<?=$idSub?>" name="subitems[<?=$idSub?>][activo]" <?=$activoSub?'checked':''?>>
                                                <label class="custom-control-label" for="subitem_activo_<?=$idSub?>"></label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <?=htmlspecialchars($sub['nombre'])?>
                                            <?php if (!empty($sub['nombre_archivo'])): ?>
                                                <span class="badge badge-light"><?=htmlspecialchars($sub['nombre_archivo'])?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-4 text-right">
                                            <?=colorizarIconoSidebar($sub['nombre'], $sub['icono'])?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        </div><!-- /listaPadres -->

                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                        <a href="index" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<?php
// Importar función colorizarIconoSidebar para el preview de íconos
if (!function_exists('colorizarIconoSidebar')) {
    function colorizarIconoSidebar($nombre, $icono){
        $map = [
            'Dashboard' => 'text-primary',
            'Productos' => 'text-success',
            'Stock' => 'text-warning',
            'Ventas' => 'text-danger',
            'Clientes' => 'text-info',
            'Reparto' => 'text-teal',
            'Configuración' => 'text-muted'
        ];
        $clase = '';
        foreach($map as $clave=>$val){
            if (stripos($nombre, $clave)!==false){
                $clase = $val; break;
            }
        }
        if ($clase && strpos($icono,'text-')===false){
            $icono = preg_replace('/<i(.*?)class="([^"]*)"/','<i$1class="$2 '.$clase.'"',$icono);
        }
        return $icono;
    }
}
include('inc/footer.php');
?>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
// Inicializar Sortable para padres
const listaPadres = document.getElementById('listaPadres');
if (listaPadres) {
    new Sortable(listaPadres, {
        animation: 150,
        handle: '.col-md-1.text-center',
        onEnd: function(){
            // Reenumerar y setear inputs hidden de orden
            Array.from(listaPadres.children).forEach((card, idx) => {
                const id = card.getAttribute('data-idpadre');
                const input = card.querySelector(`input[name="items[${id}][orden]"]`);
                if (input) input.value = idx + 1;
            });
        }
    });
}

// Inicializar Sortable para sublistas
document.querySelectorAll('.lista-subs').forEach(function(subLista){
    new Sortable(subLista, {
        animation: 150,
        handle: '.col-md-1.text-center',
        draggable: '.row.align-items-center.mb-2',
        onEnd: function(){
            Array.from(subLista.querySelectorAll('.row.align-items-center.mb-2')).forEach((row, idx) => {
                const idSub = row.getAttribute('data-idsub');
                const input = row.querySelector(`input[name="subitems[${idSub}][orden]"]`);
                if (input) input.value = idx + 1;
            });
        }
    });
});

// Al enviar el formulario, asegurar que el orden refleje el DOM actual
document.getElementById('formSidebar')?.addEventListener('submit', function(){
    // Padres
    if (listaPadres) {
        Array.from(listaPadres.children).forEach((card, idx) => {
            const id = card.getAttribute('data-idpadre');
            const input = card.querySelector(`input[name="items[${id}][orden]"]`);
            if (input) input.value = idx + 1;
        });
    }
    // Subitems
    document.querySelectorAll('.lista-subs').forEach(function(subLista){
        Array.from(subLista.querySelectorAll('.row.align-items-center.mb-2')).forEach((row, idx) => {
            const idSub = row.getAttribute('data-idsub');
            const input = row.querySelector(`input[name="subitems[${idSub}][orden]"]`);
            if (input) input.value = idx + 1;
        });
    });
});
</script>
