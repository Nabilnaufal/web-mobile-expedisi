import 'dart:convert';
import 'dart:math';
import 'package:http/http.dart' as http;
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
  /// Memastikan kurir tidak jalan bolak-balik atau muter-muter (searah dari titik awal).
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

    // 2. Terapkan Nearest Neighbor Algorithm (TSP Greedy)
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

  /// Mengambil polyline rute jalan nyata dari OSRM public routing API.
  /// Mengembalikan list koordinat yang mengikuti jalan sebenarnya.
  /// Jika gagal (timeout/error), fallback ke garis lurus antar titik.
  static Future<List<LatLng>> fetchRoadRoute(List<LatLng> waypoints) async {
    if (waypoints.length < 2) return List.from(waypoints);

    try {
      final coords = waypoints
          .map((p) => '${p.longitude},${p.latitude}')
          .join(';');

      final url = Uri.parse(
        'https://router.project-osrm.org/route/v1/driving/$coords'
        '?overview=full&geometries=geojson',
      );

      final response = await http.get(
        url,
        headers: {'User-Agent': 'PT-Antar-Barang-Mobile/1.0'},
      ).timeout(const Duration(seconds: 8));

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body) as Map<String, dynamic>;
        final routes = data['routes'] as List?;

        if (routes != null && routes.isNotEmpty) {
          final geometry = routes[0]['geometry'] as Map<String, dynamic>?;
          if (geometry != null) {
            final coordinates = geometry['coordinates'] as List;
            // OSRM GeoJSON coordinates = [lng, lat]
            return coordinates.map<LatLng>((coord) {
              final c = coord as List;
              return LatLng(
                (c[1] as num).toDouble(),
                (c[0] as num).toDouble(),
              );
            }).toList();
          }
        }
      }
    } catch (_) {
      // Fallback ke garis lurus jika offline/error
    }

    return List.from(waypoints);
  }

  /// Menghitung total jarak rute dari OSRM response (dalam km).
  /// Jika gagal, gunakan Haversine.
  static Future<double> fetchRouteDistanceKm(List<LatLng> waypoints) async {
    if (waypoints.length < 2) return 0.0;

    try {
      final coords = waypoints
          .map((p) => '${p.longitude},${p.latitude}')
          .join(';');

      final url = Uri.parse(
        'https://router.project-osrm.org/route/v1/driving/$coords'
        '?overview=false',
      );

      final response = await http.get(
        url,
        headers: {'User-Agent': 'PT-Antar-Barang-Mobile/1.0'},
      ).timeout(const Duration(seconds: 8));

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body) as Map<String, dynamic>;
        final routes = data['routes'] as List?;

        if (routes != null && routes.isNotEmpty) {
          final distanceMeters = (routes[0]['distance'] as num).toDouble();
          return distanceMeters / 1000.0;
        }
      }
    } catch (_) {
      // Fallback
    }

    // Fallback Haversine
    double total = 0;
    for (int i = 0; i < waypoints.length - 1; i++) {
      total += calculateDistanceKm(waypoints[i], waypoints[i + 1]);
    }
    return total;
  }
}
