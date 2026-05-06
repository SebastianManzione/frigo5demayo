 <!-- /.content-wrapper -->
  <footer class="main-footer">
    <strong>Copyright &copy; 2010-<?=date('Y')?> <a href="https://sistemanz.com.ar">SisteMANZ</a>.</strong>
    
    <div class="float-right d-none d-sm-inline-block">
      <b>Version</b> 0.1
    </div>
  </footer>

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- jQuery UI 1.11.4 -->
  <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.js"></script>
<!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->

<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- ChartJS -->
<script src="./plugins/datatables/jquery.dataTables.js"></script>
<script src="./plugins/datatables-bs4/js/dataTables.bootstrap4.js"></script>
<script src="https://cdn.datatables.net/rowgroup/1.1.2/js/dataTables.rowGroup.min.js"></script>
<script src="plugins/chart.js/Chart.min.js"></script>
<!-- Sparkline -->
<script src="plugins/sparklines/sparkline.js"></script>
<!-- JQVMap -->

<!-- jQuery Knob Chart -->
<script src="plugins/jquery-knob/jquery.knob.min.js"></script>
<!-- daterangepicker -->
<script src="plugins/moment/moment.min.js"></script>
<script src="plugins/daterangepicker/daterangepicker.js"></script>
<!-- Tempusdominus Bootstrap 4 -->
<script src="plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<!-- Summernote -->
<script src="plugins/summernote/summernote-bs4.min.js"></script>
<!-- overlayScrollbars -->
<script src="plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.js"></script>
<!-- AdminLTE for demo purposes -->

<!-- AdminLTE dashboard demo (This is only for demo purposes) -->

<script src="plugins/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js"></script>
<script>
(function () {
  var fallbackActivo = !(window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.modal === 'function');
  if (!fallbackActivo) {
    return;
  }

  var backdropActual = null;

  function obtenerModalAbierto() {
    return document.querySelector('.modal.show');
  }

  function mostrarModal(modal) {
    if (!modal) return;
    modal.style.display = 'block';
    modal.classList.add('show');
    modal.setAttribute('aria-modal', 'true');
    modal.removeAttribute('aria-hidden');
    document.body.classList.add('modal-open');

    if (!backdropActual) {
      backdropActual = document.createElement('div');
      backdropActual.className = 'modal-backdrop fade show';
      document.body.appendChild(backdropActual);
    }
  }

  function ocultarModal(modal) {
    if (!modal) return;
    modal.classList.remove('show');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    modal.removeAttribute('aria-modal');

    if (!document.querySelector('.modal.show')) {
      document.body.classList.remove('modal-open');
      if (backdropActual && backdropActual.parentNode) {
        backdropActual.parentNode.removeChild(backdropActual);
      }
      backdropActual = null;
    }
  }

  document.addEventListener('click', function (event) {
    var btnAbrir = event.target.closest('[data-toggle="modal"][data-target]');
    if (btnAbrir) {
      var selector = btnAbrir.getAttribute('data-target');
      var modal = selector ? document.querySelector(selector) : null;
      if (modal) {
        event.preventDefault();
        mostrarModal(modal);
      }
      return;
    }

    var btnCerrar = event.target.closest('[data-dismiss="modal"]');
    if (btnCerrar) {
      var modalPadre = btnCerrar.closest('.modal');
      if (modalPadre) {
        event.preventDefault();
        ocultarModal(modalPadre);
      }
      return;
    }

    var modalVisible = event.target.classList && event.target.classList.contains('modal') ? event.target : null;
    if (modalVisible && modalVisible.classList.contains('show')) {
      ocultarModal(modalVisible);
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var modal = obtenerModalAbierto();
    if (modal) {
      ocultarModal(modal);
    }
  });
})();
</script>
</body>
</html>
