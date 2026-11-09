import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../data/models/shipment_model.dart';
import '../controllers/scan_controller.dart';

class ScanResultDialog extends StatelessWidget {
  final ShipmentModel shipment;
  const ScanResultDialog({super.key, required this.shipment});

  @override
  Widget build(BuildContext context) {
    final controller = Get.find<ScanController>();
    final currencyFmt = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: const EdgeInsets.all(24),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Drag Handle
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: Colors.grey.shade300,
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
            ),
            const SizedBox(height: 16),

            // Header Status & Resi
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Nomor Resi Paket',
                        style: TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        shipment.trackingNumber,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF0F172A),
                        ),
                      ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: shipment.isPickupPending
                        ? const Color(0xFFFEF3C7)
                        : (shipment.isInTransit ? const Color(0xFFDBEAFE) : const Color(0xFFD1FAE5)),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    shipment.statusDisplay,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: shipment.isPickupPending
                          ? const Color(0xFFB45309)
                          : (shipment.isInTransit ? const Color(0xFF1D4ED8) : const Color(0xFF047857)),
                    ),
                  ),
                ),
              ],
            ),
            const Divider(height: 24),

            // Item Information
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(LucideIcons.package, size: 22, color: Color(0xFF0F172A)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        shipment.itemName,
                        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                      ),
                      Text(
                        '${shipment.quantity} item · ${shipment.weight} kg · ${shipment.serviceName ?? 'Layanan Standar'}',
                        style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 18),

            // SKENARIO 1: MENUNGGU PICKUP (COD Pickup Flow)
            if (shipment.isPickupPending) ...[
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: const Color(0xFFFFFBEB),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFFDE68A)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Row(
                      children: [
                        Icon(LucideIcons.banknote, size: 18, color: Color(0xFFB45309)),
                        SizedBox(width: 8),
                        Text(
                          'Tagihan COD Ongkir di Lokasi Pickup',
                          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF92400E)),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      currencyFmt.format(shipment.shippingCost),
                      style: const TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFFB45309),
                      ),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Tagihkan uang tunai ongkir kepada pengirim saat mengambil paket. Tagihan otomatis tercatat lunas.',
                      style: TextStyle(fontSize: 11, color: Color(0xFF78350F)),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              _buildAddressSection(
                title: 'Lokasi Pengirim (Pickup)',
                name: shipment.senderName ?? 'Pengirim',
                phone: shipment.senderPhone ?? '-',
                address: shipment.pickupAddress ?? '-',
              ),
              const SizedBox(height: 20),
              Obx(
                () => SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D9488),
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: controller.isLoading.value
                        ? null
                        : () async {
                            Get.back();
                            await controller.submitStatusUpdate(
                              'berhasil_pickup',
                              note: 'Paket berhasil diambil oleh kurir & ongkir COD tunai diterima.',
                            );
                            controller.resumeScanning();
                          },
                    icon: controller.isLoading.value
                        ? const SizedBox.shrink()
                        : const Icon(LucideIcons.circleCheck, size: 18),
                    label: Text(
                      controller.isLoading.value ? 'Memproses...' : 'Konfirmasi Berhasil Pickup',
                      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                    ),
                  ),
                ),
              ),
            ]

            // SKENARIO 2: DALAM PENGIRIMAN (Deliver to Customer)
            else if (shipment.isInTransit) ...[
              _buildAddressSection(
                title: 'Alamat Tujuan Penerima',
                name: shipment.recipientName ?? 'Penerima',
                phone: shipment.recipientPhone ?? '-',
                address: shipment.deliveryAddress ?? shipment.destinationZone ?? '-',
              ),
              const SizedBox(height: 20),
              Obx(
                () => Column(
                  children: [
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF047857),
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        onPressed: controller.isLoading.value
                            ? null
                            : () async {
                                Get.back();
                                await controller.submitStatusUpdate(
                                  'diterima',
                                  note: 'Paket telah diterima langsung oleh customer.',
                                );
                                controller.resumeScanning();
                              },
                        icon: const Icon(LucideIcons.checkCheck, size: 18),
                        label: Text(
                          controller.isLoading.value ? 'Memproses...' : 'Paket Diterima Customer',
                          style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                        ),
                      ),
                    ),
                    const SizedBox(height: 10),
                    SizedBox(
                      width: double.infinity,
                      height: 44,
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFFE11D48),
                          side: const BorderSide(color: Color(0xFFFDA4AF)),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        onPressed: () {
                          Navigator.pop(context);
                          _showFailedDeliveryDialog(context, controller, shipment);
                        },
                        icon: const Icon(LucideIcons.triangleAlert, size: 18),
                        label: const Text(
                          'Lapor Gagal Antar',
                          style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ]

            // SKENARIO 3: STATUS LAINNYA
            else ...[
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  'Paket ini berstatus "${shipment.statusDisplay}". Tidak memerlukan aksi scan kurir saat ini.',
                  style: const TextStyle(fontSize: 13, color: Color(0xFF475569)),
                ),
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: () {
                    Navigator.pop(context);
                    controller.resumeScanning();
                  },
                  child: const Text('Tutup'),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildAddressSection({
    required String title,
    required String name,
    required String phone,
    required String address,
  }) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Color(0xFF64748B)),
          ),
          const SizedBox(height: 6),
          Text(
            '$name ($phone)',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
          ),
          const SizedBox(height: 4),
          Text(
            address,
            style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
          ),
        ],
      ),
    );
  }

  void _showFailedDeliveryDialog(BuildContext context, ScanController controller, ShipmentModel shipment) {
    final reasonController = TextEditingController(text: 'Penerima tidak berada di tempat dan rumah terkunci');
    final noteController = TextEditingController();

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Lapor Gagal Antar'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: reasonController,
              decoration: const InputDecoration(
                labelText: 'Alasan Gagal Antar',
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: noteController,
              decoration: const InputDecoration(
                labelText: 'Catatan Kurir (opsional)',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFFE11D48), foregroundColor: Colors.white),
            onPressed: () async {
              Get.back();
              await controller.submitFailedDelivery(
                reasonController.text.trim(),
                note: noteController.text.trim(),
              );
              controller.resumeScanning();
            },
            child: const Text('Kirim Laporan'),
          ),
        ],
      ),
    );
  }
}
