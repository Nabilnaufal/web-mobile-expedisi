class ShipmentModel {
  final int id;
  final String trackingNumber;
  final String currentStatus;
  final String itemName;
  final int quantity;
  final double weight;
  final double shippingCost;
  final String? tariffSource;
  final String? senderName;
  final String? senderPhone;
  final String? pickupAddress;
  final double? pickupLatitude;
  final double? pickupLongitude;
  final String? recipientName;
  final String? recipientPhone;
  final String? deliveryAddress;
  final double? deliveryLatitude;
  final double? deliveryLongitude;
  final String? serviceName;
  final String? destinationZone;

  ShipmentModel({
    required this.id,
    required this.trackingNumber,
    required this.currentStatus,
    required this.itemName,
    required this.quantity,
    required this.weight,
    required this.shippingCost,
    this.tariffSource,
    this.senderName,
    this.senderPhone,
    this.pickupAddress,
    this.pickupLatitude,
    this.pickupLongitude,
    this.recipientName,
    this.recipientPhone,
    this.deliveryAddress,
    this.deliveryLatitude,
    this.deliveryLongitude,
    this.serviceName,
    this.destinationZone,
  });

  static double? _parseDouble(dynamic val) {
    if (val == null) return null;
    if (val is num) return val.toDouble();
    if (val is String) return double.tryParse(val);
    return null;
  }

  factory ShipmentModel.fromJson(Map<String, dynamic> json) {
    String? destName;
    if (json['destination_region'] != null && json['destination_region'] is Map) {
      final dr = json['destination_region'];
      destName = [dr['district_name'], dr['city_name']].where((s) => s != null && s.toString().isNotEmpty).join(', ');
    }

    String? sName;
    if (json['service'] != null && json['service'] is Map) {
      sName = json['service']['name'] as String?;
    }

    return ShipmentModel(
      id: json['id'] as int? ?? 0,
      trackingNumber: json['tracking_number'] as String? ?? '',
      currentStatus: json['current_status'] as String? ?? 'menunggu_pickup',
      itemName: json['item_name'] as String? ?? 'Barang',
      quantity: (json['quantity'] as num?)?.toInt() ?? 1,
      weight: _parseDouble(json['weight']) ?? 1.0,
      shippingCost: _parseDouble(json['shipping_cost']) ?? 0.0,
      tariffSource: json['tariff_source'] as String?,
      senderName: json['sender_name'] as String?,
      senderPhone: json['sender_phone'] as String?,
      pickupAddress: json['pickup_address'] as String?,
      pickupLatitude: _parseDouble(json['pickup_latitude']),
      pickupLongitude: _parseDouble(json['pickup_longitude']),
      recipientName: json['recipient_name'] as String?,
      recipientPhone: json['recipient_phone'] as String?,
      deliveryAddress: json['delivery_address'] as String?,
      deliveryLatitude: _parseDouble(json['delivery_latitude']),
      deliveryLongitude: _parseDouble(json['delivery_longitude']),
      serviceName: sName,
      destinationZone: destName,
    );
  }

  bool get isPickupPending => currentStatus == 'menunggu_pickup';
  bool get isPickupDone => currentStatus == 'berhasil_pickup' || currentStatus == 'diterima_di_gudang';
  bool get isInTransit => currentStatus == 'dalam_pengiriman';
  bool get isDelivered => currentStatus == 'diterima';
  bool get isFailed => currentStatus == 'gagal_antar';

  String get statusDisplay {
    switch (currentStatus) {
      case 'menunggu_pickup':
        return 'Menunggu Pickup';
      case 'berhasil_pickup':
        return 'Berhasil Pickup';
      case 'diterima_di_gudang':
        return 'Di Gudang (MMTC)';
      case 'dalam_sortir':
        return 'Dalam Sortir';
      case 'dalam_persiapan':
        return 'Dalam Persiapan';
      case 'dijadwalkan':
        return 'Dijadwalkan';
      case 'dalam_pengiriman':
        return 'Dalam Pengiriman';
      case 'diterima':
        return 'Diterima Customer';
      case 'gagal_antar':
        return 'Gagal Antar';
      default:
        return currentStatus.replaceAll('_', ' ').toUpperCase();
    }
  }
}
