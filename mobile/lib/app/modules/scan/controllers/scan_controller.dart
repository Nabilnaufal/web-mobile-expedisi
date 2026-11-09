import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../../../data/models/shipment_model.dart';
import '../../../data/providers/api_provider.dart';

class ScanController extends GetxController {
  final ApiProvider apiProvider = ApiProvider();

  late MobileScannerController scannerController;
  final manualInputController = TextEditingController();

  final isScanning = true.obs;
  final isLoading = false.obs;
  final isTorchOn = false.obs;
  final scannedShipment = Rxn<ShipmentModel>();

  @override
  void onInit() {
    super.onInit();
    scannerController = MobileScannerController(
      detectionSpeed: DetectionSpeed.noDuplicates,
      facing: CameraFacing.back,
      torchEnabled: false,
    );
  }

  @override
  void onClose() {
    scannerController.dispose();
    manualInputController.dispose();
    super.onClose();
  }

  void toggleTorch() {
    scannerController.toggleTorch();
    isTorchOn.toggle();
  }

  void onBarcodeScanned(BarcodeCapture capture) {
    if (!isScanning.value) return;

    final List<Barcode> barcodes = capture.barcodes;
    for (final barcode in barcodes) {
      final code = barcode.rawValue;
      if (code != null && code.trim().isNotEmpty) {
        isScanning.value = false;
        lookupTrackingNumber(code.trim());
        break;
      }
    }
  }

  Future<void> lookupTrackingNumber(String trackingNumber) async {
    try {
      isLoading.value = true;
      final shipment = await apiProvider.scanShipment(trackingNumber);
      scannedShipment.value = shipment;
    } catch (e) {
      Get.snackbar(
        'Gagal Scan Resi',
        e.toString().replaceAll('Exception: ', ''),
        backgroundColor: Colors.red.shade100,
        colorText: Colors.red.shade900,
        snackPosition: SnackPosition.BOTTOM,
      );
      resumeScanning();
    } finally {
      isLoading.value = false;
    }
  }

  void resumeScanning() {
    scannedShipment.value = null;
    isScanning.value = true;
  }

  Future<void> submitStatusUpdate(String status, {String? note}) async {
    final shipment = scannedShipment.value;
    if (shipment == null) return;

    try {
      isLoading.value = true;
      final updated = await apiProvider.updateStatus(shipment.id, status, note: note);
      scannedShipment.value = updated;

      final successMsg = status == 'berhasil_pickup'
          ? 'Paket berhasil di-pickup & COD otomatis tercatat lunas.'
          : 'Paket berhasil diserahkan kepada customer.';

      Get.snackbar(
        'Berhasil Diperbarui',
        successMsg,
        backgroundColor: Colors.teal.shade100,
        colorText: Colors.teal.shade900,
        snackPosition: SnackPosition.BOTTOM,
        duration: const Duration(seconds: 4),
      );
    } catch (e) {
      Get.snackbar(
        'Gagal Memperbarui',
        e.toString().replaceAll('Exception: ', ''),
        backgroundColor: Colors.red.shade100,
        colorText: Colors.red.shade900,
        snackPosition: SnackPosition.BOTTOM,
      );
    } finally {
      isLoading.value = false;
    }
  }

  Future<void> submitFailedDelivery(String reason, {String? note}) async {
    final shipment = scannedShipment.value;
    if (shipment == null) return;

    try {
      isLoading.value = true;
      final updated = await apiProvider.reportFailedDelivery(shipment.id, reason, note: note);
      scannedShipment.value = updated;

      Get.snackbar(
        'Laporan Tersimpan',
        'Status gagal antar berhasil dicatat di sistem.',
        backgroundColor: Colors.amber.shade100,
        colorText: Colors.amber.shade900,
        snackPosition: SnackPosition.BOTTOM,
      );
    } catch (e) {
      Get.snackbar(
        'Gagal Melaporkan',
        e.toString().replaceAll('Exception: ', ''),
        backgroundColor: Colors.red.shade100,
        colorText: Colors.red.shade900,
        snackPosition: SnackPosition.BOTTOM,
      );
    } finally {
      isLoading.value = false;
    }
  }
}
