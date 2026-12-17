import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../theme/sigap_theme.dart';
import '../widgets/app_status_widgets.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'news_article.dart';
import 'news_service.dart';

class NewsDetailPage extends StatefulWidget {
  const NewsDetailPage({
    super.key,
    required this.slug,
    this.sourceType = 'local',
    this.newsService,
  });

  final String slug;
  final String sourceType;
  final NewsService? newsService;

  @override
  State<NewsDetailPage> createState() => _NewsDetailPageState();
}

class _NewsDetailPageState extends State<NewsDetailPage> {
  late final NewsService _newsService = widget.newsService ?? NewsService();
  NewsArticle? _article;
  Object? _loadError;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadArticle();
  }

  Future<void> _loadArticle() async {
    setState(() {
      _isLoading = true;
      _loadError = null;
    });

    try {
      final article = await _newsService.fetchArticle(
        widget.slug,
        sourceType: widget.sourceType,
      );
      if (!mounted) return;
      setState(() {
        _article = article;
        _isLoading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _loadError = error;
        _isLoading = false;
      });
    }
  }

  Future<void> _openSource(String rawUrl) async {
    final uri = Uri.tryParse(rawUrl.trim());
    if (uri == null ||
        !uri.hasScheme ||
        !['http', 'https'].contains(uri.scheme.toLowerCase())) {
      _showMessage('Tautan sumber tidak tersedia.');
      return;
    }

    try {
      final launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched && mounted) {
        _showMessage('Tautan tidak dapat dibuka pada perangkat ini.');
      }
    } catch (_) {
      _showMessage('Tautan tidak dapat dibuka pada perangkat ini.');
    }
  }

  void _showMessage(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      appBar: AppBar(
        backgroundColor: SigapColors.surfaceOf(context),
        foregroundColor: SigapColors.inkOf(context),
        title: const Text('Artikel & Edukasi'),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(2),
          child: ColoredBox(
            color: SigapColors.sigap,
            child: SizedBox(height: 2, width: double.infinity),
          ),
        ),
      ),
      body: SigapCivicBackdrop(child: _buildContent()),
    );
  }

  Widget _buildContent() {
    if (_isLoading) {
      return const Padding(
        padding: EdgeInsets.all(16),
        child: AppSkeletonList(rows: 3),
      );
    }

    if (_loadError != null) {
      return Padding(
        padding: const EdgeInsets.all(20),
        child: Center(
          child: AppErrorState(
            message:
                'Artikel tidak dapat dimuat. Periksa koneksi lalu coba lagi.',
            onAction: _loadArticle,
          ),
        ),
      );
    }

    final article = _article;
    if (article == null) {
      return const Padding(
        padding: EdgeInsets.all(20),
        child: Center(child: AppEmptyState(message: 'Artikel tidak tersedia.')),
      );
    }

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
      child: SigapCivicCard(
        borderRadius: 12,
        padding: EdgeInsets.zero,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (article.imageUrl != null && article.imageUrl!.isNotEmpty)
              Image.network(
                article.imageUrl!,
                width: double.infinity,
                height: 215,
                fit: BoxFit.cover,
                errorBuilder: (context, error, stackTrace) =>
                    const SizedBox.shrink(),
              ),
            Padding(
              padding: const EdgeInsets.fromLTRB(18, 18, 18, 22),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    article.isSimulation
                        ? 'SIMULASI — BUKAN LAPORAN KEJADIAN AKTUAL'
                        : article.category.toUpperCase(),
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.7,
                      color: article.isSimulation
                          ? SigapColors.amber
                          : SigapColors.accentOf(context),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    article.title,
                    style: TextStyle(
                      fontSize: 22,
                      height: 1.26,
                      fontWeight: FontWeight.w700,
                      letterSpacing: -0.4,
                      color: SigapColors.inkOf(context),
                    ),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Icon(
                        Icons.schedule,
                        size: 14,
                        color: SigapColors.mutedOf(context),
                      ),
                      const SizedBox(width: 5),
                      Expanded(
                        child: Text(
                          '${article.formattedDate} • Sumber: ${article.source}',
                          style: TextStyle(
                            fontSize: 11.5,
                            color: SigapColors.mutedOf(context),
                          ),
                        ),
                      ),
                    ],
                  ),
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    child: Divider(
                      height: 1,
                      color: SigapColors.borderOf(context),
                    ),
                  ),
                  SelectableText(
                    article.readableContent,
                    style: TextStyle(
                      fontSize: 14.5,
                      height: 1.72,
                      color: SigapColors.inkOf(context),
                    ),
                  ),
                  const SizedBox(height: 22),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: SigapColors.surfaceAltOf(context),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: SigapColors.borderOf(context)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'SUMBER ARTIKEL RESMI',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 0.6,
                            color: SigapColors.accentDarkOf(context),
                          ),
                        ),
                        const SizedBox(height: 5),
                        SelectableText(
                          article.sourceUrl,
                          style: TextStyle(
                            fontSize: 12,
                            color: SigapColors.slateOf(context),
                          ),
                        ),
                        const SizedBox(height: 12),
                        OutlinedButton.icon(
                          onPressed: () => _openSource(article.sourceUrl),
                          icon: const Icon(Icons.open_in_new, size: 16),
                          label: const Text('Buka website asli'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: SigapColors.accentOf(context),
                            backgroundColor: SigapColors.surfaceOf(context),
                            side: BorderSide(
                              color: SigapColors.accentOf(context),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
