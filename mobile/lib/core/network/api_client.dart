import 'package:dio/dio.dart';

class MobileApiException implements Exception {
  const MobileApiException(this.message, this.statusCode);

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient(String baseUrl, {String? token})
      : _dio = Dio(BaseOptions(
          baseUrl: baseUrl,
          connectTimeout: const Duration(seconds: 10),
          receiveTimeout: const Duration(seconds: 20),
          headers: {'Accept': 'application/json'},
        )) {
    if (token != null) setToken(token);
  }

  final Dio _dio;

  void setToken(String token) {
    _dio.options.headers['Authorization'] = 'Bearer $token';
  }

  void clearToken() => _dio.options.headers.remove('Authorization');

  Future<Map<String, dynamic>> get(String path) async {
    try {
      final response = await _dio.get<Map<String, dynamic>>(path);
      return response.data ?? <String, dynamic>{};
    } on DioException catch (error) {
      final payload = error.response?.data;
      final message = payload is Map<String, dynamic>
          ? (payload['message'] as String? ?? 'The mobile request failed.')
          : 'The mobile request failed.';
      throw MobileApiException(message, error.response?.statusCode);
    }
  }

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? data,
  }) async {
    try {
      final response = await _dio.post<Map<String, dynamic>>(path, data: data);
      return response.data ?? <String, dynamic>{};
    } on DioException catch (error) {
      final payload = error.response?.data;
      final message = payload is Map<String, dynamic>
          ? (payload['message'] as String? ?? 'The mobile request failed.')
          : 'The mobile request failed.';
      throw MobileApiException(message, error.response?.statusCode);
    }
  }
}
