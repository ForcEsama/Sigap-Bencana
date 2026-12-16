import 'package:material_ui/material_ui.dart';

import '../evacuation_format.dart';
import '../evacuation_post.dart';
import '../evacuation_style.dart';

/// The small pill that tells a verified post's operational state apart.
///
/// Colour carries the meaning (green, amber, red, grey) and the text always
/// repeats it, so the tag never relies on colour alone.
class EvacuationStatusTag extends StatelessWidget {
  const EvacuationStatusTag({required this.post, super.key});

  final EvacuationPost post;

  @override
  Widget build(BuildContext context) {
    final tone = _toneFor(post);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: tone.background,
        borderRadius: BorderRadius.circular(7),
      ),
      child: Text(
        post.isPlanningCandidate
            ? 'Kandidat TEA'
            : evacuationStatusLabel(post.status),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w600,
          color: tone.foreground,
        ),
      ),
    );
  }

  static ({Color background, Color foreground}) _toneFor(EvacuationPost post) {
    if (post.isPlanningCandidate) {
      return (
        background: EvacuationStyle.planningBackground,
        foreground: EvacuationStyle.planningText,
      );
    }

    switch (post.status.toLowerCase().replaceAll(' ', '_')) {
      case 'available':
        return (
          background: EvacuationStyle.statusAvailableBackground,
          foreground: EvacuationStyle.statusAvailableText,
        );
      case 'almost_full':
        return (
          background: EvacuationStyle.statusAlmostBackground,
          foreground: EvacuationStyle.statusAlmostText,
        );
      case 'full':
        return (
          background: EvacuationStyle.statusFullBackground,
          foreground: EvacuationStyle.statusFullText,
        );
      default:
        return (
          background: EvacuationStyle.statusInactiveBackground,
          foreground: EvacuationStyle.statusInactiveText,
        );
    }
  }
}
