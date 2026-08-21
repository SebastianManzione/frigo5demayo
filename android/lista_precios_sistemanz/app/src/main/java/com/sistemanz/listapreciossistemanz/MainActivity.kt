package com.sistemanz.listapreciossistemanz

import android.annotation.SuppressLint
import android.content.Context
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.view.KeyEvent
import android.view.View
import android.view.WindowManager
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.ServiceWorkerController
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.EditText
import android.widget.FrameLayout
import android.widget.ProgressBar
import android.widget.Toast
import com.google.android.material.dialog.MaterialAlertDialogBuilder
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity

class MainActivity : AppCompatActivity() {

    private lateinit var webView: WebView
    private lateinit var progressBar: ProgressBar
    private val mainHandler = Handler(Looper.getMainLooper())
    private var retryRunnable: Runnable? = null
    private var retryAttempts = 0
    private var pageLoadedOnce = false
    private var isLoadingMainFrame = false
    private var startedFromBoot = false
    private var okPressCount = 0
    private var okPressWindowStart = 0L

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
        startedFromBoot = intent?.getBooleanExtra(EXTRA_STARTED_FROM_BOOT, false) == true

        webView = findViewById(R.id.webView)
        progressBar = findViewById(R.id.progressBar)

        configureWebView()
        setupConfigGesture()
        applyImmersiveMode()

        if (isInitialConfigDone()) {
            startLoadFlow()
            showConfigHintOnce()
        } else {
            progressBar.visibility = View.GONE
            showUrlConfigDialog(requireInitialSetup = true)
        }
    }

    override fun onResume() {
        super.onResume()
        applyImmersiveMode()

        if (isInitialConfigDone() && !isLoadingMainFrame && !pageLoadedOnce) {
            scheduleRetryLoad(1500L)
        }
    }

    override fun onWindowFocusChanged(hasFocus: Boolean) {
        super.onWindowFocusChanged(hasFocus)
        if (hasFocus) applyImmersiveMode()
    }

    private fun applyImmersiveMode() {
        window.decorView.systemUiVisibility = (
            View.SYSTEM_UI_FLAG_IMMERSIVE_STICKY
                or View.SYSTEM_UI_FLAG_FULLSCREEN
                or View.SYSTEM_UI_FLAG_HIDE_NAVIGATION
                or View.SYSTEM_UI_FLAG_LAYOUT_FULLSCREEN
                or View.SYSTEM_UI_FLAG_LAYOUT_HIDE_NAVIGATION
                or View.SYSTEM_UI_FLAG_LAYOUT_STABLE
            )
    }

    @SuppressLint("SetJavaScriptEnabled")
    private fun configureWebView() {
        val settings = webView.settings
        settings.javaScriptEnabled = true
        settings.domStorageEnabled = true
        settings.cacheMode = WebSettings.LOAD_NO_CACHE
        settings.mediaPlaybackRequiresUserGesture = false
        settings.mixedContentMode = WebSettings.MIXED_CONTENT_COMPATIBILITY_MODE

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
            val swSettings = ServiceWorkerController.getInstance().serviceWorkerWebSettings
            swSettings.cacheMode = WebSettings.LOAD_NO_CACHE
            swSettings.blockNetworkLoads = false
        }

        webView.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView?, request: WebResourceRequest?): Boolean = false

            override fun onPageFinished(view: WebView?, url: String?) {
                isLoadingMainFrame = false
                retryAttempts = 0
                pageLoadedOnce = true
                progressBar.visibility = View.GONE
            }

            override fun onReceivedError(
                view: WebView?,
                request: WebResourceRequest?,
                error: WebResourceError?
            ) {
                if (request?.isForMainFrame == true) {
                    isLoadingMainFrame = false
                    pageLoadedOnce = false
                    scheduleRetryLoad(nextRetryDelay())
                }
            }
        }

        webView.webChromeClient = object : WebChromeClient() {
            override fun onProgressChanged(view: WebView?, newProgress: Int) {
                progressBar.visibility = if (newProgress >= 100) View.GONE else View.VISIBLE
            }
        }
    }

    private fun setupConfigGesture() {
        val root = findViewById<FrameLayout>(R.id.mainRoot)
        root.setOnLongClickListener {
            showUrlConfigDialog()
            true
        }

        // Fallback para TV Box: click sobre fondo abre configuracion.
        root.setOnClickListener {
            // No hacemos nada en click simple para no interrumpir el uso normal.
        }
    }

    private fun showConfigHintOnce() {
        val prefs = getPrefs()
        if (!prefs.getBoolean(KEY_HINT_SHOWN, false)) {
            Toast.makeText(this, R.string.config_hint, Toast.LENGTH_LONG).show()
            prefs.edit().putBoolean(KEY_HINT_SHOWN, true).apply()
        }
    }

    private fun loadCurrentUrl() {
        cancelPendingRetry()
        isLoadingMainFrame = true
        progressBar.visibility = View.VISIBLE
        webView.clearHistory()
        webView.clearCache(true)
        val freshUrl = buildFreshUrl(getSavedUrl())
        webView.loadUrl(
            freshUrl,
            mapOf(
                "Cache-Control" to "no-cache, no-store, must-revalidate",
                "Pragma" to "no-cache",
                "Expires" to "0"
            )
        )
    }

    private fun buildFreshUrl(baseUrl: String): String {
        return try {
            Uri.parse(baseUrl)
                .buildUpon()
                .appendQueryParameter("_wvts", System.currentTimeMillis().toString())
                .build()
                .toString()
        } catch (_: Exception) {
            baseUrl
        }
    }

    private fun startLoadFlow() {
        if (startedFromBoot) {
            // En autoarranque, esperamos a que la red levante para evitar "address unreachable".
            scheduleRetryLoad(BOOT_INITIAL_DELAY_MS)
        } else {
            loadCurrentUrl()
        }
    }

    private fun nextRetryDelay(): Long {
        val delays = longArrayOf(2000L, 4000L, 7000L, 10000L, 15000L)
        val idx = retryAttempts.coerceAtMost(delays.lastIndex)
        retryAttempts += 1
        return delays[idx]
    }

    private fun scheduleRetryLoad(delayMs: Long) {
        cancelPendingRetry()
        retryRunnable = Runnable {
            loadCurrentUrl()
        }
        mainHandler.postDelayed(retryRunnable!!, delayMs)
    }

    private fun cancelPendingRetry() {
        retryRunnable?.let { mainHandler.removeCallbacks(it) }
        retryRunnable = null
    }

    private fun showUrlConfigDialog(requireInitialSetup: Boolean = false) {
        val input = EditText(this).apply {
            setText(getSavedUrl())
            hint = getString(R.string.default_url)
            setSelection(text.length)
            setSingleLine(true)
        }

        val builder = MaterialAlertDialogBuilder(this)
            .setTitle(if (requireInitialSetup) R.string.dialog_title_first_start else R.string.dialog_title)
            .setMessage(if (requireInitialSetup) R.string.dialog_message_first_start else R.string.dialog_message)
            .setView(input)
            .setPositiveButton(R.string.save, null)
            .setNeutralButton(R.string.use_default, null)

        if (!requireInitialSetup) {
            builder.setNegativeButton(R.string.cancel, null)
        }

        val dialog = builder.create()
        dialog.setCanceledOnTouchOutside(!requireInitialSetup)
        dialog.setCancelable(!requireInitialSetup)
        dialog.setOnShowListener {
            val saveBtn = dialog.getButton(AlertDialog.BUTTON_POSITIVE)
            val defaultBtn = dialog.getButton(AlertDialog.BUTTON_NEUTRAL)

            saveBtn.setOnClickListener {
                val normalized = normalizeUrl(input.text?.toString().orEmpty())
                if (normalized == null) {
                    Toast.makeText(this, R.string.invalid_url, Toast.LENGTH_SHORT).show()
                    return@setOnClickListener
                }
                saveUrl(normalized)
                markInitialConfigDone()
                pageLoadedOnce = false
                retryAttempts = 0
                loadCurrentUrl()
                Toast.makeText(this, R.string.url_saved, Toast.LENGTH_SHORT).show()
                dialog.dismiss()
            }

            defaultBtn.setOnClickListener {
                saveUrl(DEFAULT_URL)
                markInitialConfigDone()
                pageLoadedOnce = false
                retryAttempts = 0
                loadCurrentUrl()
                Toast.makeText(this, R.string.url_saved, Toast.LENGTH_SHORT).show()
                dialog.dismiss()
            }
        }
        dialog.show()
    }

    private fun normalizeUrl(value: String): String? {
        val raw = value.trim()
        if (raw.isEmpty()) return null
        val withScheme = if (raw.startsWith("http://") || raw.startsWith("https://")) raw else "https://$raw"
        return withScheme.takeIf { it.startsWith("http://") || it.startsWith("https://") }
    }

    private fun getPrefs() = getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)

    private fun saveUrl(url: String) {
        getPrefs().edit().putString(KEY_URL, url).apply()
    }

    private fun getSavedUrl(): String {
        return getPrefs().getString(KEY_URL, DEFAULT_URL) ?: DEFAULT_URL
    }

    private fun isInitialConfigDone(): Boolean {
        return getPrefs().getBoolean(KEY_INITIAL_CONFIG_DONE, false)
    }

    private fun markInitialConfigDone() {
        getPrefs().edit().putBoolean(KEY_INITIAL_CONFIG_DONE, true).apply()
    }

    override fun onKeyDown(keyCode: Int, event: KeyEvent?): Boolean {
        // KEYCODE_MENU suele existir en muchos TV box remotos.
        if (keyCode == KeyEvent.KEYCODE_MENU) {
            showUrlConfigDialog()
            return true
        }

        // Fallback universal TV: presionar OK/CENTER 5 veces rapido abre configuracion.
        if (keyCode == KeyEvent.KEYCODE_DPAD_CENTER || keyCode == KeyEvent.KEYCODE_ENTER) {
            val now = System.currentTimeMillis()
            if ((now - okPressWindowStart) > 5000L) {
                okPressWindowStart = now
                okPressCount = 0
            }
            okPressCount += 1
            if (okPressCount >= 5) {
                okPressCount = 0
                okPressWindowStart = 0L
                showUrlConfigDialog()
                return true
            }
        }

        return super.onKeyDown(keyCode, event)
    }

    override fun onKeyLongPress(keyCode: Int, event: KeyEvent?): Boolean {
        // Back largo tambien abre configuracion en muchos remotos.
        if (keyCode == KeyEvent.KEYCODE_BACK) {
            showUrlConfigDialog()
            return true
        }
        return super.onKeyLongPress(keyCode, event)
    }

    override fun onBackPressed() {
        if (webView.canGoBack()) {
            webView.goBack()
        } else {
            super.onBackPressed()
        }
    }

    override fun onDestroy() {
        cancelPendingRetry()
        webView.stopLoading()
        webView.destroy()
        super.onDestroy()
    }

    companion object {
        private const val PREFS_NAME = "lista_precios_sistemanz"
        private const val KEY_URL = "tv_url"
        private const val KEY_HINT_SHOWN = "config_hint_shown"
        private const val KEY_INITIAL_CONFIG_DONE = "initial_config_done"
        private const val EXTRA_STARTED_FROM_BOOT = "extra_started_from_boot"
        private const val BOOT_INITIAL_DELAY_MS = 12000L
        private const val DEFAULT_URL = "https://manzftp.ddns.net/frigo5demayo/sistema/lista_precios_tv"
    }
}
