# lista_precios_sistemanz para Android TV Box

App Android WebView para abrir la pantalla de precios sin depender de Chrome.

## URL por defecto

https://manzftp.ddns.net/frigo5demayo/sistema/lista_precios_tv

## Configurar URL en el TV Box

- Toque largo en la pantalla para abrir el dialogo de configuracion.
- En muchos remotos, tambien funciona el boton Menu.

## Build sin Android Studio (GitHub Actions)

1. Subir cambios al repositorio en GitHub.
2. Ir a Actions.
3. Ejecutar workflow: Build TV Box APK.
4. Descargar artifact: lista_precios_sistemanz-debug-apk.

APK generado:

- app/build/outputs/apk/debug/app-debug.apk

## Instalacion en TV Box

1. Copiar APK al TV Box (USB o red).
2. Habilitar instalacion de origenes desconocidos.
3. Instalar y abrir.

## Autoarranque al encender

- La app ya incluye receptor de arranque (BOOT_COMPLETED / LOCKED_BOOT_COMPLETED).
- En algunos TV Box hay que habilitar manualmente "Inicio automatico" para la app desde ajustes del sistema.
- Si el fabricante tiene gestor de energia, excluir la app de optimizacion para evitar que la cierre en segundo plano.
