import 'package:latlong2/latlong.dart';
import 'shipment_model.dart';

enum StopType { pickup, delivery, hub }

class RouteStopModel {
  final int sequence;
  final StopType type;
  final LatLng location;
  final String title;
  final String address;
  final String? contactName;
  final String? contactPhone;
  final ShipmentModel? shipment;
  final double distanceKm;
  final bool isCompleted;

  RouteStopModel({
    required this.sequence,
    required this.type,
    required this.location,
    required this.title,
    required this.address,
    this.contactName,
    this.contactPhone,
    this.shipment,
    this.distanceKm = 0.0,
    this.isCompleted = false,
  });

  bool get isPickup => type == StopType.pickup;
  bool get isDelivery => type == StopType.delivery;
  bool get isHub => type == StopType.hub;

  RouteStopModel copyWith({
    int? sequence,
    double? distanceKm,
    bool? isCompleted,
  }) {
    return RouteStopModel(
      sequence: sequence ?? this.sequence,
      type: type,
      location: location,
      title: title,
      address: address,
      contactName: contactName,
      contactPhone: contactPhone,
      shipment: shipment,
      distanceKm: distanceKm ?? this.distanceKm,
      isCompleted: isCompleted ?? this.isCompleted,
    );
  }
}
