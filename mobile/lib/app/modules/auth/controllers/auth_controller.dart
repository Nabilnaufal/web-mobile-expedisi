import 'package:flutter/material.dart';
import 'package:get/get.dart';
import '../../../core/utils/snackbar_helper.dart';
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
    // Jangan panggil checkExistingSession() dengan offAllNamed di sini
    // karena bisa terpanggil berulang saat lazyPut di-trigger dari tab Profil!
    _loadSavedUserData();
  }

  Future<void> _loadSavedUserData() async {
    final user = await apiProvider.getSavedUser();
    if (user != null) {
      currentUser.value = user;
    }
  }

  Future<void> login() async {
    final email = emailController.text.trim();
    final password = passwordController.text;

    if (email.isEmpty || password.isEmpty) {
      AppSnackbar.warning(
        title: 'Perhatian',
        message: 'Email dan password harus diisi.',
      );
      return;
    }

    try {
      isLoading.value = true;
      final result = await apiProvider.login(email, password);
      currentUser.value = result['user'] as UserModel;

      AppSnackbar.success(
        title: 'Login Berhasil',
        message: 'Selamat datang, ${currentUser.value?.name}',
      );

      Get.offAllNamed(Routes.HOME);
    } catch (e) {
      AppSnackbar.error(
        title: 'Gagal Masuk',
        message: e.toString(),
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
