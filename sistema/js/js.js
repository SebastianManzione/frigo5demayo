

  function preguntar(id){

Swal.fire({
title: 'Esta seguro?',
text: 'Esta accion no se puede revertir!',
icon: 'warning',
showCancelButton: true,
confirmButtonColor: '#3085d6',
cancelButtonColor: '#d33',
confirmButtonText: 'Sí, borrar!'
}).then((result) => {

if (result.value) {
  console.log('.form['+id+']')
document.getElementById('form['+id+']').submit()

 Swal.fire(
   'Eliminado!',
   'El comentario se elimino.',
   'success'

 )

}
})  
  }


  function preguntaBorrarProducto(id, codProdMostrar){

Swal.fire({
title: 'Eliminar producto?',
text: 'Esta seguro que desea eliminar el producto: '+codProdMostrar+'\nEsta accion no se puede revertir!',
icon: 'warning',
showCancelButton: true,
confirmButtonColor: '#3085d6',
cancelButtonColor: '#d33',
confirmButtonText: 'Sí, borrar!'
}).then((result) => {

if (result.value) {
  console.log('.form['+id+']')
document.getElementById('form['+id+']').submit()

 Swal.fire(
   'Eliminado!',
   'El producto se elimino.',
   'success'

 )

}
})  
  }
