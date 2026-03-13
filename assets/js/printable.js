/*! printable.js v1.0.0 | MIT License | github.com/HubSpot/printable */
(function(window){
  window.printJS = function(selector) {
    var printContents = document.querySelector(selector).innerHTML;
    var originalContents = document.body.innerHTML;
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
  };
})(window);