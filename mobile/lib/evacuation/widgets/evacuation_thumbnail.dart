import 'package:material_ui/material_ui.dart';

import '../evacuation_style.dart';

/// Resolves the bundled preview photo for a post, or `null` when the post has
/// no matching asset.
///
/// Only the documented `tea-*.jpg` planning thumbnails are bundled, so the
/// regex keeps an arbitrary server path from being treated as an asset.
String? evacuationThumbnailAsset(String? imagePath) {
  if (imagePath == null) return null;
  final filename = imagePath.split('/').last;
  if (!RegExp(r'^tea-[a-i][12]\.jpg$').hasMatch(filename)) return null;
  return 'assets/images/evacuation/$filename';
}

/// The square preview used by the list cards and the map popup.
class EvacuationThumbnail extends StatelessWidget {
  const EvacuationThumbnail({
    required this.imagePath,
    this.size = 68,
    this.radius = 10,
    super.key,
  });

  final String? imagePath;
  final double size;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final asset = evacuationThumbnailAsset(imagePath);

    return Container(
      width: size,
      height: size,
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: EvacuationStyle.thumbnailBackground,
        borderRadius: BorderRadius.circular(radius),
      ),
      child: asset == null
          ? Icon(
              Icons.location_city_rounded,
              color: const Color(0xFF9B8588),
              size: size * 0.44,
            )
          : Image.asset(
              asset,
              fit: BoxFit.cover,
              errorBuilder: (context, error, stackTrace) => Icon(
                Icons.location_city_rounded,
                color: const Color(0xFF9B8588),
                size: size * 0.44,
              ),
            ),
    );
  }
}
