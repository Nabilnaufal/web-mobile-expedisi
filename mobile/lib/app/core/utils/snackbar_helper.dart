import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

class AppSnackbar {
  AppSnackbar._();

  static String _friendlyMessage(String raw) {
    final msg = raw.replaceAll('Exception: ', '').replaceAll('exception: ', '');

    if (msg.contains('SocketException') || msg.contains('ClientException') || msg.contains('Connection refused')) {
      return 'Tidak dapat terhubung ke server. Periksa koneksi internet atau pastikan server backend aktif.';
    }
    if (msg.contains('TimeoutException') || msg.contains('timed out')) {
      return 'Koneksi timeout. Server tidak merespon, coba lagi nanti.';
    }
    if (msg.contains('HandshakeException') || msg.contains('CERTIFICATE_VERIFY_FAILED')) {
      return 'Gagal koneksi aman ke server. Hubungi admin.';
    }
    if (msg.contains('FormatException')) {
      return 'Format data tidak valid dari server.';
    }

    return msg;
  }

  static void success({required String title, required String message, int seconds = 4}) {
    if (Get.isSnackbarOpen) Get.closeCurrentSnackbar();
    Get.snackbar(
      title,
      message,
      snackPosition: SnackPosition.TOP,
      backgroundColor: Colors.white,
      colorText: const Color(0xFF334155),
      titleText: Text(
        title,
        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
      ),
      messageText: Text(
        message,
        style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
      ),
      icon: const Padding(
        padding: EdgeInsets.only(left: 12),
        child: Icon(LucideIcons.circleCheck, color: Color(0xFF0D9488), size: 22),
      ),
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
      borderRadius: 14,
      boxShadows: [
        BoxShadow(
          color: Colors.black.withValues(alpha: 0.08),
          blurRadius: 12,
          offset: const Offset(0, 4),
        ),
      ],
      duration: Duration(seconds: seconds),
      isDismissible: true,
      forwardAnimationCurve: Curves.easeOutCubic,
    );
  }

  static void error({required String title, required String message, int seconds = 5}) {
    if (Get.isSnackbarOpen) Get.closeCurrentSnackbar();

    final friendlyMsg = _friendlyMessage(message);

    Get.snackbar(
      title,
      friendlyMsg,
      snackPosition: SnackPosition.TOP,
      backgroundColor: Colors.white,
      colorText: const Color(0xFF334155),
      titleText: Text(
        title,
        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFFDC2626)),
      ),
      messageText: Text(
        friendlyMsg,
        style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
      ),
      icon: const Padding(
        padding: EdgeInsets.only(left: 12),
        child: Icon(LucideIcons.circleX, color: Color(0xFFDC2626), size: 22),
      ),
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
      borderRadius: 14,
      boxShadows: [
        BoxShadow(
          color: Colors.black.withValues(alpha: 0.08),
          blurRadius: 12,
          offset: const Offset(0, 4),
        ),
      ],
      duration: Duration(seconds: seconds),
      isDismissible: true,
      forwardAnimationCurve: Curves.easeOutCubic,
    );
  }

  static void warning({required String title, required String message, int seconds = 4}) {
    if (Get.isSnackbarOpen) Get.closeCurrentSnackbar();
    Get.snackbar(
      title,
      message,
      snackPosition: SnackPosition.TOP,
      backgroundColor: Colors.white,
      colorText: const Color(0xFF334155),
      titleText: Text(
        title,
        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFFD97706)),
      ),
      messageText: Text(
        message,
        style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
      ),
      icon: const Padding(
        padding: EdgeInsets.only(left: 12),
        child: Icon(LucideIcons.triangleAlert, color: Color(0xFFD97706), size: 22),
      ),
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
      borderRadius: 14,
      boxShadows: [
        BoxShadow(
          color: Colors.black.withValues(alpha: 0.08),
          blurRadius: 12,
          offset: const Offset(0, 4),
        ),
      ],
      duration: Duration(seconds: seconds),
      isDismissible: true,
      forwardAnimationCurve: Curves.easeOutCubic,
    );
  }

  static void info({required String title, required String message, int seconds = 4}) {
    if (Get.isSnackbarOpen) Get.closeCurrentSnackbar();
    Get.snackbar(
      title,
      message,
      snackPosition: SnackPosition.TOP,
      backgroundColor: Colors.white,
      colorText: const Color(0xFF334155),
      titleText: Text(
        title,
        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
      ),
      messageText: Text(
        message,
        style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
      ),
      icon: const Padding(
        padding: EdgeInsets.only(left: 12),
        child: Icon(LucideIcons.info, color: Color(0xFF2563EB), size: 22),
      ),
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
      borderRadius: 14,
      boxShadows: [
        BoxShadow(
          color: Colors.black.withValues(alpha: 0.08),
          blurRadius: 12,
          offset: const Offset(0, 4),
        ),
      ],
      duration: Duration(seconds: seconds),
      isDismissible: true,
      forwardAnimationCurve: Curves.easeOutCubic,
    );
  }
}
