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

  static double _parseDouble(dynamic val, [double defaultVal = 0.0]) {
    if (val == null) return defaultVal;
    if (val is num) return val.toDouble();
    if (val is String) return double.tryParse(val) ?? defaultVal;
    return defaultVal;
  }

  static int _parseInt(dynamic val, [int defaultVal = 0]) {
    if (val == null) return defaultVal;
    if (val is num) return val.toInt();
    if (val is String) return int.tryParse(val) ?? (double.tryParse(val)?.toInt() ?? defaultVal);
    return defaultVal;
  }

  factory ManifestModel.fromJson(Map<String, dynamic> json) {
    String? vCode;
    String? vPlate;
    String? vType;

    if (json['vehicle'] != null && json['vehicle'] is Map) {
      final v = json['vehicle'];
      vCode = v['code']?.toString();
      vPlate = v['plate_number']?.toString();
      vType = v['vehicle_type']?.toString();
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
      id: _parseInt(json['id']),
      manifestNumber: json['manifest_number']?.toString() ?? '',
      status: json['status']?.toString() ?? 'siap_berangkat',
      destinationZone: json['destination_zone']?.toString(),
      totalWeight: _parseDouble(json['total_weight']),
      totalVolume: _parseDouble(json['total_volume']),
      packageCount: _parseInt(json['package_count'], parsedShipments.length),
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
