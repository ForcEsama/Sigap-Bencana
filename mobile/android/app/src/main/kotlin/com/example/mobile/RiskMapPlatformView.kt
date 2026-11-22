package com.example.mobile

import android.content.Context
import android.os.Handler
import android.os.Looper
import android.util.Base64
import android.view.View
import android.webkit.JavascriptInterface
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import org.json.JSONArray
import org.json.JSONObject
import io.flutter.plugin.common.BinaryMessenger
import io.flutter.plugin.common.MethodChannel
import io.flutter.plugin.common.StandardMessageCodec
import io.flutter.plugin.platform.PlatformView
import io.flutter.plugin.platform.PlatformViewFactory

class RiskMapViewFactory(
    private val messenger: BinaryMessenger,
) : PlatformViewFactory(StandardMessageCodec.INSTANCE) {
    override fun create(context: Context, viewId: Int, args: Any?): PlatformView {
        return RiskMapPlatformView(context, args as? Map<*, *>, messenger, viewId)
    }
}

class RiskMapPlatformView(
    context: Context,
    creationParams: Map<*, *>?,
    messenger: BinaryMessenger,
    viewId: Int,
) : PlatformView {
    private val context = context
    private val mainHandler = Handler(Looper.getMainLooper())
    private val methodChannel = MethodChannel(messenger, "sigap/risk-map/$viewId")
    @Volatile private var mapReadyReported = false
    @Volatile private var isDisposed = false
    private val riskLayers = (creationParams?.get("risk_layers") as? List<*>)
        .orEmpty()
        .filterIsInstance<Map<*, *>>()
        .filter(::isAllowedLayer)
    private val defaultLayer = creationParams?.get("default_layer") as? String ?: "banjir"
    private val configurationError = creationParams?.get("configuration_error") as? Boolean == true
    private val irbiDataUrl = creationParams?.get("irbi_data_url") as? String ?: ""
    private val webViewBaseUrl = creationParams?.get("webview_base_url") as? String ?: "https://sigap-bencana.local/"

    private val webView = WebView(context).apply {
        settings.javaScriptEnabled = true
        settings.domStorageEnabled = false
        settings.mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
        webChromeClient = WebChromeClient()
        addJavascriptInterface(MapJavascriptBridge(), "SigapMapBridge")
        webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(
                view: WebView,
                request: WebResourceRequest,
            ): Boolean = true

            override fun onPageFinished(view: WebView, url: String) {
                super.onPageFinished(view, url)
                mainHandler.postDelayed({ reportMapReady() }, 8000L)
            }
        }
        loadDataWithBaseURL(
            webViewBaseUrl,
            buildMapHtml(),
            "text/html",
            "UTF-8",
            null,
        )
    }

    init {
        methodChannel.setMethodCallHandler { call, result ->
            when (call.method) {
                "showMapControls" -> {
                    webView.evaluateJavascript("document.body.classList.add('controls-ready')", null)
                    result.success(null)
                }
                "requestMapReady" -> result.success(mapReadyReported)
                else -> result.notImplemented()
            }
        }
    }

    override fun getView(): View = webView

    override fun dispose() {
        isDisposed = true
        mainHandler.removeCallbacksAndMessages(null)
        methodChannel.setMethodCallHandler(null)
        webView.stopLoading()
        webView.removeJavascriptInterface("SigapMapBridge")
        webView.destroy()
    }

    private fun reportMapReady() {
        if (isDisposed || mapReadyReported) return
        mapReadyReported = true
        methodChannel.invokeMethod("mapInitialized", null)
    }

    private inner class MapJavascriptBridge {
        @JavascriptInterface
        fun onMapInitialized() {
            mainHandler.post { reportMapReady() }
        }

        @JavascriptInterface
        fun onFilterVisibilityChanged(isOpen: Boolean) {
            mainHandler.post {
                methodChannel.invokeMethod("filterVisibilityChanged", isOpen)
            }
        }

        @JavascriptInterface
        fun onMapModeChanged(mode: String) {
            mainHandler.post {
                methodChannel.invokeMethod("mapModeChanged", mode)
            }
        }

        @JavascriptInterface
        fun onInaRISKLoadFailed() {
            mainHandler.post {
                methodChannel.invokeMethod("inaRISKLoadFailed", null)
            }
        }
    }

    private fun buildMapHtml(): String {
        val layersJson = JSONArray(riskLayers.map { layer ->
            JSONObject().apply {
                put("key", layer["id"])
                put("label", layer["label"])
                put("classification_label", layer["classification_label"])
                put("service", layer["service_url"])
                put("metadata", layer["metadata_url"])
                put("legend", layer["legend_url"])
                put("legend_fallback", layer["legend_fallback"])
                put("source", layer["source"])
                put("data_date", layer["data_date"] ?: JSONObject.NULL)
            }
        }).toString().replace("<", "\\u003c")
        val safeDefault = if (riskLayers.any { it["id"] == defaultLayer }) defaultLayer else ""
        return RISK_MAP_HTML
            .replace("__RISK_LAYERS_JSON__", layersJson)
            .replace("__DEFAULT_LAYER_JSON__", JSONObject.quote(safeDefault))
            .replace("__CONFIGURATION_ERROR__", configurationError.toString())
            .replace("__IRBI_DATA_URL__", JSONObject.quote(irbiDataUrl))
            .replace("__POPPINS_REGULAR__", fontDataUrl("Poppins-Regular.ttf"))
            .replace("__POPPINS_MEDIUM__", fontDataUrl("Poppins-Medium.ttf"))
            .replace("__POPPINS_SEMIBOLD__", fontDataUrl("Poppins-SemiBold.ttf"))
            .replace("__POPPINS_BOLD__", fontDataUrl("Poppins-Bold.ttf"))
    }

    private fun fontDataUrl(fileName: String): String {
        val bytes = context.assets.open("flutter_assets/assets/fonts/$fileName").use { it.readBytes() }
        return "data:font/ttf;base64," + Base64.encodeToString(bytes, Base64.NO_WRAP)
    }

    private fun isAllowedLayer(layer: Map<*, *>): Boolean {
        if (layer["service_type"] != "ImageServer") return false
        return listOf("service_url", "metadata_url", "legend_url").all { key ->
            val uri = runCatching { java.net.URI(layer[key] as? String ?: "") }.getOrNull()
            uri != null && uri.scheme == "https" && uri.host == "gis.bnpb.go.id" && uri.userInfo == null
        } && listOf("id", "label", "classification_label", "legend_fallback", "source").all { key ->
            (layer[key] as? String)?.isNotBlank() == true
        }
    }

    private companion object {
        const val RISK_MAP_HTML = """
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <style>
    @font-face { font-family: Poppins; src: url("__POPPINS_REGULAR__") format("truetype"); font-style: normal; font-weight: 400; }
    @font-face { font-family: Poppins; src: url("__POPPINS_MEDIUM__") format("truetype"); font-style: normal; font-weight: 500; }
    @font-face { font-family: Poppins; src: url("__POPPINS_SEMIBOLD__") format("truetype"); font-style: normal; font-weight: 600; }
    @font-face { font-family: Poppins; src: url("__POPPINS_BOLD__") format("truetype"); font-style: normal; font-weight: 700; }
    * { font-family: Poppins, sans-serif !important; }
    html, body, #map { width: 100%; height: 100%; margin: 0; background: #e8e7e5; font-family: Poppins, sans-serif; }
    .leaflet-control-attribution { font-size: 9px !important; }
    .panel { position: absolute; z-index: 1100; left: 12px; right: 12px; padding: 12px 14px; border-radius: 14px; background: rgba(255,255,255,.98); box-shadow: 0 2px 10px #0003; color: #222; font: 12px/1.4 Poppins, sans-serif; }
    #filter-toggle { position: absolute; z-index: 1200; top: 132px; right: 20px; display: grid; width: 50px; height: 50px; place-items: center; border: 1px solid #ddd; border-radius: 50%; background: rgba(255,255,255,.98); box-shadow: 0 2px 8px #0003; color: #222; }
    #map-modes { position: absolute; z-index: 1150; top: 76px; left: 16px; right: 82px; display: flex; gap: 6px; }
    #filter-toggle, #map-modes { visibility: hidden; opacity: 0; }
    body.controls-ready #filter-toggle, body.controls-ready #map-modes { visibility: visible; opacity: 1; }
    .map-mode { min-width: 0; padding: 9px 12px; border: 1px solid #ddd; border-radius: 9px; background: #fff; color: #333; font: 600 12px Poppins, sans-serif; box-shadow: 0 2px 8px #0002; }
    .map-mode.active { border-color: #d2002f; background: #d2002f; color: #fff; }
    #filter-toggle svg { width: 25px; height: 25px; }
    #filter-backdrop { position: absolute; z-index: 1290; inset: 0; background: rgba(0,0,0,.28); opacity: 0; pointer-events: none; transition: opacity .22s ease; }
    #filter-backdrop.open { opacity: 1; pointer-events: auto; }
    #filter-panel { position: absolute; z-index: 1300; top: auto; left: 0; right: 0; bottom: 0; display: flex; flex-direction: column; box-sizing: border-box; width: 100%; max-height: 78%; max-height: 78vh; overflow: hidden; padding: 0; border-radius: 20px 20px 0 0; transform: translateY(105%); transition: transform .26s cubic-bezier(.2,.8,.2,1); }
    #filter-panel.open { transform: translateY(0); }
    .sheet-handle { width: 38px; height: 4px; flex: 0 0 4px; margin: 9px auto 5px; border-radius: 99px; background: #d1d5db; }
    .sheet-header { display: flex; align-items: center; justify-content: space-between; padding: 5px 20px 12px; font-size: 17px; font-weight: 600; }
    .sheet-close { display: grid; width: 36px; height: 36px; place-items: center; border: 0; border-radius: 50%; background: #f3f4f6; color: #333; font-size: 23px; }
    #sheet-scroll { min-height: 0; flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 0 20px 22px; }
    .sheet-section { padding: 12px 0 14px; border-top: 1px solid #e5e7eb; }
    .sheet-section:first-child { border-top: 0; padding-top: 0; }
    .sheet-section h3 { margin: 0 0 12px; font-size: 14px; font-weight: 600; }
    .map-type-options { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .map-type-option { display: flex; min-width: 0; flex-direction: column; align-items: center; gap: 7px; padding: 4px; border: 2px solid transparent; border-radius: 12px; background: transparent; color: #333; font-size: 12px; }
    .map-type-option.active { border-color: #d2002f; color: #c9002c; font-weight: 600; }
    .map-type-preview { display: grid; width: 76px; height: 58px; place-items: center; overflow: hidden; border: 1px solid #d1d5db; border-radius: 10px; color: #475569; }
    .map-type-preview.default { background: linear-gradient(145deg, #d8eff1 0 34%, #f2ede4 35% 68%, #dcebd8 69%); }
    .map-type-preview.satellite { background: linear-gradient(145deg, #233b2b, #506143 45%, #1f3542 46% 62%, #6b7050 63%); color: white; }
    .map-type-preview svg { width: 42px; height: 42px; filter: drop-shadow(0 1px 1px #fff9); }
    #irbi-year-label, #risk-filter-label { display: block; margin-bottom: 7px; font-size: 12px; font-weight: 500; }
    #irbi-year-filter, #risk-type-filter { display: block; box-sizing: border-box; width: 100%; margin: 0 0 12px; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 9px; background: white; font-size: 13px; }
    #irbi-type-filter { display: none; }
    #irbi-details-list { display: grid; gap: 2px; max-height: 34vh; overflow-y: auto; }
    .irbi-detail-option { display: flex; width: 100%; min-height: 43px; align-items: center; gap: 12px; padding: 7px 4px; border: 0; border-radius: 8px; background: transparent; color: #252525; text-align: left; font-size: 13px; }
    .irbi-detail-option:active, .irbi-detail-option.selected { background: #fff1f3; }
    .irbi-detail-option:disabled { color: #9ca3af; }
    .irbi-radio { display: grid; width: 19px; height: 19px; flex: 0 0 19px; place-items: center; border: 2px solid #9ca3af; border-radius: 50%; }
    .irbi-detail-option.selected .irbi-radio { border-color: #d2002f; }
    .irbi-detail-option.selected .irbi-radio::after { width: 9px; height: 9px; border-radius: 50%; background: #d2002f; content: ''; }
    .sheet-note { margin: 8px 0 0; color: #64748b; font-size: 10px; line-height: 1.45; }
    #inarisk-details-section { display: none; }
    #risk-title { margin-top: 6px; font-weight: bold; }
    #risk-date { margin-top: 2px; color: #555; font-size: 10px; }
    #source-status { margin-top: 4px; color: #555; font-size: 10px; }
    #source-status.error { color: #b00020; }
    #legend-panel { bottom: 10px; left: 16px; right: 16px; max-height: 27%; overflow-y: auto; padding: 15px 16px; border: 1px solid #f7e4e6; border-radius: 14px; background: rgba(255,248,248,.98); }
    #legend-panel.irbi-summary { border-color: #e5e7eb; background: rgba(255,255,255,.98); }
    #legend-title { font-size: 16px; font-weight: bold; }
    #legend-content { display: flex; flex-wrap: wrap; gap: 8px 16px; margin-top: 10px; font-size: 12px; }
    .legend-item { display: flex; align-items: center; gap: 7px; min-width: 0; }
    .irbi-swatch { width: 14px; height: 14px; border: 1px solid #0002; border-radius: 2px; }
    #legend-content.risk-summary { display: grid; gap: 10px; width: 100%; margin-top: 0 !important; }
    .risk-summary-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .risk-summary-label { display: inline-flex; align-items: center; gap: 8px; }
    .risk-summary-color { width: 12px; height: 12px; flex: 0 0 12px; border-radius: 4px; }
    .risk-summary-unavailable { border-top: 1px solid #e5e7eb; padding-top: 10px; color: #64748b; }
    #legend-panel.irbi-summary #legend-note { font-size: 10px; }
    #source-status.success { display: none; }
    .legend-item img { max-width: 26px; max-height: 26px; flex: 0 0 auto; object-fit: contain; }
    #legend-note { margin-top: 8px; color: #666; font-size: 9px; line-height: 1.35; }
    #map { position: absolute; inset: 0; }
  </style>
</head>
<body>
  <button id="filter-toggle" type="button" aria-label="Buka pengaturan peta" aria-expanded="false" aria-controls="filter-panel">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3 5h18v2H3zm3 6h12v2H6zm3 6h6v2H9z"/></svg>
  </button>
  <div id="map-modes" aria-label="Jenis peta">
    <button id="irbi-mode" class="map-mode active" type="button">IRBI 2025</button>
    <button id="inarisk-mode" class="map-mode" type="button">InaRISK spasial</button>
  </div>
  <div id="filter-backdrop"></div>
  <section id="filter-panel" class="panel" role="dialog" aria-modal="true" aria-label="Pengaturan peta">
    <div class="sheet-handle" aria-hidden="true"></div>
    <header id="sheet-header" class="sheet-header"><span>Pengaturan peta</span><button id="filter-close" class="sheet-close" type="button" aria-label="Tutup">×</button></header>
    <div id="sheet-scroll">
      <section class="sheet-section">
        <h3>Jenis peta</h3>
        <div class="map-type-options" role="group" aria-label="Jenis basemap">
          <button id="map-type-default" class="map-type-option active" type="button" aria-pressed="true"><span class="map-type-preview default"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M4 31c9-9 13-5 20-14s13-9 20-5M3 39c10-7 18-4 23-12s12-8 20-9" fill="none" stroke="#62a7cf" stroke-width="4"/><path d="M7 10h11M29 35h12" fill="none" stroke="#8db982" stroke-width="3"/></svg></span>Default</button>
          <button id="map-type-satellite" class="map-type-option" type="button" aria-pressed="false"><span class="map-type-preview satellite"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M5 37 18 25l7 4 15-17M2 15l10 5 7-8 8 7 11-8" fill="none" stroke="#d2d1a0" stroke-width="3"/><path d="m4 42 40-36" fill="none" stroke="#b7c47c" stroke-width="2"/></svg></span>Satelit</button>
        </div>
      </section>
      <section id="irbi-details-section" class="sheet-section">
        <h3>Detail peta</h3>
        <label id="irbi-year-label" for="irbi-year-filter">Tahun data IRBI</label>
        <select id="irbi-year-filter"><option value="2025" selected>2025</option><option value="2024">2024</option></select>
        <label id="irbi-filter-label" for="irbi-type-filter"><strong>Jenis indeks IRBI</strong></label>
        <select id="irbi-type-filter" aria-hidden="true" tabindex="-1"></select>
        <div id="irbi-details-list" role="radiogroup" aria-label="Jenis indeks IRBI"></div>
        <div id="risk-title">IRBI Kabupaten/Kota 2025</div>
        <div id="risk-date">Pilih jenis indeks untuk melihat data risiko.</div>
      </section>
      <section id="inarisk-details-section" class="sheet-section">
        <h3>Detail peta</h3>
        <label id="risk-filter-label" for="risk-type-filter">Layer risiko InaRISK</label>
        <select id="risk-type-filter"></select>
        <div id="inarisk-title" style="font-weight:600"></div>
        <div id="inarisk-date" class="sheet-note">Pilih jenis layer untuk menampilkan keterangan sumber.</div>
      </section>
      <p class="sheet-note">IRBI adalah indeks risiko wilayah kabupaten/kota, bukan nilai risiko pada setiap titik GPS.</p>
    </div>
  </section>
  <div id="map" aria-label="Peta risiko SIGAP Bencana"></div>
  <div id="legend-panel" class="panel">
    <div id="legend-title">Legenda Peta Risiko InaRISK - Banjir</div>
    <div id="legend-content" aria-live="polite">Meminta legenda resmi dari layanan…</div>
    <div id="legend-note">Sumber: InaRISK/BNPB. Keterangan mengikuti legenda resmi layer yang dipilih.</div>
    <div id="source-status" role="status" aria-live="polite">Memuat data peta...</div>
  </div>  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <script src="https://unpkg.com/esri-leaflet@3.0.19/dist/esri-leaflet.js"></script>
  <script>
    const map = L.map('map', { scrollWheelZoom: false, zoomControl: false }).setView([-2, 118], 4);
    const osmLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
      maxZoom: 19,
      attribution: 'Tiles &copy; Esri, Maxar, Earthstar Geographics, and the GIS User Community'
    });
    const status = document.getElementById('source-status');
    const filterToggle = document.getElementById('filter-toggle');
    const filterPanel = document.getElementById('filter-panel');
    const filterBackdrop = document.getElementById('filter-backdrop');
    const irbiDetailsSection = document.getElementById('irbi-details-section');
    const inariskDetailsSection = document.getElementById('inarisk-details-section');
    const legendContent = document.getElementById('legend-content');
    const legendTitle = document.getElementById('legend-title');
    const legendNote = document.getElementById('legend-note');
    const legendPanel = document.getElementById('legend-panel');
    const title = document.getElementById('risk-title');
    const filter = document.getElementById('risk-type-filter');
    const riskLayers = __RISK_LAYERS_JSON__;
    const defaultLayer = __DEFAULT_LAYER_JSON__;
    const configurationError = __CONFIGURATION_ERROR__;
    const irbiDataUrl = __IRBI_DATA_URL__;
    let activeLayer = null;
    let activeMetadata = null;
    let inariskFailureNotified = false;
    let requestVersion = 0;
    let activeMode = 'irbi';
    let activeMapType = 'default';
    let irbiLayer = null;
    let irbiData = null;
    let irbiYear = '2025';
    let irbiRequestVersion = 0;
    let irbiInitialBoundsApplied = false;
    let irbiView = null;
    let inariskView = null;

    function saveCurrentMapView(mode) {
      if (mode === 'irbi' && !irbiInitialBoundsApplied) return;
      const view = { center: map.getCenter(), zoom: map.getZoom() };
      if (mode === 'irbi') irbiView = view;
      else inariskView = view;
    }

    function setMapType(type) {
      if (type === activeMapType) return;
      if (map.hasLayer(osmLayer)) map.removeLayer(osmLayer);
      if (map.hasLayer(satelliteLayer)) map.removeLayer(satelliteLayer);
      activeMapType = type;
      (type === 'satellite' ? satelliteLayer : osmLayer).addTo(map);
      document.getElementById('map-type-default').classList.toggle('active', type === 'default');
      document.getElementById('map-type-default').setAttribute('aria-pressed', String(type === 'default'));
      document.getElementById('map-type-satellite').classList.toggle('active', type === 'satellite');
      document.getElementById('map-type-satellite').setAttribute('aria-pressed', String(type === 'satellite'));
      window.setTimeout(function () { map.invalidateSize({ pan: false }); }, 280);
    }

    function openFilterPanel() {
      filterPanel.classList.add('open');
      filterBackdrop.classList.add('open');
      filterToggle.setAttribute('aria-expanded', 'true');
      if (window.SigapMapBridge) window.SigapMapBridge.onFilterVisibilityChanged(true);
    }

    function closeFilterPanel() {
      filterPanel.classList.remove('open');
      filterBackdrop.classList.remove('open');
      filterToggle.setAttribute('aria-expanded', 'false');
      if (window.SigapMapBridge) window.SigapMapBridge.onFilterVisibilityChanged(false);
    }

    function reportInaRISKLoadFailure() {
      if (inariskFailureNotified) return;
      inariskFailureNotified = true;
      if (window.SigapMapBridge) window.SigapMapBridge.onInaRISKLoadFailed();
    }

    function renderIrbiDetailsList() {
      const select = document.getElementById('irbi-type-filter');
      const list = document.getElementById('irbi-details-list');
      list.replaceChildren();
      Array.from(select.options).forEach(function (option) {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'irbi-detail-option';
        item.setAttribute('role', 'radio');
        item.disabled = option.disabled;
        const marker = document.createElement('span');
        marker.className = 'irbi-radio';
        const label = document.createElement('span');
        label.textContent = option.textContent;
        item.append(marker, label);
        item.addEventListener('click', function () {
          if (option.disabled) return;
          select.value = option.value;
          select.dispatchEvent(new Event('change'));
        });
        list.appendChild(item);
      });
      updateIrbiDetailsSelection();
      if (!select.options.length) {
        const empty = document.createElement('p');
        empty.className = 'sheet-note';
        empty.textContent = 'Daftar indeks IRBI belum dapat dimuat.';
        list.appendChild(empty);
      }
    }

    function updateIrbiDetailsSelection() {
      const select = document.getElementById('irbi-type-filter');
      const options = document.querySelectorAll('.irbi-detail-option');
      options.forEach(function (item, index) {
        const option = select.options[index];
        const selected = option && !option.disabled && option.value === select.value;
        item.classList.toggle('selected', Boolean(selected));
        item.setAttribute('aria-checked', String(Boolean(selected)));
      });
    }

    function updateFilterSections() {
      const isIrbi = activeMode === 'irbi';
      irbiDetailsSection.style.display = isIrbi ? 'block' : 'none';
      inariskDetailsSection.style.display = isIrbi ? 'none' : 'block';
    }

    document.getElementById('map-type-default').addEventListener('click', function () { setMapType('default'); });
    document.getElementById('map-type-satellite').addEventListener('click', function () { setMapType('satellite'); });
    document.getElementById('filter-toggle').addEventListener('click', openFilterPanel);
    document.getElementById('filter-close').addEventListener('click', closeFilterPanel);
    filterBackdrop.addEventListener('click', closeFilterPanel);
    let sheetTouchStartY = null;
    document.getElementById('sheet-header').addEventListener('touchstart', function (event) {
      sheetTouchStartY = event.touches[0].clientY;
    }, { passive: true });
    document.getElementById('sheet-header').addEventListener('touchend', function (event) {
      if (sheetTouchStartY !== null && event.changedTouches[0].clientY - sheetTouchStartY > 70) closeFilterPanel();
      sheetTouchStartY = null;
    }, { passive: true });

    function applyInitialIrbiView() {
      if (irbiInitialBoundsApplied || !irbiLayer || !irbiLayer.getBounds().isValid()) return;
      map.fitBounds(irbiLayer.getBounds(), { padding: [18, 30] });
      irbiInitialBoundsApplied = true;
      irbiView = { center: map.getCenter(), zoom: map.getZoom() };
    }

    riskLayers.forEach(function (layer) {
      const option = document.createElement('option');
      option.value = layer.key;
      option.textContent = layer.label;
      filter.appendChild(option);
    });

    function serviceJson(url) {
      const controller = new AbortController();
      const timeout = window.setTimeout(function () { controller.abort(); }, 15000);
      return fetch(url, { headers: { 'Accept': 'application/json' }, signal: controller.signal }).then(function (response) {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.json();
      }).then(function (data) {
        if (data.error) throw new Error(data.error.message || 'ArcGIS REST error');
        return data;
      }).finally(function () {
        window.clearTimeout(timeout);
      });
    }

    function outsideExtent(metadata) {
      const extent = metadata.fullExtent;
      if (!extent || !extent.spatialReference || extent.spatialReference.wkid !== 3395) return null;
      const bounds = map.getBounds();
      const southWest = L.CRS.EPSG3395.project(bounds.getSouthWest());
      const northEast = L.CRS.EPSG3395.project(bounds.getNorthEast());
      return northEast.x < extent.xmin || southWest.x > extent.xmax || northEast.y < extent.ymin || southWest.y > extent.ymax;
    }

    function updateCoverageStatus() {
      if (!activeMetadata) return;
      const selected = riskLayers.find(function (item) { return item.key === filter.value; });
      if (outsideExtent(activeMetadata) === true) {
        status.textContent = 'Layer ' + selected.label + ' tidak mencakup area peta saat ini. Geser peta ke area layanan.';
        status.className = 'error';
      } else if (outsideExtent(activeMetadata) === false) {
        status.textContent = 'Area peta berada dalam cakupan layer ' + selected.label + '. Area tanpa data raster dapat tampil kosong.';
        status.className = '';
      }
    }

    function loadLegend(layer, version) {
      legendTitle.textContent = 'Legenda Peta Risiko InaRISK - ' + layer.label;
      legendContent.textContent = 'Meminta legenda resmi dari layanan…';
      serviceJson(layer.legend).then(function (data) {
        if (version !== requestVersion) return;
        const entries = (data.layers || []).reduce(function (all, item) {
          return all.concat(item.legend || []);
        }, []).filter(function (entry) {
          return entry.imageData || (typeof entry.label === 'string' && entry.label.trim() !== '');
        });
        if (!entries.length) {
          legendContent.textContent = layer.legend_fallback;
          return;
        }
        legendContent.replaceChildren();
        entries.forEach(function (entry) {
          const item = document.createElement('div');
          item.className = 'legend-item';
          if (entry.imageData && entry.contentType) {
            const image = document.createElement('img');
            image.src = 'data:' + entry.contentType + ';base64,' + entry.imageData;
            image.alt = '';
            item.appendChild(image);
          }
          const label = document.createElement('span');
          label.textContent = entry.label || '';
          if (label.textContent) item.appendChild(label);
          if (!entry.imageData && !label.textContent) return;
          legendContent.appendChild(item);
        });
      }).catch(function () {
        if (version === requestVersion) legendContent.textContent = layer.legend_fallback;
      });
    }

    function selectRiskLayer(layerKey) {
      const layer = riskLayers.find(function (item) { return item.key === layerKey; });
      const version = ++requestVersion;
      if (!layer) return;
      inariskFailureNotified = false;
      if (activeLayer) {
        map.removeLayer(activeLayer);
        activeLayer = null;
      }
      legendPanel.classList.remove('irbi-summary');
      legendContent.className = '';
      activeMetadata = null;
      const inariskTitle = layer.classification_label + ' ' + layer.label + ' — InaRISK';
      title.textContent = inariskTitle;
      document.getElementById('inarisk-title').textContent = inariskTitle;
      legendTitle.textContent = 'Legenda resmi — ' + layer.label;
      legendNote.textContent = 'Sumber: ' + layer.source + '. Keterangan mengikuti legenda resmi layer yang dipilih.';
      document.getElementById('inarisk-date').textContent = layer.data_date
        ? 'Tanggal data: ' + layer.data_date
        : 'Tanggal data tidak dicantumkan pada metadata REST yang diverifikasi.';
      legendContent.textContent = 'Meminta legenda resmi dari layanan…';
      status.textContent = 'Memeriksa metadata dan cakupan ' + layer.label + '…';
      status.className = '';

      serviceJson(layer.metadata).then(function (metadata) {
        if (version !== requestVersion) return;
        activeMetadata = metadata;
        if (!L.esri || typeof L.esri.imageMapLayer !== 'function') throw new Error('Esri Leaflet ImageServer adapter tidak tersedia');
        activeLayer = L.esri.imageMapLayer({ url: layer.service, opacity: 0.7, useCors: true });
        activeLayer.on('loading', function () {
          status.textContent = 'Memuat peta risiko ' + layer.label + '…';
          status.className = '';
        });
        activeLayer.on('load', function () {
          if (version !== requestVersion) return;
          const outside = outsideExtent(metadata);
          status.textContent = outside === null
            ? 'Layer dimuat; cakupan area tidak dapat dipastikan dari metadata layanan.'
            : outside
              ? 'Layer ' + layer.label + ' tidak mencakup area peta saat ini. Geser peta ke area layanan.'
              : 'Area peta berada dalam cakupan layer. Area tanpa data raster dapat tampil kosong.';
          status.className = '';
        });
        activeLayer.on('error', function () {
          if (version !== requestVersion) return;
          status.textContent = 'Layer ' + layer.label + ' gagal dimuat dari BNPB. OpenStreetMap tetap tersedia.';
          status.className = 'error';
          reportInaRISKLoadFailure();
        });
        activeLayer.addTo(map);
        loadLegend(layer, version);
      }).catch(function () {
        if (version !== requestVersion) return;
        status.textContent = 'Metadata atau layanan ' + layer.label + ' tidak dapat diakses. Periksa jaringan, lalu pilih ulang jenis peta.';
        status.className = 'error';
        legendTitle.textContent = 'Legenda resmi — ' + layer.label;
        legendContent.textContent = layer.legend_fallback;
        reportInaRISKLoadFailure();
      });
    }

    function irbiStyle(feature) {
      const yearData = feature.properties && feature.properties['irbi_' + irbiYear];
      const values = yearData && yearData.scores;
      const score = values ? values[document.getElementById('irbi-type-filter').value] : null;
      const colors = { rendah: '#00cc00', sedang: '#ffff00', tinggi: '#ff0000' };
      const hasScore = score && score.score !== null && score.risk_class;
      return { color: '#4b5563', weight: 0.65, fillColor: hasScore ? colors[score.risk_class] : '#d1d5db', fillOpacity: hasScore ? 0.78 : 0.42 };
    }

    function escapePopup(value) {
      return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character];
      });
    }

    function irbiPopup(feature) {
      const properties = feature.properties || {};
      const data = properties['irbi_' + irbiYear];
      const scores = data && data.scores ? data.scores : {};
      const selectedKey = document.getElementById('irbi-type-filter').value;
      const selected = scores[selectedKey];
      const labels = { rendah: 'Rendah', sedang: 'Sedang', tinggi: 'Tinggi' };
      let rows = '';
      if (selectedKey === 'multi_bahaya') {
        const aggregate = scores.multi_bahaya;
        if (aggregate && aggregate.score !== null) {
          rows += '<div>IRBI Multi-Bahaya: <b>' + Number(aggregate.score).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + '</b> (' + escapePopup(labels[aggregate.risk_class] || 'Tidak diketahui') + ')</div>';
        }
        const threatRows = Object.keys(scores)
          .filter(function (key) { return key !== 'multi_bahaya' && scores[key] && scores[key].score !== null; })
          .map(function (key) {
            const item = scores[key];
            return '<li>' + escapePopup(item.label) + ': <b>' + Number(item.score).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + '</b> (' + escapePopup(labels[item.risk_class] || 'Tidak diketahui') + ')</li>';
          });
        if (threatRows.length) {
          rows += '<div style="margin-top:6px"><b>Skor risiko per ancaman pada tabel IRBI ' + irbiYear + '</b><ul style="margin:4px 0 0;padding-left:20px">' + threatRows.join('') + '</ul></div>';
        }
      } else if (selected && selected.score !== null) {
        rows = '<div style="margin-top:4px">Skor risiko ' + escapePopup(selected.label) + ' pada tabel IRBI ' + irbiYear + ': <b>' + Number(selected.score).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + '</b> (' + escapePopup(labels[selected.risk_class] || 'Tidak diketahui') + ')</div>';
      } else {
        rows = '<div style="margin-top:6px">Nilai risiko jenis bencana ini belum tersedia pada tabel IRBI ' + irbiYear + ' untuk wilayah ini.</div>';
      }
      if (!data) rows = '<div style="margin-top:6px">Data indeks IRBI ' + irbiYear + ' tidak tersedia untuk wilayah ini.</div>';
      return '<div style="min-width:210px;max-width:290px"><b>' + escapePopup(properties.district_name) + '</b><div style="color:#666">' + escapePopup(properties.province_name) + '</div><div style="margin-top:6px">' + rows + '</div><div style="margin-top:6px;font-size:11px;color:#666">Tahun data: ' + irbiYear + '<br>Sumber: InaRISK / BNPB</div></div>';
    }

    function updateIrbiLegend() {
      const select = document.getElementById('irbi-type-filter');
      const counts = { tinggi: 0, sedang: 0, rendah: 0, unavailable: 0 };
      const selectedKey = select.value;
      const features = irbiData && Array.isArray(irbiData.features) ? irbiData.features : null;
      (features || []).forEach(function (feature) {
        const properties = feature.properties || {};
        const yearData = properties['irbi_' + irbiYear];
        const scores = yearData && yearData.scores ? yearData.scores : {};
        const score = scores[selectedKey];
        const riskClass = score && score.score !== null ? score.risk_class : null;
        if (riskClass && Object.prototype.hasOwnProperty.call(counts, riskClass)) counts[riskClass] += 1;
        else counts.unavailable += 1;
      });
      legendPanel.classList.add('irbi-summary');
      legendTitle.textContent = 'Ringkasan Risiko';
      legendContent.className = 'risk-summary';
      const formatCount = function (count) { return features ? count + ' wilayah' : String.fromCharCode(8212) + ' wilayah'; };
      legendContent.innerHTML = '<div class="risk-summary-row"><span class="risk-summary-label"><i class="risk-summary-color" style="background:#ff0000"></i>Risiko Tinggi</span><strong>' + formatCount(counts.tinggi) + '</strong></div>'
        + '<div class="risk-summary-row"><span class="risk-summary-label"><i class="risk-summary-color" style="background:#ffff00"></i>Risiko Sedang</span><strong>' + formatCount(counts.sedang) + '</strong></div>'
        + '<div class="risk-summary-row"><span class="risk-summary-label"><i class="risk-summary-color" style="background:#00cc00"></i>Risiko Rendah</span><strong>' + formatCount(counts.rendah) + '</strong></div>'
        + '<div class="risk-summary-row risk-summary-unavailable"><span class="risk-summary-label"><i class="risk-summary-color" style="background:#d1d5db"></i>Data belum tersedia</span><strong>' + formatCount(counts.unavailable) + '</strong></div>';
      legendNote.textContent = 'Jumlah dihitung dari wilayah administratif dan tahun data yang dipilih. Warna abu-abu berarti nilai risiko tidak tersedia pada tabel IRBI ' + irbiYear + '.';
    }

    function loadIrbiDistricts() {
      if (!irbiDataUrl) {
        status.textContent = 'Endpoint IRBI kabupaten/kota belum dikonfigurasi.';
        status.className = 'error';
        return;
      }
      const year = irbiYear;
      const requestVersion = ++irbiRequestVersion;
      status.textContent = 'Memuat indeks IRBI ' + year + ' dan batas kabupaten/kota…';
      status.className = '';
      fetch(irbiDataUrl + '?year=' + encodeURIComponent(year), { headers: { 'Accept': 'application/geo+json, application/json' } }).then(function (response) {
        return response.json().then(function (data) { if (!response.ok) throw new Error(data.message || 'HTTP ' + response.status); return data; });
      }).then(function (data) {
        if (requestVersion !== irbiRequestVersion) return;
        if (data.type !== 'FeatureCollection' || !Array.isArray(data.features) || !data.meta) throw new Error('Format data IRBI tidak valid.');
        irbiData = data;
        const select = document.getElementById('irbi-type-filter');
        select.replaceChildren();
        (data.meta.disaster_types || []).forEach(function (type) {
          const option = document.createElement('option'); option.value = type.key; option.textContent = type.label; select.appendChild(option);
        });
        (data.meta.unavailable_disaster_types || []).forEach(function (type) {
          const option = document.createElement('option'); option.value = ''; option.textContent = type.label + ' — belum tersedia'; option.disabled = true; select.appendChild(option);
        });
        renderIrbiDetailsList();
        if (irbiLayer && map.hasLayer(irbiLayer)) map.removeLayer(irbiLayer);
        irbiLayer = L.geoJSON(data, { style: irbiStyle, onEachFeature: function (feature, layer) { layer.bindPopup(function () { return irbiPopup(feature); }); } });
        if (activeMode === 'irbi') irbiLayer.addTo(map);
        if (activeMode === 'irbi') applyInitialIrbiView();
        document.getElementById('irbi-mode').textContent = 'IRBI ' + year;
        document.getElementById('risk-title').textContent = 'IRBI Kabupaten/Kota ' + year;
        updateIrbiLegend();
        const sourceIsStale = data.status === 'stale'
          || data.meta.boundary_source_status === 'stale'
          || data.meta.score_source_status === 'stale';
        const isLocalSnapshot = data.meta.boundary_source_status === 'snapshot'
          && data.meta.score_source_status === 'snapshot';
        const freshness = sourceIsStale
          ? ' Menampilkan salinan terakhir yang tersimpan.'
          : isLocalSnapshot ? ' Menggunakan snapshot resmi lokal IRBI ' + year + '.' : '';
        status.textContent = 'Skor ' + data.meta.score_records + ', poligon kabupaten/kota ' + data.meta.boundary_records + ', cocok ' + data.meta.matched_records + '. ' + data.meta.boundaries_without_score + ' batas tanpa skor, ' + data.meta.scores_without_boundary + ' skor tanpa batas; ' + data.meta.boundary_records_skipped + ' rekaman non-kabupaten/kota dilewati.' + freshness;
        status.className = 'success';
      }).catch(function (error) {
        if (requestVersion !== irbiRequestVersion) return;
        status.textContent = error.message || 'Data IRBI gagal dimuat. Periksa koneksi lalu coba lagi.';
        status.className = 'error';
      });
    }

    function selectMapMode(mode) {
      if (mode === activeMode) return;
      saveCurrentMapView(activeMode);
      activeMode = mode;
      const isIrbi = mode === 'irbi';
      document.getElementById('irbi-mode').classList.toggle('active', isIrbi);
      document.getElementById('inarisk-mode').classList.toggle('active', !isIrbi);
      if (window.SigapMapBridge) window.SigapMapBridge.onMapModeChanged(mode);
      updateFilterSections();
      title.textContent = isIrbi ? 'IRBI Kabupaten/Kota ' + irbiYear : title.textContent;
      if (isIrbi) {
        requestVersion++;
        if (activeLayer) { map.removeLayer(activeLayer); activeLayer = null; }
        activeMetadata = null;
        if (irbiLayer) {
          irbiLayer.addTo(map);
          if (irbiView) map.setView(irbiView.center, irbiView.zoom, { animate: false });
          else applyInitialIrbiView();
        } else {
          loadIrbiDistricts();
        }
        updateIrbiLegend();
      } else {
        requestVersion++;
        if (irbiLayer && map.hasLayer(irbiLayer)) map.removeLayer(irbiLayer);
        if (inariskView) map.setView(inariskView.center, inariskView.zoom, { animate: false });
        else map.setView([-2, 118], 4, { animate: false });
        if (riskLayers.length > 0 && !configurationError) {
          selectRiskLayer(filter.value || defaultLayer);
        } else {
          reportInaRISKLoadFailure();
        }
      }
    }
    document.getElementById('irbi-mode').addEventListener('click', function () { selectMapMode('irbi'); });
    document.getElementById('inarisk-mode').addEventListener('click', function () { selectMapMode('inarisk'); });
    document.getElementById('irbi-type-filter').addEventListener('change', function () {
      if (irbiLayer) irbiLayer.setStyle(irbiStyle);
      updateIrbiLegend();
      updateIrbiDetailsSelection();
    });
    document.getElementById('irbi-year-filter').addEventListener('change', function (event) {
      irbiYear = event.target.value;
      if (irbiLayer && map.hasLayer(irbiLayer)) map.removeLayer(irbiLayer);
      irbiLayer = null;
      irbiData = null;
      updateIrbiLegend();
      loadIrbiDistricts();
    });
    filter.addEventListener('change', function () {
      if (activeMode === 'inarisk') selectRiskLayer(filter.value);
    });
    map.on('moveend', updateCoverageStatus);
    if (configurationError || riskLayers.length === 0) {
      filter.disabled = true;
      status.textContent = 'Layer raster InaRISK belum tersedia. IRBI administratif tetap dapat dicoba.';
      status.className = 'error';
    } else {
      const selectedDefault = riskLayers.some(function (layer) { return layer.key === defaultLayer; })
        ? defaultLayer : riskLayers[0].key;
      filter.value = selectedDefault;
    }
    updateFilterSections();
    title.textContent = 'IRBI Kabupaten/Kota ' + irbiYear;
    updateIrbiLegend();
    if (window.SigapMapBridge) window.SigapMapBridge.onMapInitialized();
    loadIrbiDistricts();
  </script>
</body>
</html>
"""
    }
}
