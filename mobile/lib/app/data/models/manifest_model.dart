import 'shipment_model.dart';

class ManifestModel {
  final int id;
  final String manifestNumber;
  final String status;
  final String? destinationZone;
  final double totalWeight;
  final double totalVolume;
  final int packageCount;
  final String? vehicleCode;
  final String? vehiclePlate;
  final String? vehicleType;
  final List<ShipmentModel> shipments;

  ManifestModel({
    required this.id,
    required this.manifestNumber,
    required this.status,
    this.destinationZone,
    required this.totalWeight,
    required this.totalVolume,
    required this.packageCount,
    this.vehicleCode,
    this.vehiclePlate,
    this.vehicleType,
    required this.shipments,
  });

  factory ManifestModel.fromJson(Map<String, dynamic> json) {
    String? vCode;
    String? vPlate;
    String? vType;

    if (json['vehicle'] != null && json['vehicle'] is Map) {
      final v = json['vehicle'];
      vCode = v['code'] as String?;
      vPlate = v['plate_number'] as String?;
      vType = v['vehicle_type'] as String?;
    }

    final List<ShipmentModel> parsedShipments = [];
    if (json['items'] != null && json['items'] is List) {
      for (final item in json['items']) {
        if (item is Map && item['shipment'] != null && item['shipment'] is Map) {
          parsedShipments.add(
            ShipmentModel.fromJson(Map<String, dynamic>.from(item['shipment'] as Map)),
          );
        }
      }
    }

    return ManifestModel(
      id: json['id'] as int? ?? 0,
      manifestNumber: json['manifest_number'] as String? ?? '',
      status: json['status'] as String? ?? 'siap_berangkat',
      destinationZone: json['destination_zone'] as String?,
      totalWeight: (json['total_weight'] as num?)?.toDouble() ?? 0.0,
      totalVolume: (json['total_volume'] as num?)?.toDouble() ?? 0.0,
      packageCount: (json['package_count'] as num?)?.toInt() ?? parsedShipments.length,
      vehicleCode: vCode,
      vehiclePlate: vPlate,
      vehicleType: vType,
      shipments: parsedShipments,
    );
  }

  String get statusDisplay {
    switch (status) {
      case 'draft':
        return 'Draft Penugasan';
      case 'terverifikasi':
        return 'Terverifikasi';
      case 'dimuat':
        return 'Sudah Dimuat';
      case 'siap_berangkat':
        return 'Siap Berangkat';
      case 'dalam_perjalanan':
        return 'Dalam Perjalanan';
      case 'selesai':
        return 'Selesai';
      default:
        return status.replaceAll('_', ' ').toUpperCase();
    }
  }
}
