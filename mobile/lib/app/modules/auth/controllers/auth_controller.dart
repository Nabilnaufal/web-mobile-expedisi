import 'package:flutter/material.dart';
import 'package:get/get.dart';
import '../../../data/models/user_model.dart';
import '../../../data/providers/api_provider.dart';
import '../../../routes/app_pages.dart';

class AuthController extends GetxController {
  final ApiProvider apiProvider = ApiProvider();

  final emailController = TextEditingController(text: 'driver1@antarbarang.com');
  final passwordController = TextEditingController(text: 'password');

  final isLoading = false.obs;
  final isPasswordVisible = false.obs;
  final currentUser = Rxn<UserModel>();

  @override
  void onInit() {
    super.onInit();
    checkExistingSession();
  }

  Future<void> checkExistingSession() async {
    final token = await apiProvider.getToken();
    final user = await apiProvider.getSavedUser();

    if (token != null && user != null && user.role == 'driver') {
      currentUser.value = user;
      Get.offAllNamed(Routes.HOME);
    }
  }

  Future<void> login() async {
    final email = emailController.text.trim();
    final password = passwordController.text;

    if (email.isEmpty || password.isEmpty) {
      Get.snackbar(
        'Perhatian',
        'Email dan password harus diisi.',
        backgroundColor: Colors.amber.shade100,
        colorText: Colors.amber.shade900,
        snackPosition: SnackPosition.BOTTOM,
      );
      return;
    }

    try {
      isLoading.value = true;
      final result = await apiProvider.login(email, password);
      currentUser.value = result['user'] as UserModel;

      Get.snackbar(
        'Login Berhasil',
        'Selamat datang, ${currentUser.value?.name}',
        backgroundColor: Colors.teal.shade100,
        colorText: Colors.teal.shade900,
        snackPosition: SnackPosition.BOTTOM,
      );

      Get.offAllNamed(Routes.HOME);
    } catch (e) {
      Get.snackbar(
        'Gagal Masuk',
        e.toString().replaceAll('Exception: ', ''),
        backgroundColor: Colors.red.shade100,
        colorText: Colors.red.shade900,
        snackPosition: SnackPosition.BOTTOM,
        duration: const Duration(seconds: 4),
      );
    } finally {
      isLoading.value = false;
    }
  }

  Future<void> logout() async {
    await apiProvider.clearAuth();
    currentUser.value = null;
    Get.offAllNamed(Routes.LOGIN);
  }
}
