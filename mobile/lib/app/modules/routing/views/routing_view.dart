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
          'Peta Rute & Titik Kunjungan',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF0F172A),
        elevation: 0,
        actions: [
          IconButton(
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

        return Stack(
          children: [
            // Flutter Map
            FlutterMap(
              mapController: controller.mapController,
              options: MapOptions(
                initialCenter: hasStops ? stops.first.location : controller.hubLocation,
                initialZoom: 13.0,
              ),
              children: [
                TileLayer(
                  urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                  userAgentPackageName: 'com.antarbarang.mobile',
                ),

                // Polyline Connecting the Stops
                if (hasStops)
                  PolylineLayer(
                    polylines: [
                      Polyline(
                        points: controller.polylinePoints,
                        strokeWidth: 4.5,
                        color: const Color(0xFF0D9488),
                      ),
                    ],
                  ),

                // Markers for Hub & Stops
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

                    // Stops Markers
                    ...List.generate(stops.length, (idx) {
                      final stop = stops[idx];
                      final isSelected = controller.activeStopIndex.value == idx;
                      final isPickup = stop.isPickup;

                      return Marker(
                        point: stop.location,
                        width: isSelected ? 48 : 38,
                        height: isSelected ? 48 : 38,
                        child: GestureDetector(
                          onTap: () => controller.selectStop(idx),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 200),
                            decoration: BoxDecoration(
                              color: isPickup ? const Color(0xFFD97706) : const Color(0xFF2563EB),
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: isSelected ? Colors.amberAccent : Colors.white,
                                width: isSelected ? 3.5 : 2,
                              ),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withValues(alpha: 0.25),
                                  blurRadius: 6,
                                ),
                              ],
                            ),
                            child: Center(
                              child: Text(
                                '${stop.sequence}',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w900,
                                  fontSize: isSelected ? 15 : 12,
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

            // Top Status Bar: Hub & Total Distance
            Positioned(
              top: 14,
              left: 14,
              right: 14,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.95),
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.1),
                      blurRadius: 8,
                    ),
                  ],
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Row(
                      children: [
                        const Icon(LucideIcons.route, size: 20, color: Color(0xFF0D9488)),
                        const SizedBox(width: 8),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'Rute Teroptimasi (TSP)',
                              style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                            ),
                            Text(
                              'Mulai dari DC MMTC · ${stops.length} Titik Kunjungan',
                              style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                            ),
                          ],
                        ),
                      ],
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
          Icon(LucideIcons.map, size: 36, color: Colors.grey),
          SizedBox(height: 8),
          Text(
            'Tidak ada titik kunjungan aktif saat ini.',
            style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
          ),
          SizedBox(height: 4),
          Text(
            'Titik pickup dan alamat antar penerima akan muncul saat ada manifest atau tugas aktif.',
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

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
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
                      color: isPickup ? const Color(0xFFFEF3C7) : const Color(0xFFDBEAFE),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      isPickup ? 'STOP ${stop.sequence}: PICKUP' : 'STOP ${stop.sequence}: ANTAR',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: isPickup ? const Color(0xFFB45309) : const Color(0xFF1D4ED8),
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
            '${stop.distanceKm.toStringAsFixed(1)} km dari titik sebelumnya',
            style: const TextStyle(fontSize: 11, color: Color(0xFF0D9488), fontWeight: FontWeight.w600),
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

          // Actions Row
          Row(
            children: [
              Expanded(
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0F172A),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                  ),
                  onPressed: () => controller.openGoogleMaps(stop.location),
                  icon: const Icon(LucideIcons.navigation, size: 16),
                  label: const Text(
                    'Petunjuk Arah',
                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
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
