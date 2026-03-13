<?php 
$web=1;
include('sistema/includes.php');


 ?>
 <script>
  (g=>{var h,a,k,p="The Google Maps JavaScript API",c="google",l="importLibrary",q="__ib__",m=document,b=window;b=b[c]||(b[c]={});var d=b.maps||(b.maps={}),r=new Set,e=new URLSearchParams,u=()=>h||(h=new Promise(async(f,n)=>{await (a=m.createElement("script"));e.set("libraries",[...r]+"");for(k in g)e.set(k.replace(/[A-Z]/g,t=>"_"+t[0].toLowerCase()),g[k]);e.set("callback",c+".maps."+q);a.src=`https://maps.${c}apis.com/maps/api/js?`+e;d[q]=f;a.onerror=()=>h=n(Error(p+" could not load."));a.nonce=m.querySelector("script[nonce]")?.nonce||"";m.head.append(a)}));d[l]?console.warn(p+" only loads once. Ignoring:",g):d[l]=(f,...n)=>r.add(f)&&u().then(()=>d[l](f,...n))})({
    key: "AIzaSyBim3Kla3BvgU1PerQPd4kLAzhOH_yoP7c",
    // Add other bootstrap parameters as needed, using camel case.
    // Use the 'v' parameter to indicate the version to load (alpha, beta, weekly, etc.)
  });
</script>
    <!--Body Content-->
    <div id="page-content">
    <div class="collection-box section">
            <div class="container-fluid">
<div class="col-12" >
      <div id="map" style="height: 600px; width: 100%; border: 1px solid black;">
                 
                </div>
</div>
            </div>
        </div>
  
        <script type="text/javascript">
let map;

async function initMap() {
  //@ts-ignore
  const { Map } = await google.maps.importLibrary("maps");

  map = new Map(document.getElementById("map"), {
    center: { lat: -36.4638648, lng:-64.8720619 },
    zoom: 4,
  });

<?php 
$sucursales=getSucursales();
foreach ($sucursales as $key => $sucursal) {
?>
var marker<?=$key?> = new google.maps.Marker({ 
 position: {lat: <?=$sucursal['lat']?>, lng: <?=$sucursal['lng']?>}, 
 map: map, 

  title: "<?=$sucursal['nombre']?>",
});

// InfoWindow para el marcador 1
var infowindow<?=$key?> = new google.maps.InfoWindow({
content: '<?=$sucursal['info']?>'
});
 
// Añadimos un evento de clic al marcador
 
google.maps.event.addListener(marker<?=$key?>, 'click', function() {
 
// Llamamos el método open del InfoWindow
infowindow<?=$key?>.open(map, marker<?=$key?>);
});
// final del marcador 1



<?php
} ?>


}

initMap();


        </script>

 

<style> .map { height: 100%; } html, body 
{ height: 100%; margin: 0; padding: 0; } 
</style> 
    
   
        
    </div>
    <!--End Body Content-->
 
    <?php include('includes/footer.php'); ?>