import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';
import '../widgets/sigap_civic_widgets.dart';
import 'news_article.dart';
import 'news_detail_page.dart';
import 'news_service.dart';

class NewsPage extends StatefulWidget {
  const NewsPage({
    super.key,
    this.initialCategory = NewsCategory.all,
    this.newsService,
  });

  final NewsCategory initialCategory;
  final NewsService? newsService;

  @override
  State<NewsPage> createState() => _NewsPageState();
}

class _NewsPageState extends State<NewsPage> {
  final NewsService _newsService = NewsService();
  late NewsCategory _selectedCategory;
  List<NewsArticle> _articles = [];
  Object? _loadError;
  bool _isLoading = true;
  int _loadSequence = 0;

  @override
  void initState() {
    super.initState();
    _selectedCategory = widget.initialCategory;
    _loadArticles();
  }

  Future<void> _loadArticles() async {
    final sequence = ++_loadSequence;
    setState(() {
      _isLoading = true;
      _loadError = null;
    });

    try {
      final articles = await (widget.newsService ?? _newsService).fetchArticles(
        category: _selectedCategory,
      );
      if (!mounted || sequence != _loadSequence) return;
      setState(() {
        _articles = articles;
        _isLoading = false;
      });
    } catch (error) {
      if (!mounted || sequence != _loadSequence) return;
      setState(() {
        _loadError = error;
        _isLoading = false;
      });
    }
  }

  void _selectCategory(NewsCategory category) {
    if (_selectedCategory == category) return;
    setState(() => _selectedCategory = category);
    _loadArticles();
  }

  void _openArticle(NewsArticle article) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) =>
            NewsDetailPage(slug: article.slug, sourceType: article.sourceType),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: SigapColors.canvasOf(context),
      body: SigapCivicBackdrop(
        child: SafeArea(
          child: Column(
            children: [
              // Swiss Editorial Masthead
              Container(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                decoration: BoxDecoration(
                  color: SigapColors.surfaceOf(context),
                  border: const Border(
                    bottom: BorderSide(color: SigapColors.sigap, width: 2),
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Material(
                          color: SigapColors.tintOf(context),
                          borderRadius: BorderRadius.circular(8),
                          child: InkWell(
                            onTap: () => Navigator.of(context).maybePop(),
                            borderRadius: BorderRadius.circular(8),
                            child: SizedBox(
                              width: 40,
                              height: 40,
                              child: Icon(
                                Icons.arrow_back,
                                size: 20,
                                color: SigapColors.inkOf(context),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '01 / PUBLIKASI & LITERASI KESIAPSIAGAAN',
                                style: TextStyle(
                                  fontSize: 9.5,
                                  fontWeight: FontWeight.w600,
                                  letterSpacing: 0.7,
                                  color: SigapColors.accentOf(context),
                                ),
                              ),
                              const SizedBox(height: 1),
                              Text(
                                'Berita & Edukasi',
                                style: TextStyle(
                                  fontSize: 21,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: -0.4,
                                  color: SigapColors.inkOf(context),
                                  height: 1.15,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'Dapatkan informasi terbaru seputar bencana dan tingkatkan kesiapsiagaan Anda.',
                      style: TextStyle(
                        fontSize: 12.5,
                        height: 1.45,
                        color: SigapColors.slateOf(context),
                      ),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: RefreshIndicator(
                  color: SigapColors.sigap,
                  onRefresh: _loadArticles,
                  child: CustomScrollView(
                    key: const PageStorageKey('news-list-scroll'),
                    slivers: [
                      SliverPadding(
                        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
                        sliver: SliverList.list(
                          children: [
                            Row(
                              children: NewsCategory.values.map((category) {
                                return Expanded(
                                  child: Padding(
                                    padding: EdgeInsets.only(
                                      right: category == NewsCategory.education
                                          ? 0
                                          : 8,
                                    ),
                                    child: _CategoryButton(
                                      label: category.label,
                                      selected: _selectedCategory == category,
                                      onPressed: () =>
                                          _selectCategory(category),
                                    ),
                                  ),
                                );
                              }).toList(),
                            ),
                            const SizedBox(height: 20),
                            const Text(
                              '01 / SOROTAN UTAMA',
                              style: TextStyle(
                                fontSize: 9.5,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 0.7,
                                color: SigapColors.sigap,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              'Artikel Utama',
                              style: TextStyle(
                                fontSize: 19,
                                fontWeight: FontWeight.w700,
                                letterSpacing: -0.3,
                                color: SigapColors.inkOf(context),
                              ),
                            ),
                            const SizedBox(height: 10),
                            _buildFeaturedArticle(),
                            const SizedBox(height: 22),
                            Text(
                              '02 / ARSIP & BACAAN LAINNYA',
                              style: TextStyle(
                                fontSize: 9.5,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 0.7,
                                color: SigapColors.accentOf(context),
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              'Artikel Lainnya',
                              style: TextStyle(
                                fontSize: 19,
                                fontWeight: FontWeight.w700,
                                letterSpacing: -0.3,
                                color: SigapColors.inkOf(context),
                              ),
                            ),
                            const SizedBox(height: 10),
                            _buildOtherArticles(),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildFeaturedArticle() {
    if (_isLoading) {
      return const NewsFeedStatus(
        icon: Icons.sync,
        message: 'Memuat berita dan materi edukasi…',
        compact: false,
        showProgress: true,
      );
    }

    if (_loadError != null) {
      return NewsFeedStatus(
        icon: Icons.wifi_off,
        message: 'Berita tidak dapat dimuat. Periksa koneksi lalu coba lagi.',
        compact: false,
        actionLabel: 'Coba lagi',
        onAction: _loadArticles,
      );
    }

    if (_articles.isEmpty) {
      return NewsFeedEmptyState(
        message: _emptyMessage,
        compact: false,
        actionLabel: 'Muat ulang',
        onAction: _loadArticles,
      );
    }

    return _FeaturedArticleCard(
      article: _articles.first,
      onTap: () => _openArticle(_articles.first),
    );
  }

  Widget _buildOtherArticles() {
    if (_isLoading || _loadError != null) {
      return const SizedBox.shrink();
    }

    if (_articles.length < 2) {
      return NewsFeedEmptyState(
        message: _articles.isEmpty
            ? 'Artikel lain akan tampil ketika tersedia.'
            : 'Belum ada artikel lain pada kategori ini.',
      );
    }

    return Column(
      children: _articles.skip(1).map((article) {
        return Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: _NewsListTile(
            article: article,
            onTap: () => _openArticle(article),
          ),
        );
      }).toList(),
    );
  }

  String get _emptyMessage => switch (_selectedCategory) {
    NewsCategory.all => 'Belum ada konten yang terbit dengan atribusi sumber.',
    NewsCategory.latest =>
      'Belum ada berita terkini yang terbit dengan atribusi sumber.',
    NewsCategory.education =>
      'Belum ada materi edukasi yang terbit dengan atribusi sumber.',
  };
}

class NewsFeedEmptyState extends StatelessWidget {
  const NewsFeedEmptyState({
    super.key,
    required this.message,
    this.compact = true,
    this.actionLabel,
    this.onAction,
  });

  final String message;
  final bool compact;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return NewsFeedStatus(
      icon: Icons.newspaper_outlined,
      message: message,
      compact: compact,
      actionLabel: actionLabel,
      onAction: onAction,
    );
  }
}

class NewsFeedStatus extends StatelessWidget {
  const NewsFeedStatus({
    super.key,
    required this.icon,
    required this.message,
    this.compact = true,
    this.showProgress = false,
    this.actionLabel,
    this.onAction,
  });

  final IconData icon;
  final String message;
  final bool compact;
  final bool showProgress;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final dark = SigapColors.isDark(context);

    return Container(
      constraints: BoxConstraints(minHeight: compact ? 72 : 190),
      padding: EdgeInsets.all(compact ? 14 : 22),
      decoration: BoxDecoration(
        color: SigapColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: SigapColors.borderOf(context)),
        boxShadow: dark ? SigapColors.darkCardShadows : SigapColors.cardShadows,
      ),
      child: compact
          ? Row(
              children: [
                if (showProgress)
                  const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: SigapColors.sigap,
                    ),
                  )
                else
                  Icon(icon, color: SigapColors.mutedOf(context)),
                const SizedBox(width: 12),
                Expanded(child: _message(context)),
                if (actionLabel != null && onAction != null)
                  TextButton(onPressed: onAction, child: Text(actionLabel!)),
              ],
            )
          : Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                if (showProgress)
                  const CircularProgressIndicator(color: SigapColors.sigap)
                else
                  Icon(icon, size: 32, color: SigapColors.mutedOf(context)),
                const SizedBox(height: 12),
                _message(context),
                if (actionLabel != null && onAction != null) ...[
                  const SizedBox(height: 8),
                  TextButton(onPressed: onAction, child: Text(actionLabel!)),
                ],
              ],
            ),
    );
  }

  Widget _message(BuildContext context) => Text(
    message,
    textAlign: compact ? TextAlign.start : TextAlign.center,
    style: TextStyle(
      fontSize: 12,
      height: 1.45,
      color: SigapColors.slateOf(context),
    ),
  );
}

class _FeaturedArticleCard extends StatelessWidget {
  const _FeaturedArticleCard({required this.article, required this.onTap});

  final NewsArticle article;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return SigapCivicCard(
      onTap: onTap,
      borderRadius: 12,
      padding: EdgeInsets.zero,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _ArticleImage(
            url: article.imageUrl,
            height: 196,
            width: double.infinity,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    _ArticleBadge(article: article),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        article.formattedDate,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 11,
                          color: SigapColors.mutedOf(context),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  article.title,
                  style: TextStyle(
                    fontSize: 19,
                    height: 1.3,
                    fontWeight: FontWeight.w700,
                    letterSpacing: -0.3,
                    color: SigapColors.inkOf(context),
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  article.isSimulation
                      ? 'SIMULASI — bukan laporan kejadian aktual'
                      : 'Sumber: ${article.source}',
                  style: TextStyle(
                    fontSize: 11.5,
                    color: article.isSimulation
                        ? SigapColors.amber
                        : SigapColors.slateOf(context),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 10),
                  child: Divider(height: 1, color: SigapColors.borderOf(context)),
                ),
                Row(
                  children: [
                    Text(
                      'Baca Selengkapnya',
                      style: TextStyle(
                        color: SigapColors.accentOf(context),
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(width: 6),
                    Icon(
                      Icons.arrow_forward,
                      size: 16,
                      color: SigapColors.accentOf(context),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _NewsListTile extends StatelessWidget {
  const _NewsListTile({required this.article, required this.onTap});

  final NewsArticle article;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isEducation = article.category.toLowerCase() != 'berita terkini';
    final kicker = article.isSimulation
        ? 'SIMULASI'
        : (isEducation ? article.category : 'Berita Terkini').toUpperCase();

    return SigapCivicCard(
      onTap: onTap,
      borderRadius: 10,
      padding: const EdgeInsets.all(11),
      child: Row(
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: _ArticleImage(url: article.imageUrl, height: 78, width: 84),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  kicker,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 9.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.5,
                    color: article.isSimulation
                        ? SigapColors.amber
                        : isEducation
                        ? SigapColors.emerald
                        : SigapColors.sigap,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  article.title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 13.5,
                    height: 1.3,
                    fontWeight: FontWeight.w600,
                    color: SigapColors.inkOf(context),
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  article.formattedDate,
                  style: TextStyle(
                    fontSize: 11,
                    color: SigapColors.mutedOf(context),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 6),
          Icon(
            Icons.chevron_right,
            color: SigapColors.mutedOf(context),
            size: 20,
          ),
        ],
      ),
    );
  }
}

class _ArticleBadge extends StatelessWidget {
  const _ArticleBadge({required this.article});

  final NewsArticle article;

  @override
  Widget build(BuildContext context) {
    final isEducation = article.category.toLowerCase() != 'berita terkini';
    final isSimulation = article.isSimulation;
    final background = isSimulation
        ? SigapColors.amberSoft
        : isEducation
        ? SigapColors.emeraldSoft
        : SigapColors.blush;
    final foreground = isSimulation
        ? SigapColors.amber
        : isEducation
        ? SigapColors.emerald
        : SigapColors.sigapDark;
    final label = isSimulation
        ? 'Simulasi'
        : isEducation
        ? article.category
        : 'Berita Terkini';

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(5),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10.5,
          fontWeight: FontWeight.w600,
          color: foreground,
        ),
      ),
    );
  }
}

class _ArticleImage extends StatelessWidget {
  const _ArticleImage({required this.url, required this.height, this.width});

  final String? url;
  final double height;
  final double? width;

  @override
  Widget build(BuildContext context) {
    final imageUrl = url;
    if (imageUrl == null || imageUrl.isEmpty) {
      return Container(
        width: width ?? double.infinity,
        height: height,
        color: SigapColors.blush,
        alignment: Alignment.center,
        child: const Icon(
          Icons.newspaper_outlined,
          color: SigapColors.sigapDark,
        ),
      );
    }

    return Image.network(
      imageUrl,
      width: width ?? double.infinity,
      height: height,
      fit: BoxFit.cover,
      errorBuilder: (context, error, stackTrace) => Container(
        width: width ?? double.infinity,
        height: height,
        color: SigapColors.blush,
        alignment: Alignment.center,
        child: const Icon(
          Icons.broken_image_outlined,
          color: SigapColors.muted,
        ),
      ),
    );
  }
}

class _CategoryButton extends StatelessWidget {
  const _CategoryButton({
    required this.label,
    required this.selected,
    required this.onPressed,
  });

  final String label;
  final bool selected;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 44,
      child: OutlinedButton(
        onPressed: onPressed,
        style: OutlinedButton.styleFrom(
          backgroundColor: selected
              ? SigapColors.sigap
              : SigapColors.surfaceOf(context),
          foregroundColor: selected
              ? Colors.white
              : SigapColors.inkOf(context),
          side: BorderSide(
            color: selected
                ? SigapColors.sigap
                : SigapColors.borderOf(context),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 8),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(100),
          ),
        ),
        child: FittedBox(
          fit: BoxFit.scaleDown,
          child: Text(
            label,
            maxLines: 1,
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: selected ? FontWeight.w600 : FontWeight.w500,
            ),
          ),
        ),
      ),
    );
  }
}
