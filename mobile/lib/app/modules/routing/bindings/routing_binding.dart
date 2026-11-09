import 'package:get/get.dart';
import '../controllers/routing_controller.dart';

class RoutingBinding extends Bindings {
  @override
  void dependencies() {
    Get.lazyPut<RoutingController>(() => RoutingController());
  }
}
