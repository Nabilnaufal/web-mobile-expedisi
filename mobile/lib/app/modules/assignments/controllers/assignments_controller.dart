import 'package:get/get.dart';
import '../../../data/models/manifest_model.dart';
import '../../../data/providers/api_provider.dart';

class AssignmentsController extends GetxController {
  final ApiProvider apiProvider = ApiProvider();

  final isLoading = false.obs;
  final assignments = <ManifestModel>[].obs;
  final selectedManifest = Rxn<ManifestModel>();

  @override
  void onInit() {
    super.onInit();
    fetchAssignments();
  }

  Future<void> fetchAssignments() async {
    try {
      isLoading.value = true;
      final list = await apiProvider.getAssignments();
      assignments.assignAll(list);
    } catch (e) {
      Get.snackbar(
        'Gagal Memuat Penugasan',
        e.toString().replaceAll('Exception: ', ''),
        snackPosition: SnackPosition.BOTTOM,
      );
    } finally {
      isLoading.value = false;
    }
  }

  Future<void> selectManifest(ManifestModel manifest) async {
    selectedManifest.value = manifest;
    try {
      final detail = await apiProvider.getAssignmentDetail(manifest.id);
      selectedManifest.value = detail;
    } catch (_) {
      // Keep existing data if detail fetch fails
    }
  }
}
