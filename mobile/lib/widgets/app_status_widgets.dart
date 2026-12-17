import 'package:material_ui/material_ui.dart';

import '../theme/sigap_theme.dart';

/// Shared empty state for SIGAP BENCANA screens.
class AppEmptyState extends StatelessWidget {
  const AppEmptyState({
    super.key,
    required this.message,
    this.title,
    this.icon = Icons.inbox_outlined,
    this.actionLabel,
    this.onAction,
    this.compact = false,
  });

  final String message;
  final String? title;
  final IconData icon;
  final String? actionLabel;
  final VoidCallback? onAction;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return AppStatusCard(
      compact: compact,
      icon: icon,
      iconColor: const Color(0xFF77717A),
      title: title,
      message: message,
      actionLabel: actionLabel,
      onAction: onAction,
    );
  }
}

/// Shared error state with an explicit retry action.
class AppErrorState extends StatelessWidget {
  const AppErrorState({
    super.key,
    required this.message,
    this.icon = Icons.wifi_off_outlined,
    this.actionLabel = 'Coba lagi',
    this.onAction,
    this.compact = false,
  });

  final String message;
  final IconData icon;
  final String actionLabel;
  final VoidCallback? onAction;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return AppStatusCard(
      compact: compact,
      icon: icon,
      iconColor: const Color(0xFFD2002F),
      message: message,
      actionLabel: onAction == null ? null : actionLabel,
      onAction: onAction,
    );
  }
}

/// Shared inline loading state.
class AppLoadingState extends StatelessWidget {
  const AppLoadingState({super.key, this.message, this.compact = true});

  final String? message;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final progress = SizedBox(
      width: compact ? 18 : 28,
      height: compact ? 18 : 28,
      child: CircularProgressIndicator(
        strokeWidth: 2,
        color: Theme.of(context).colorScheme.primary,
      ),
    );

    if (compact) {
      return Row(
        children: [
          progress,
          if (message != null) ...[
            const SizedBox(width: 12),
            Expanded(child: _message(context)),
          ],
        ],
      );
    }

    return Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        progress,
        if (message != null) ...[const SizedBox(height: 12), _message(context)],
      ],
    );
  }

  Widget _message(BuildContext context) => Text(
    message!,
    textAlign: compact ? TextAlign.start : TextAlign.center,
    style: const TextStyle(
      fontSize: 12,
      height: 1.45,
      color: Color(0xFF77717A),
    ),
  );
}

class AppStatusCard extends StatelessWidget {
  const AppStatusCard({
    super.key,
    required this.icon,
    required this.iconColor,
    required this.message,
    this.title,
    this.actionLabel,
    this.onAction,
    this.compact = false,
  });

  final IconData icon;
  final Color iconColor;
  final String message;
  final String? title;
  final String? actionLabel;
  final VoidCallback? onAction;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final dark = SigapColors.isDark(context);

    return Container(
      constraints: BoxConstraints(minHeight: compact ? 72 : 160),
      padding: EdgeInsets.all(compact ? 14 : 20),
      decoration: BoxDecoration(
        color: SigapColors.surfaceOf(context),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: SigapColors.borderOf(context)),
        boxShadow: dark ? SigapColors.darkCardShadows : SigapColors.cardShadows,
      ),
      child: compact
          ? Row(
              children: [
                Icon(icon, color: iconColor),
                const SizedBox(width: 12),
                Expanded(child: _message(context)),
                if (actionLabel != null && onAction != null)
                  TextButton(onPressed: onAction, child: Text(actionLabel!)),
              ],
            )
          : Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(icon, size: 32, color: iconColor),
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

  Widget _message(BuildContext context) => Column(
    crossAxisAlignment: compact
        ? CrossAxisAlignment.start
        : CrossAxisAlignment.center,
    mainAxisSize: MainAxisSize.min,
    children: [
      if (title != null)
        Text(
          title!,
          textAlign: compact ? TextAlign.start : TextAlign.center,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: SigapColors.inkOf(context),
          ),
        ),
      if (title != null) const SizedBox(height: 4),
      Text(
        message,
        textAlign: compact ? TextAlign.start : TextAlign.center,
        style: TextStyle(
          fontSize: 12,
          height: 1.45,
          color: SigapColors.slateOf(context),
        ),
      ),
    ],
  );
}

/// Stacked skeleton rows for list screens.
class AppSkeletonList extends StatelessWidget {
  const AppSkeletonList({super.key, this.rows = 4, this.compact = false});

  final int rows;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final dark = SigapColors.isDark(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (var index = 0; index < rows; index++)
          Padding(
            padding: EdgeInsets.only(bottom: compact ? 8 : 12),
            child: Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: SigapColors.surfaceOf(context),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: SigapColors.borderOf(context)),
                boxShadow: dark
                    ? SigapColors.darkCardShadows
                    : SigapColors.cardShadows,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  AppSkeleton(width: compact ? 96 : 132, height: 10),
                  const SizedBox(height: 10),
                  const AppSkeleton(height: 12),
                  const SizedBox(height: 6),
                  AppSkeleton(
                    width: MediaQuery.of(context).size.width * 0.6,
                    height: 10,
                  ),
                ],
              ),
            ),
          ),
      ],
    );
  }
}

/// Lightweight shimmer skeleton built with the Flutter SDK only.
class AppSkeleton extends StatefulWidget {
  const AppSkeleton({super.key, this.width, this.height = 12, this.radius = 6});

  final double? width;
  final double height;
  final double radius;

  @override
  State<AppSkeleton> createState() => _AppSkeletonState();
}

class _AppSkeletonState extends State<AppSkeleton>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 1200),
  );

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final reduceMotion =
        MediaQuery.maybeOf(context)?.disableAnimations ?? false;
    if (reduceMotion) {
      _controller.stop();
    } else if (!_controller.isAnimating) {
      _controller.repeat();
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final dark = SigapColors.isDark(context);
    final baseColor = dark ? const Color(0xFF2A2026) : const Color(0xFFF1DDE1);
    final highlightColor =
        dark ? const Color(0xFF3A2B33) : const Color(0xFFFFF7F8);

    final base = Container(
      width: widget.width ?? double.infinity,
      height: widget.height,
      decoration: BoxDecoration(
        color: baseColor,
        borderRadius: BorderRadius.circular(widget.radius),
      ),
    );

    if (MediaQuery.maybeOf(context)?.disableAnimations ?? false) {
      return base;
    }

    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        final value = _controller.value;
        final shimmer = Alignment.lerp(
          const Alignment(-1, 0),
          const Alignment(1, 0),
          value,
        );
        return DecoratedBox(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(widget.radius),
            gradient: LinearGradient(
              begin: shimmer ?? const Alignment(-1, 0),
              end: Alignment(shimmer!.x + 0.6, shimmer.y),
              colors: [baseColor, highlightColor, baseColor],
            ),
          ),
          child: SizedBox(
            width: widget.width ?? double.infinity,
            height: widget.height,
          ),
        );
      },
    );
  }
}
