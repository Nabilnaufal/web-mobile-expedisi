import 'dart:math';
import 'package:latlong2/latlong.dart';
import '../models/route_stop_model.dart';
import '../models/shipment_model.dart';

class RouteOptimizerService {
  // Koordinat Hub Utama DC MMTC Medan Estate
  static const LatLng hubLocation = LatLng(3.6067, 98.7186);

  /// Menghitung jarak Haversine antara dua titik koordinat (dalam km)
  static double calculateDistanceKm(LatLng point1, LatLng point2) {
    const double earthRadiusKm = 6371.0;

    final double dLat = _deg2rad(point2.latitude - point1.latitude);
    final double dLon = _deg2rad(point2.longitude - point1.longitude);

    final double a = sin(dLat / 2) * sin(dLat / 2) +
        cos(_deg2rad(point1.latitude)) *
            cos(_deg2rad(point2.latitude)) *
            sin(dLon / 2) *
            sin(dLon / 2);

    final double c = 2 * atan2(sqrt(a), sqrt(1 - a));
    return earthRadiusKm * c;
  }

  static double _deg2rad(double deg) {
    return deg * (pi / 180.0);
  }

  /// Mengoptimalkan urutan perhentian kurir menggunakan Algoritma Nearest Neighbor (TSP)
  /// Memastikan kurir tidak jalan bolak-balik atau muter-muter.
  static List<RouteStopModel> optimizeRoute({
    LatLng? startLocation,
    required List<ShipmentModel> shipments,
  }) {
    final LatLng start = startLocation ?? hubLocation;

    // 1. Kumpulkan semua titik stop dari paket aktif
    final List<RouteStopModel> rawStops = [];

    for (final s in shipments) {
      // Jika statusnya menunggu pickup, masukkan titik pickup
      if (s.isPickupPending && s.pickupLatitude != null && s.pickupLongitude != null) {
        rawStops.add(RouteStopModel(
          sequence: 0,
          type: StopType.pickup,
          location: LatLng(s.pickupLatitude!, s.pickupLongitude!),
          title: 'Pickup: ${s.itemName}',
          address: s.pickupAddress ?? 'Alamat pickup pengirim',
          contactName: s.senderName ?? 'Pengirim',
          contactPhone: s.senderPhone,
          shipment: s,
          isCompleted: false,
        ));
      }

      // Jika statusnya dalam pengiriman, masukkan titik delivery
      if (s.isInTransit && s.deliveryLatitude != null && s.deliveryLongitude != null) {
        rawStops.add(RouteStopModel(
          sequence: 0,
          type: StopType.delivery,
          location: LatLng(s.deliveryLatitude!, s.deliveryLongitude!),
          title: 'Antar: ${s.itemName}',
          address: s.deliveryAddress ?? 'Alamat tujuan penerima',
          contactName: s.recipientName ?? 'Penerima',
          contactPhone: s.recipientPhone,
          shipment: s,
          isCompleted: false,
        ));
      }
    }

    if (rawStops.isEmpty) return [];

    // 2. Terapkan Nearest Neighbor Algorithm
    final List<RouteStopModel> optimized = [];
    final List<RouteStopModel> unvisited = List.from(rawStops);

    LatLng currentPos = start;
    int seq = 1;

    while (unvisited.isNotEmpty) {
      int bestIndex = 0;
      double shortestDist = double.infinity;

      for (int i = 0; i < unvisited.length; i++) {
        final dist = calculateDistanceKm(currentPos, unvisited[i].location);
        if (dist < shortestDist) {
          shortestDist = dist;
          bestIndex = i;
        }
      }

      final nearestStop = unvisited.removeAt(bestIndex);
      final stopWithSeq = nearestStop.copyWith(
        sequence: seq++,
        distanceKm: shortestDist,
      );

      optimized.add(stopWithSeq);
      currentPos = stopWithSeq.location;
    }

    return optimized;
  }
}
