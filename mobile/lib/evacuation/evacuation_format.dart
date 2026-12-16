/// Shared copy/formatting helpers for the native evacuation page.
///
/// These were duplicated between the list, the details sheet, the route sheet
/// and the map popup while the page lived in one file; keeping them together
/// guarantees every surface shows the same wording and number formatting.
library;

/// Formats an integer with Indonesian thousands separators (`1.250`).
String evacuationCapacity(int value) {
  return value.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => '.',
  );
}

/// The short status label used by the filter chips.
///
/// [EvacuationPost.statusLabel] adds the long, user-facing sentence used on
/// cards and in the details sheet; the filter needs the plain category name.
String evacuationStatusLabel(String status) {
  switch (status.toLowerCase().replaceAll(' ', '_')) {
    case 'available':
      return 'Tersedia';
    case 'almost_full':
      return 'Hampir penuh';
    case 'full':
      return 'Penuh';
    case 'inactive':
      return 'Tidak aktif';
    case 'active':
      return 'Aktif';
    default:
      return status;
  }
}

/// Formats a route distance in kilometres with a decimal comma.
String evacuationRouteDistance(double kilometers) {
  return kilometers.toStringAsFixed(1).replaceAll('.', ',');
}

/// Formats a nearby straight-line distance with a decimal comma.
String evacuationKilometers(double kilometers) {
  return evacuationRouteDistance(kilometers);
}
