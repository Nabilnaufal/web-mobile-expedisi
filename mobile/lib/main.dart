import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'app/data/providers/api_provider.dart';
import 'app/routes/app_pages.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Cek sesi login awal secara aman sebelum route pertama dijalankan
  final apiProvider = ApiProvider();
  final token = await apiProvider.getToken();
  final user = await apiProvider.getSavedUser();

  final initialRoute = (token != null && user != null && user.role == 'driver')
      ? Routes.HOME
      : Routes.LOGIN;

  runApp(
    GetMaterialApp(
      title: "PT. Antar Barang Kurir",
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF0D9488),
          primary: const Color(0xFF0F172A),
          secondary: const Color(0xFF0D9488),
          surface: Colors.white,
        ),
        scaffoldBackgroundColor: const Color(0xFFF8FAFC),
        appBarTheme: const AppBarTheme(
          backgroundColor: Colors.white,
          foregroundColor: Color(0xFF0F172A),
          elevation: 0,
        ),
      ),
      initialRoute: initialRoute,
      getPages: AppPages.routes,
    ),
  );
}
