<?php 
$web=1;
include('sistema/includes.php');
$insertado=0;

$login=0;
$yaHaySolicitud=0;
if (!isset($_SESSION['login'])) {
  $login=1;

}else{
    if (getUsuarioMayoristaSolicitudId($_SESSION['login']['idUsuario'])) {
 $yaHaySolicitud=1;
}
}






if ($_POST && is_numeric($_POST["idProvincia"]) && is_numeric($_POST["idLocalidad"])) {
  
foreach (array_keys($_POST) as $key => $value) {
 //echo '"'.$value.'"=>$_POST["'.$value.'"], ';
}

$data=["idUsuario"=>$_SESSION['login']['idUsuario'],"razon_social"=>$_POST["razon_social"], "nombre_fantasia"=>$_POST["nombre_fantasia"], "nombre_contacto"=>$_POST["nombre_contacto"], "cuit"=>$_POST["cuit"], "tipo_de_negocio"=>$_POST["tipo_de_negocio"], "direccion_entrega"=>$_POST["direccion_entrega"], "sucursales"=>$_POST["sucursales"], "idProvincia"=>$_POST["idProvincia"], "idLocalidad"=>$_POST["idLocalidad"], "cp"=>$_POST["cp"], "tel"=>$_POST["tel"], "email"=>$_POST["email"], "transporte"=>$_POST["transporte"], "referencias_comerciales"=>$_POST["referencias_comerciales"], "facebook"=>$_POST["facebook"], "web"=>$_POST["web"], "horarios_de_atencion"=>$_POST["horarios_de_atencion"], "telefonos_de_atencion"=>$_POST["telefonos_de_atencion"], "mail_atencion_publico"=>$_POST["mail_atencion_publico"], "forma_pago"=>$_POST["forma_pago"], "descuento"=>$_POST["descuento"], "facturacion"=>$_POST["facturacion"]];

insertarOActualizar($data, 'usuario_mayorista_solicitud');
$insertado=1;



}


 ?>

<script src="sistema/js/sweetalert2.all.min.js"></script> 

<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css
" rel="stylesheet">

    <!--Body Content-->
         <!--Body Content-->
        <div id="page-content">
            <!--MainContent-->

            <div class="page section-header breadcrumbs">
            <div class="page-title">
                 <a href="index" title="Volver al inicio">Inicio</a><span aria-hidden="true">›</span><span>Registro Mayorista</span>
            </div>
        </div>
          <?php if ($insertado) {
alertarNew('Gracias','Su solicitud fue enviada correctamente<br>y sera revisada en breve','success');
redireccionarLento3('index');
exit();
}
if ($yaHaySolicitud) {
alertarNew('Gracias','ya hay una solicitud registrada para su usuario<br>y sera revisada en breve','success');
redireccionarLento3('index');
exit();
}
if ($login) {
alertarNew('Crea tu usuario en el site para completar la solicutid mayorista','Tenes que registrarse como usuario para poder completar<br>la solicitud mayorista','warning');
redireccionarLento3('login');
exit();
}

 ?>
        <div class="container">
            <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-6 main-col offset-md-3">
                    <div class="mb-4">
            <form name="formu1" id="formu1" method="post">
        <div class="input-group mb-3">
          <input type="text" class="form-control" id="razon_social" name="razon_social" placeholder="Razón social"  required>
        
        </div> 

         <div class="input-group mb-3">
          <input type="text" class="form-control" id="nombre_fantasia" name="nombre_fantasia" placeholder="Nombre de Fantasia"  required>
          
        </div>

        <div class="input-group mb-3">
          <input type="text" class="form-control" id="nombre_contacto" name="nombre_contacto" placeholder="Nombre de Contacto"  required>
          
        </div>
        <div class="input-group mb-3">
          <input type="text" class="form-control" id="cuit" name="cuit" placeholder="Cuit"  required>
         
        </div>

        <div class="input-group mb-3">
          <input type="text" class="form-control" id="tipo_de_negocio" name="tipo_de_negocio" placeholder="Tipo de Negocio"  required>
          
        </div>

        <div class="input-group mb-3">
          <input type="text" class="form-control" id="direccion_entrega" name="direccion_entrega" placeholder="Direccion de entrega"  required>
          
        </div>
        <div class="input-group mb-3">
          <textarea class="form-control" id="sucursales" name="sucursales" placeholder="Sucursales" ></textarea>
      
          
        </div>
<div class="input-group mb-3">
   <select name="idProvincia" id="idProvincia" class="form-control" onchange="llenaLocalidades(this.value)"  required>
    <option>Seleccione una Provincia</option>
     <?php foreach (getProvincias() as $key => $provincia) {
       ?>
<option value="<?=$provincia['idProvincia']?>"><?=$provincia['nombre']?></option>
       <?php
     } ?>
   </select>
          
        </div>

        <div class="input-group mb-3">
   <select name="idLocalidad" id="idLocalidad" class="form-control" onchange="getCodigoPostal(this.value)" required>
 
<option value="">Por favor seleccione una localidad...</option>
 
   </select>
          
        </div>

       <div class="input-group mb-3">
        <input type="text" class="form-control"  name="cp" id="cp" placeholder="Codigo Postal" readonly>
       
      
          
        </div>     

          <div class="input-group mb-3">
        <input type="text" class="form-control"  name="tel" id="tel" placeholder="N° Telefono" required>
       
      
          
        </div>
          <div class="input-group mb-3">
        <input type="email" class="form-control"  name="email" id="email" placeholder="Email" required>
       
      
          
        </div>     
             <div class="input-group mb-3">
        <input type="text" class="form-control"  name="transporte" id="transporte" placeholder="Transporte" required>
       
      
          
        </div>  

         <div class="input-group mb-3">
       
<textarea name="referencias_comerciales" class="form-control" placeholder="Referencias Comerciales" required></textarea>       
      
          
        </div>
  <div class="input-group mb-3">
        <input type="text" class="form-control"  name="facebook" id="facebook" placeholder="Facebook" required>
       
      
          
        </div>  

          <div class="input-group mb-3">
        <input type="text" class="form-control"  name="web" id="web" placeholder="Web" required>
       
      
          
        </div>  
          <div class="input-group mb-3">
        <input type="text" class="form-control"  name="horarios_de_atencion" id="horarios_de_atencion" placeholder="Horarios de Atencion" required>
       
      
          
        </div>  
          <div class="input-group mb-3">
        <input type="text" class="form-control"  name="telefonos_de_atencion" id="telefonos_de_atencion" placeholder="Telefonos de Atencion" required>
       
      
          
        </div>  
          <div class="input-group mb-3">
        <input type="text" class="form-control"  name="mail_atencion_publico" id="mail_atencion_publico" placeholder="Mail info atencion al publico" required>
       
      
          
        </div>  
          <div class="input-group mb-3">
        <input type="text" class="form-control"  name="forma_pago" id="forma_pago" placeholder="Forma de Pago" required>
       
      
          
        </div>  
          <div class="input-group mb-3">
        <input type="text" class="form-control"  name="descuento" id="descuento" placeholder="Descuento" required>
       
      
          
        </div>  
          <div class="input-group mb-3">
        <input type="text" class="form-control"  name="facturacion" id="facturacion" placeholder="Facturacion" required>
       
      
          
        </div>  

  <button class="btn-lg botonDecimo2">Enviar Solicitud</button>
      </form>
              </div>
                </div>
            </div>
        </div>
        
    </div>
     
   <!-- end page content -->
    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>





  <script type="text/javascript">
function llenaLocalidades(idProvincia){
      var url="sistema/ctrl/ctrl_localidades.php";
         $("#idLocalidad").html();
    $.ajax({

           url:url,
           type:"POST",
           data:{idProvincia:idProvincia}

         }).done(function(data){

var retorno='';
               $("#idLocalidad").html(data);
         }) 
}


function getCodigoPostal(idLocalidad){

    var url="sistema/ctrl/ctrl_localidades.php";
     
    $.ajax({

           url:url,
           type:"POST",
           data:{idLocalidad:idLocalidad}

         }).done(function(data){

               $("#cp").val(data);
         }) 
}
  </script>








   <script type="text/javascript">
   
      function valida(){



  var nombre=   $('#nombre').val();
    var email= $('#email').val(); 
  var contrasena=   $('#contra1').val();
    var contrasena2= $('#contrasena2').val(); 
   var comprobacion = false;
 

     if( nombre === ""){
      Swal.fire("Error", "El nombre no puede estar vacio" ,"warning");

        comprobacion = false;
    }else if( email === ""){
      Swal.fire("Error", "El email no puede estar vacio" ,"warning");

      comprobacion = false;
    } else if( contrasena  === "" || contrasena2  === ""){
      Swal.fire("Error", "Las contraseñas no pueden estar vacias" ,"warning");

      comprobacion = false;
    } else if( contrasena != contrasena2){
      Swal.fire("Error", "Las contraseñas no coinciden" ,"warning");

      comprobacion = false;
    } else{
       comprobacion = true; 
    }



     if(comprobacion){
$('form#formu1').submit();
    }
 

}
    </script>