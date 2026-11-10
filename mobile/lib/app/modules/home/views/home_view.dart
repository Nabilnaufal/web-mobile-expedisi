import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../routes/app_pages.dart';
import '../../assignments/views/assignments_view.dart';
import '../../auth/controllers/auth_controller.dart';
import '../../routing/views/routing_view.dart';
import '../controllers/home_controller.dart';

class HomeView extends GetView<HomeController> {
  const HomeView({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: Obx(() {
        switch (controller.selectedTab.value) {
          case 0:
            return _buildDashboardTab(context);
          case 1:
            return const AssignmentsView();
          case 2:
            return const RoutingView();
          case 3:
            return _buildProfileTab(context);
          default:
            return _buildDashboardTab(context);
        }
      }),
      floatingActionButtonLocation: FloatingActionButtonLocation.centerDocked,
      floatingActionButton: FloatingActionButton(
        elevation: 3,
        backgroundColor: const Color(0xFF0D9488),
        foregroundColor: Colors.white,
        shape: const CircleBorder(),
        onPressed: () => Get.toNamed(Routes.SCAN),
        child: const Icon(LucideIcons.scanBarcode, size: 24),
      ),
      bottomNavigationBar: Obx(
        () => NavigationBar(
          selectedIndex: controller.selectedTab.value,
          onDestinationSelected: controller.changeTab,
          backgroundColor: Colors.white,
          elevation: 8,
          indicatorColor: const Color(0xFFCCFBF1),
          destinations: const [
            NavigationDestination(
              icon: Icon(LucideIcons.house, size: 20),
              selectedIcon: Icon(LucideIcons.house, color: Color(0xFF0F766E), size: 20),
              label: 'Beranda',
            ),
            NavigationDestination(
              icon: Icon(LucideIcons.clipboardList, size: 20),
              selectedIcon: Icon(LucideIcons.clipboardList, color: Color(0xFF0F766E), size: 20),
              label: 'Penugasan',
            ),
            NavigationDestination(
              icon: Icon(LucideIcons.map, size: 20),
              selectedIcon: Icon(LucideIcons.map, color: Color(0xFF0F766E), size: 20),
              label: 'Rute Peta',
            ),
            NavigationDestination(
              icon: Icon(LucideIcons.user, size: 20),
              selectedIcon: Icon(LucideIcons.user, color: Color(0xFF0F766E), size: 20),
              label: 'Profil',
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDashboardTab(BuildContext context) {
    return SafeArea(
      child: RefreshIndicator(
        onRefresh: controller.loadDashboardData,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            // Driver Profile Header Card
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF0F172A), Color(0xFF1E293B)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(20),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.12),
                    blurRadius: 10,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Row(
                        children: [
                          Container(
                            width: 44,
                            height: 44,
                            padding: const EdgeInsets.all(4),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Image.asset(
                              'assets/logo.png',
                              fit: BoxFit.contain,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Obx(
                                () => Text(
                                  controller.currentUser.value?.name ?? 'Kurir Logistik',
                                  style: const TextStyle(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w800,
                                    color: Colors.white,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 2),
                              const Text(
                                'DC MMTC Medan Estate',
                                style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8)),
                              ),
                            ],
                          ),
                        ],
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                          color: const Color(0xFF14B8A6).withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(color: const Color(0xFF14B8A6).withValues(alpha: 0.4)),
                        ),
                        child: const Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            CircleAvatar(radius: 3, backgroundColor: Color(0xFF14B8A6)),
                            SizedBox(width: 5),
                            Text(
                              'On Duty',
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF5EEAD4),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 18),
                  const Divider(color: Color(0xFF334155), height: 1),
                  const SizedBox(height: 14),

                  // Quick Stats
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceAround,
                    children: [
                      _buildHeaderStat('Pickup', controller.pendingPickupCount, const Color(0xFFFBBF24)),
                      _buildHeaderStat('Diantar', controller.inTransitCount, const Color(0xFF60A5FA)),
                      _buildHeaderStat('Selesai', controller.deliveredCount, const Color(0xFF34D399)),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // Quick Actions Title
            const Text(
              'Aksi Cepat Kurir',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
            ),
            const SizedBox(height: 12),

            // 2 Quick Action Buttons
            Row(
              children: [
                Expanded(
                  child: InkWell(
                    borderRadius: BorderRadius.circular(16),
                    onTap: () => Get.toNamed(Routes.SCAN),
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.02),
                            blurRadius: 8,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: const Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          CircleAvatar(
                            radius: 20,
                            backgroundColor: Color(0xFFCCFBF1),
                            child: Icon(LucideIcons.scanBarcode, color: Color(0xFF0F766E), size: 18),
                          ),
                          SizedBox(height: 12),
                          Text(
                            'Scan Resi',
                            style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                          ),
                          SizedBox(height: 2),
                          Text(
                            'Pickup COD & Antar',
                            style: TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: InkWell(
                    borderRadius: BorderRadius.circular(16),
                    onTap: () => controller.changeTab(2),
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.02),
                            blurRadius: 8,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: const Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          CircleAvatar(
                            radius: 20,
                            backgroundColor: Color(0xFFDBEAFE),
                            child: Icon(LucideIcons.route, color: Color(0xFF1D4ED8), size: 18),
                          ),
                          SizedBox(height: 12),
                          Text(
                            'Peta Rute',
                            style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                          ),
                          SizedBox(height: 2),
                          Text(
                            'Navigasi Stop TSP',
                            style: TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 24),

            // Active Manifest Section
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Penugasan Manifest Aktif',
                  style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                ),
                TextButton(
                  onPressed: () => controller.changeTab(1),
                  child: const Text(
                    'Lihat Semua',
                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF0D9488)),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),

            if (controller.activeManifests.isEmpty)
              Container(
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: const Center(
                  child: Column(
                    children: [
                      Icon(LucideIcons.package, size: 36, color: Colors.grey),
                      SizedBox(height: 8),
                      Text(
                        'Belum ada manifest aktif saat ini.',
                        style: TextStyle(fontSize: 12, color: Colors.grey),
                      ),
                    ],
                  ),
                ),
              )
            else
              ...controller.activeManifests.take(2).map((m) => Card(
                    elevation: 0,
                    margin: const EdgeInsets.only(bottom: 10),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                      side: const BorderSide(color: Color(0xFFE2E8F0)),
                    ),
                    child: ListTile(
                      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                      title: Text(
                        m.manifestNumber,
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                      ),
                      subtitle: Text(
                        '${m.packageCount} paket · ${m.vehiclePlate ?? 'Pickup'}',
                        style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                      ),
                      trailing: const Icon(LucideIcons.chevronRight, size: 18),
                      onTap: () => controller.changeTab(1),
                    ),
                  )),
            const SizedBox(height: 40),
          ],
        ),
      ),
    );
  }

  Widget _buildHeaderStat(String label, int value, Color color) {
    return Column(
      children: [
        Text(
          '$value',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w900,
            color: color,
          ),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8)),
        ),
      ],
    );
  }

  Widget _buildProfileTab(BuildContext context) {
    final authCtrl = Get.find<AuthController>();

    return SafeArea(
      child: RefreshIndicator(
        onRefresh: controller.loadDashboardData,
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            const Text(
              'Profil Kurir',
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
            ),
            const SizedBox(height: 18),

            // 1. Identity Card (Read-Only)
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(18),
                border: Border.all(color: const Color(0xFFE2E8F0)),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.03),
                    blurRadius: 10,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 32,
                    backgroundColor: const Color(0xFF0F172A),
                    child: Obx(
                      () => Text(
                        controller.currentUser.value?.name.isNotEmpty == true
                            ? controller.currentUser.value!.name[0].toUpperCase()
                            : 'K',
                        style: const TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w800),
                      ),
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Obx(
                          () => Text(
                            controller.currentUser.value?.name ?? 'Kurir Logistik',
                            style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                          ),
                        ),
                        const SizedBox(height: 4),
                        Obx(
                          () => Text(
                            controller.currentUser.value?.email ?? '-',
                            style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                          ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: const Color(0xFFCCFBF1),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: const Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  CircleAvatar(radius: 3, backgroundColor: Color(0xFF0F766E)),
                                  SizedBox(width: 5),
                                  Text(
                                    'Driver Lapangan',
                                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF0F766E)),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 22),

            // 2. Ringkasan Tugas Hari Ini (Read-Only)
            const Text(
              'Ringkasan Tugas Hari Ini',
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF64748B)),
            ),
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 12),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceAround,
                children: [
                  _buildProfileStatItem('Manifest', '${controller.activeManifests.length}', LucideIcons.clipboardList, const Color(0xFF0D9488)),
                  _buildProfileDivider(),
                  _buildProfileStatItem('Pickup', '${controller.pendingPickupCount}', LucideIcons.packagePlus, const Color(0xFFD97706)),
                  _buildProfileDivider(),
                  _buildProfileStatItem('Diantar', '${controller.inTransitCount}', LucideIcons.truck, const Color(0xFF2563EB)),
                  _buildProfileDivider(),
                  _buildProfileStatItem('Selesai', '${controller.deliveredCount}', LucideIcons.checkCheck, const Color(0xFF16A34A)),
                ],
              ),
            ),
            const SizedBox(height: 22),

            // 3. Detail Informasi Kurir & Kendaraan (Read-Only)
            const Text(
              'Informasi Penugasan & Hub',
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF64748B)),
            ),
            const SizedBox(height: 10),
            Container(
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Obx(() {
                final user = controller.currentUser.value;
                final manifests = controller.activeManifests;
                final vehiclePlate = manifests.isNotEmpty ? (manifests.first.vehiclePlate ?? 'BK 8101 AB') : '-';
                final vehicleType = manifests.isNotEmpty ? (manifests.first.vehicleType ?? 'Blind Van') : '-';

                return Column(
                  children: [
                    _buildReadOnlyTile(
                      icon: LucideIcons.phone,
                      title: 'Nomor Telepon',
                      value: user?.phone ?? '08136003001',
                    ),
                    const Divider(height: 1, indent: 52),
                    _buildReadOnlyTile(
                      icon: LucideIcons.warehouse,
                      title: 'Hub Induk Operasional',
                      value: 'DC MMTC Medan Estate',
                    ),
                    const Divider(height: 1, indent: 52),
                    _buildReadOnlyTile(
                      icon: LucideIcons.mapPin,
                      title: 'Zona Layanan Pengiriman',
                      value: 'Medan Kota (Sumatera Utara)',
                    ),
                    const Divider(height: 1, indent: 52),
                    _buildReadOnlyTile(
                      icon: LucideIcons.truck,
                      title: 'Kendaraan Ditugaskan',
                      value: '$vehiclePlate ($vehicleType)',
                    ),
                    const Divider(height: 1, indent: 52),
                    _buildReadOnlyTile(
                      icon: LucideIcons.shieldCheck,
                      title: 'Status Akun Kurir',
                      value: 'Aktif / Terverifikasi',
                      valueColor: const Color(0xFF047857),
                    ),
                  ],
                );
              }),
            ),
            const SizedBox(height: 22),

            // 4. Informasi Sistem Aplikasi
            const Text(
              'Sistem Aplikasi',
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF64748B)),
            ),
            const SizedBox(height: 10),
            Container(
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: const Column(
                children: [
                  _ReadOnlyStaticTile(
                    icon: LucideIcons.package,
                    title: 'Aplikasi',
                    value: 'PT. Antar Barang Mobile Kurir',
                  ),
                  Divider(height: 1, indent: 52),
                  _ReadOnlyStaticTile(
                    icon: LucideIcons.info,
                    title: 'Versi Build',
                    value: 'v1.0.0 (Release Build)',
                  ),
                  Divider(height: 1, indent: 52),
                  _ReadOnlyStaticTile(
                    icon: LucideIcons.server,
                    title: 'Routing Engine',
                    value: 'OSRM Driving Real-Road API',
                  ),
                ],
              ),
            ),
            const SizedBox(height: 28),

            // 5. Logout Button (Hanya tombol keluar akun)
            SizedBox(
              width: double.infinity,
              height: 48,
              child: OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  foregroundColor: const Color(0xFFE11D48),
                  side: const BorderSide(color: Color(0xFFFDA4AF)),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  backgroundColor: Colors.white,
                ),
                onPressed: authCtrl.logout,
                icon: const Icon(LucideIcons.logOut, size: 18),
                label: const Text(
                  'Keluar Akun Kurir',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                ),
              ),
            ),
            const SizedBox(height: 30),
          ],
        ),
      ),
    );
  }

  Widget _buildProfileDivider() {
    return Container(
      width: 1,
      height: 32,
      color: const Color(0xFFE2E8F0),
    );
  }

  Widget _buildProfileStatItem(String label, String value, IconData icon, Color color) {
    return Column(
      children: [
        Icon(icon, size: 18, color: color),
        const SizedBox(height: 6),
        Text(
          value,
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: color),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: const TextStyle(fontSize: 11, color: Color(0xFF64748B), fontWeight: FontWeight.w500),
        ),
      ],
    );
  }

  Widget _buildReadOnlyTile({
    required IconData icon,
    required String title,
    required String value,
    Color? valueColor,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        children: [
          Icon(icon, size: 18, color: const Color(0xFF64748B)),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8), fontWeight: FontWeight.w500),
                ),
                const SizedBox(height: 2),
                Text(
                  value,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: valueColor ?? const Color(0xFF0F172A),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _ReadOnlyStaticTile extends StatelessWidget {
  final IconData icon;
  final String title;
  final String value;

  const _ReadOnlyStaticTile({
    required this.icon,
    required this.title,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        children: [
          Icon(icon, size: 18, color: const Color(0xFF64748B)),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8), fontWeight: FontWeight.w500),
                ),
                const SizedBox(height: 2),
                Text(
                  value,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF0F172A),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
