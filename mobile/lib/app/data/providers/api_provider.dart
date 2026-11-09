import 'dart:async';
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../models/manifest_model.dart';
import '../models/shipment_model.dart';
import '../models/user_model.dart';

class ApiProvider {
  // Daftar endpoint otomatis: USB ADB reverse (127.0.0.1), Wi-Fi lokal (192.168.18.7), dan Emulator (10.0.2.2)
  static final List<String> candidateUrls = [
    'http://127.0.0.1:8000/api/v1',
    'http://192.168.18.7:8000/api/v1',
    'http://10.0.2.2:8000/api/v1',
  ];

  static const String _keyToken = 'auth_token';
  static const String _keyUser = 'auth_user';
  static const String _keyWorkingBaseUrl = 'working_base_url';

  static String? _cachedBaseUrl;

  Future<String> getBaseUrl() async {
    if (_cachedBaseUrl != null) return _cachedBaseUrl!;
    final prefs = await SharedPreferences.getInstance();
    final saved = prefs.getString(_keyWorkingBaseUrl);
    if (saved != null) {
      _cachedBaseUrl = saved;
      return saved;
    }
    return candidateUrls.first;
  }

  Future<void> _setWorkingBaseUrl(String url) async {
    _cachedBaseUrl = url;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keyWorkingBaseUrl, url);
  }

  Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keyToken);
  }

  Future<void> saveAuth(String token, UserModel user) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keyToken, token);
    await prefs.setString(_keyUser, jsonEncode(user.toJson()));
  }

  Future<UserModel?> getSavedUser() async {
    final prefs = await SharedPreferences.getInstance();
    final userStr = prefs.getString(_keyUser);
    if (userStr != null) {
      try {
        return UserModel.fromJson(jsonDecode(userStr) as Map<String, dynamic>);
      } catch (_) {
        return null;
      }
    }
    return null;
  }

  Future<void> clearAuth() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_keyToken);
    await prefs.remove(_keyUser);
  }

  Future<Map<String, String>> _headers() async {
    final token = await getToken();
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null) 'Authorization': 'Bearer $token',
    };
  }

  // ==================== AUTH ====================

  Future<Map<String, dynamic>> login(String email, String password) async {
    final payload = jsonEncode({
      'email': email,
      'password': password,
      'device_name': 'PT Antar Barang Mobile Kurir',
    });

    // Coba endpoint aktif saat ini terlebih dahulu
    final currentBase = await getBaseUrl();
    final prioritizedUrls = [currentBase, ...candidateUrls.where((u) => u != currentBase)];

    String lastError = 'Tidak dapat terhubung ke server backend.';

    for (final base in prioritizedUrls) {
      try {
        final url = Uri.parse('$base/auth/login');
        final response = await http
            .post(
              url,
              headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
              body: payload,
            )
            .timeout(const Duration(seconds: 4));

        final data = jsonDecode(response.body) as Map<String, dynamic>;

        if (response.statusCode >= 200 && response.statusCode < 300) {
          final token = data['data']['token'] as String;
          final user = UserModel.fromJson(data['data']['user'] as Map<String, dynamic>);

          if (user.role != 'driver') {
            throw Exception('Akses ditolak. Aplikasi ini khusus kurir / driver.');
          }

          await _setWorkingBaseUrl(base);
          await saveAuth(token, user);
          return {'token': token, 'user': user};
        } else {
          final msg = data['message'] as String? ?? 'Email atau password salah.';
          throw Exception(msg);
        }
      } catch (e) {
        lastError = e.toString().replaceAll('Exception: ', '');
        // Jika errornya adalah kredensial salah, jangan coba endpoint lain
        if (lastError.contains('salah') || lastError.contains('ditolak') || lastError.contains('dinonaktifkan')) {
          throw Exception(lastError);
        }
        // Jika timeout / connection error, lanjutkan coba endpoint berikutnya
        continue;
      }
    }

    throw Exception(lastError);
  }

  // ==================== DRIVER ASSIGNMENTS ====================

  Future<List<ManifestModel>> getAssignments() async {
    final base = await getBaseUrl();
    final url = Uri.parse('$base/driver/assignments');
    final response = await http.get(url, headers: await _headers()).timeout(const Duration(seconds: 6));

    if (response.statusCode >= 200 && response.statusCode < 300) {
      final data = jsonDecode(response.body) as Map<String, dynamic>;
      final list = data['data'] as List? ?? [];
      return list.map((m) => ManifestModel.fromJson(m as Map<String, dynamic>)).toList();
    } else {
      throw Exception('Gagal memuat penugasan: ${response.statusCode}');
    }
  }

  Future<ManifestModel> getAssignmentDetail(int manifestId) async {
    final base = await getBaseUrl();
    final url = Uri.parse('$base/driver/assignments/$manifestId');
    final response = await http.get(url, headers: await _headers()).timeout(const Duration(seconds: 6));

    if (response.statusCode >= 200 && response.statusCode < 300) {
      final data = jsonDecode(response.body) as Map<String, dynamic>;
      return ManifestModel.fromJson(data['data'] as Map<String, dynamic>);
    } else {
      throw Exception('Gagal memuat detail manifest.');
    }
  }

  // ==================== SCAN & UPDATE SHIPMENT ====================

  Future<ShipmentModel> scanShipment(String trackingNumber) async {
    final base = await getBaseUrl();
    final url = Uri.parse('$base/driver/shipments/scan/$trackingNumber');
    final response = await http.get(url, headers: await _headers()).timeout(const Duration(seconds: 6));

    final data = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode >= 200 && response.statusCode < 300) {
      return ShipmentModel.fromJson(data['data'] as Map<String, dynamic>);
    } else {
      final msg = data['message'] as String? ?? 'Nomor resi tidak ditemukan.';
      throw Exception(msg);
    }
  }

  Future<ShipmentModel> updateStatus(int shipmentId, String status, {String? note}) async {
    final base = await getBaseUrl();
    final url = Uri.parse('$base/driver/shipments/$shipmentId/status');
    final response = await http
        .post(
          url,
          headers: await _headers(),
          body: jsonEncode({
            'status': status,
            if (note != null && note.isNotEmpty) 'note': note,
          }),
        )
        .timeout(const Duration(seconds: 6));

    final data = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode >= 200 && response.statusCode < 300) {
      return ShipmentModel.fromJson(data['data'] as Map<String, dynamic>);
    } else {
      final msg = data['message'] as String? ?? 'Gagal memperbarui status paket.';
      throw Exception(msg);
    }
  }

  Future<ShipmentModel> reportFailedDelivery(int shipmentId, String reason, {String? note}) async {
    final base = await getBaseUrl();
    final url = Uri.parse('$base/driver/shipments/$shipmentId/failed-delivery');
    final response = await http
        .post(
          url,
          headers: await _headers(),
          body: jsonEncode({
            'reason': reason,
            if (note != null && note.isNotEmpty) 'note': note,
          }),
        )
        .timeout(const Duration(seconds: 6));

    final data = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode >= 200 && response.statusCode < 300) {
      return ShipmentModel.fromJson(data['data'] as Map<String, dynamic>);
    } else {
      final msg = data['message'] as String? ?? 'Gagal melaporkan pengiriman.';
      throw Exception(msg);
    }
  }
}
