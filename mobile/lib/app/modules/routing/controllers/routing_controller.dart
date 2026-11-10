import 'package:flutter_map/flutter_map.dart';
import 'package:get/get.dart';
import 'package:latlong2/latlong.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/utils/snackbar_helper.dart';
import '../../../data/models/route_stop_model.dart';
import '../../../data/models/shipment_model.dart';
import '../../../data/providers/api_provider.dart';
import '../../../data/services/route_optimizer_service.dart';

class RoutingController extends GetxController {
  final ApiProvider apiProvider = ApiProvider();
  final MapController mapController = MapController();

  final isLoading = false.obs;
  final isLoadingRoute = false.obs;
  final routeStops = <RouteStopModel>[].obs;
  final activeStopIndex = 0.obs;
  final totalDistanceKm = 0.0.obs;

  /// Rute Aktif Saat Ini (Prioritas Pertama): Merah cerah
  /// Dari posisi awal (Hub atau stop terakhir diselesaikan) -> Stop 1
  final activeLegGeometry = <LatLng>[].obs;

  /// Rute Sisa Selanjutnya: Hijau Tosca Primary
  /// Dari Stop 1 -> Stop 2 -> Stop 3 dst
  final remainingRouteGeometry = <LatLng>[].obs;

  // Titik Awal: DC MMTC Medan Estate Hub
  final LatLng hubLocation = RouteOptimizerService.hubLocation;

  // Posisi kurir saat ini (dimulai dari Hub, lalu bergeser ke lokasi customer terakhir yg diselesaikan)
  final currentCourierPosition = Rxn<LatLng>();

  LatLng get currentStartPoint => currentCourierPosition.value ?? hubLocation;

  @override
  void onInit() {
    super.onInit();
    if (routeStops.isEmpty) {
      loadActiveShipmentsAndOptimize();
    }
  }

  void setShipments(List<ShipmentModel> shipments) {
    final optimized = RouteOptimizerService.optimizeRoute(
      startLocation: currentStartPoint,
      shipments: shipments,
    );

    routeStops.assignAll(optimized);
    _calculateTotalDistance();

    if (routeStops.isNotEmpty) {
      activeStopIndex.value = 0;
    }

    // Ambil rute jalan OSRM (terbagi 2: merah untuk rute aktif pertama, tosca untuk sisanya)
    _fetchRoadGeometry();
  }

  Future<void> loadActiveShipmentsAndOptimize() async {
    try {
      isLoading.value = true;
      final manifests = await apiProvider.getAssignments();

      final List<ShipmentModel> allActive = [];
      for (final m in manifests) {
        for (final s in m.shipments) {
          if (s.isPickupPending || s.isInTransit) {
            allActive.add(s);
          }
        }
      }

      setShipments(allActive);
    } catch (e) {
      AppSnackbar.error(
        title: 'Gagal Memuat Rute',
        message: e.toString(),
      );
    } finally {
      isLoading.value = false;
    }
  }

  /// Ambil polyline rute jalan nyata dari OSRM:
  /// 1. Leg Merah: currentStartPoint -> routeStops[0]
  /// 2. Leg Tosca: routeStops[0] -> routeStops[1] -> ...
  Future<void> _fetchRoadGeometry() async {
    if (routeStops.isEmpty) {
      activeLegGeometry.clear();
      remainingRouteGeometry.clear();
      return;
    }

    try {
      isLoadingRoute.value = true;

      // Leg 1 (Aktif / Menuju Stop Pertama): Start -> Stop 1 (Warna Merah)
      final firstStopLoc = routeStops[0].location;
      final leg1Waypoints = [currentStartPoint, firstStopLoc];
      final leg1Geom = await RouteOptimizerService.fetchRoadRoute(leg1Waypoints);
      activeLegGeometry.assignAll(leg1Geom);

      // Leg 2 (Selanjutnya): Stop 1 -> Stop 2 -> ... (Warna Hijau Tosca)
      if (routeStops.length > 1) {
        final remainingWaypoints = routeStops.map((s) => s.location).toList();
        final remainingGeom = await RouteOptimizerService.fetchRoadRoute(remainingWaypoints);
        remainingRouteGeometry.assignAll(remainingGeom);
      } else {
        remainingRouteGeometry.clear();
      }

      // Hitung total jarak gabungan semua rute
      final allWaypoints = [currentStartPoint, ...routeStops.map((s) => s.location)];
      final distKm = await RouteOptimizerService.fetchRouteDistanceKm(allWaypoints);
      if (distKm > 0) {
        totalDistanceKm.value = distKm;
      }
    } catch (_) {
      // Fallback garis lurus
      activeLegGeometry.assignAll([currentStartPoint, routeStops[0].location]);
      if (routeStops.length > 1) {
        remainingRouteGeometry.assignAll(routeStops.map((s) => s.location).toList());
      } else {
        remainingRouteGeometry.clear();
      }
    } finally {
      isLoadingRoute.value = false;
    }
  }

  void _calculateTotalDistance() {
    double sum = 0.0;
    for (final stop in routeStops) {
      sum += stop.distanceKm;
    }
    totalDistanceKm.value = sum;
  }

  void selectStop(int index) {
    if (index >= 0 && index < routeStops.length) {
      activeStopIndex.value = index;
      focusOnStop(index);
    }
  }

  /// Petunjuk arah di dalam aplikasi (in-app): langsung arahkan kamera ke stop & zoom in
  void focusOnStop(int index) {
    if (index >= 0 && index < routeStops.length) {
      activeStopIndex.value = index;
      mapController.move(routeStops[index].location, 16.5);
    }
  }

  /// Focus ke titik stop pertama yang aktif saat ini (rute merah)
  void focusCurrentActiveStop() {
    if (routeStops.isNotEmpty) {
      focusOnStop(0);
    }
  }

  void nextStop() {
    if (activeStopIndex.value < routeStops.length - 1) {
      selectStop(activeStopIndex.value + 1);
    }
  }

  void prevStop() {
    if (activeStopIndex.value > 0) {
      selectStop(activeStopIndex.value - 1);
    }
  }

  /// Hapus stop yang sudah selesai (setelah scan barcode diterima/pickup berhasil):
  /// 1. Catat posisi kurir saat ini berada di titik customer yang baru selesai di-scan
  /// 2. Hapus customer tersebut dari daftar stop
  /// 3. Urutkan ulang sequence stop yang tersisa
  /// 4. Rute merah otomatis berpindah dari posisi kurir saat ini ke customer berikutnya!
  void removeCompletedStop(int shipmentId) {
    final idx = routeStops.indexWhere(
      (s) => s.shipment?.id == shipmentId,
    );

    if (idx == -1) return;

    // Simpan posisi kurir di lokasi customer yang baru diselesaikan
    final completedStop = routeStops[idx];
    currentCourierPosition.value = completedStop.location;

    // Hapus titik kunjungan ini
    routeStops.removeAt(idx);

    // Re-sequence nomor urut stop tersisa
    for (int i = 0; i < routeStops.length; i++) {
      routeStops[i] = routeStops[i].copyWith(sequence: i + 1);
    }

    if (routeStops.isEmpty) {
      activeStopIndex.value = 0;
      activeLegGeometry.clear();
      remainingRouteGeometry.clear();
      totalDistanceKm.value = 0;

      AppSnackbar.success(
        title: 'Semua Selesai! 🎉',
        message: 'Semua paket telah berhasil diantar & diterima customer.',
      );
      return;
    }

    // Selalu jadikan stop pertama yang belum selesai sebagai target berikutnya
    activeStopIndex.value = 0;

    // Arahkan kamera langsung ke stop berikutnya di dalam aplikasi
    try {
      mapController.move(routeStops[0].location, 16.0);
    } catch (_) {}

    _calculateTotalDistance();

    // Re-fetch rute jalan: sekarang rute MERAH adalah dari posisi customer terakhir -> customer berikutnya
    _fetchRoadGeometry();
  }

  Future<void> callContact(String? phone) async {
    if (phone == null || phone.isEmpty) {
      AppSnackbar.warning(
        title: 'Perhatian',
        message: 'Nomor telepon tidak tersedia.',
      );
      return;
    }
    final url = Uri.parse('tel:$phone');
    if (await canLaunchUrl(url)) {
      await launchUrl(url);
    }
  }
}
