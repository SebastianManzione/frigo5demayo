<?php 
$web=1;
include('sistema/includes.php');

$post=getComoComprar();

 ?>
    <!--Body Content-->
    <div id="page-content" class="page-static">
    <div class="collection-box section">
            <div class="container-fluid">
            <div class="static-header">
                <h1 class="static-title">Cómo Comprar</h1>
            </div>
<div class="col-12">
      <div class="ck-content">
                     <?php print_r($post['contenido']); ?>
                </div>
</div>
            </div>
        </div>
  
        

 


    
   
        
    </div>
    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>