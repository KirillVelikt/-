package ru.mis.paidomen

import android.app.Activity
import android.app.DownloadManager
import android.content.Context
import android.content.Intent
import android.graphics.Color
import android.net.Uri
import android.net.http.SslError
import android.os.Bundle
import android.os.Environment
import android.view.Gravity
import android.view.View
import android.webkit.CookieManager
import android.webkit.DownloadListener
import android.webkit.SslErrorHandler
import android.webkit.URLUtil
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.TextView
import android.widget.Toast

class MainActivity : Activity() {
    private lateinit var webView: WebView
    private lateinit var progress: ProgressBar
    private lateinit var message: TextView
    private var uploadCallback: ValueCallback<Array<Uri>>? = null
    private var mainFrameFailed = false

    private val homeUrl = "https://pai-domen.ru/"
    private val ownedDomain = "pai-domen.ru"
    private val fileChooserRequest = 3041

    private fun isOwnedHost(uri: Uri): Boolean {
        val host = uri.host?.lowercase()?.trimEnd('.') ?: return false
        return host == ownedDomain || host.endsWith(".$ownedDomain")
    }

    /** Keep navigation on our domain HTTPS-only; rewrite old HTTP links to HTTPS. */
    private fun secureInternalUri(uri: Uri): Uri? {
        if (!isOwnedHost(uri)) return null
        return when (uri.scheme?.lowercase()) {
            "https" -> uri
            "http" -> uri.buildUpon().scheme("https").build()
            else -> null
        }
    }

    private fun isInternalHttps(uri: Uri): Boolean =
        uri.scheme.equals("https", ignoreCase = true) && isOwnedHost(uri)

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        val root = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setBackgroundColor(Color.WHITE)
        }

        progress = ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal).apply {
            max = 100
            visibility = View.GONE
        }

        message = TextView(this).apply {
            text = "Подключаемся к PAI-DOMEN…"
            textSize = 14f
            setTextColor(Color.rgb(49, 91, 67))
            setBackgroundColor(Color.rgb(239, 248, 243))
            gravity = Gravity.CENTER_VERTICAL
            setPadding(24, 18, 24, 18)
            visibility = View.GONE
            isClickable = true
            setOnClickListener {
                mainFrameFailed = false
                visibility = View.GONE
                webView.loadUrl(homeUrl)
            }
        }

        webView = WebView(this).apply {
            setBackgroundColor(Color.WHITE)
            isFocusable = true
            isFocusableInTouchMode = true
        }

        root.addView(progress, LinearLayout.LayoutParams.MATCH_PARENT, 6)
        root.addView(message, LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT)
        root.addView(webView, LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, 0, 1f))
        setContentView(root)

        CookieManager.getInstance().setAcceptCookie(true)
        // Needed for sign-in flows and third-party resources such as Yandex ads.
        CookieManager.getInstance().setAcceptThirdPartyCookies(webView, true)

        webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = false
            allowFileAccess = false
            allowContentAccess = true
            allowFileAccessFromFileURLs = false
            allowUniversalAccessFromFileURLs = false
            javaScriptCanOpenWindowsAutomatically = false
            setSupportMultipleWindows(false)
            loadsImagesAutomatically = true
            loadWithOverviewMode = true
            useWideViewPort = true
            mediaPlaybackRequiresUserGesture = true
            mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
            safeBrowsingEnabled = true
            cacheMode = WebSettings.LOAD_DEFAULT
            userAgentString = "$userAgentString PAI-DOMEN-Android/3.2.0"
        }

        webView.webChromeClient = object : WebChromeClient() {
            override fun onProgressChanged(view: WebView?, newProgress: Int) {
                progress.progress = newProgress
                progress.visibility = if (newProgress in 1..99) View.VISIBLE else View.GONE
            }

            override fun onShowFileChooser(
                view: WebView?,
                filePathCallback: ValueCallback<Array<Uri>>?,
                fileChooserParams: WebChromeClient.FileChooserParams?
            ): Boolean {
                uploadCallback?.onReceiveValue(null)
                uploadCallback = filePathCallback
                val intent = try {
                    fileChooserParams?.createIntent() ?: Intent(Intent.ACTION_GET_CONTENT).apply {
                        addCategory(Intent.CATEGORY_OPENABLE)
                        type = "*/*"
                    }
                } catch (_: Exception) {
                    uploadCallback = null
                    return false
                }
                return try {
                    startActivityForResult(intent, fileChooserRequest)
                    true
                } catch (_: Exception) {
                    uploadCallback?.onReceiveValue(null)
                    uploadCallback = null
                    false
                }
            }
        }

        webView.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                val uri = request.url
                val internalUri = secureInternalUri(uri)
                if (internalUri != null) {
                    if (internalUri.toString() != uri.toString()) {
                        view.loadUrl(internalUri.toString())
                        return true
                    }
                    return false
                }

                if (uri.scheme.equals("https", true) || uri.scheme.equals("mailto", true) || uri.scheme.equals("tel", true)) {
                    return try {
                        startActivity(Intent(Intent.ACTION_VIEW, uri))
                        true
                    } catch (_: Exception) {
                        true
                    }
                }
                return true
            }

            override fun onPageStarted(view: WebView?, url: String?, favicon: android.graphics.Bitmap?) {
                mainFrameFailed = false
                message.visibility = View.GONE
            }

            override fun onPageCommitVisible(view: WebView?, url: String?) {
                if (!mainFrameFailed) message.visibility = View.GONE
            }

            override fun onReceivedSslError(view: WebView?, handler: SslErrorHandler?, error: SslError?) {
                handler?.cancel() // Never bypass TLS certificate errors.
                mainFrameFailed = true
                showMessage("Ошибка защищённого соединения HTTPS. Проверьте сертификат сайта и дату на устройстве, затем нажмите здесь для повтора.")
            }

            override fun onReceivedError(
                view: WebView?,
                request: WebResourceRequest?,
                error: android.webkit.WebResourceError?
            ) {
                if (request?.isForMainFrame == true) {
                    mainFrameFailed = true
                    val details = error?.description?.toString()?.take(100).orEmpty()
                    val suffix = if (details.isNotBlank()) " ($details)" else ""
                    showMessage("Не удалось загрузить PAI-DOMEN$suffix. Проверьте интернет и нажмите здесь для повтора.")
                }
            }

            override fun onReceivedHttpError(
                view: WebView?,
                request: WebResourceRequest?,
                errorResponse: android.webkit.WebResourceResponse?
            ) {
                if (request?.isForMainFrame == true) {
                    val code = errorResponse?.statusCode ?: 0
                    if (code >= 400) {
                        mainFrameFailed = true
                        showMessage("Сайт вернул ошибку HTTP $code. Нажмите здесь, чтобы попробовать загрузить страницу снова.")
                    }
                }
            }

            override fun onPageFinished(view: WebView?, url: String?) {
                if (!mainFrameFailed && !url.isNullOrBlank() && url != "about:blank") {
                    message.visibility = View.GONE
                    CookieManager.getInstance().flush()
                }
            }
        }

        webView.setDownloadListener(DownloadListener { url, userAgent, contentDisposition, mimeType, _ ->
            val uri = Uri.parse(url)
            if (!isInternalHttps(uri)) {
                Toast.makeText(this, "Загрузка разрешена только с pai-domen.ru", Toast.LENGTH_LONG).show()
                return@DownloadListener
            }
            try {
                val request = DownloadManager.Request(uri)
                val cookie = CookieManager.getInstance().getCookie(url)
                if (!cookie.isNullOrBlank()) request.addRequestHeader("Cookie", cookie)
                if (!userAgent.isNullOrBlank()) request.addRequestHeader("User-Agent", userAgent)
                request.setMimeType(mimeType ?: "application/octet-stream")
                request.setTitle(URLUtil.guessFileName(url, contentDisposition, mimeType))
                request.setDescription("Загрузка из PAI-DOMEN")
                request.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                request.setDestinationInExternalPublicDir(
                    Environment.DIRECTORY_DOWNLOADS,
                    URLUtil.guessFileName(url, contentDisposition, mimeType)
                )
                val manager = getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager
                manager.enqueue(request)
                Toast.makeText(this, "Загрузка добавлена в уведомления", Toast.LENGTH_SHORT).show()
            } catch (_: Exception) {
                Toast.makeText(this, "Не удалось начать загрузку файла", Toast.LENGTH_LONG).show()
            }
        })

        val restored = savedInstanceState?.let { webView.restoreState(it) }
        val restoredUrl = webView.url?.let(Uri::parse)
        val restoredToOurHttpsSite = restored != null && restoredUrl != null &&
            restoredUrl.scheme.equals("https", true) && isOwnedHost(restoredUrl)

        // Reload restored internal pages: WebView can preserve the URL while restoring a blank/stale document.
        if (restoredToOurHttpsSite) {
            webView.reload()
        } else {
            webView.loadUrl(homeUrl)
        }
    }

    private fun showMessage(text: String) {
        message.text = text
        message.visibility = View.VISIBLE
    }

    @Deprecated("WebView file selection callback")
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode == fileChooserRequest) {
            val result = if (resultCode == RESULT_OK) WebChromeClient.FileChooserParams.parseResult(resultCode, data) else null
            uploadCallback?.onReceiveValue(result)
            uploadCallback = null
        }
    }

    override fun onSaveInstanceState(outState: Bundle) {
        if (this::webView.isInitialized) webView.saveState(outState)
        super.onSaveInstanceState(outState)
    }

    @Deprecated("Back navigation for WebView")
    override fun onBackPressed() {
        if (this::webView.isInitialized && webView.canGoBack()) webView.goBack() else super.onBackPressed()
    }

    override fun onDestroy() {
        uploadCallback?.onReceiveValue(null)
        uploadCallback = null
        if (this::webView.isInitialized) {
            webView.stopLoading()
            webView.webChromeClient = null
            webView.webViewClient = WebViewClient()
            webView.destroy()
        }
        super.onDestroy()
    }
}
