import 'package:get/get.dart';
import '../../../data/models/manifest_model.dart';
import '../../../data/models/shipment_model.dart';
import '../../../data/models/user_model.dart';
import '../../../data/providers/api_provider.dart';
import '../../routing/controllers/routing_controller.dart';

class HomeController extends GetxController {
  final ApiProvider apiProvider = ApiProvider();

  final selectedTab = 0.obs;
  final isLoading = false.obs;

  final currentUser = Rxn<UserModel>();
  final activeManifests = <ManifestModel>[].obs;
  final allShipments = <ShipmentModel>[].obs;

  int get pendingPickupCount => allShipments.where((s) => s.isPickupPending).length;
  int get inTransitCount => allShipments.where((s) => s.isInTransit).length;
  int get deliveredCount => allShipments.where((s) => s.isDelivered).length;

  @override
  void onInit() {
    super.onInit();
    loadDashboardData();
  }

  Future<void> loadDashboardData() async {
    try {
      isLoading.value = true;
      currentUser.value = await apiProvider.getSavedUser();

      final list = await apiProvider.getAssignments();
      activeManifests.assignAll(list);

      final List<ShipmentModel> flatShipments = [];
      for (final m in list) {
        flatShipments.addAll(m.shipments);
      }
      allShipments.assignAll(flatShipments);

      // Sinkronkan paket aktif ke RoutingController
      if (Get.isRegistered<RoutingController>()) {
        Get.find<RoutingController>().setShipments(flatShipments);
      }
    } catch (e) {
      Get.snackbar(
        'Gagal Memuat Data',
        e.toString().replaceAll('Exception: ', ''),
        snackPosition: SnackPosition.BOTTOM,
      );
    } finally {
      isLoading.value = false;
    }
  }

  void changeTab(int index) {
    selectedTab.value = index;
  }
}
