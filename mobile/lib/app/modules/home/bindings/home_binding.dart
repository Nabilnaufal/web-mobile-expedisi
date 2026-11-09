import 'package:get/get.dart';
import '../../assignments/controllers/assignments_controller.dart';
import '../../auth/controllers/auth_controller.dart';
import '../../routing/controllers/routing_controller.dart';
import '../../scan/controllers/scan_controller.dart';
import '../controllers/home_controller.dart';

class HomeBinding extends Bindings {
  @override
  void dependencies() {
    Get.lazyPut<HomeController>(() => HomeController());
    Get.lazyPut<AssignmentsController>(() => AssignmentsController());
    Get.lazyPut<ScanController>(() => ScanController());
    Get.lazyPut<RoutingController>(() => RoutingController());
    Get.lazyPut<AuthController>(() => AuthController());
  }
}
