package com.sistemanz.listapreciossistemanz

import android.annotation.SuppressLint
import android.content.Context
import android.os.Bundle
import android.view.KeyEvent
import android.view.View
import android.view.WindowManager
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.EditText
import android.widget.FrameLayout
import android.widget.ProgressBar
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity

class MainActivity : AppCompatActivity() {

    private lateinit var webView: WebView
    private lateinit var progressBar: ProgressBar

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)

        webView = findViewById(R.id.webView)
        progressBar = findViewById(R.id.progressBar)

        configureWebView()
        setupConfigGesture()
        applyImmersiveMode()
        loadCurrentUrl()
    }

    override fun onResume() {
        super.onResume()
        applyImmersiveMode()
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
        settings.cacheMode = WebSettings.LOAD_DEFAULT
        settings.mediaPlaybackRequiresUserGesture = false
        settings.mixedContentMode = WebSettings.MIXED_CONTENT_COMPATIBILITY_MODE

        webView.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView?, request: WebResourceRequest?): Boolean = false

            override fun onPageFinished(view: WebView?, url: String?) {
                progressBar.visibility = View.GONE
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
    }

    private fun loadCurrentUrl() {
        progressBar.visibility = View.VISIBLE
        webView.loadUrl(getSavedUrl())
    }

    private fun showUrlConfigDialog() {
        val input = EditText(this).apply {
            setText(getSavedUrl())
            hint = getString(R.string.default_url)
            setSelection(text.length)
            setSingleLine(true)
        }

        AlertDialog.Builder(this)
            .setTitle(R.string.dialog_title)
            .setMessage(R.string.dialog_message)
            .setView(input)
            .setPositiveButton(R.string.save) { _, _ ->
                val normalized = normalizeUrl(input.text?.toString().orEmpty())
                if (normalized == null) {
                    Toast.makeText(this, R.string.invalid_url, Toast.LENGTH_SHORT).show()
                    return@setPositiveButton
                }
                saveUrl(normalized)
                loadCurrentUrl()
                Toast.makeText(this, R.string.url_saved, Toast.LENGTH_SHORT).show()
            }
            .setNeutralButton(R.string.reset_default) { _, _ ->
                saveUrl(DEFAULT_URL)
                loadCurrentUrl()
            }
            .setNegativeButton(R.string.cancel, null)
            .show()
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

    override fun onKeyDown(keyCode: Int, event: KeyEvent?): Boolean {
        // KEYCODE_MENU suele existir en muchos TV box remotos.
        if (keyCode == KeyEvent.KEYCODE_MENU) {
            showUrlConfigDialog()
            return true
        }
        return super.onKeyDown(keyCode, event)
    }

    override fun onBackPressed() {
        if (webView.canGoBack()) {
            webView.goBack()
        } else {
            super.onBackPressed()
        }
    }

    override fun onDestroy() {
        webView.stopLoading()
        webView.webChromeClient = null
        webView.webViewClient = null
        webView.destroy()
        super.onDestroy()
    }

    companion object {
        private const val PREFS_NAME = "lista_precios_sistemanz"
        private const val KEY_URL = "tv_url"
        private const val DEFAULT_URL = "https://manzftp.ddns.net/frigo5demayo/sistema/lista_precios_tv"
    }
}
