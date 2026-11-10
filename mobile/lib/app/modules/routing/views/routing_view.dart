import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:get/get.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../data/models/route_stop_model.dart';
import '../../../routes/app_pages.dart';
import '../../scan/controllers/scan_controller.dart';
import '../controllers/routing_controller.dart';

class RoutingView extends GetView<RoutingController> {
  const RoutingView({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: const Text(
          'Peta Rute & Navigasi Kurir',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF0F172A),
        elevation: 0,
        actions: [
          IconButton(
            tooltip: 'Perbarui Rute',
            icon: const Icon(LucideIcons.refreshCw, size: 18),
            onPressed: controller.loadActiveShipmentsAndOptimize,
          ),
        ],
      ),
      body: Obx(() {
        if (controller.isLoading.value) {
          return const Center(child: CircularProgressIndicator());
        }

        final stops = controller.routeStops;
        final hasStops = stops.isNotEmpty;
        final hasActiveLeg = controller.activeLegGeometry.isNotEmpty;
        final hasRemainingLeg = controller.remainingRouteGeometry.isNotEmpty;

        return Stack(
          children: [
            // Flutter Map
            FlutterMap(
              mapController: controller.mapController,
              options: MapOptions(
                initialCenter: hasStops ? stops.first.location : controller.hubLocation,
                initialZoom: 13.5,
              ),
              children: [
                TileLayer(
                  urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                  userAgentPackageName: 'com.antarbarang.mobile',
                ),

                // Polyline Layer
                PolylineLayer(
                  polylines: [
                    // 1. RUTE SELANJUTNYA (Stop 2, 3, dst): Warna Hijau Tosca Primary
                    if (hasRemainingLeg)
                      Polyline(
                        points: controller.remainingRouteGeometry,
                        strokeWidth: 4.5,
                        color: const Color(0xFF0D9488), // Tosca Primary
                      ),

                    // 2. RUTE PRIORITAS SAAT INI (Ke Stop 1): Warna Merah
                    if (hasActiveLeg)
                      Polyline(
                        points: controller.activeLegGeometry,
                        strokeWidth: 6.0,
                        color: const Color(0xFFE11D48), // Merah Aktif
                      ),
                  ],
                ),

                // Markers for Hub, Posisi Kurir Saat Ini, & Stops
                MarkerLayer(
                  markers: [
                    // Hub DC MMTC Marker
                    Marker(
                      point: controller.hubLocation,
                      width: 44,
                      height: 44,
                      child: Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFF0F172A),
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 2.5),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.3),
                              blurRadius: 6,
                            ),
                          ],
                        ),
                        child: const Icon(LucideIcons.warehouse, color: Colors.white, size: 20),
                      ),
                    ),

                    // Posisi Kurir Saat Ini (jika sudah berpindah dari customer sebelumnya)
                    if (controller.currentCourierPosition.value != null)
                      Marker(
                        point: controller.currentCourierPosition.value!,
                        width: 46,
                        height: 46,
                        child: Container(
                          decoration: BoxDecoration(
                            color: const Color(0xFF0284C7),
                            shape: BoxShape.circle,
                            border: Border.all(color: Colors.white, width: 3),
                            boxShadow: [
                              BoxShadow(
                                color: const Color(0xFF0284C7).withValues(alpha: 0.5),
                                blurRadius: 10,
                                spreadRadius: 2,
                              ),
                            ],
                          ),
                          child: const Icon(LucideIcons.truck, color: Colors.white, size: 22),
                        ),
                      ),

                    // Stops Markers
                    ...List.generate(stops.length, (idx) {
                      final stop = stops[idx];
                      final isCurrentTarget = idx == 0; // Prioritas pertama rute merah
                      final isSelectedCard = controller.activeStopIndex.value == idx;
                      final isPickup = stop.isPickup;

                      // Warna marker:
                      // Jika target pertama yang sedang dituju -> Merah (sesuai rute merah)
                      // Jika stop berikutnya -> Biru (delivery) atau Amber (pickup)
                      final Color markerColor = isCurrentTarget
                          ? const Color(0xFFE11D48) // Merah
                          : (isPickup ? const Color(0xFFD97706) : const Color(0xFF0D9488));

                      return Marker(
                        point: stop.location,
                        width: isSelectedCard ? 50 : (isCurrentTarget ? 46 : 38),
                        height: isSelectedCard ? 50 : (isCurrentTarget ? 46 : 38),
                        child: GestureDetector(
                          onTap: () => controller.selectStop(idx),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 200),
                            decoration: BoxDecoration(
                              color: markerColor,
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: isSelectedCard
                                    ? Colors.amberAccent
                                    : (isCurrentTarget ? Colors.white : Colors.white),
                                width: isSelectedCard ? 3.5 : (isCurrentTarget ? 3 : 2),
                              ),
                              boxShadow: [
                                BoxShadow(
                                  color: isCurrentTarget
                                      ? const Color(0xFFE11D48).withValues(alpha: 0.5)
                                      : Colors.black.withValues(alpha: 0.25),
                                  blurRadius: isCurrentTarget ? 8 : 5,
                                ),
                              ],
                            ),
                            child: Center(
                              child: Text(
                                '${stop.sequence}',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w900,
                                  fontSize: isSelectedCard ? 15 : (isCurrentTarget ? 14 : 12),
                                ),
                              ),
                            ),
                          ),
                        ),
                      );
                    }),
                  ],
                ),
              ],
            ),

            // Top Status Bar & Legend Rute
            Positioned(
              top: 14,
              left: 14,
              right: 14,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.96),
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.08),
                      blurRadius: 10,
                      offset: const Offset(0, 3),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Row(
                            children: [
                              const Icon(LucideIcons.route, size: 20, color: Color(0xFFE11D48)),
                              const SizedBox(width: 8),
                              Flexible(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        const Flexible(
                                          child: Text(
                                            'Rute Teroptimasi (Searah)',
                                            style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ),
                                        const SizedBox(width: 4),
                                        if (controller.isLoadingRoute.value)
                                          const SizedBox(
                                            width: 12,
                                            height: 12,
                                            child: CircularProgressIndicator(
                                              strokeWidth: 1.5,
                                              color: Color(0xFFE11D48),
                                            ),
                                          ),
                                      ],
                                    ),
                                    Text(
                                      '${stops.length} Titik Kunjungan Tersisa',
                                      style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF1F5F9),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            '${controller.totalDistanceKm.value.toStringAsFixed(1)} km',
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w800,
                              color: Color(0xFF0F172A),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    // Legend Rute
                    Row(
                      children: [
                        Container(width: 16, height: 4, decoration: BoxDecoration(color: const Color(0xFFE11D48), borderRadius: BorderRadius.circular(2))),
                        const SizedBox(width: 6),
                        const Text('Tujuan Aktif (Merah)', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFFE11D48))),
                        const SizedBox(width: 14),
                        Container(width: 16, height: 4, decoration: BoxDecoration(color: const Color(0xFF0D9488), borderRadius: BorderRadius.circular(2))),
                        const SizedBox(width: 6),
                        const Text('Rute Selanjutnya (Tosca)', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Color(0xFF0D9488))),
                      ],
                    ),
                  ],
                ),
              ),
            ),

            // Bottom Stop Details Card / Navigation Panel
            Positioned(
              left: 14,
              right: 14,
              bottom: 16,
              child: hasStops
                  ? _buildStopDetailCard(context, stops[controller.activeStopIndex.value])
                  : _buildEmptyCard(),
            ),
          ],
        );
      }),
    );
  }

  Widget _buildEmptyCard() {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.1),
            blurRadius: 10,
          ),
        ],
      ),
      child: const Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(LucideIcons.circleCheck, size: 40, color: Color(0xFF0D9488)),
          SizedBox(height: 10),
          Text(
            'Semua pengiriman selesai! 🎉',
            style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
          ),
          SizedBox(height: 4),
          Text(
            'Tidak ada lagi titik kunjungan aktif saat ini.\nSemua paket telah berhasil diantar & diterima oleh customer.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 11, color: Colors.grey),
          ),
        ],
      ),
    );
  }

  Widget _buildStopDetailCard(BuildContext context, RouteStopModel stop) {
    final isPickup = stop.isPickup;
    final totalStops = controller.routeStops.length;
    final currentIndex = controller.activeStopIndex.value;
    final isPrioritizedFirst = currentIndex == 0;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: isPrioritizedFirst ? Border.all(color: const Color(0xFFFDA4AF), width: 1.5) : null,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.12),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Step Sequence & Navigation Controls
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: isPrioritizedFirst
                          ? const Color(0xFFFFE4E6)
                          : (isPickup ? const Color(0xFFFEF3C7) : const Color(0xFFCCFBF1)),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      isPrioritizedFirst
                          ? 'TARGET PRIORITAS #1'
                          : (isPickup ? 'STOP ${stop.sequence}: PICKUP' : 'STOP ${stop.sequence}: ANTAR'),
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: isPrioritizedFirst
                            ? const Color(0xFFE11D48)
                            : (isPickup ? const Color(0xFFB45309) : const Color(0xFF0F766E)),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    '${currentIndex + 1} dari $totalStops',
                    style: const TextStyle(fontSize: 11, color: Color(0xFF64748B), fontWeight: FontWeight.bold),
                  ),
                ],
              ),
              Row(
                children: [
                  IconButton(
                    icon: const Icon(LucideIcons.chevronLeft, size: 16),
                    visualDensity: VisualDensity.compact,
                    onPressed: currentIndex > 0 ? controller.prevStop : null,
                  ),
                  IconButton(
                    icon: const Icon(LucideIcons.chevronRight, size: 16),
                    visualDensity: VisualDensity.compact,
                    onPressed: currentIndex < totalStops - 1 ? controller.nextStop : null,
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 6),

          // Title & Distance
          Text(
            stop.title,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
          ),
          const SizedBox(height: 2),
          Text(
            '${stop.distanceKm.toStringAsFixed(1)} km dari titik keberangkatan',
            style: TextStyle(
              fontSize: 11,
              color: isPrioritizedFirst ? const Color(0xFFE11D48) : const Color(0xFF0D9488),
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 6),

          // Contact & Address
          Text(
            'Kontak: ${stop.contactName ?? '-'} (${stop.contactPhone ?? '-'})',
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
          ),
          const SizedBox(height: 2),
          Text(
            stop.address,
            style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
          const SizedBox(height: 14),

          // Actions Row: Petunjuk Arah di Dalam Aplikasi (In-App Focus)
          Row(
            children: [
              Expanded(
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isPrioritizedFirst ? const Color(0xFFE11D48) : const Color(0xFF0F172A),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                  ),
                  onPressed: () => controller.focusOnStop(currentIndex),
                  icon: const Icon(LucideIcons.locateFixed, size: 16),
                  label: Text(
                    isPrioritizedFirst ? 'Fokus Rute Ini' : 'Lihat Titik Ini',
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              if (stop.contactPhone != null) ...[
                IconButton.filledTonal(
                  style: IconButton.styleFrom(
                    backgroundColor: const Color(0xFFE2E8F0),
                    foregroundColor: const Color(0xFF0F172A),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  onPressed: () => controller.callContact(stop.contactPhone),
                  icon: const Icon(LucideIcons.phone, size: 18),
                ),
                const SizedBox(width: 8),
              ],
              IconButton.filled(
                style: IconButton.styleFrom(
                  backgroundColor: const Color(0xFF0D9488),
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
                onPressed: () {
                  if (stop.shipment != null) {
                    final scanCtrl = Get.find<ScanController>();
                    scanCtrl.lookupTrackingNumber(stop.shipment!.trackingNumber);
                    Get.toNamed(Routes.SCAN);
                  }
                },
                icon: const Icon(LucideIcons.scanBarcode, size: 18),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
