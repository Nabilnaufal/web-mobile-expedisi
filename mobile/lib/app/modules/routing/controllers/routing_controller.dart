import 'package:flutter_map/flutter_map.dart';
import 'package:get/get.dart';
import 'package:latlong2/latlong.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../data/models/route_stop_model.dart';
import '../../../data/models/shipment_model.dart';
import '../../../data/providers/api_provider.dart';
import '../../../data/services/route_optimizer_service.dart';

class RoutingController extends GetxController {
  final ApiProvider apiProvider = ApiProvider();
  final MapController mapController = MapController();

  final isLoading = false.obs;
  final routeStops = <RouteStopModel>[].obs;
  final activeStopIndex = 0.obs;
  final totalDistanceKm = 0.0.obs;

  // Titik Awal: DC MMTC Medan Estate Hub
  final LatLng hubLocation = RouteOptimizerService.hubLocation;

  @override
  void onInit() {
    super.onInit();
    // Default load if empty
    if (routeStops.isEmpty) {
      loadActiveShipmentsAndOptimize();
    }
  }

  void setShipments(List<ShipmentModel> shipments) {
    final optimized = RouteOptimizerService.optimizeRoute(
      startLocation: hubLocation,
      shipments: shipments,
    );

    routeStops.assignAll(optimized);
    _calculateTotalDistance();

    if (routeStops.isNotEmpty) {
      activeStopIndex.value = 0;
    }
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
      Get.snackbar(
        'Gagal Memuat Rute',
        e.toString().replaceAll('Exception: ', ''),
        snackPosition: SnackPosition.BOTTOM,
      );
    } finally {
      isLoading.value = false;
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
      mapController.move(routeStops[index].location, 15.0);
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

  Future<void> openGoogleMaps(LatLng destination) async {
    final url = Uri.parse(
      'https://www.google.com/maps/dir/?api=1&destination=${destination.latitude},${destination.longitude}',
    );
    if (await canLaunchUrl(url)) {
      await launchUrl(url, mode: LaunchMode.externalApplication);
    } else {
      Get.snackbar('Gagal', 'Tidak dapat membuka aplikasi Google Maps.', snackPosition: SnackPosition.BOTTOM);
    }
  }

  Future<void> callContact(String? phone) async {
    if (phone == null || phone.isEmpty) {
      Get.snackbar('Perhatian', 'Nomor telepon tidak tersedia.', snackPosition: SnackPosition.BOTTOM);
      return;
    }
    final url = Uri.parse('tel:$phone');
    if (await canLaunchUrl(url)) {
      await launchUrl(url);
    }
  }

  List<LatLng> get polylinePoints {
    final List<LatLng> points = [hubLocation];
    for (final s in routeStops) {
      points.add(s.location);
    }
    return points;
  }
}
