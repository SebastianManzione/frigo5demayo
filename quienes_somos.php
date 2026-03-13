<?php 
$web=1;
include('sistema/includes.php');

$post=getQuienesSomos();

 ?>
    <!--Body Content-->
    <div id="page-content" class="page-static">
    <div class="collection-box section">
            <div class="container-fluid">
                <div class="static-header">
                    <h1 class="static-title">Quiénes Somos</h1>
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