part of 'app_pages.dart';

abstract class Routes {
  Routes._();
  static const HOME = _Paths.HOME;
  static const LOGIN = _Paths.LOGIN;
  static const ASSIGNMENTS = _Paths.ASSIGNMENTS;
  static const SCAN = _Paths.SCAN;
  static const ROUTING = _Paths.ROUTING;
}

abstract class _Paths {
  _Paths._();
  static const HOME = '/home';
  static const LOGIN = '/login';
  static const ASSIGNMENTS = '/assignments';
  static const SCAN = '/scan';
  static const ROUTING = '/routing';
}
